<?php
require_once "models/connection.php";

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

function validateToken($token)
{
    try {
        // Verificar que el JWT_SECRET esté configurado
        if (!isset($_ENV['JWT_SECRET']) || empty($_ENV['JWT_SECRET'])) {
            $json = array(
                'status' => 500,
                'results' => "Error: JWT secret not configured."
            );
            echo json_encode($json, http_response_code($json["status"]));
            exit;
        }

        // PASO 1: Decodificar JWT (obtener datos sin query a DB)
        $decoded = JWT::decode($token, new Key($_ENV['JWT_SECRET'], 'HS256'));
        
        // Verificar que el token tenga la estructura esperada
        if (!isset($decoded->data) || !isset($decoded->data->id) || !isset($decoded->data->email)) {
            throw new Exception('Invalid token structure');
        }

        // PASO 2: Verificar que el token no ha sido revocado (1 sola query)
        $tokenHash = hash('sha256', $token);
        $userId = $decoded->data->id;
        
        $sql = "SELECT s.is_active as session_active, s.expires_at, s.revoked_at,
                       u.is_active as user_active, u.role_user, u.verified_user
                FROM user_sessions s
                INNER JOIN users u ON u.id_user = s.user_id
                WHERE s.token_hash = :token_hash AND s.user_id = :user_id";
        
        $link = Connection::connect();
        $stmt = $link->prepare($sql);
        $stmt->bindParam(":token_hash", $tokenHash, PDO::PARAM_STR);
        $stmt->bindParam(":user_id", $userId, PDO::PARAM_INT);
        $stmt->execute();
        
        $session = $stmt->fetch(PDO::FETCH_OBJ);
        
        // Verificar si la sesión existe
        if (!$session) {
            $json = array(
                'status' => 401,
                'results' => "Error: Invalid or expired session."
            );
            echo json_encode($json, http_response_code($json["status"]));
            exit;
        }

        // Verificar si la sesión ha sido revocada
        if (!$session->session_active || $session->revoked_at) {
            $json = array(
                'status' => 401,
                'results' => "Error: Session has been revoked."
            );
            echo json_encode($json, http_response_code($json["status"]));
            exit;
        }

        // Verificar si la sesión ha expirado
        if (strtotime($session->expires_at) < time()) {
            $json = array(
                'status' => 401,
                'results' => "Error: Session has expired."
            );
            echo json_encode($json, http_response_code($json["status"]));
            exit;
        }

        // Verificar si el usuario está activo
        if (!$session->user_active) {
            $json = array(
                'status' => 403,
                'results' => "Error: User account is inactive."
            );
            echo json_encode($json, http_response_code($json["status"]));
            exit;
        }

        // NUEVO: PASO 2.5 - Verificar estado de suscripción
        $subscriptionSql = "SELECT us.status, us.current_period_end, us.cancel_at_period_end, sp.name as plan_name
                           FROM user_subscriptions us
                           LEFT JOIN subscription_plans sp ON us.plan_id = sp.id  
                           WHERE us.user_id = :user_id 
                           AND us.status IN ('active', 'trialing', 'past_due', 'canceled')
                           ORDER BY us.created_at DESC 
                           LIMIT 1";
        
        $subStmt = $link->prepare($subscriptionSql);
        $subStmt->bindParam(":user_id", $userId, PDO::PARAM_INT);
        $subStmt->execute();
        $subscription = $subStmt->fetch(PDO::FETCH_OBJ);

        // Verificar si la suscripción ha expirado o está en mal estado
        if ($subscription) {
            $subscriptionExpired = false;
            $blockAccess = false;
            
            // Suscripción cancelada y período expirado
            if ($subscription->status === 'canceled' && $subscription->current_period_end) {
                if (strtotime($subscription->current_period_end) < time()) {
                    $subscriptionExpired = true;
                    $blockAccess = true;
                }
            }
            
            // Suscripción en mora (past_due) por más de 7 días
            if ($subscription->status === 'past_due') {
                $blockAccess = true; // Bloquear acceso inmediatamente en past_due
            }
            
            // Si hay que bloquear acceso
            if ($blockAccess) {
                // Actualizar usuario a plan gratuito si no se ha hecho
                $updateUserSql = "UPDATE users SET subscription_status = 'free', subscription_plan = NULL WHERE id_user = :user_id";
                $updateUserStmt = $link->prepare($updateUserSql);
                $updateUserStmt->bindParam(":user_id", $userId, PDO::PARAM_INT);
                $updateUserStmt->execute();
                
                $json = array(
                    'status' => 403,
                    'results' => "Subscription expired or payment required",
                    'subscription_expired' => true,
                    'subscription_status' => $subscription->status,
                    'current_period_end' => $subscription->current_period_end,
                    'plan_name' => $subscription->plan_name
                );
                echo json_encode($json, http_response_code($json["status"]));
                exit;
            }
        }

        // PASO 3: Actualizar última actividad (opcional, para tracking)
        $updateSql = "UPDATE user_sessions SET last_activity = NOW() WHERE token_hash = :token_hash";
        $updateStmt = $link->prepare($updateSql);
        $updateStmt->bindParam(":token_hash", $tokenHash, PDO::PARAM_STR);
        $updateStmt->execute();

        // PASO 4: Almacenar información del usuario (desde JWT, sin query adicional)
        $GLOBALS['current_user'] = (object) [
            'id_user' => $decoded->data->id,
            'email_user' => $decoded->data->email,
            'name_user' => $decoded->data->name ?? '',
            'role_user' => $session->role_user, // Usar el rol actual de DB por si cambió
            'verified_user' => $session->verified_user
        ];
        $GLOBALS['current_user_id'] = $decoded->data->id;
        $GLOBALS['current_token_hash'] = $tokenHash;
        
        return "ok";

    } catch (Firebase\JWT\ExpiredException $e) {
        $json = array(
            'status' => 401,
            'results' => "Error: Token has expired."
        );
        echo json_encode($json, http_response_code($json["status"]));
        exit;
    } catch (Exception $e) {
        // Log del error para debugging
        if (($_ENV['APP_ENV'] ?? 'production') !== 'production') {
            error_log("Token validation error: " . $e->getMessage());
        }
        
        $json = array(
            'status' => 401,
            'results' => "Error: Invalid token."
        );
        echo json_encode($json, http_response_code($json["status"]));
        exit;
    }
}

// Función helper para obtener el usuario actual después de la validación
function getCurrentUser()
{
    return $GLOBALS['current_user'] ?? null;
}

// Función helper para obtener el ID del usuario actual
function getCurrentUserId()
{
    return $GLOBALS['current_user_id'] ?? null;
}

// Función para revocar token (logout)
function revokeToken($tokenHash = null, $reason = 'User logout')
{
    try {
        // Si no se proporciona hash, usar el actual
        if (!$tokenHash) {
            $tokenHash = $GLOBALS['current_token_hash'] ?? null;
        }
        
        if (!$tokenHash) {
            return ['success' => false, 'message' => 'No active session'];
        }
        
        $sql = "UPDATE user_sessions 
                SET is_active = 0, revoked_at = NOW(), revoked_reason = :reason 
                WHERE token_hash = :token_hash";
        
        $link = Connection::connect();
        $stmt = $link->prepare($sql);
        $stmt->bindParam(":token_hash", $tokenHash, PDO::PARAM_STR);
        $stmt->bindParam(":reason", $reason, PDO::PARAM_STR);
        
        if ($stmt->execute()) {
            return ['success' => true, 'message' => 'Session revoked successfully'];
        } else {
            return ['success' => false, 'message' => 'Failed to revoke session'];
        }
    } catch (Exception $e) {
        error_log("Error revoking token: " . $e->getMessage());
        return ['success' => false, 'message' => 'Error revoking session'];
    }
}

// Función para revocar todas las sesiones de un usuario
function revokeAllUserSessions($userId, $exceptCurrentToken = false)
{
    try {
        $sql = "UPDATE user_sessions 
                SET is_active = 0, revoked_at = NOW(), revoked_reason = 'All sessions revoked' 
                WHERE user_id = :user_id AND is_active = 1";
        
        if ($exceptCurrentToken && isset($GLOBALS['current_token_hash'])) {
            $sql .= " AND token_hash != :current_token";
        }
        
        $link = Connection::connect();
        $stmt = $link->prepare($sql);
        $stmt->bindParam(":user_id", $userId, PDO::PARAM_INT);
        
        if ($exceptCurrentToken && isset($GLOBALS['current_token_hash'])) {
            $stmt->bindParam(":current_token", $GLOBALS['current_token_hash'], PDO::PARAM_STR);
        }
        
        if ($stmt->execute()) {
            return ['success' => true, 'message' => 'All sessions revoked successfully'];
        } else {
            return ['success' => false, 'message' => 'Failed to revoke sessions'];
        }
    } catch (Exception $e) {
        error_log("Error revoking all sessions: " . $e->getMessage());
        return ['success' => false, 'message' => 'Error revoking sessions'];
    }
}
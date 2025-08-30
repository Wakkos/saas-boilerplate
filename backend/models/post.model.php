<?php

if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__));
}

require_once BASE_PATH . "/models/BaseModel.php";
require_once BASE_PATH . "/traits/post-model/post.model.user.functions.php";
require_once BASE_PATH . "/models/connection.php";

// Load JWT if available
if (file_exists(BASE_PATH . '/vendor/autoload.php')) {
    require_once BASE_PATH . '/vendor/autoload.php';
}

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

/**
 * PostModel
 * 
 * Modelo para operaciones de escritura.
 * Usa el sistema híbrido heredando de BaseModel.
 */
class PostModel extends BaseModel
{
    use PostModelUserFunctionsTraits;

    /**
     * POST data to any table (compatible con sistema anterior)
     * Mantenido para retrocompatibilidad
     */
    static public function postData($table, $data)
    {
        $result = self::insert($table, $data);
        
        if ($result['success']) {
            return [
                "comment" => "The process was successful",
                "lastId" => $result['id']
            ];
        } else {
            return [
                "comment" => "Error processing the request",
                "error" => $result['error']
            ];
        }
    }

    //-----> Login User with Hybrid JWT+DB system
    static public function loginUser($table, $data)
    {
        // Basic validation
        if (!isset($data['email_user']) || !isset($data['password_user'])) {
            return [
                'success' => false,
                'message' => 'Email y password son requeridos'
            ];
        }

        $sql = "SELECT * FROM $table WHERE email_user = :email";

        try {
            $link = Connection::connect();
            $stmt = $link->prepare($sql);
            $stmt->bindParam(":email", $data["email_user"], PDO::PARAM_STR);
            $stmt->execute();
            
            $user = $stmt->fetch(PDO::FETCH_OBJ);

            if ($user && password_verify($data["password_user"], $user->password_user)) {
                // Verificar que el usuario está activo
                if (!$user->is_active) {
                    return [
                        'success' => false,
                        'message' => 'Cuenta inactiva. Contacte al administrador.'
                    ];
                }

                // Generate hybrid JWT token with user info
                if (class_exists('Firebase\JWT\JWT') && isset($_ENV['JWT_SECRET'])) {
                    $time = time();
                    $expiration = $time + (60 * 60 * 24); // 24 horas
                    
                    // Datos incluidos en el JWT (NO incluir datos sensibles)
                    $tokenData = [
                        'iat' => $time,
                        'exp' => $expiration,
                        'data' => [
                            'id' => $user->id_user,
                            'email' => $user->email_user,
                            'name' => $user->name_user,
                            'role' => $user->role_user,
                            'verified' => $user->verified_user
                        ]
                    ];
                    
                    $jwt = JWT::encode($tokenData, $_ENV['JWT_SECRET'], 'HS256');
                    
                    // Guardar hash del token en DB para poder revocarlo
                    $tokenHash = hash('sha256', $jwt);
                    $ipAddress = $_SERVER['REMOTE_ADDR'] ?? null;
                    $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? null;
                    $deviceName = self::parseDeviceName($userAgent);
                    
                    // Invalidar sesiones anteriores si se requiere (opcional)
                    if (($_ENV['SINGLE_SESSION'] ?? 'false') === 'true') {
                        $sqlRevoke = "UPDATE user_sessions SET is_active = 0, revoked_at = NOW(), revoked_reason = 'New login' 
                                     WHERE user_id = :user_id AND is_active = 1";
                        $stmtRevoke = $link->prepare($sqlRevoke);
                        $stmtRevoke->bindParam(":user_id", $user->id_user, PDO::PARAM_INT);
                        $stmtRevoke->execute();
                    }
                    
                    // Guardar nueva sesión
                    $sqlSession = "INSERT INTO user_sessions (user_id, token_hash, ip_address, user_agent, device_name, expires_at) 
                                  VALUES (:user_id, :token_hash, :ip_address, :user_agent, :device_name, :expires_at)";
                    $stmtSession = $link->prepare($sqlSession);
                    $stmtSession->bindParam(":user_id", $user->id_user, PDO::PARAM_INT);
                    $stmtSession->bindParam(":token_hash", $tokenHash, PDO::PARAM_STR);
                    $stmtSession->bindParam(":ip_address", $ipAddress, PDO::PARAM_STR);
                    $stmtSession->bindParam(":user_agent", $userAgent, PDO::PARAM_STR);
                    $stmtSession->bindParam(":device_name", $deviceName, PDO::PARAM_STR);
                    $expiresAt = date('Y-m-d H:i:s', $expiration);
                    $stmtSession->bindParam(":expires_at", $expiresAt, PDO::PARAM_STR);
                    $stmtSession->execute();
                    
                    $user->jwt = $jwt;
                    $user->expires_in = 86400; // 24 horas en segundos
                }

                // No devolver password ni datos sensibles
                unset($user->password_user);
                unset($user->email_verification_token_user);
                unset($user->token_user);
                unset($user->token_expiry_user);

                return [
                    'success' => true,
                    'message' => 'Login successful',
                    'data' => [$user]
                ];
            } else {
                return [
                    'success' => false,
                    'message' => 'Credenciales inválidas'
                ];
            }
        } catch (PDOException $e) {
            error_log("Error in loginUser: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Error en el servidor'
            ];
        }
    }

    //-----> Helper function to parse device name from user agent
    private static function parseDeviceName($userAgent)
    {
        if (empty($userAgent)) return 'Unknown Device';
        
        // Detectar dispositivos comunes
        if (strpos($userAgent, 'iPhone') !== false) return 'iPhone';
        if (strpos($userAgent, 'iPad') !== false) return 'iPad';
        if (strpos($userAgent, 'Android') !== false) return 'Android Device';
        if (strpos($userAgent, 'Windows NT') !== false) return 'Windows PC';
        if (strpos($userAgent, 'Macintosh') !== false) return 'Mac';
        if (strpos($userAgent, 'Linux') !== false) return 'Linux PC';
        
        return 'Web Browser';
    }

    //-----> Update user profile (authenticated)
    static public function updateUserProfile($table, $data)
    {
        $userId = getCurrentUserId();
        if (!$userId) {
            return ['error' => true, 'message' => 'Usuario no autenticado', 'code' => 401];
        }

        // Campos permitidos para actualizar
        $allowedFields = ['name_user', 'lastname_user'];
        $updateData = [];
        
        foreach ($allowedFields as $field) {
            if (isset($data[$field]) && !empty(trim($data[$field]))) {
                $updateData[$field] = trim($data[$field]);
            }
        }

        if (empty($updateData)) {
            return ['error' => true, 'message' => 'No hay campos válidos para actualizar', 'code' => 400];
        }

        try {
            $link = Connection::connect();
            
            // Construir query dinámicamente
            $setClause = [];
            foreach ($updateData as $key => $value) {
                $setClause[] = "$key = :$key";
            }
            
            $sql = "UPDATE $table SET " . implode(', ', $setClause) . ", dateupdated_user = NOW() WHERE id_user = :user_id";
            $stmt = $link->prepare($sql);
            
            // Bind parameters
            foreach ($updateData as $key => $value) {
                $stmt->bindParam(":$key", $updateData[$key], PDO::PARAM_STR);
            }
            $stmt->bindParam(":user_id", $userId, PDO::PARAM_INT);
            
            if ($stmt->execute()) {
                return [
                    'success' => true,
                    'message' => 'Perfil actualizado correctamente',
                    'data' => $updateData
                ];
            } else {
                return ['error' => true, 'message' => 'Error al actualizar el perfil', 'code' => 500];
            }
        } catch (PDOException $e) {
            error_log("Error in updateUserProfile: " . $e->getMessage());
            return ['error' => true, 'message' => 'Error en el servidor', 'code' => 500];
        }
    }

    //-----> Change user password (authenticated)
    static public function changeUserPassword($table, $data)
    {
        $userId = getCurrentUserId();
        if (!$userId) {
            return ['error' => true, 'message' => 'Usuario no autenticado', 'code' => 401];
        }

        if (!isset($data['current_password']) || !isset($data['new_password'])) {
            return ['error' => true, 'message' => 'Contraseña actual y nueva son requeridas', 'code' => 400];
        }

        if (strlen($data['new_password']) < 6) {
            return ['error' => true, 'message' => 'La nueva contraseña debe tener al menos 6 caracteres', 'code' => 400];
        }

        try {
            $link = Connection::connect();
            
            // Verificar contraseña actual
            $sql = "SELECT password_user FROM $table WHERE id_user = :user_id";
            $stmt = $link->prepare($sql);
            $stmt->bindParam(":user_id", $userId, PDO::PARAM_INT);
            $stmt->execute();
            
            $user = $stmt->fetch(PDO::FETCH_OBJ);
            
            if (!$user || !password_verify($data['current_password'], $user->password_user)) {
                return ['error' => true, 'message' => 'Contraseña actual incorrecta', 'code' => 400];
            }

            // Actualizar contraseña
            $newPasswordHash = password_hash($data['new_password'], PASSWORD_BCRYPT);
            $sql = "UPDATE $table SET password_user = :password, dateupdated_user = NOW() WHERE id_user = :user_id";
            $stmt = $link->prepare($sql);
            $stmt->bindParam(":password", $newPasswordHash, PDO::PARAM_STR);
            $stmt->bindParam(":user_id", $userId, PDO::PARAM_INT);
            
            if ($stmt->execute()) {
                return [
                    'success' => true,
                    'message' => 'Contraseña actualizada correctamente'
                ];
            } else {
                return ['error' => true, 'message' => 'Error al actualizar la contraseña', 'code' => 500];
            }
        } catch (PDOException $e) {
            error_log("Error in changeUserPassword: " . $e->getMessage());
            return ['error' => true, 'message' => 'Error en el servidor', 'code' => 500];
        }
    }

    //-----> Email verification
    static public function verifyEmail($data)
    {
        if (!isset($data['token']) || empty($data['token'])) {
            return ['error' => true, 'message' => 'Token de verificación requerido', 'code' => 400];
        }

        try {
            if (!class_exists('Firebase\JWT\JWT') || !isset($_ENV['JWT_SECRET'])) {
                return ['error' => true, 'message' => 'Sistema de verificación no disponible', 'code' => 500];
            }

            // Decodificar token de verificación
            $decoded = JWT::decode($data['token'], new Key($_ENV['JWT_SECRET'], 'HS256'));
            
            if (!isset($decoded->data->email)) {
                return ['error' => true, 'message' => 'Token de verificación inválido', 'code' => 400];
            }

            $email = $decoded->data->email;
            
            // Actualizar usuario como verificado
            $link = Connection::connect();
            $sql = "UPDATE users SET verified_user = 1, email_verification_token_user = NULL, dateupdated_user = NOW() WHERE email_user = :email AND verified_user = 0";
            $stmt = $link->prepare($sql);
            $stmt->bindParam(":email", $email, PDO::PARAM_STR);
            
            if ($stmt->execute() && $stmt->rowCount() > 0) {
                return [
                    'success' => true,
                    'message' => 'Email verificado correctamente'
                ];
            } else {
                return ['error' => true, 'message' => 'Usuario no encontrado o ya verificado', 'code' => 400];
            }
        } catch (Exception $e) {
            error_log("Error in verifyEmail: " . $e->getMessage());
            return ['error' => true, 'message' => 'Token de verificación inválido o expirado', 'code' => 400];
        }
    }
}
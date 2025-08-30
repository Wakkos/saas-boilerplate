<?php

require_once "BaseModel.php";

/**
 * UserModel
 * 
 * Ejemplo de modelo específico usando el sistema híbrido.
 * Métodos simples usan QueryBuilder, complejos usan query() directamente.
 */
class UserModel extends BaseModel
{
    /**
     * Nombre de la tabla
     */
    protected static $table = 'users';
    protected static $primaryKey = 'id_user';
    
    /**
     * MÉTODOS SIMPLES (usando QueryBuilder)
     */
    
    /**
     * Buscar usuario por email
     */
    public static function findByEmail($email)
    {
        return self::findOne('users', ['email_user' => $email]);
    }
    
    /**
     * Obtener usuarios activos
     */
    public static function getActiveUsers($limit = 10)
    {
        return self::findAll('users', ['is_active' => 1], [
            'orderBy' => 'datecreated_user DESC',
            'limit' => $limit
        ]);
    }
    
    /**
     * Crear nuevo usuario
     */
    public static function createUser($data)
    {
        // Hash password si existe
        if (isset($data['password_user'])) {
            $data['password_user'] = password_hash($data['password_user'], PASSWORD_BCRYPT);
        }
        
        // Valores por defecto
        $data['is_active'] = $data['is_active'] ?? 1;
        $data['verified_user'] = $data['verified_user'] ?? 0;
        $data['available_credits'] = $data['available_credits'] ?? 0;
        
        return self::insert('users', $data);
    }
    
    /**
     * Actualizar usuario
     */
    public static function updateUser($userId, $data)
    {
        // No permitir actualizar password directamente
        unset($data['password_user']);
        
        // Añadir timestamp de actualización
        $data['dateupdated_user'] = date('Y-m-d H:i:s');
        
        return self::update('users', $data, ['id_user' => $userId]);
    }
    
    /**
     * MÉTODOS COMPLEJOS (usando query() directamente)
     */
    
    /**
     * Obtener usuario con sus sesiones activas
     */
    public static function getUserWithSessions($userId)
    {
        $sql = "SELECT u.*, 
                       COUNT(DISTINCT s.id) as active_sessions,
                       MAX(s.last_activity) as last_activity
                FROM users u
                LEFT JOIN user_sessions s ON s.user_id = u.id_user AND s.is_active = 1
                WHERE u.id_user = :user_id
                GROUP BY u.id_user";
        
        return self::query($sql, ['user_id' => $userId]);
    }
    
    /**
     * Obtener estadísticas de usuarios
     */
    public static function getUserStats()
    {
        $sql = "SELECT 
                    COUNT(*) as total_users,
                    SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as active_users,
                    SUM(CASE WHEN verified_user = 1 THEN 1 ELSE 0 END) as verified_users,
                    SUM(CASE WHEN role_user = 'admin' THEN 1 ELSE 0 END) as admin_users,
                    AVG(available_credits) as avg_credits
                FROM users";
        
        return self::query($sql);
    }
    
    /**
     * Buscar usuarios con filtros complejos
     */
    public static function searchUsers($filters = [])
    {
        $sql = "SELECT u.*, 
                       COUNT(DISTINCT s.id) as sessions_count,
                       SUM(ct.amount) as total_credits_used
                FROM users u
                LEFT JOIN user_sessions s ON s.user_id = u.id_user
                LEFT JOIN credit_transactions ct ON ct.user_id = u.id_user AND ct.type = 'usage'
                WHERE 1=1";
        
        $params = [];
        
        // Filtro por nombre
        if (!empty($filters['search'])) {
            $sql .= " AND (u.name_user LIKE :search OR u.email_user LIKE :search)";
            $params['search'] = '%' . $filters['search'] . '%';
        }
        
        // Filtro por rol
        if (!empty($filters['role'])) {
            $sql .= " AND u.role_user = :role";
            $params['role'] = $filters['role'];
        }
        
        // Filtro por estado
        if (isset($filters['active'])) {
            $sql .= " AND u.is_active = :active";
            $params['active'] = $filters['active'] ? 1 : 0;
        }
        
        // Filtro por verificación
        if (isset($filters['verified'])) {
            $sql .= " AND u.verified_user = :verified";
            $params['verified'] = $filters['verified'] ? 1 : 0;
        }
        
        // Filtro por créditos mínimos
        if (!empty($filters['min_credits'])) {
            $sql .= " AND u.available_credits >= :min_credits";
            $params['min_credits'] = $filters['min_credits'];
        }
        
        $sql .= " GROUP BY u.id_user";
        
        // Ordenamiento
        $orderBy = $filters['order_by'] ?? 'datecreated_user';
        $orderDir = $filters['order_dir'] ?? 'DESC';
        $sql .= " ORDER BY u.$orderBy $orderDir";
        
        // Paginación
        if (!empty($filters['limit'])) {
            $sql .= " LIMIT :limit";
            $params['limit'] = (int)$filters['limit'];
            
            if (!empty($filters['offset'])) {
                $sql .= " OFFSET :offset";
                $params['offset'] = (int)$filters['offset'];
            }
        }
        
        return self::query($sql, $params, true);
    }
    
    /**
     * Cambiar contraseña de usuario
     */
    public static function changePassword($userId, $newPassword)
    {
        $hashedPassword = password_hash($newPassword, PASSWORD_BCRYPT);
        
        return self::update('users', [
            'password_user' => $hashedPassword,
            'dateupdated_user' => date('Y-m-d H:i:s')
        ], ['id_user' => $userId]);
    }
    
    /**
     * Verificar email de usuario
     */
    public static function verifyUserEmail($email)
    {
        return self::update('users', [
            'verified_user' => 1,
            'email_verification_token_user' => null,
            'dateupdated_user' => date('Y-m-d H:i:s')
        ], ['email_user' => $email]);
    }
    
    /**
     * Obtener usuarios con créditos bajos
     */
    public static function getUsersWithLowCredits($threshold = 5)
    {
        $sql = "SELECT id_user, name_user, email_user, available_credits
                FROM users
                WHERE is_active = 1 
                AND available_credits < :threshold
                ORDER BY available_credits ASC";
        
        return self::query($sql, ['threshold' => $threshold], true);
    }
    
    /**
     * Operación con transacción (ejemplo)
     */
    public static function createUserWithCredits($userData, $initialCredits = 10)
    {
        try {
            self::beginTransaction();
            
            // Crear usuario
            $result = self::createUser($userData);
            
            if (!$result['success']) {
                self::rollback();
                return $result;
            }
            
            $userId = $result['id'];
            
            // Añadir créditos iniciales
            $creditResult = self::insert('credit_transactions', [
                'user_id' => $userId,
                'type' => 'bonus',
                'amount' => $initialCredits,
                'description' => 'Welcome bonus',
                'created_at' => date('Y-m-d H:i:s')
            ]);
            
            if (!$creditResult['success']) {
                self::rollback();
                return $creditResult;
            }
            
            // Actualizar balance de créditos
            self::update('users', [
                'available_credits' => $initialCredits
            ], ['id_user' => $userId]);
            
            self::commit();
            
            return [
                'success' => true,
                'user_id' => $userId,
                'credits' => $initialCredits
            ];
            
        } catch (Exception $e) {
            self::rollback();
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
}
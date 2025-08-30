<?php

require_once "BaseModel.php";

/**
 * GetModel
 * 
 * Modelo para operaciones de lectura.
 * Usa el sistema híbrido: métodos simples del QueryBuilder + queries directas para casos complejos.
 */
class GetModel extends BaseModel
{
    /**
     * Get data from any table (compatible con sistema anterior)
     * Mantenido para retrocompatibilidad
     */
    static public function getData($table, $select, $orderBy, $orderMode, $startAt, $endAt)
    {
        $options = [];
        
        if ($select) {
            $options['select'] = $select;
        }
        
        if ($orderBy && $orderMode) {
            $options['orderBy'] = "$orderBy $orderMode";
        }
        
        if ($startAt !== null && $endAt !== null) {
            $options['limit'] = $endAt;
            $options['offset'] = $startAt;
        }
        
        return self::findAll($table, [], $options);
    }

    /**
     * Get data with filter from any table (compatible con sistema anterior)
     * Mantenido para retrocompatibilidad
     */
    static public function getDataFilter($table, $select, $linkTo, $equalTo, $orderBy, $orderMode, $startAt, $endAt)
    {
        $options = [];
        
        if ($select) {
            $options['select'] = $select;
        }
        
        if ($orderBy && $orderMode) {
            $options['orderBy'] = "$orderBy $orderMode";
        }
        
        if ($startAt !== null && $endAt !== null) {
            $options['limit'] = $endAt;
            $options['offset'] = $startAt;
        }
        
        return self::findAll($table, [$linkTo => $equalTo], $options);
    }
    
    /**
     * Métodos modernos y más claros
     */
    
    /**
     * Buscar usuario por email
     * @example GetModel::getUserByEmail('test@example.com')
     */
    static public function getUserByEmail($email)
    {
        return self::findOne('users', ['email_user' => $email]);
    }
    
    /**
     * Obtener usuarios activos
     * @example GetModel::getActiveUsers(10, 0)
     */
    static public function getActiveUsers($limit = null, $offset = null)
    {
        $options = [];
        if ($limit) $options['limit'] = $limit;
        if ($offset) $options['offset'] = $offset;
        $options['orderBy'] = 'datecreated_user DESC';
        
        return self::findAll('users', ['is_active' => 1], $options);
    }
    
    /**
     * Búsqueda compleja con JOIN (ejemplo)
     * @example GetModel::getUsersWithSessions()
     */
    static public function getUsersWithSessions()
    {
        $sql = "SELECT u.*, COUNT(s.id) as active_sessions
                FROM users u
                LEFT JOIN user_sessions s ON s.user_id = u.id_user AND s.is_active = 1
                GROUP BY u.id_user
                ORDER BY u.datecreated_user DESC";
        
        return self::query($sql, [], true);
    }
    
    /**
     * Búsqueda con múltiples condiciones
     * @example GetModel::searchUsers(['role' => 'admin', 'verified' => 1])
     */
    static public function searchUsers($conditions, $limit = null)
    {
        $options = [];
        if ($limit) $options['limit'] = $limit;
        $options['orderBy'] = 'datecreated_user DESC';
        
        return self::findAll('users', $conditions, $options);
    }
}
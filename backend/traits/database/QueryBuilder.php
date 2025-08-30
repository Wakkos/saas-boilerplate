<?php

/**
 * QueryBuilder Trait
 * 
 * Sistema híbrido para queries a base de datos.
 * Métodos simples para CRUD básico + query() para casos complejos
 */
trait QueryBuilder
{
    /**
     * Buscar un registro por condiciones
     * 
     * @param string $table Nombre de la tabla
     * @param array $where Condiciones ['campo' => 'valor']
     * @param string $select Campos a seleccionar (default: *)
     * @return object|null Registro encontrado o null
     * 
     * @example
     * $user = self::findOne('users', ['email' => 'test@example.com']);
     * $user = self::findOne('users', ['id' => 1, 'active' => 1], 'id, name, email');
     */
    protected static function findOne($table, $where = [], $select = '*')
    {
        try {
            $whereClause = '';
            $params = [];
            
            if (!empty($where)) {
                $conditions = [];
                foreach ($where as $field => $value) {
                    $conditions[] = "$field = :$field";
                    $params[$field] = $value;
                }
                $whereClause = 'WHERE ' . implode(' AND ', $conditions);
            }
            
            $sql = "SELECT $select FROM $table $whereClause LIMIT 1";
            
            $stmt = Connection::connect()->prepare($sql);
            $stmt->execute($params);
            
            return $stmt->fetch(PDO::FETCH_OBJ);
        } catch (PDOException $e) {
            error_log("Error in findOne: " . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Buscar múltiples registros por condiciones
     * 
     * @param string $table Nombre de la tabla
     * @param array $where Condiciones ['campo' => 'valor']
     * @param array $options ['select', 'orderBy', 'limit', 'offset']
     * @return array Array de registros
     * 
     * @example
     * $users = self::findAll('users', ['role' => 'admin']);
     * $users = self::findAll('users', ['active' => 1], ['orderBy' => 'created_at DESC', 'limit' => 10]);
     */
    protected static function findAll($table, $where = [], $options = [])
    {
        try {
            $select = $options['select'] ?? '*';
            $orderBy = isset($options['orderBy']) ? "ORDER BY {$options['orderBy']}" : '';
            $limit = isset($options['limit']) ? "LIMIT {$options['limit']}" : '';
            $offset = isset($options['offset']) ? "OFFSET {$options['offset']}" : '';
            
            $whereClause = '';
            $params = [];
            
            if (!empty($where)) {
                $conditions = [];
                foreach ($where as $field => $value) {
                    if ($value === null) {
                        $conditions[] = "$field IS NULL";
                    } else {
                        $conditions[] = "$field = :$field";
                        $params[$field] = $value;
                    }
                }
                $whereClause = 'WHERE ' . implode(' AND ', $conditions);
            }
            
            $sql = "SELECT $select FROM $table $whereClause $orderBy $limit $offset";
            
            $stmt = Connection::connect()->prepare($sql);
            $stmt->execute($params);
            
            return $stmt->fetchAll(PDO::FETCH_OBJ);
        } catch (PDOException $e) {
            error_log("Error in findAll: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Insertar un registro
     * 
     * @param string $table Nombre de la tabla
     * @param array $data Datos a insertar ['campo' => 'valor']
     * @return array ['success' => bool, 'id' => int|null, 'error' => string|null]
     * 
     * @example
     * $result = self::insert('users', ['name' => 'John', 'email' => 'john@example.com']);
     * if ($result['success']) { echo "ID: " . $result['id']; }
     */
    protected static function insert($table, $data)
    {
        try {
            $fields = array_keys($data);
            $values = array_map(function($field) { return ":$field"; }, $fields);
            
            $sql = sprintf(
                "INSERT INTO %s (%s) VALUES (%s)",
                $table,
                implode(', ', $fields),
                implode(', ', $values)
            );
            
            $stmt = Connection::connect()->prepare($sql);
            
            foreach ($data as $field => $value) {
                $stmt->bindValue(":$field", $value);
            }
            
            if ($stmt->execute()) {
                return [
                    'success' => true,
                    'id' => Connection::connect()->lastInsertId(),
                    'error' => null
                ];
            }
            
            return [
                'success' => false,
                'id' => null,
                'error' => 'Failed to insert record'
            ];
        } catch (PDOException $e) {
            error_log("Error in insert: " . $e->getMessage());
            return [
                'success' => false,
                'id' => null,
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Actualizar registros
     * 
     * @param string $table Nombre de la tabla
     * @param array $data Datos a actualizar ['campo' => 'valor']
     * @param array $where Condiciones ['campo' => 'valor']
     * @return array ['success' => bool, 'affected' => int, 'error' => string|null]
     * 
     * @example
     * $result = self::update('users', ['name' => 'Jane'], ['id' => 1]);
     * $result = self::update('users', ['active' => 0], ['role' => 'guest']);
     */
    protected static function update($table, $data, $where)
    {
        try {
            if (empty($where)) {
                throw new Exception("Update without WHERE clause is not allowed");
            }
            
            $setClause = [];
            $params = [];
            
            foreach ($data as $field => $value) {
                $setClause[] = "$field = :set_$field";
                $params["set_$field"] = $value;
            }
            
            $whereClause = [];
            foreach ($where as $field => $value) {
                $whereClause[] = "$field = :where_$field";
                $params["where_$field"] = $value;
            }
            
            $sql = sprintf(
                "UPDATE %s SET %s WHERE %s",
                $table,
                implode(', ', $setClause),
                implode(' AND ', $whereClause)
            );
            
            $stmt = Connection::connect()->prepare($sql);
            
            if ($stmt->execute($params)) {
                return [
                    'success' => true,
                    'affected' => $stmt->rowCount(),
                    'error' => null
                ];
            }
            
            return [
                'success' => false,
                'affected' => 0,
                'error' => 'Failed to update records'
            ];
        } catch (Exception $e) {
            error_log("Error in update: " . $e->getMessage());
            return [
                'success' => false,
                'affected' => 0,
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Eliminar registros
     * 
     * @param string $table Nombre de la tabla
     * @param array $where Condiciones ['campo' => 'valor']
     * @return array ['success' => bool, 'affected' => int, 'error' => string|null]
     * 
     * @example
     * $result = self::delete('users', ['id' => 1]);
     * $result = self::delete('sessions', ['expired' => 1]);
     */
    protected static function delete($table, $where)
    {
        try {
            if (empty($where)) {
                throw new Exception("Delete without WHERE clause is not allowed");
            }
            
            $whereClause = [];
            $params = [];
            
            foreach ($where as $field => $value) {
                $whereClause[] = "$field = :$field";
                $params[$field] = $value;
            }
            
            $sql = sprintf(
                "DELETE FROM %s WHERE %s",
                $table,
                implode(' AND ', $whereClause)
            );
            
            $stmt = Connection::connect()->prepare($sql);
            
            if ($stmt->execute($params)) {
                return [
                    'success' => true,
                    'affected' => $stmt->rowCount(),
                    'error' => null
                ];
            }
            
            return [
                'success' => false,
                'affected' => 0,
                'error' => 'Failed to delete records'
            ];
        } catch (Exception $e) {
            error_log("Error in delete: " . $e->getMessage());
            return [
                'success' => false,
                'affected' => 0,
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Contar registros
     * 
     * @param string $table Nombre de la tabla
     * @param array $where Condiciones ['campo' => 'valor']
     * @return int Número de registros
     * 
     * @example
     * $count = self::count('users', ['active' => 1]);
     */
    protected static function count($table, $where = [])
    {
        try {
            $whereClause = '';
            $params = [];
            
            if (!empty($where)) {
                $conditions = [];
                foreach ($where as $field => $value) {
                    $conditions[] = "$field = :$field";
                    $params[$field] = $value;
                }
                $whereClause = 'WHERE ' . implode(' AND ', $conditions);
            }
            
            $sql = "SELECT COUNT(*) as total FROM $table $whereClause";
            
            $stmt = Connection::connect()->prepare($sql);
            $stmt->execute($params);
            
            $result = $stmt->fetch(PDO::FETCH_OBJ);
            return $result ? (int)$result->total : 0;
        } catch (PDOException $e) {
            error_log("Error in count: " . $e->getMessage());
            return 0;
        }
    }
    
    /**
     * Ejecutar query personalizada (para casos complejos)
     * 
     * @param string $sql Query SQL con placeholders
     * @param array $params Parámetros para bind
     * @param bool $fetchAll Si debe retornar todos los registros (true) o uno solo (false)
     * @return mixed Resultado de la query
     * 
     * @example
     * // Query simple
     * $user = self::query("SELECT * FROM users WHERE email = :email", ['email' => $email]);
     * 
     * // Query compleja con JOIN
     * $data = self::query(
     *     "SELECT u.*, COUNT(s.id) as sessions 
     *      FROM users u 
     *      LEFT JOIN user_sessions s ON s.user_id = u.id 
     *      WHERE u.role = :role 
     *      GROUP BY u.id",
     *     ['role' => 'admin'],
     *     true
     * );
     */
    protected static function query($sql, $params = [], $fetchAll = false)
    {
        try {
            $stmt = Connection::connect()->prepare($sql);
            $stmt->execute($params);
            
            if (stripos($sql, 'SELECT') === 0) {
                return $fetchAll ? $stmt->fetchAll(PDO::FETCH_OBJ) : $stmt->fetch(PDO::FETCH_OBJ);
            }
            
            // Para INSERT, UPDATE, DELETE retornar affected rows
            return $stmt->rowCount();
        } catch (PDOException $e) {
            error_log("Error in query: " . $e->getMessage());
            error_log("SQL: " . $sql);
            error_log("Params: " . json_encode($params));
            return false;
        }
    }
    
    /**
     * Iniciar transacción
     */
    protected static function beginTransaction()
    {
        return Connection::connect()->beginTransaction();
    }
    
    /**
     * Confirmar transacción
     */
    protected static function commit()
    {
        return Connection::connect()->commit();
    }
    
    /**
     * Revertir transacción
     */
    protected static function rollback()
    {
        return Connection::connect()->rollBack();
    }
}
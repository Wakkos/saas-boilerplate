<?php

require_once "connection.php";
require_once "traits/database/QueryBuilder.php";

/**
 * BaseModel
 * 
 * Clase base para todos los modelos.
 * Incluye el QueryBuilder para operaciones CRUD básicas.
 * Los modelos específicos heredan de esta clase.
 */
abstract class BaseModel
{
    use QueryBuilder;
    
    /**
     * Nombre de la tabla por defecto (debe ser sobrescrito en modelos hijos)
     */
    protected static $table = null;
    
    /**
     * Primary key field (por defecto 'id')
     */
    protected static $primaryKey = 'id';
    
    /**
     * Buscar por ID
     * 
     * @param int $id
     * @return object|null
     */
    public static function find($id)
    {
        if (!static::$table) {
            throw new Exception("Table name not defined in model");
        }
        
        return self::findOne(static::$table, [static::$primaryKey => $id]);
    }
    
    /**
     * Obtener todos los registros
     * 
     * @param array $options ['orderBy', 'limit', 'offset']
     * @return array
     */
    public static function all($options = [])
    {
        if (!static::$table) {
            throw new Exception("Table name not defined in model");
        }
        
        return self::findAll(static::$table, [], $options);
    }
    
    /**
     * Buscar por campo específico
     * 
     * @param string $field
     * @param mixed $value
     * @return object|null
     */
    public static function findBy($field, $value)
    {
        if (!static::$table) {
            throw new Exception("Table name not defined in model");
        }
        
        return self::findOne(static::$table, [$field => $value]);
    }
    
    /**
     * Buscar múltiples por campo específico
     * 
     * @param string $field
     * @param mixed $value
     * @param array $options
     * @return array
     */
    public static function findAllBy($field, $value, $options = [])
    {
        if (!static::$table) {
            throw new Exception("Table name not defined in model");
        }
        
        return self::findAll(static::$table, [$field => $value], $options);
    }
    
    /**
     * Crear nuevo registro
     * 
     * @param array $data
     * @return array
     */
    public static function create($data)
    {
        if (!static::$table) {
            throw new Exception("Table name not defined in model");
        }
        
        return self::insert(static::$table, $data);
    }
    
    /**
     * Actualizar por ID
     * 
     * @param int $id
     * @param array $data
     * @return array
     */
    public static function updateById($id, $data)
    {
        if (!static::$table) {
            throw new Exception("Table name not defined in model");
        }
        
        return self::update(static::$table, $data, [static::$primaryKey => $id]);
    }
    
    /**
     * Eliminar por ID
     * 
     * @param int $id
     * @return array
     */
    public static function deleteById($id)
    {
        if (!static::$table) {
            throw new Exception("Table name not defined in model");
        }
        
        return self::delete(static::$table, [static::$primaryKey => $id]);
    }
    
    /**
     * Verificar si existe
     * 
     * @param array $where
     * @return bool
     */
    public static function exists($where)
    {
        if (!static::$table) {
            throw new Exception("Table name not defined in model");
        }
        
        return self::count(static::$table, $where) > 0;
    }
}
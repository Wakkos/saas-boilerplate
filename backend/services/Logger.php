<?php

/**
 * Logger Service
 * 
 * Sistema simple pero efectivo de logging para debug y producción.
 * Logs organizados por día y nivel de severidad.
 */
class Logger
{
    const DEBUG = 'DEBUG';
    const INFO = 'INFO';
    const WARNING = 'WARNING';
    const ERROR = 'ERROR';
    const CRITICAL = 'CRITICAL';
    
    private static $logPath = __DIR__ . '/../logs/';
    private static $enabled = true;
    private static $logToFile = true;
    private static $logToConsole = false;
    private static $minLevel = self::DEBUG;
    
    /**
     * Inicializar configuración del logger
     */
    public static function init($config = [])
    {
        self::$enabled = $config['enabled'] ?? ($_ENV['LOG_ENABLED'] ?? true);
        self::$logToFile = $config['log_to_file'] ?? true;
        self::$logToConsole = $config['log_to_console'] ?? (($_ENV['APP_ENV'] ?? 'production') === 'development');
        self::$minLevel = $config['min_level'] ?? ($_ENV['LOG_LEVEL'] ?? self::DEBUG);
        
        // Crear directorio de logs si no existe
        if (!file_exists(self::$logPath)) {
            mkdir(self::$logPath, 0777, true);
        }
    }
    
    /**
     * Log debug message
     */
    public static function debug($message, $context = [])
    {
        self::log(self::DEBUG, $message, $context);
    }
    
    /**
     * Log info message
     */
    public static function info($message, $context = [])
    {
        self::log(self::INFO, $message, $context);
    }
    
    /**
     * Log warning message
     */
    public static function warning($message, $context = [])
    {
        self::log(self::WARNING, $message, $context);
    }
    
    /**
     * Log error message
     */
    public static function error($message, $context = [])
    {
        self::log(self::ERROR, $message, $context);
    }
    
    /**
     * Log critical message
     */
    public static function critical($message, $context = [])
    {
        self::log(self::CRITICAL, $message, $context);
    }
    
    /**
     * Log SQL query (útil para debug)
     */
    public static function sql($query, $params = [])
    {
        $message = "SQL Query: " . $query;
        if (!empty($params)) {
            $message .= " | Params: " . json_encode($params);
        }
        self::debug($message);
    }
    
    /**
     * Log exception con stack trace
     */
    public static function exception($exception, $context = [])
    {
        $context['exception'] = [
            'class' => get_class($exception),
            'message' => $exception->getMessage(),
            'file' => $exception->getFile(),
            'line' => $exception->getLine(),
            'trace' => $exception->getTraceAsString()
        ];
        
        self::error($exception->getMessage(), $context);
    }
    
    /**
     * Log de request HTTP (útil para APIs)
     */
    public static function request($method, $endpoint, $data = [], $response = null)
    {
        $context = [
            'method' => $method,
            'endpoint' => $endpoint,
            'data' => $data,
            'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown'
        ];
        
        if ($response !== null) {
            $context['response'] = $response;
        }
        
        self::info("HTTP Request: $method $endpoint", $context);
    }
    
    /**
     * Core logging function
     */
    private static function log($level, $message, $context = [])
    {
        if (!self::$enabled) {
            return;
        }
        
        // Verificar nivel mínimo
        if (!self::shouldLog($level)) {
            return;
        }
        
        // Formato del mensaje
        $timestamp = date('Y-m-d H:i:s');
        $contextStr = !empty($context) ? ' | Context: ' . json_encode($context, JSON_UNESCAPED_UNICODE) : '';
        $logMessage = "[$timestamp] [$level] $message$contextStr";
        
        // Log to file
        if (self::$logToFile) {
            $filename = self::$logPath . date('Y-m-d') . '.log';
            file_put_contents($filename, $logMessage . PHP_EOL, FILE_APPEND | LOCK_EX);
            
            // Log de errores en archivo separado
            if (in_array($level, [self::ERROR, self::CRITICAL])) {
                $errorFile = self::$logPath . 'errors_' . date('Y-m-d') . '.log';
                file_put_contents($errorFile, $logMessage . PHP_EOL, FILE_APPEND | LOCK_EX);
            }
        }
        
        // Log to console (útil en desarrollo)
        if (self::$logToConsole && php_sapi_name() === 'cli') {
            $color = self::getColorForLevel($level);
            echo "\033[{$color}m$logMessage\033[0m" . PHP_EOL;
        }
        
        // También usar error_log para que aparezca en logs de Apache/PHP
        if ($level === self::ERROR || $level === self::CRITICAL) {
            error_log($logMessage);
        }
    }
    
    /**
     * Determinar si se debe loggear según el nivel
     */
    private static function shouldLog($level)
    {
        $levels = [
            self::DEBUG => 0,
            self::INFO => 1,
            self::WARNING => 2,
            self::ERROR => 3,
            self::CRITICAL => 4
        ];
        
        return $levels[$level] >= $levels[self::$minLevel];
    }
    
    /**
     * Colores para output en consola
     */
    private static function getColorForLevel($level)
    {
        $colors = [
            self::DEBUG => '36',    // Cyan
            self::INFO => '32',     // Green
            self::WARNING => '33',  // Yellow
            self::ERROR => '31',    // Red
            self::CRITICAL => '35'  // Magenta
        ];
        
        return $colors[$level] ?? '37'; // White default
    }
    
    /**
     * Limpiar logs antiguos (más de X días)
     */
    public static function cleanOldLogs($daysToKeep = 30)
    {
        $files = glob(self::$logPath . '*.log');
        $now = time();
        
        foreach ($files as $file) {
            if ($now - filemtime($file) >= 60 * 60 * 24 * $daysToKeep) {
                unlink($file);
            }
        }
    }
    
    /**
     * Obtener últimas líneas de log (útil para dashboard)
     */
    public static function getRecentLogs($lines = 100, $level = null)
    {
        $logFile = self::$logPath . date('Y-m-d') . '.log';
        
        if (!file_exists($logFile)) {
            return [];
        }
        
        $logs = [];
        $file = new \SplFileObject($logFile, 'r');
        $file->seek(PHP_INT_MAX);
        $lastLine = $file->key();
        
        $startLine = max(0, $lastLine - $lines);
        
        for ($i = $startLine; $i <= $lastLine; $i++) {
            $file->seek($i);
            $line = $file->current();
            
            if ($level && strpos($line, "[$level]") === false) {
                continue;
            }
            
            $logs[] = trim($line);
        }
        
        return array_filter($logs);
    }
}
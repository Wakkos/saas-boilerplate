<?php
// Test script para debug de registro con Logger

// Configurar paths
if (!defined('BASE_PATH')) {
    define('BASE_PATH', __DIR__);
}

// Cargar configuración
require_once __DIR__ . '/vendor/autoload.php';
$dotenv = Dotenv\Dotenv::createImmutable(__DIR__);
$dotenv->load();

// Cargar clases necesarias
require_once __DIR__ . '/services/Logger.php';
require_once __DIR__ . '/models/connection.php';
require_once __DIR__ . '/models/get.model.php';
require_once __DIR__ . '/models/post.model.php';
require_once __DIR__ . '/traits/post-model/post.model.user.functions.php';

// Inicializar Logger
Logger::init([
    'enabled' => true,
    'log_to_file' => true,
    'log_to_console' => true,
    'min_level' => Logger::DEBUG
]);

// Usar el trait
class TestRegister {
    use PostModelUserFunctionsTraits;
}

Logger::info("=== INICIANDO TEST DE REGISTRO ===");

// Datos de prueba
$testData = [
    'name_user' => 'Test',
    'lastname_user' => 'User',
    'email_user' => 'test_' . time() . '@example.com', // Email único
    'password_user' => 'test123',
    'role_user' => 'user'
];

Logger::info("Datos de prueba", $testData);

// Test 1: Verificar conexión a DB
Logger::info("TEST 1: Verificando conexión a base de datos");
try {
    $conn = Connection::connect();
    if ($conn) {
        Logger::info("✓ Conexión a DB exitosa");
        
        // Verificar que la tabla users existe
        $stmt = $conn->prepare("SHOW TABLES LIKE 'users'");
        $stmt->execute();
        $result = $stmt->fetch();
        
        if ($result) {
            Logger::info("✓ Tabla 'users' existe");
        } else {
            Logger::error("✗ Tabla 'users' NO existe");
        }
    }
} catch (Exception $e) {
    Logger::error("✗ Error de conexión", ['error' => $e->getMessage()]);
}

// Test 2: Verificar estructura de tabla
Logger::info("TEST 2: Verificando estructura de tabla users");
try {
    $stmt = $conn->prepare("DESCRIBE users");
    $stmt->execute();
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    Logger::debug("Columnas en tabla users", $columns);
    
    // Verificar columnas requeridas
    $requiredColumns = ['id_user', 'name_user', 'email_user', 'password_user'];
    foreach ($requiredColumns as $col) {
        if (in_array($col, $columns)) {
            Logger::debug("✓ Columna '$col' existe");
        } else {
            Logger::error("✗ Columna '$col' NO existe");
        }
    }
} catch (Exception $e) {
    Logger::error("Error verificando estructura", ['error' => $e->getMessage()]);
}

// Test 3: Probar GetModel
Logger::info("TEST 3: Verificando GetModel::getDataFilter");
try {
    $existingUser = GetModel::getDataFilter("users", "*", "email_user", $testData["email_user"], null, null, null, null);
    if (empty($existingUser)) {
        Logger::info("✓ Email no existe (correcto para nuevo registro)");
    } else {
        Logger::warning("Email ya existe", ['user' => $existingUser]);
    }
} catch (Exception $e) {
    Logger::error("Error en GetModel::getDataFilter", ['error' => $e->getMessage()]);
}

// Test 4: Probar PostModel directamente
Logger::info("TEST 4: Probando PostModel::postData directamente");
try {
    // Preparar datos mínimos para inserción directa
    $directData = [
        'name_user' => 'DirectTest',
        'email_user' => 'direct_' . time() . '@test.com',
        'password_user' => password_hash('test123', PASSWORD_BCRYPT),
        'role_user' => 'user',
        'is_active' => 1,
        'verified_user' => 0,
        'available_credits' => 0
    ];
    
    Logger::debug("Intentando inserción directa", ['data_keys' => array_keys($directData)]);
    
    $result = PostModel::postData("users", $directData);
    
    Logger::debug("Resultado de PostModel::postData", $result);
    
    if (isset($result["lastId"])) {
        Logger::info("✓ Inserción directa exitosa", ['id' => $result["lastId"]]);
        
        // Limpiar registro de prueba
        $conn->prepare("DELETE FROM users WHERE id_user = ?")->execute([$result["lastId"]]);
        Logger::debug("Registro de prueba eliminado");
    } else {
        Logger::error("✗ Inserción directa falló", $result);
    }
} catch (Exception $e) {
    Logger::exception($e);
}

// Test 5: Probar registro completo
Logger::info("TEST 5: Probando registerNewUser completo");
try {
    $response = TestRegister::registerNewUser("users", $testData);
    
    Logger::info("Respuesta de registerNewUser", $response);
    
    if (isset($response['success']) && $response['success']) {
        Logger::info("✓ REGISTRO EXITOSO", [
            'user_id' => $response['data']['user']['id_user'] ?? 'unknown'
        ]);
        
        // Limpiar registro de prueba
        if (isset($response['data']['user']['id_user'])) {
            $conn->prepare("DELETE FROM users WHERE id_user = ?")->execute([$response['data']['user']['id_user']]);
            Logger::debug("Usuario de prueba eliminado");
        }
    } else {
        Logger::error("✗ REGISTRO FALLÓ", $response);
    }
} catch (Exception $e) {
    Logger::exception($e);
}

// Test 6: Verificar logs generados
Logger::info("TEST 6: Verificando archivos de log");
$logPath = __DIR__ . '/logs/';
if (file_exists($logPath)) {
    $logFile = $logPath . date('Y-m-d') . '.log';
    if (file_exists($logFile)) {
        Logger::info("✓ Archivo de log creado: $logFile");
        $lines = count(file($logFile));
        Logger::info("Total líneas en log: $lines");
    }
}

Logger::info("=== TEST COMPLETADO ===");

// Mostrar últimas líneas del log
echo "\n--- ÚLTIMAS LÍNEAS DEL LOG ---\n";
if (isset($logFile) && file_exists($logFile)) {
    $lines = file($logFile);
    $lastLines = array_slice($lines, -20);
    foreach ($lastLines as $line) {
        echo $line;
    }
}
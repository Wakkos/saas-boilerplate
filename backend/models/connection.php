<?php

class Connection
{
  private static $instance = null;
  
  //-----> DB Info
  static public function infoDatabase()
  {
    $infoDB = array(
      "host" => $_ENV['DB_HOST'] ?? 'localhost',
      "database" => $_ENV['DB_NAME'] ?? 'saas_boilerplate',
      "user" => $_ENV['DB_USER'] ?? 'root',
      "pass" => $_ENV['DB_PASS'] ?? '',
      "port" => $_ENV['DB_PORT'] ?? '3306'
    );
    return $infoDB;
  }

  //-----> DB Connect (Singleton)
  static public function connect()
  {
    if (self::$instance === null) {
      $infoDB = self::infoDatabase();
      $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
      ];

      try {
        // Intentar conexión simple primero
        self::$instance = self::makeConnection($infoDB, $options, false);
      } catch (PDOException $e) {
        error_log("Conexión estándar falló. Error: " . $e->getMessage());
        // Si falla, intentar con SSL
        self::$instance = self::makeConnection($infoDB, $options, true);
      }
    }
    
    return self::$instance;
  }

  private static function makeConnection($infoDB, $options, $useSSL)
  {
    try {
      $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
        $infoDB["host"],
        $infoDB["port"],
        $infoDB["database"]
      );

      // Modificar las opciones según si usamos SSL o no
      if ($useSSL) {
        $dsn .= ';ssl-mode=REQUIRED';
        // Solo añadir la opción SSL si está disponible
        if (defined('PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT')) {
          $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = false;
        }
      }

      $pdo = new PDO($dsn, $infoDB["user"], $infoDB["pass"], $options);
      $pdo->exec("set names utf8mb4");
      return $pdo;
    } catch (PDOException $e) {
      if ($useSSL) {
        // Si falla con SSL, propagar el error
        throw $e;
      }
      self::handleError($e);
    }
  }

  private static function handleError($e)
  {
    error_log("Error de conexión a la base de datos: " . $e->getMessage());

    $response = [
      "status" => 500,
      "results" => "Error interno del servidor"
    ];

    if (($_ENV['APP_ENV'] ?? 'development') === 'development') {
      $response["dev_message"] = $e->getMessage();
    }

    echo json_encode($response, JSON_UNESCAPED_UNICODE);
    http_response_code(500);
    exit;
  }

  //-----> Validate that table exists
  static public function getColumnsData($table, $columns)
  {
    $database = Connection::infoDatabase()["database"];

    $stmt = Connection::connect()->prepare("SELECT COLUMN_NAME AS item FROM information_schema.columns WHERE table_schema = ? AND table_name = ?");
    $stmt->execute([$database, $table]);
    $validate = $stmt->fetchAll(PDO::FETCH_OBJ);

    if (empty($validate)) {
      return null;
    } else {
      $sum = 0;
      foreach ($validate as $key => $value) {
        $sum += in_array($value->item, $columns);
      }
      return $sum == count($columns) ? $validate : null;
    }
  }

  //-----> Create Auth Token
  static public function jwt($id, $email)
  {
    $time = time();

    $token = array(
      "iat" => $time, //Time token is created
      "exp" => date('Y-m-d H:i:s', time() + 60 * 60 * 24), // Token Expiration time (1day)
      "data" => [
        "id" => $id,
        "email" => $email
      ]
    );
    return $token;
  }

  //-----> Validate security token
  static public function tokenValidation($token)
  {
    $sql = "SELECT token_expiry_user FROM users WHERE token_user = :token";
    $link = Connection::connect();
    $stmt = $link->prepare($sql);
    $stmt->bindParam(":token", $token, PDO::PARAM_STR);
    $stmt->execute();
    $user = $stmt->fetch(PDO::FETCH_OBJ);
    if ($user) {
      $currentDate = date('Y-m-d H:i:s');
      if ($currentDate < $user->token_expiry_user) {
        return "ok";
      } else {
        return "expired";
      }
    } else {
      return "no-auth";
    }
  }

  //-----> API key
  static public function apikey()
  {
    return $_ENV['API_KEY'] ?? 'default_api_key_change_this';
  }
}
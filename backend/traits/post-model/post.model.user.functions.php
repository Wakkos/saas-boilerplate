<?php

if (!defined('BASE_PATH')) {
	define('BASE_PATH', dirname(dirname(__DIR__)));
}

require_once BASE_PATH . '/models/get.model.php';

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

trait PostModelUserFunctionsTraits
{
	//-----> Register User
	static public function registerNewUser($table, $data)
	{
		// Inicializar Logger si existe
		if (class_exists('Logger')) {
			Logger::info('Starting user registration', ['email' => $data['email_user'] ?? 'not provided']);
		}
		
		// PASO 1: Validación de datos
		$validationResult = self::validateInputData($data);
		if (!$validationResult['isValid']) {
			if (class_exists('Logger')) {
				Logger::warning('Registration validation failed', ['message' => $validationResult['message']]);
			}
			return ['error' => true, 'message' => $validationResult['message'], 'code' => 400];
		}

		// PASO 2: Verificar si el email ya existe
		if (class_exists('GetModel')) {
			$existingUser = GetModel::getDataFilter($table, "*", "email_user", $data["email_user"], null, null, null, null);
			if (!empty($existingUser)) {
				return ['error' => true, 'message' => "El email ya está registrado", 'code' => 409];
			}
		}

		// PASO 3: Procesar password
		if (isset($data["password_user"]) && $data["password_user"] != null) {
			$hash = password_hash($data["password_user"], PASSWORD_BCRYPT);
			$data["password_user"] = $hash;
		}

		// PASO 4: Generar tokens para verificación de email
		if (class_exists('Connection') && isset($_ENV['JWT_SECRET'])) {
			$emailToken = Connection::jwt($data["name_user"], $data["email_user"]);
			$data["email_verification_token_user"] = JWT::encode($emailToken, $_ENV['JWT_SECRET'], 'HS256');
		}

		// PASO 5: Configurar valores por defecto
		$data["verified_user"] = 0;  // Usuario no verificado inicialmente
		$data["is_active"] = 1;      // Usuario activo por defecto
		$data["available_credits"] = $_ENV['DEFAULT_INITIAL_CREDITS'] ?? 0;
		$data["role_user"] = $data["role_user"] ?? 'user'; // Rol por defecto

		// PASO 6: Crear usuario en DB
		if (class_exists('PostModel')) {
			if (class_exists('Logger')) {
				Logger::debug('Attempting to create user in DB', ['data_keys' => array_keys($data)]);
			}
			
			$response = PostModel::postData($table, $data);
			
			if (class_exists('Logger')) {
				Logger::debug('PostModel response', ['response' => $response]);
			}
			
			if (!isset($response["lastId"])) {
				if (class_exists('Logger')) {
					Logger::error('Failed to create user in DB', [
						'response' => $response,
						'data_keys' => array_keys($data)
					]);
				}
				return ['error' => true, 'message' => "Error al crear usuario en la base de datos", 'code' => 500];
			}
		} else {
			if (class_exists('Logger')) {
				Logger::critical('PostModel class not found');
			}
			return ['error' => true, 'message' => "PostModel no disponible", 'code' => 500];
		}

		// PASO 7: Enviar email de verificación (opcional)
		$emailResult = self::sendVerificationEmail(
			$data['email_user'],
			$data['name_user'],
			$data["email_verification_token_user"] ?? ''
		);

		if (!$emailResult['success']) {
			error_log("Error sending verification email: " . json_encode($emailResult));
		}

		// PASO 8: Preparar respuesta
		return [
			'success' => true,
			'message' => "Usuario registrado exitosamente",
			'data' => [
				'user' => [
					'id_user' => $response["lastId"],
					'email_user' => $data['email_user'],
					'name_user' => $data['name_user'],
					'lastname_user' => $data['lastname_user'] ?? '',
					'verified_user' => $data['verified_user'],
					'available_credits' => $data['available_credits'],
					'role_user' => $data['role_user']
				]
			],
			'code' => 200
		];
	}

	private static function validateInputData($data)
	{
		// Lista de campos requeridos
		$requiredFields = ['name_user', 'email_user', 'password_user'];

		// Verificar campos requeridos
		foreach ($requiredFields as $field) {
			if (!isset($data[$field]) || empty(trim($data[$field]))) {
				return [
					'isValid' => false,
					'message' => "El campo $field es requerido"
				];
			}
		}

		// Validar email
		if (!filter_var($data['email_user'], FILTER_VALIDATE_EMAIL)) {
			return [
				'isValid' => false,
				'message' => "El email no tiene un formato válido"
			];
		}

		// Validar longitud de password
		if (strlen($data['password_user']) < 6) {
			return [
				'isValid' => false,
				'message' => "La contraseña debe tener al menos 6 caracteres"
			];
		}

		return ['isValid' => true];
	}

	private static function sendVerificationEmail($email, $name, $token)
	{
		// Implementación simple de envío de email
		// En producción, usar PHPMailer o servicio como Postmark
		
		if (empty($token)) {
			return ['success' => false, 'message' => 'Token de verificación no disponible'];
		}

		// Verificar si está configurado el envío de emails
		if (!isset($_ENV['MAIL_ENABLED']) || $_ENV['MAIL_ENABLED'] !== 'true') {
			error_log("Email verification disabled - would send to: $email");
			return ['success' => true, 'message' => 'Email verification disabled'];
		}

		// TODO: Implementar envío real de email
		error_log("Verification email would be sent to: $email with token: $token");
		
		return ['success' => true, 'message' => 'Email de verificación enviado'];
	}
}
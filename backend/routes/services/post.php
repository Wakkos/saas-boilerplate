<?php
require_once "models/connection.php";
require_once "controllers/post.controller.php";
require_once "controllers/subscription.controller.php";
require_once "functions/token-validation.php";

// Procesar datos de la request
$data = json_decode(file_get_contents('php://input'), true);

// Si no hay datos JSON, usar $_POST
if (empty($data)) {
    $data = $_POST;
}

$response = new PostController();

// Register User - No requiere autenticación
if (isset($_GET["register"]) && $_GET["register"] == true) {
    $response->registerNewUser($table, $data);
    exit;
}

// Login User - No requiere autenticación
if (isset($_GET["login"]) && $_GET["login"] == true) {
    $response->loginUser($table, $data);
    exit;
}

// Email verification - No requiere autenticación
if (isset($_GET["verify"]) && $_GET["verify"] === "true" && $table === "users") {
    $response->verifyEmail($data);
    exit;
}

// =================================
// PUNTO DE VALIDACIÓN DE TOKEN
// =================================
// Todos los endpoints después de este punto requieren token JWT válido

// Obtener headers y convertir a lowercase
$headers = array_change_key_case(getallheaders(), CASE_LOWER);

if (isset($headers["token"])) {
    validateToken($headers["token"]);
} else {
    $json = array(
        'status' => 401,
        'results' => "Error: No token provided."
    );
    echo json_encode($json, http_response_code($json["status"]));
    exit;
}

// =================================
// ENDPOINTS AUTENTICADOS
// =================================
// Si llegamos aquí, el token es válido y el usuario está autenticado

// Logout - Revoke current token
if (isset($_GET["logout"]) && $_GET["logout"] === "true" && $table === "users") {
    $result = revokeToken();
    if ($result['success']) {
        $response::fncResponse(['message' => 'Logged out successfully'], "logout", 200);
    } else {
        $response::fncResponse(['message' => $result['message']], "logout", 400);
    }
    exit;
}

// Update user profile
if (isset($_GET["update_profile"]) && $_GET["update_profile"] === "true" && $table === "users") {
    $response->updateUserProfile($table, $data);
    exit;
}

// Change password
if (isset($_GET["change_password"]) && $_GET["change_password"] === "true" && $table === "users") {
    $response->changeUserPassword($table, $data);
    exit;
}

// =================================
// SUBSCRIPTION ENDPOINTS
// =================================

// Create subscription checkout session
if (isset($_GET["create_checkout"]) && $_GET["create_checkout"] === "true" && $table === "subscriptions") {
    // Add user_id from token to data
    $tokenData = getTokenData($headers["token"]);
    $data['user_id'] = $tokenData['user_id'];
    
    $result = SubscriptionController::createCheckoutSession($data);
    echo json_encode($result);
    http_response_code($result['status']);
    exit;
}

// Cancel subscription
if (isset($_GET["cancel"]) && $_GET["cancel"] === "true" && $table === "subscriptions") {
    $tokenData = getTokenData($headers["token"]);
    $result = SubscriptionController::cancelSubscription($tokenData['user_id']);
    echo json_encode($result);
    http_response_code($result['status']);
    exit;
}

// Update subscription (upgrade/downgrade)
if (isset($_GET["update"]) && $_GET["update"] === "true" && $table === "subscriptions") {
    $tokenData = getTokenData($headers["token"]);
    $data['user_id'] = $tokenData['user_id'];
    
    $result = SubscriptionController::updateSubscription($data);
    echo json_encode($result);
    http_response_code($result['status']);
    exit;
}

// Para otros endpoints POST autenticados, agregar aquí...

// Default: Insert any POST data to table
if (!empty($data)) {
    $columns = array();
    foreach (array_keys($data) as $key => $value) {
        array_push($columns, $value);
    }

    //-----> Validate table and columns exist on DB
    if (empty(Connection::getColumnsData($table, $columns))) {
        $json = array(
            'status' => 400,
            'results' => "Error: Fields sent doesn't match Database fields"
        );
        echo json_encode($json, http_response_code($json["status"]));
        return;
    }

    //-----> Ask a response from controller to insert data on any table
    $response = new PostController();
    $response->postData($table, $data);
}
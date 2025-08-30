<?php
require_once "models/connection.php";
require_once "models/get.model.php";
require_once "controllers/get.controller.php";
require_once "controllers/subscription.controller.php";
require_once "functions/token-validation.php";

$response = new GetController();

// Health check endpoint
if ($table == "health") {
    $json = array(
        'status' => 200,
        'message' => 'SaaS Boilerplate API is running',
        'timestamp' => date('c'),
        'version' => '1.0.0'
    );
    echo json_encode($json, http_response_code($json["status"]));
    return;
}

// =================================
// SUBSCRIPTION ENDPOINTS (Authenticated)
// =================================
if ($table == "subscriptions") {
    // Validate token for subscription endpoints
    $headers = array_change_key_case(getallheaders(), CASE_LOWER);
    
    if (!isset($headers["token"])) {
        $json = array(
            'status' => 401,
            'results' => "Error: No token provided."
        );
        echo json_encode($json);
        http_response_code($json["status"]);
        exit;
    }
    
    validateToken($headers["token"]);
    $tokenData = getTokenData($headers["token"]);
    
    // Get user's current subscription
    if (isset($_GET["current"]) && $_GET["current"] === "true") {
        $result = SubscriptionController::getUserSubscription($tokenData['user_id']);
        echo json_encode($result);
        http_response_code($result['status']);
        exit;
    }
    
    // Get available plans
    if (isset($_GET["plans"]) && $_GET["plans"] === "true") {
        $result = SubscriptionController::getPlans();
        echo json_encode($result);
        http_response_code($result['status']);
        exit;
    }
    
    // Get user's invoices
    if (isset($_GET["invoices"]) && $_GET["invoices"] === "true") {
        $result = SubscriptionController::getInvoices($tokenData['user_id']);
        echo json_encode($result);
        http_response_code($result['status']);
        exit;
    }
}

// Default: Get data from any table
$select = $_GET["select"] ?? "*";
$orderBy = $_GET["orderBy"] ?? null;
$orderMode = $_GET["orderMode"] ?? null;
$startAt = $_GET["startAt"] ?? null;
$endAt = $_GET["endAt"] ?? null;

// Filters
$linkTo = $_GET["linkTo"] ?? null;
$equalTo = $_GET["equalTo"] ?? null;

if ($linkTo != null && $equalTo != null) {
    $response->getDataFilter($table, $select, $linkTo, $equalTo, $orderBy, $orderMode, $startAt, $endAt);
} else {
    $response->getData($table, $select, $orderBy, $orderMode, $startAt, $endAt);
}
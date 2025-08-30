<?php
/**
 * Stripe Webhook Endpoint
 * 
 * This file handles incoming webhooks from Stripe
 * Path: /stripe/webhook
 */

require_once __DIR__ . "/../../controllers/subscription.controller.php";
require_once __DIR__ . "/../../vendor/autoload.php";

// Get raw payload for signature verification
$payload = @file_get_contents('php://input');
$sigHeader = $_SERVER['HTTP_STRIPE_SIGNATURE'] ?? '';

// Log webhook receipt (for debugging)
error_log("Stripe webhook received: " . substr($payload, 0, 200));

try {
    $response = SubscriptionController::handleWebhook($payload, $sigHeader);
    
    http_response_code($response['status']);
    echo json_encode($response);
    
} catch (Exception $e) {
    error_log("Webhook error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Internal server error']);
}

exit;
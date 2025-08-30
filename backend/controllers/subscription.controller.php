<?php
require_once "models/subscription.model.php";
require_once "services/Logger.php";

class SubscriptionController
{
    /**
     * Create checkout session for subscription
     */
    public static function createCheckoutSession($data)
    {
        try {
            Logger::info("Creating subscription checkout session", $data);
            
            // Validate required fields
            if (!isset($data['user_id']) || !isset($data['price_id'])) {
                throw new Exception('Missing required fields: user_id or price_id');
            }

            // Get success and cancel URLs from environment or use defaults
            $baseUrl = $_ENV['APP_URL'] ?? 'http://localhost:3000';
            $successUrl = $data['success_url'] ?? $baseUrl . '/dashboard?subscription=success';
            $cancelUrl = $data['cancel_url'] ?? $baseUrl . '/subscribe?canceled=true';

            $result = SubscriptionModel::createCheckoutSession(
                $data['user_id'],
                $data['price_id'],
                $successUrl,
                $cancelUrl
            );

            if ($result['success']) {
                Logger::info("Checkout session created successfully", [
                    'session_id' => $result['session_id'],
                    'user_id' => $data['user_id']
                ]);
                
                return [
                    'status' => 200,
                    'results' => [
                        'url' => $result['checkout_url'],
                        'session_id' => $result['session_id']
                    ]
                ];
            } else {
                throw new Exception($result['error']);
            }

        } catch (Exception $e) {
            Logger::error("Error creating checkout session", [
                'error' => $e->getMessage(),
                'data' => $data
            ]);
            
            return [
                'status' => 500,
                'results' => [
                    'error' => true,
                    'message' => $e->getMessage()
                ]
            ];
        }
    }

    /**
     * Handle Stripe webhook
     */
    public static function handleWebhook($payload, $sigHeader)
    {
        try {
            // Verify webhook signature
            $endpointSecret = $_ENV['STRIPE_WEBHOOK_SECRET'];
            
            if (!$endpointSecret) {
                throw new Exception('Webhook secret not configured');
            }

            \Stripe\Stripe::setApiKey($_ENV['STRIPE_SECRET_KEY']);
            
            try {
                $event = \Stripe\Webhook::constructEvent(
                    $payload,
                    $sigHeader,
                    $endpointSecret
                );
            } catch(\Stripe\Exception\SignatureVerificationException $e) {
                Logger::error("Webhook signature verification failed", [
                    'error' => $e->getMessage()
                ]);
                return ['status' => 400, 'error' => 'Invalid signature'];
            }

            Logger::info("Processing webhook event", [
                'type' => $event->type,
                'id' => $event->id
            ]);

            // Process the webhook
            $result = SubscriptionModel::handleSubscriptionWebhook($event);

            if ($result['success']) {
                Logger::info("Webhook processed successfully", [
                    'event_id' => $event->id
                ]);
                return ['status' => 200, 'message' => 'Webhook processed'];
            } else {
                throw new Exception($result['error']);
            }

        } catch (Exception $e) {
            Logger::error("Webhook processing failed", [
                'error' => $e->getMessage()
            ]);
            
            return [
                'status' => 500,
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Get user subscription details
     */
    public static function getUserSubscription($userId)
    {
        try {
            $subscription = SubscriptionModel::getUserSubscription($userId);
            
            return [
                'status' => 200,
                'results' => $subscription ?: ['status' => 'free']
            ];
            
        } catch (Exception $e) {
            Logger::error("Error getting user subscription", [
                'error' => $e->getMessage(),
                'user_id' => $userId
            ]);
            
            return [
                'status' => 500,
                'results' => ['error' => $e->getMessage()]
            ];
        }
    }

    /**
     * Cancel subscription
     */
    public static function cancelSubscription($userId)
    {
        try {
            Logger::info("Canceling subscription for user", ['user_id' => $userId]);
            
            $result = SubscriptionModel::cancelSubscription($userId);
            
            if ($result['success']) {
                Logger::info("Subscription canceled successfully", [
                    'user_id' => $userId,
                    'cancel_at' => $result['cancel_at']
                ]);
                
                return [
                    'status' => 200,
                    'results' => $result
                ];
            } else {
                throw new Exception($result['error']);
            }
            
        } catch (Exception $e) {
            Logger::error("Error canceling subscription", [
                'error' => $e->getMessage(),
                'user_id' => $userId
            ]);
            
            return [
                'status' => 500,
                'results' => ['error' => $e->getMessage()]
            ];
        }
    }

    /**
     * Get available plans
     */
    public static function getPlans()
    {
        try {
            $plans = SubscriptionModel::getAvailablePlans();
            
            return [
                'status' => 200,
                'results' => $plans
            ];
            
        } catch (Exception $e) {
            Logger::error("Error getting plans", ['error' => $e->getMessage()]);
            
            return [
                'status' => 500,
                'results' => ['error' => $e->getMessage()]
            ];
        }
    }

    /**
     * Update subscription (upgrade/downgrade)
     */
    public static function updateSubscription($data)
    {
        try {
            if (!isset($data['user_id']) || !isset($data['new_price_id'])) {
                throw new Exception('Missing required fields');
            }

            // TODO: Implement subscription update logic
            // This would involve creating a Stripe subscription update
            
            return [
                'status' => 200,
                'results' => ['message' => 'Subscription update not yet implemented']
            ];
            
        } catch (Exception $e) {
            Logger::error("Error updating subscription", [
                'error' => $e->getMessage(),
                'data' => $data
            ]);
            
            return [
                'status' => 500,
                'results' => ['error' => $e->getMessage()]
            ];
        }
    }

    /**
     * Get subscription invoices
     */
    public static function getInvoices($userId)
    {
        try {
            // TODO: Implement invoice retrieval
            return [
                'status' => 200,
                'results' => []
            ];
            
        } catch (Exception $e) {
            Logger::error("Error getting invoices", [
                'error' => $e->getMessage(),
                'user_id' => $userId
            ]);
            
            return [
                'status' => 500,
                'results' => ['error' => $e->getMessage()]
            ];
        }
    }

    /**
     * Response helper
     */
    private static function fncResponse($response, $method = "")
    {
        if (!empty($response)) {
            $json = [
                'status' => $response['status'] ?? 200,
                'results' => $response['results'] ?? $response,
                'method' => $method
            ];
        } else {
            $json = [
                'status' => 404,
                'results' => 'Not Found',
                'method' => $method
            ];
        }
        
        echo json_encode($json);
        http_response_code($json['status']);
    }
}
?>
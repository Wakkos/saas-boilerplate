<?php
require_once "connection.php";
require_once __DIR__ . "/../vendor/autoload.php";

class SubscriptionModel
{
    /**
     * Initialize Stripe with API key
     */
    private static function initStripe()
    {
        \Stripe\Stripe::setApiKey($_ENV['STRIPE_SECRET_KEY']);
    }

    /**
     * Create a Stripe checkout session for subscription
     */
    public static function createCheckoutSession($userId, $priceId, $successUrl, $cancelUrl)
    {
        self::initStripe();
        
        try {
            $db = Connection::connect();
            
            // Get user details
            $stmt = $db->prepare("SELECT * FROM users WHERE id_user = ?");
            $stmt->execute([$userId]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$user) {
                throw new Exception("User not found");
            }

            // Create or retrieve Stripe customer
            $stripeCustomerId = $user['stripe_customer_id'];
            
            if (!$stripeCustomerId) {
                $customer = \Stripe\Customer::create([
                    'email' => $user['email_user'],
                    'name' => $user['name_user'],
                    'metadata' => [
                        'user_id' => $userId
                    ]
                ]);
                
                $stripeCustomerId = $customer->id;
                
                // Update user with Stripe customer ID
                $updateStmt = $db->prepare("UPDATE users SET stripe_customer_id = ? WHERE id_user = ?");
                $updateStmt->execute([$stripeCustomerId, $userId]);
            }

            // Create checkout session
            $session = \Stripe\Checkout\Session::create([
                'customer' => $stripeCustomerId,
                'payment_method_types' => ['card'],
                'line_items' => [[
                    'price' => $priceId,
                    'quantity' => 1,
                ]],
                'mode' => 'subscription',
                'success_url' => $successUrl . '?session_id={CHECKOUT_SESSION_ID}',
                'cancel_url' => $cancelUrl,
                'metadata' => [
                    'user_id' => $userId
                ],
                'subscription_data' => [
                    'trial_period_days' => $_ENV['STRIPE_TRIAL_DAYS'] ?? 14,
                    'metadata' => [
                        'user_id' => $userId
                    ]
                ],
                'allow_promotion_codes' => true
            ]);

            return [
                'success' => true,
                'checkout_url' => $session->url,
                'session_id' => $session->id
            ];

        } catch (\Stripe\Exception\ApiErrorException $e) {
            error_log("Stripe API error: " . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        } catch (Exception $e) {
            error_log("Error creating checkout session: " . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Handle subscription webhook events
     */
    public static function handleSubscriptionWebhook($event)
    {
        try {
            $db = Connection::connect();
            $db->beginTransaction();

            // Log webhook event
            $stmt = $db->prepare("
                INSERT INTO stripe_webhooks (stripe_event_id, event_type, object_id, payload)
                VALUES (?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE processed = TRUE
            ");
            
            $objectId = $event->data->object->id ?? null;
            $stmt->execute([
                $event->id,
                $event->type,
                $objectId,
                json_encode($event->data->object)
            ]);

            // Handle different event types
            switch ($event->type) {
                case 'checkout.session.completed':
                    self::handleCheckoutCompleted($event->data->object);
                    break;
                    
                case 'customer.subscription.created':
                case 'customer.subscription.updated':
                    self::handleSubscriptionUpdate($event->data->object);
                    break;
                    
                case 'customer.subscription.deleted':
                    self::handleSubscriptionCanceled($event->data->object);
                    break;
                    
                case 'invoice.paid':
                    self::handleInvoicePaid($event->data->object);
                    break;
                    
                case 'invoice.payment_failed':
                    self::handlePaymentFailed($event->data->object);
                    break;
            }

            // Mark webhook as processed
            $updateStmt = $db->prepare("
                UPDATE stripe_webhooks 
                SET processed = TRUE 
                WHERE stripe_event_id = ?
            ");
            $updateStmt->execute([$event->id]);

            $db->commit();
            return ['success' => true];

        } catch (Exception $e) {
            if (isset($db)) {
                $db->rollBack();
            }
            error_log("Webhook processing error: " . $e->getMessage());
            
            // Log error in webhook table
            if (isset($event->id)) {
                $errorStmt = $db->prepare("
                    UPDATE stripe_webhooks 
                    SET error_message = ? 
                    WHERE stripe_event_id = ?
                ");
                $errorStmt->execute([$e->getMessage(), $event->id]);
            }
            
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Handle successful checkout completion
     */
    private static function handleCheckoutCompleted($session)
    {
        $db = Connection::connect();
        
        // Get user ID from metadata
        $userId = $session->metadata->user_id ?? null;
        if (!$userId) {
            throw new Exception("No user ID in session metadata");
        }

        // Get subscription details from Stripe
        self::initStripe();
        $subscription = \Stripe\Subscription::retrieve($session->subscription);
        
        // Get plan details
        $planStmt = $db->prepare("
            SELECT id FROM subscription_plans 
            WHERE stripe_price_id = ?
        ");
        $planStmt->execute([$subscription->items->data[0]->price->id]);
        $plan = $planStmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$plan) {
            throw new Exception("Plan not found");
        }

        // Create or update subscription record
        $stmt = $db->prepare("
            INSERT INTO user_subscriptions (
                user_id, stripe_customer_id, stripe_subscription_id, 
                plan_id, status, current_period_start, current_period_end,
                trial_start, trial_end
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                plan_id = VALUES(plan_id),
                status = VALUES(status),
                current_period_start = VALUES(current_period_start),
                current_period_end = VALUES(current_period_end)
        ");
        
        $stmt->execute([
            $userId,
            $session->customer,
            $session->subscription,
            $plan['id'],
            $subscription->status,
            date('Y-m-d H:i:s', $subscription->current_period_start),
            date('Y-m-d H:i:s', $subscription->current_period_end),
            $subscription->trial_start ? date('Y-m-d H:i:s', $subscription->trial_start) : null,
            $subscription->trial_end ? date('Y-m-d H:i:s', $subscription->trial_end) : null
        ]);

        // Update user subscription status
        $updateUserStmt = $db->prepare("
            UPDATE users 
            SET subscription_status = ?, subscription_plan = ?
            WHERE id_user = ?
        ");
        $updateUserStmt->execute([
            $subscription->status,
            $subscription->items->data[0]->price->nickname ?? 'Premium',
            $userId
        ]);
    }

    /**
     * Handle subscription updates
     */
    private static function handleSubscriptionUpdate($subscription)
    {
        $db = Connection::connect();
        
        // Get plan details
        $planStmt = $db->prepare("
            SELECT id, name FROM subscription_plans 
            WHERE stripe_price_id = ?
        ");
        $planStmt->execute([$subscription->items->data[0]->price->id]);
        $plan = $planStmt->fetch(PDO::FETCH_ASSOC);

        // Update subscription record
        $stmt = $db->prepare("
            UPDATE user_subscriptions 
            SET 
                plan_id = ?,
                status = ?,
                current_period_start = ?,
                current_period_end = ?,
                cancel_at_period_end = ?
            WHERE stripe_subscription_id = ?
        ");
        
        $stmt->execute([
            $plan ? $plan['id'] : null,
            $subscription->status,
            date('Y-m-d H:i:s', $subscription->current_period_start),
            date('Y-m-d H:i:s', $subscription->current_period_end),
            $subscription->cancel_at_period_end ? 1 : 0,
            $subscription->id
        ]);

        // Update user status
        $userStmt = $db->prepare("
            UPDATE users u
            JOIN user_subscriptions us ON u.id_user = us.user_id
            SET 
                u.subscription_status = ?,
                u.subscription_plan = ?
            WHERE us.stripe_subscription_id = ?
        ");
        
        $userStmt->execute([
            $subscription->status,
            $plan ? $plan['name'] : null,
            $subscription->id
        ]);
    }

    /**
     * Handle subscription cancellation
     */
    private static function handleSubscriptionCanceled($subscription)
    {
        $db = Connection::connect();
        
        // Update subscription status
        $stmt = $db->prepare("
            UPDATE user_subscriptions 
            SET 
                status = 'canceled',
                canceled_at = NOW()
            WHERE stripe_subscription_id = ?
        ");
        $stmt->execute([$subscription->id]);

        // Update user to free plan
        $userStmt = $db->prepare("
            UPDATE users u
            JOIN user_subscriptions us ON u.id_user = us.user_id
            SET 
                u.subscription_status = 'free',
                u.subscription_plan = NULL
            WHERE us.stripe_subscription_id = ?
        ");
        $userStmt->execute([$subscription->id]);
    }

    /**
     * Handle successful invoice payment
     */
    private static function handleInvoicePaid($invoice)
    {
        $db = Connection::connect();
        
        // Get subscription ID
        $subscriptionStmt = $db->prepare("
            SELECT id FROM user_subscriptions 
            WHERE stripe_subscription_id = ?
        ");
        $subscriptionStmt->execute([$invoice->subscription]);
        $subscription = $subscriptionStmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$subscription) {
            return; // Subscription not found, skip
        }

        // Record invoice
        $stmt = $db->prepare("
            INSERT INTO subscription_invoices (
                subscription_id, stripe_invoice_id, stripe_payment_intent_id,
                amount_paid, amount_due, currency, status, 
                invoice_pdf, hosted_invoice_url, billing_reason, paid_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                status = VALUES(status),
                paid_at = VALUES(paid_at)
        ");
        
        $stmt->execute([
            $subscription['id'],
            $invoice->id,
            $invoice->payment_intent,
            $invoice->amount_paid / 100, // Convert from cents
            $invoice->amount_due / 100,
            strtoupper($invoice->currency),
            'paid',
            $invoice->invoice_pdf,
            $invoice->hosted_invoice_url,
            $invoice->billing_reason,
            date('Y-m-d H:i:s', $invoice->status_transitions->paid_at)
        ]);
    }

    /**
     * Handle failed payment
     */
    private static function handlePaymentFailed($invoice)
    {
        $db = Connection::connect();
        
        // Update user subscription status to past_due
        $stmt = $db->prepare("
            UPDATE user_subscriptions us
            JOIN users u ON us.user_id = u.id_user
            SET 
                us.status = 'past_due',
                u.subscription_status = 'past_due'
            WHERE us.stripe_subscription_id = ?
        ");
        $stmt->execute([$invoice->subscription]);
        
        // TODO: Send email notification to user about failed payment
    }

    /**
     * Get user's subscription details
     */
    public static function getUserSubscription($userId)
    {
        try {
            $db = Connection::connect();
            
            $stmt = $db->prepare("
                SELECT 
                    us.*,
                    sp.name as plan_name,
                    sp.price as plan_price,
                    sp.features as plan_features,
                    sp.interval as billing_interval
                FROM user_subscriptions us
                LEFT JOIN subscription_plans sp ON us.plan_id = sp.id
                WHERE us.user_id = ? 
                AND us.status IN ('active', 'trialing', 'past_due')
                ORDER BY us.created_at DESC
                LIMIT 1
            ");
            
            $stmt->execute([$userId]);
            $subscription = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($subscription && $subscription['plan_features']) {
                $subscription['plan_features'] = json_decode($subscription['plan_features'], true);
            }
            
            return $subscription;
            
        } catch (Exception $e) {
            error_log("Error getting user subscription: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Cancel user subscription
     */
    public static function cancelSubscription($userId)
    {
        try {
            self::initStripe();
            $db = Connection::connect();
            
            // Get user's active subscription
            $stmt = $db->prepare("
                SELECT stripe_subscription_id 
                FROM user_subscriptions 
                WHERE user_id = ? AND status IN ('active', 'trialing')
            ");
            $stmt->execute([$userId]);
            $sub = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$sub || !$sub['stripe_subscription_id']) {
                return ['success' => false, 'error' => 'No active subscription found'];
            }

            // Cancel at period end (don't immediately terminate)
            $subscription = \Stripe\Subscription::update(
                $sub['stripe_subscription_id'],
                ['cancel_at_period_end' => true]
            );

            // Update local database
            $updateStmt = $db->prepare("
                UPDATE user_subscriptions 
                SET cancel_at_period_end = TRUE 
                WHERE stripe_subscription_id = ?
            ");
            $updateStmt->execute([$sub['stripe_subscription_id']]);

            return [
                'success' => true,
                'message' => 'Subscription will be canceled at period end',
                'cancel_at' => date('Y-m-d', $subscription->current_period_end)
            ];

        } catch (Exception $e) {
            error_log("Error canceling subscription: " . $e->getMessage());
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Get available subscription plans
     */
    public static function getAvailablePlans()
    {
        try {
            $db = Connection::connect();
            
            $stmt = $db->prepare("
                SELECT * FROM subscription_plans 
                WHERE is_active = TRUE 
                ORDER BY price ASC
            ");
            $stmt->execute();
            $plans = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Parse features JSON
            foreach ($plans as &$plan) {
                if ($plan['features']) {
                    $plan['features'] = json_decode($plan['features'], true);
                }
            }
            
            return $plans;
            
        } catch (Exception $e) {
            error_log("Error getting plans: " . $e->getMessage());
            return [];
        }
    }
}
?>
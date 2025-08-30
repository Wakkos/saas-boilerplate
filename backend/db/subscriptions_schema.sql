-- =====================================================
-- STRIPE SUBSCRIPTIONS SCHEMA FOR SAAS BOILERPLATE
-- =====================================================

-- Table: subscription_plans
-- Stores the available subscription plans (synced with Stripe products)
CREATE TABLE IF NOT EXISTS `subscription_plans` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `stripe_product_id` VARCHAR(255) UNIQUE NOT NULL,
  `stripe_price_id` VARCHAR(255) UNIQUE NOT NULL,
  `name` VARCHAR(100) NOT NULL,
  `description` TEXT,
  `price` DECIMAL(10,2) NOT NULL,
  `currency` VARCHAR(3) DEFAULT 'USD',
  `interval` ENUM('month', 'year') DEFAULT 'month',
  `features` JSON, -- Store plan features as JSON array
  `is_active` BOOLEAN DEFAULT TRUE,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table: user_subscriptions
-- Tracks user subscription status and history
CREATE TABLE IF NOT EXISTS `user_subscriptions` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `stripe_customer_id` VARCHAR(255),
  `stripe_subscription_id` VARCHAR(255) UNIQUE,
  `plan_id` INT,
  `status` ENUM('trialing', 'active', 'canceled', 'incomplete', 'incomplete_expired', 'past_due', 'unpaid', 'paused') DEFAULT 'incomplete',
  `current_period_start` DATETIME,
  `current_period_end` DATETIME,
  `cancel_at_period_end` BOOLEAN DEFAULT FALSE,
  `canceled_at` DATETIME NULL,
  `trial_start` DATETIME NULL,
  `trial_end` DATETIME NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id_user`) ON DELETE CASCADE,
  FOREIGN KEY (`plan_id`) REFERENCES `subscription_plans`(`id`) ON DELETE SET NULL,
  INDEX idx_user_id (`user_id`),
  INDEX idx_stripe_customer (`stripe_customer_id`),
  INDEX idx_stripe_subscription (`stripe_subscription_id`),
  INDEX idx_status (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table: subscription_invoices
-- Store invoice history from Stripe
CREATE TABLE IF NOT EXISTS `subscription_invoices` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `subscription_id` INT,
  `stripe_invoice_id` VARCHAR(255) UNIQUE,
  `stripe_payment_intent_id` VARCHAR(255),
  `amount_paid` DECIMAL(10,2),
  `amount_due` DECIMAL(10,2),
  `currency` VARCHAR(3),
  `status` ENUM('draft', 'open', 'paid', 'void', 'uncollectible') DEFAULT 'draft',
  `invoice_pdf` VARCHAR(500), -- URL to Stripe hosted invoice
  `hosted_invoice_url` VARCHAR(500),
  `billing_reason` VARCHAR(50), -- subscription_create, subscription_cycle, etc
  `paid_at` DATETIME NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table: stripe_webhooks
-- Log all webhook events for debugging and audit
CREATE TABLE IF NOT EXISTS `stripe_webhooks` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `stripe_event_id` VARCHAR(255) UNIQUE,
  `event_type` VARCHAR(100),
  `object_id` VARCHAR(255), -- ID of the Stripe object (subscription, invoice, etc)
  `payload` JSON,
  `processed` BOOLEAN DEFAULT FALSE,
  `error_message` TEXT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_event_type (`event_type`),
  INDEX idx_processed (`processed`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table: subscription_usage (optional - for metered billing)
CREATE TABLE IF NOT EXISTS `subscription_usage` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `subscription_id` INT NOT NULL,
  `metric_name` VARCHAR(50), -- 'api_calls', 'storage_gb', etc
  `quantity` INT DEFAULT 0,
  `period_start` DATE,
  `period_end` DATE,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`subscription_id`) REFERENCES `user_subscriptions`(`id`) ON DELETE CASCADE,
  INDEX idx_subscription_period (`subscription_id`, `period_start`, `period_end`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Add subscription fields to users table if not exists
ALTER TABLE `users` 
ADD COLUMN IF NOT EXISTS `stripe_customer_id` VARCHAR(255) NULL AFTER `verified_user`,
ADD COLUMN IF NOT EXISTS `subscription_status` VARCHAR(50) DEFAULT 'free' AFTER `stripe_customer_id`,
ADD COLUMN IF NOT EXISTS `subscription_plan` VARCHAR(100) NULL AFTER `subscription_status`,
ADD INDEX IF NOT EXISTS idx_stripe_customer (`stripe_customer_id`);

-- Insert default subscription plans
INSERT INTO `subscription_plans` (`stripe_product_id`, `stripe_price_id`, `name`, `description`, `price`, `currency`, `interval`, `features`) 
VALUES 
  ('prod_free', 'price_free', 'Free', 'Basic features for individuals', 0.00, 'USD', 'month', 
   '["5 projects", "Basic support", "1 user"]'),
  
  ('prod_starter', 'price_starter_monthly', 'Starter', 'Perfect for small teams', 29.00, 'USD', 'month',
   '["Unlimited projects", "Priority support", "5 users", "API access", "Custom integrations"]'),
  
  ('prod_professional', 'price_professional_monthly', 'Professional', 'For growing businesses', 99.00, 'USD', 'month',
   '["Everything in Starter", "Unlimited users", "Advanced analytics", "White-label options", "24/7 phone support"]'),
  
  ('prod_enterprise', 'price_enterprise_monthly', 'Enterprise', 'Custom solutions for large organizations', 299.00, 'USD', 'month',
   '["Everything in Professional", "Dedicated account manager", "Custom contracts", "SLA guarantee", "On-premise deployment"]')
ON DUPLICATE KEY UPDATE 
  name = VALUES(name),
  description = VALUES(description),
  price = VALUES(price),
  features = VALUES(features);

-- Create view for active subscriptions with plan details
CREATE OR REPLACE VIEW `active_subscriptions_view` AS
SELECT 
  us.*,
  sp.name as plan_name,
  sp.price as plan_price,
  sp.currency as plan_currency,
  sp.features as plan_features,
  u.email_user,
  u.name_user
FROM user_subscriptions us
JOIN subscription_plans sp ON us.plan_id = sp.id
JOIN users u ON us.user_id = u.id_user
WHERE us.status IN ('active', 'trialing');
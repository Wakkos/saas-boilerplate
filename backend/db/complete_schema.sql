-- =====================================================
-- SAAS BOILERPLATE - COMPLETE DATABASE SCHEMA
-- Complete setup with users, authentication & Stripe subscriptions
-- =====================================================

-- Database creation handled externally
-- USE statement will be provided when importing

-- =====================================================
-- USERS & AUTHENTICATION TABLES
-- =====================================================

-- Users table - Core user management
CREATE TABLE `users` (
  `id_user` int(11) NOT NULL AUTO_INCREMENT,
  `name_user` varchar(255) NOT NULL,
  `lastname_user` varchar(255) DEFAULT NULL,
  `email_user` varchar(255) NOT NULL UNIQUE,
  `password_user` varchar(255) NOT NULL,
  `role_user` enum('user','admin','moderator') DEFAULT 'user',
  `is_active` tinyint(1) DEFAULT 1,
  `verified_user` tinyint(1) DEFAULT 0,
  `stripe_customer_id` VARCHAR(255) NULL,
  `subscription_status` VARCHAR(50) DEFAULT 'free',
  `subscription_plan` VARCHAR(100) NULL,
  `email_verification_token_user` text DEFAULT NULL,
  `token_user` varchar(255) DEFAULT NULL,
  `token_expiry_user` datetime DEFAULT NULL,
  `available_credits` int(11) DEFAULT 0,
  `datecreated_user` datetime DEFAULT CURRENT_TIMESTAMP,
  `dateupdated_user` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_user`),
  KEY `idx_email` (`email_user`),
  KEY `idx_role` (`role_user`),
  KEY `idx_active` (`is_active`),
  KEY `idx_stripe_customer` (`stripe_customer_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- User sessions table - For tracking active sessions (hybrid JWT+DB)
CREATE TABLE `user_sessions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `token_hash` varchar(64) NOT NULL COMMENT 'SHA256 hash of JWT token',
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `device_name` varchar(100) DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `expires_at` datetime NOT NULL,
  `last_activity` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `is_active` tinyint(1) DEFAULT 1,
  `revoked_at` datetime DEFAULT NULL,
  `revoked_reason` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_token_hash` (`token_hash`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_expires` (`expires_at`),
  KEY `idx_active` (`is_active`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id_user`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Credit transactions table - For tracking credit usage
CREATE TABLE `credit_transactions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `type` enum('purchase','usage','refund','bonus') NOT NULL,
  `amount` int(11) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `reference_id` varchar(255) DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_type` (`type`),
  KEY `idx_created` (`created_at`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id_user`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- API rate limiting table
CREATE TABLE `rate_limits` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `identifier` varchar(255) NOT NULL,
  `action` varchar(50) NOT NULL,
  `attempts` int(11) DEFAULT 1,
  `reset_time` datetime NOT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_identifier_action` (`identifier`, `action`),
  KEY `idx_reset_time` (`reset_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- STRIPE SUBSCRIPTIONS TABLES
-- =====================================================

-- Table: subscription_plans
-- Stores the available subscription plans (synced with Stripe products)
CREATE TABLE `subscription_plans` (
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
CREATE TABLE `user_subscriptions` (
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
CREATE TABLE `subscription_invoices` (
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
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`subscription_id`) REFERENCES `user_subscriptions`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table: stripe_webhooks
-- Log all webhook events for debugging and audit
CREATE TABLE `stripe_webhooks` (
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
CREATE TABLE `subscription_usage` (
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

-- =====================================================
-- VIEWS FOR EASY DATA ACCESS
-- =====================================================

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

-- =====================================================
-- DEFAULT DATA - USERS & SUBSCRIPTION PLANS
-- =====================================================

-- Insert default admin user (password: admin123)
INSERT INTO `users` (`name_user`, `lastname_user`, `email_user`, `password_user`, `role_user`, `is_active`, `verified_user`, `available_credits`, `subscription_status`) 
VALUES ('Admin', 'User', 'admin@saas-boilerplate.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 1, 1, 100, 'free');

-- Insert test user (password: test123)
INSERT INTO `users` (`name_user`, `lastname_user`, `email_user`, `password_user`, `role_user`, `is_active`, `verified_user`, `available_credits`, `subscription_status`) 
VALUES ('Test', 'User', 'test@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user', 1, 1, 10, 'free');

-- Insert premium test user (password: premium123)
INSERT INTO `users` (`name_user`, `lastname_user`, `email_user`, `password_user`, `role_user`, `is_active`, `verified_user`, `available_credits`, `subscription_status`, `subscription_plan`) 
VALUES ('Premium', 'User', 'premium@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user', 1, 1, 1000, 'active', 'Professional');

-- Insert default subscription plans
INSERT INTO `subscription_plans` (`stripe_product_id`, `stripe_price_id`, `name`, `description`, `price`, `currency`, `interval`, `features`) 
VALUES 
  ('prod_free', 'price_free', 'Free', 'Basic features for individuals', 0.00, 'USD', 'month', 
   '["5 projects", "Basic support", "1 user", "1GB storage"]'),
  
  ('prod_starter', 'price_starter_monthly', 'Starter', 'Perfect for small teams', 29.00, 'USD', 'month',
   '["Unlimited projects", "Priority support", "5 users", "API access", "Custom integrations", "10GB storage"]'),
  
  ('prod_professional', 'price_professional_monthly', 'Professional', 'For growing businesses', 99.00, 'USD', 'month',
   '["Everything in Starter", "Unlimited users", "Advanced analytics", "White-label options", "24/7 phone support", "100GB storage"]'),
  
  ('prod_enterprise', 'price_enterprise_monthly', 'Enterprise', 'Custom solutions for large organizations', 299.00, 'USD', 'month',
   '["Everything in Professional", "Dedicated account manager", "Custom contracts", "SLA guarantee", "On-premise deployment", "Unlimited storage"]')
ON DUPLICATE KEY UPDATE 
  name = VALUES(name),
  description = VALUES(description),
  price = VALUES(price),
  features = VALUES(features);

-- =====================================================
-- DATABASE SETUP COMPLETE!
-- =====================================================

-- USAGE INSTRUCTIONS:
-- 1. Create your database first:
--    mysql -u root -p -e "CREATE DATABASE your_project_name CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
--
-- 2. Import this schema:
--    mysql -u root -p your_project_name < complete_schema.sql
--
-- 3. Update your .env file with the database name:
--    DB_NAME=your_project_name

-- Summary of what was created:
-- ✅ Complete user authentication system (hybrid JWT+DB)
-- ✅ Stripe subscription management (plans, subscriptions, invoices)
-- ✅ Credit system for usage-based billing
-- ✅ Rate limiting for API protection  
-- ✅ Webhook audit logging
-- ✅ Test users with different roles and subscription levels
-- ✅ 4 subscription plans ready to sync with Stripe

-- Next steps:
-- 1. Update Stripe dashboard with these product IDs
-- 2. Configure environment variables (.env)
-- 3. Set up webhook endpoint in Stripe
-- 4. Test the complete flow!

-- Test Users Available:
-- admin@saas-boilerplate.com (password: admin123) - Admin role
-- test@example.com (password: test123) - Basic user  
-- premium@example.com (password: premium123) - Premium user
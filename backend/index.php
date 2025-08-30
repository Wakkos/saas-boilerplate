<?php
// Secure CORS configuration
function setSecureCORS() {
    // Define allowed origins based on environment
    $allowedOrigins = [];
    
    // Always allow local development
    $allowedOrigins[] = 'http://localhost:5173';
    $allowedOrigins[] = 'http://127.0.0.1:5173';
    $allowedOrigins[] = 'http://localhost:3000';
    
    // Add production URLs from environment
    if (!empty($_ENV['FRONTEND_URL'])) {
        $allowedOrigins[] = rtrim($_ENV['FRONTEND_URL'], '/');
    }
    
    // Add any additional production domains
    if (!empty($_ENV['PRODUCTION_DOMAINS'])) {
        $productionDomains = explode(',', $_ENV['PRODUCTION_DOMAINS']);
        $allowedOrigins = array_merge($allowedOrigins, array_map('trim', $productionDomains));
    }
    
    // Get the origin of the request
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    
    // Check if origin is allowed
    if (in_array($origin, $allowedOrigins)) {
        header("Access-Control-Allow-Origin: $origin");
    } else {
        // For development, log rejected origins
        if (($_ENV['APP_ENV'] ?? 'development') !== 'production') {
            error_log("CORS: Rejected origin: $origin");
        }
    }
    
    header("Access-Control-Allow-Headers: Origin, X-Requested-With, Content-Type, Accept, Auth, Token, Authorization");
    header("Access-Control-Allow-Methods: PUT, POST, GET, DELETE, HEAD, OPTIONS");
    header("Access-Control-Allow-Credentials: true");
    header("Access-Control-Max-Age: 86400"); // 24 hours
}

// Security Headers Configuration
function setSecurityHeaders() {
    // Check if security headers are enabled
    if (($_ENV['SECURITY_HEADERS_ENABLED'] ?? 'true') !== 'true') {
        return;
    }
    
    // Prevent clickjacking attacks
    header("X-Frame-Options: DENY");
    
    // XSS Protection (legacy browsers)
    header("X-XSS-Protection: 1; mode=block");
    
    // Prevent MIME type sniffing
    header("X-Content-Type-Options: nosniff");
    
    // Content Security Policy - strict but functional for API
    $cspReportUri = !empty($_ENV['CSP_REPORT_URI']) ? " report-uri {$_ENV['CSP_REPORT_URI']};" : "";
    $csp = "default-src 'none'; " .
           "script-src 'none'; " .
           "style-src 'none'; " .
           "img-src 'none'; " .
           "connect-src 'self'; " .
           "font-src 'none'; " .
           "object-src 'none'; " .
           "media-src 'none'; " .
           "frame-src 'none'; " .
           "base-uri 'none'; " .
           "form-action 'none';" .
           $cspReportUri;
    header("Content-Security-Policy: $csp");
    
    // Referrer Policy - strict privacy
    header("Referrer-Policy: strict-origin-when-cross-origin");
    
    // HTTPS Strict Transport Security (only if using HTTPS)
    if (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') {
        $hstsMaxAge = $_ENV['HSTS_MAX_AGE'] ?? 31536000;
        header("Strict-Transport-Security: max-age=$hstsMaxAge; includeSubDomains; preload");
    }
    
    // Remove server information that could help attackers
    header_remove("X-Powered-By");
    header_remove("Server");
    
    // Security-focused response headers
    header("X-API-Version: 1.0");
    header("X-Security-Level: High");
    
    // Prevent caching of sensitive API responses
    header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
    header("Pragma: no-cache");
    header("Expires: Thu, 01 Jan 1970 00:00:00 GMT");
}

// Apply CORS headers
setSecureCORS();

// Apply security headers
setSecurityHeaders();

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === "OPTIONS") {
    http_response_code(200);
    exit;
}

header('Content-Type: application/json; charset=utf-8');

// Load Composer dependencies
if (file_exists(__DIR__ . '/vendor/autoload.php')) {
    require_once "vendor/autoload.php";
} else {
    // Fallback for development
    error_log("Composer autoload not found - make sure to run 'composer install'");
}

// Load Rate Limiter
if (file_exists(__DIR__ . '/src/Security/RateLimiter.php')) {
    require_once "src/Security/RateLimiter.php";
}

date_default_timezone_set('UTC');

// Load environment variables
if (file_exists(__DIR__ . '/.env')) {
    $dotenv = Dotenv\Dotenv::createImmutable(__DIR__);
    $dotenv->load();
}

// Apply rate limiting (skip for OPTIONS requests and if RateLimiter exists)
if ($_SERVER['REQUEST_METHOD'] !== 'OPTIONS' && class_exists('RateLimiter')) {
    $rateLimiter = new RateLimiter();
    $clientIP = RateLimiter::getClientIdentifier();
    
    // Determine action type for specific rate limits
    $action = 'api'; // default for API calls
    $requestUri = $_SERVER['REQUEST_URI'] ?? '';
    
    if (strpos($requestUri, '/login') !== false) {
        $action = 'login';
    } elseif (strpos($requestUri, '/register') !== false) {
        $action = 'register';
    } elseif (strpos($requestUri, '/upload') !== false) {
        $action = 'upload';
    }
    
    // Check rate limit
    $rateLimitResult = $rateLimiter->checkActionLimit($clientIP, $action);
    
    if (!$rateLimitResult['allowed']) {
        $rateLimiter->sendRateLimitResponse($rateLimitResult);
    }
    
    // Send rate limit headers for successful requests
    $rateLimiter->sendRateLimitHeaders($rateLimitResult);
}

// Show Errors (configurable)
if (($_ENV['APP_ENV'] ?? 'production') !== 'production') {
    ini_set('display_errors', 1);
    error_reporting(E_ALL);
}

// Always log errors
ini_set('log_errors', 1);
ini_set('error_log', 'php_error.log');

// Load Routes Controller
require_once "controllers/routes.controller.php";

$index = new RoutesController();
$index->index();
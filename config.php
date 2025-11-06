<?php
/**
 * Main Configuration File
 * 
 * This file loads all configuration and initializes the application
 */

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Set error reporting based on environment
$debug = $_ENV['APP_DEBUG'] ?? true;
if ($debug) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

// Set timezone
date_default_timezone_set('Europe/Paris');

// Load database configuration
require_once __DIR__ . '/config/database.php';

// Load application constants
require_once __DIR__ . '/config/app.php';

// Load helper functions
require_once __DIR__ . '/includes/functions.php';

// Load middleware
require_once __DIR__ . '/includes/middleware/auth.php';

/**
 * Application constants
 */
define('APP_ROOT', __DIR__);
define('ASSETS_PATH', '/assets');
define('UPLOADS_PATH', '/assets/uploads');
define('STORAGE_PATH', __DIR__ . '/storage');
define('LOGS_PATH', STORAGE_PATH . '/logs');

// Create necessary directories
$directories = [
    STORAGE_PATH,
    LOGS_PATH,
    __DIR__ . '/assets/uploads',
    __DIR__ . '/storage/cache',
    __DIR__ . '/storage/sessions'
];

foreach ($directories as $dir) {
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
}

/**
 * Simple autoloader for classes
 */
spl_autoload_register(function ($className) {
    $paths = [
        __DIR__ . '/includes/models/',
        __DIR__ . '/includes/middleware/',
        __DIR__ . '/includes/helpers/',
        __DIR__ . '/migrations/'
    ];
    
    foreach ($paths as $path) {
        $file = $path . $className . '.php';
        if (file_exists($file)) {
            require_once $file;
            return;
        }
    }
});

/**
 * Simple router function
 */
function route($uri, $callback) {
    $requestUri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    $basePath = dirname($_SERVER['SCRIPT_NAME']);
    
    if ($basePath !== '/') {
        $requestUri = substr($requestUri, strlen($basePath));
    }
    
    if ($requestUri === $uri) {
        return $callback();
    }
}

/**
 * Redirect function
 */
function redirect($url, $statusCode = 302) {
    header("Location: $url", true, $statusCode);
    exit();
}

/**
 * Get current user from session
 */
function getCurrentUser() {
    return $_SESSION['user'] ?? null;
}

/**
 * Check if user is logged in
 */
function isLoggedIn() {
    return isset($_SESSION['user']) && !empty($_SESSION['user']);
}

/**
 * Check if user has permission
 */
function hasPermission($permission) {
    $user = getCurrentUser();
    if (!$user) return false;
    
    // Admin has all permissions
    if ($user['role'] === 'Administrateur') return true;
    
    // Check specific permissions
    $permissions = explode(',', $user['permissions'] ?? '');
    return in_array($permission, $permissions) || in_array('all', $permissions);
}

/**
 * Flash message functions
 */
function setFlashMessage($type, $message) {
    $_SESSION['flash'][$type] = $message;
}

function getFlashMessage($type) {
    $message = $_SESSION['flash'][$type] ?? null;
    unset($_SESSION['flash'][$type]);
    return $message;
}

function hasFlashMessage($type) {
    return isset($_SESSION['flash'][$type]);
}

/**
 * CSRF Protection
 */
function generateCSRFToken() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function validateCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Sanitize input
 */
function sanitizeInput($input) {
    if (is_array($input)) {
        return array_map('sanitizeInput', $input);
    }
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

/**
 * Log function
 */
function logMessage($level, $message, $context = []) {
    $logFile = LOGS_PATH . '/app.log';
    $timestamp = date('Y-m-d H:i:s');
    $contextStr = !empty($context) ? ' ' . json_encode($context) : '';
    $logEntry = "[{$timestamp}] {$level}: {$message}{$contextStr}" . PHP_EOL;
    
    file_put_contents($logFile, $logEntry, FILE_APPEND | LOCK_EX);
}

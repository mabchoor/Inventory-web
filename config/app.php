<?php
/**
 * Application Configuration
 */

// Load environment variables if .env file exists
if (file_exists(__DIR__ . '/../.env')) {
    $lines = file(__DIR__ . '/../.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos($line, '=') !== false && strpos($line, '#') !== 0) {
            list($key, $value) = explode('=', $line, 2);
            $_ENV[trim($key)] = trim($value);
        }
    }
}

// Application settings
define('APP_NAME', $_ENV['APP_NAME'] ?? 'Intervention Management System');
define('APP_ENV', $_ENV['APP_ENV'] ?? 'development');
define('APP_DEBUG', filter_var($_ENV['APP_DEBUG'] ?? true, FILTER_VALIDATE_BOOLEAN));
define('APP_URL', $_ENV['APP_URL'] ?? 'http://localhost');

// Security settings
define('APP_KEY', $_ENV['APP_KEY'] ?? 'your-secret-key-here');
define('SESSION_LIFETIME', (int)($_ENV['SESSION_LIFETIME'] ?? 120));

// File upload settings
define('MAX_UPLOAD_SIZE', $_ENV['MAX_UPLOAD_SIZE'] ?? '10M');
define('ALLOWED_EXTENSIONS', explode(',', $_ENV['ALLOWED_EXTENSIONS'] ?? 'jpg,jpeg,png,gif,pdf,doc,docx'));

// Email settings
define('MAIL_HOST', $_ENV['MAIL_HOST'] ?? 'smtp.gmail.com');
define('MAIL_PORT', (int)($_ENV['MAIL_PORT'] ?? 587));
define('MAIL_USERNAME', $_ENV['MAIL_USERNAME'] ?? '');
define('MAIL_PASSWORD', $_ENV['MAIL_PASSWORD'] ?? '');
define('MAIL_FROM_ADDRESS', $_ENV['MAIL_FROM_ADDRESS'] ?? 'noreply@yourcompany.com');
define('MAIL_FROM_NAME', $_ENV['MAIL_FROM_NAME'] ?? 'Intervention System');

// Logging settings
define('LOG_LEVEL', $_ENV['LOG_LEVEL'] ?? 'info');
define('LOG_FILE', $_ENV['LOG_FILE'] ?? 'storage/logs/app.log');

// Pagination settings
define('ITEMS_PER_PAGE', 20);

// Date format settings
define('DATE_FORMAT', 'd/m/Y');
define('DATETIME_FORMAT', 'd/m/Y H:i');

// Status colors (matching database)
define('STATUS_COLORS', [
    'En attente' => '#FFA500',
    'Assignée' => '#0066CC',
    'En cours' => '#FF6600',
    'En pause' => '#CCCC00',
    'Terminée' => '#00CC00',
    'Annulée' => '#CC0000',
    'Reportée' => '#9900CC'
]);

// Priority colors (matching database)
define('PRIORITY_COLORS', [
    1 => '#FF0000', // Critique
    2 => '#FF6600', // Élevée
    3 => '#FFCC00', // Moyenne
    4 => '#00CC00', // Faible
    5 => '#0066CC'  // Très faible
]);

// User roles
define('USER_ROLES', [
    1 => 'Administrateur',
    2 => 'Technicien',
    3 => 'Demandeur',
    4 => 'Superviseur'
]);

// Permissions mapping
define('ROLE_PERMISSIONS', [
    'Administrateur' => ['all'],
    'Technicien' => ['view_requests', 'update_interventions', 'create_interventions'],
    'Demandeur' => ['create_requests', 'view_own_requests'],
    'Superviseur' => ['view_all_requests', 'assign_technicians', 'view_reports']
]);

return [
    'app_name' => APP_NAME,
    'app_env' => APP_ENV,
    'app_debug' => APP_DEBUG,
    'app_url' => APP_URL,
    'session_lifetime' => SESSION_LIFETIME,
    'max_upload_size' => MAX_UPLOAD_SIZE,
    'allowed_extensions' => ALLOWED_EXTENSIONS,
    'status_colors' => STATUS_COLORS,
    'priority_colors' => PRIORITY_COLORS,
    'user_roles' => USER_ROLES,
    'role_permissions' => ROLE_PERMISSIONS
];

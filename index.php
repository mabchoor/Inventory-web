<?php
/**
 * Application Entry Point
 * 
 * This file serves as the main router for the application
 */

require_once __DIR__ . '/config.php';

// Get the requested URI
$requestUri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$basePath = dirname($_SERVER['SCRIPT_NAME']);

if ($basePath !== '/') {
    $requestUri = substr($requestUri, strlen($basePath));
}

// Remove leading slash
$requestUri = ltrim($requestUri, '/');

// Default route
if (empty($requestUri)) {
    if (isLoggedIn()) {
        $requestUri = 'dashboard';
    } else {
        $requestUri = 'login';
    }
}

// Simple routing
switch ($requestUri) {
    case '':
    case 'dashboard':
        if (!isLoggedIn()) {
            redirect('/intervention/pages/auth/login.php');
        }
        include __DIR__ . '/pages/dashboard/index.php';
        break;

    case 'login':
        include __DIR__ . '/pages/auth/login.php';
        break;

    case 'register':
        include __DIR__ . '/pages/auth/register.php';
        break;

    case 'logout':
        include __DIR__ . '/pages/auth/logout.php';
        break;

    case 'requests':
        if (!isLoggedIn()) {
            redirect('/intervention/pages/auth/login.php');
        }
        include __DIR__ . '/pages/requests/index.php';
        break;

    case 'requests/create':
        if (!isLoggedIn() || !hasPermission('create_requests')) {
            redirect('/intervention/dashboard');
        }
        include __DIR__ . '/pages/requests/create.php';
        break;

    case 'requests/view':
        if (!isLoggedIn()) {
            redirect('/intervention/pages/auth/login.php');
        }
        include __DIR__ . '/pages/requests/view.php';
        break;

    case 'requests/edit':
        if (!isLoggedIn()) {
            redirect('/intervention/pages/auth/login.php');
        }
        include __DIR__ . '/pages/requests/edit.php';
        break;

    case 'requests/delete':
        if (!isLoggedIn()) {
            redirect('/intervention/pages/auth/login.php');
        }
        include __DIR__ . '/pages/requests/delete.php';
        break;

    case 'interventions':
        if (!isLoggedIn()) {
            redirect('/intervention/pages/auth/login.php');
        }
        include __DIR__ . '/pages/interventions/index.php';
        break;

    case 'interventions/start':
        if (!isLoggedIn()) {
            redirect('/intervention/pages/auth/login.php');
        }
        include __DIR__ . '/pages/interventions/start.php';
        break;

    case 'interventions/view':
        if (!isLoggedIn()) {
            redirect('/intervention/pages/auth/login.php');
        }
        include __DIR__ . '/pages/interventions/view.php';
        break;

    case 'interventions/update':
        if (!isLoggedIn()) {
            redirect('/intervention/pages/auth/login.php');
        }
        include __DIR__ . '/pages/interventions/update.php';
        break;

    case 'interventions/complete':
        if (!isLoggedIn()) {
            redirect('/intervention/pages/auth/login.php');
        }
        include __DIR__ . '/pages/interventions/complete.php';
        break;

    case 'interventions/pause':
        if (!isLoggedIn()) {
            redirect('/intervention/pages/auth/login.php');
        }
        include __DIR__ . '/pages/interventions/pause.php';
        break;

    case 'interventions/resume':
        if (!isLoggedIn()) {
            redirect('/intervention/pages/auth/login.php');
        }
        include __DIR__ . '/pages/interventions/resume.php';
        break;

    case 'admin':
        if (!isLoggedIn() || !hasPermission('all')) {
            redirect('/intervention/dashboard');
        }
        include __DIR__ . '/pages/admin/index.php';
        break;

    case 'admin/users':
        if (!isLoggedIn() || !hasPermission('all')) {
            redirect('/intervention/dashboard');
        }
        include __DIR__ . '/pages/admin/users.php';
        break;

    case 'admin/requests':
        if (!isLoggedIn() || !hasPermission('all')) {
            redirect('/intervention/dashboard');
        }
        include __DIR__ . '/pages/admin/requests.php';
        break;

    case 'admin/interventions':
        if (!isLoggedIn() || !hasPermission('all')) {
            redirect('/intervention/dashboard');
        }
        include __DIR__ . '/pages/admin/interventions.php';
        break;

    case 'admin/reports':
        if (!isLoggedIn() || !hasPermission('all')) {
            redirect('/intervention/dashboard');
        }
        include __DIR__ . '/pages/admin/reports.php';
        break;
        
    case 'migrate':
        // Allow migration access only in development
        if (APP_ENV !== 'development') {
            http_response_code(404);
            echo "Page not found";
            exit;
        }
        include __DIR__ . '/migrations/migrate.php';
        break;
        
    default:
        // Try to find the file in pages directory
        $filePath = __DIR__ . '/pages/' . $requestUri . '.php';
        if (file_exists($filePath)) {
            include $filePath;
        } else {
            http_response_code(404);
            include __DIR__ . '/pages/errors/404.php';
        }
        break;
}
?>

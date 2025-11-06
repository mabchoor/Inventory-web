<?php
/**
 * Authentication Middleware
 * 
 * Handles user authentication, session management, and access control
 */

/**
 * Check if user is authenticated
 */
function requireAuth() {
    if (!isLoggedIn()) {
        redirect('/intervention/pages/auth/login.php');
        exit;
    }
}

/**
 * Check if user has specific permission
 */
function requirePermission($permission) {
    requireAuth();
    
    if (!hasPermission($permission)) {
        http_response_code(403);
        include __DIR__ . '/../../pages/errors/403.php';
        exit;
    }
}

/**
 * Check if user has specific role
 */
function requireRole($roleName) {
    requireAuth();
    
    $user = getCurrentUser();
    if ($user['nom_role'] !== $roleName) {
        http_response_code(403);
        include __DIR__ . '/../../pages/errors/403.php';
        exit;
    }
}

/**
 * Check if user is admin
 */
function requireAdmin() {
    requireRole('Administrateur');
}

/**
 * Login user and create session
 */
function loginUser($user) {
    // Regenerate session ID for security
    session_regenerate_id(true);
    
    // Store user data in session
    $_SESSION['user'] = [
        'ID_User' => $user['ID_User'],
        'nom' => $user['nom'],
        'prenom' => $user['prenom'],
        'email' => $user['email'],
        'role' => $user['nom_role'],
        'permissions' => $user['permissions'],
        'login_time' => time()
    ];
    
    // Set flash message
    setFlashMessage('success', 'Connexion réussie. Bienvenue ' . $user['prenom'] . ' !');
    
    // Log the login
    logMessage('info', 'User logged in', ['user_id' => $user['ID_User'], 'email' => $user['email']]);
}

/**
 * Logout user and destroy session
 */
function logoutUser() {
    $user = getCurrentUser();
    
    if ($user) {
        // Log the logout
        logMessage('info', 'User logged out', ['user_id' => $user['ID_User']]);
    }
    
    // Clear session data
    $_SESSION = [];
    
    // Destroy session cookie
    if (isset($_COOKIE[session_name()])) {
        setcookie(session_name(), '', time() - 3600, '/');
    }
    
    // Destroy session
    session_destroy();
    
    // Start new session for flash messages
    session_start();
    setFlashMessage('info', 'Vous avez été déconnecté avec succès.');
}

/**
 * Check if current user can access resource
 */
function canAccessResource($resourceType, $resourceId = null, $resourceOwnerId = null) {
    $user = getCurrentUser();
    
    if (!$user) {
        return false;
    }
    
    // Admin can access everything
    if ($user['role'] === 'Administrateur') {
        return true;
    }
    
    switch ($resourceType) {
        case 'request':
            // Admin and Superviseur can access all requests
            if (in_array($user['role'], ['Administrateur', 'Superviseur'])) {
                return true;
            }

            // Demandeur can only access their own requests
            if ($user['role'] === 'Demandeur') {
                // Get user profile to find employee ID
                require_once __DIR__ . '/../models/User.php';
                $userModel = new User();
                $userProfile = $userModel->getUserProfile($user['ID_User']);

                if (!$userProfile || !isset($userProfile['profile']['ID_Employee'])) {
                    return false;
                }

                return $resourceOwnerId && $userProfile['profile']['ID_Employee'] == $resourceOwnerId;
            }

            // Technicien can access assigned requests
            if ($user['role'] === 'Technicien') {
                // Get user profile to find technician ID
                require_once __DIR__ . '/../models/User.php';
                $userModel = new User();
                $userProfile = $userModel->getUserProfile($user['ID_User']);

                if (!$userProfile || !isset($userProfile['profile']['ID_Technicien'])) {
                    return false;
                }

                // Check if request is assigned to this technician
                require_once __DIR__ . '/../models/Demande.php';
                $demandeModel = new Demande();
                $request = $demandeModel->find($resourceId);
                return $request && $request['ID_Technicien'] == $userProfile['profile']['ID_Technicien'];
            }
            break;
            
        case 'intervention':
            // Only assigned technician can access intervention
            if ($user['role'] === 'Technicien') {
                require_once __DIR__ . '/../models/Intervention.php';
                $interventionModel = new Intervention();
                $intervention = $interventionModel->find($resourceId);
                return $intervention && $intervention['ID_Technicien'] == $user['ID_User'];
            }
            // Superviseur and Admin can access all
            if (in_array($user['role'], ['Superviseur', 'Administrateur'])) {
                return true;
            }
            break;
            
        case 'user_profile':
            // Users can access their own profile
            if ($resourceId == $user['ID_User']) {
                return true;
            }
            // Admin and Superviseur can access all profiles
            if (in_array($user['role'], ['Superviseur', 'Administrateur'])) {
                return true;
            }
            break;
    }
    
    return false;
}

/**
 * Get user's dashboard URL based on role
 */
function getDashboardUrl($user = null) {
    if (!$user) {
        $user = getCurrentUser();
    }
    
    if (!$user) {
        return '/intervention/pages/auth/login.php';
    }
    
    switch ($user['role']) {
        case 'Administrateur':
            return baseUrl('pages/admin/dashboard.php');
        case 'Superviseur':
            return baseUrl('pages/supervisor/dashboard.php');
        case 'Technicien':
            return baseUrl('pages/technician/dashboard.php');
        case 'Demandeur':
        default:
            return baseUrl('pages/dashboard/index.php');
    }
}

/**
 * Check session timeout
 */
function checkSessionTimeout() {
    if (!isLoggedIn()) {
        return;
    }
    
    $user = getCurrentUser();
    $loginTime = $user['login_time'] ?? 0;
    $sessionLifetime = SESSION_LIFETIME * 60; // Convert minutes to seconds
    
    if (time() - $loginTime > $sessionLifetime) {
        logoutUser();
        setFlashMessage('warning', 'Votre session a expiré. Veuillez vous reconnecter.');
        redirect(baseUrl('pages/auth/login.php'));
        exit;
    }
}

/**
 * Refresh session activity
 */
function refreshSession() {
    if (isLoggedIn()) {
        $_SESSION['user']['login_time'] = time();
    }
}

/**
 * Get user permissions as array
 */
function getUserPermissions($user = null) {
    if (!$user) {
        $user = getCurrentUser();
    }
    
    if (!$user) {
        return [];
    }
    
    $permissions = $user['permissions'] ?? '';
    
    if ($permissions === 'all') {
        return ['all'];
    }
    
    return array_filter(explode(',', $permissions));
}

/**
 * Check if user can perform action on specific resource
 */
function canPerformAction($action, $resourceType, $resourceData = null) {
    $user = getCurrentUser();
    
    if (!$user) {
        return false;
    }
    
    // Admin can do everything
    if ($user['role'] === 'Administrateur') {
        return true;
    }
    
    $permissions = getUserPermissions($user);
    
    // Check specific action permissions
    $actionPermissions = [
        'create_request' => ['create_requests'],
        'view_request' => ['view_requests', 'view_own_requests', 'view_all_requests'],
        'edit_request' => ['edit_requests', 'edit_own_requests'],
        'assign_request' => ['assign_technicians'],
        'start_intervention' => ['update_interventions'],
        'complete_intervention' => ['update_interventions'],
        'view_reports' => ['view_reports'],
        'manage_users' => ['manage_users']
    ];
    
    $requiredPermissions = $actionPermissions[$action] ?? [];
    
    foreach ($requiredPermissions as $permission) {
        if (in_array($permission, $permissions) || in_array('all', $permissions)) {
            return true;
        }
    }
    
    return false;
}

<?php
/**
 * Login Page
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/models/User.php';

// Redirect if already logged in
if (isLoggedIn()) {
    redirect(getDashboardUrl());
}

$error = '';
$email = '';

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate CSRF token
    if (!isset($_POST['csrf_token']) || !validateCSRFToken($_POST['csrf_token'])) {
        $error = 'Token de sécurité invalide. Veuillez réessayer.';
    } else {
        $email = sanitizeInput($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        
        if (empty($email) || empty($password)) {
            $error = 'Veuillez saisir votre email et mot de passe.';
        } else {
            $userModel = new User();
            $user = $userModel->authenticate($email, $password);
            
            if ($user) {
                loginUser($user);
                redirect(getDashboardUrl($user));
            } else {
                $error = 'Email ou mot de passe incorrect.';
                logMessage('warning', 'Failed login attempt', ['email' => $email]);
            }
        }
    }
}

$pageTitle = 'Connexion';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> - <?= e(APP_NAME) ?></title>
    <link rel="stylesheet" href="/intervention/assets/css/main.css">
    <link rel="stylesheet" href="/intervention/assets/css/auth.css">
    <!-- Feather Icons -->
    <script src="https://unpkg.com/feather-icons"></script>
</head>
<body class="auth-page">
    <!-- Urban Floating Icons -->
    <div class="urban-icons">
        <i data-feather="home" class="urban-icon"></i>
        <i data-feather="tool" class="urban-icon"></i>
        <i data-feather="clipboard" class="urban-icon"></i>
        <i data-feather="settings" class="urban-icon"></i>
        <i data-feather="users" class="urban-icon"></i>
        <i data-feather="bar-chart-2" class="urban-icon"></i>
        <i data-feather="briefcase" class="urban-icon"></i>
        <i data-feather="monitor" class="urban-icon"></i>
    </div>

    <div class="auth-container">
        <div class="auth-card">
            <div class="auth-header">
                <h1><?= e(APP_NAME) ?></h1>
                <p>Système de gestion des interventions</p>
            </div>
            
            <div class="auth-body">
                <h2>Connexion</h2>
                
                <?php if ($error): ?>
                    <div class="alert alert-error">
                        <?= e($error) ?>
                    </div>
                <?php endif; ?>
                
                <?php if (hasFlashMessage('info')): ?>
                    <div class="alert alert-info">
                        <?= e(getFlashMessage('info')) ?>
                    </div>
                <?php endif; ?>
                
                <?php if (hasFlashMessage('success')): ?>
                    <div class="alert alert-success">
                        <?= e(getFlashMessage('success')) ?>
                    </div>
                <?php endif; ?>
                
                <form method="POST" action="" class="auth-form">
                    <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                    
                    <div class="form-group">
                        <label for="email">
                            <i data-feather="mail"></i>
                            Adresse email
                        </label>
                        <input
                            type="email"
                            id="email"
                            name="email"
                            value="<?= e($email) ?>"
                            required
                            autofocus
                            class="form-control"
                            placeholder="votre.email@entreprise.com"
                        >
                    </div>
                    
                    <div class="form-group">
                        <label for="password">
                            <i data-feather="lock"></i>
                            Mot de passe
                        </label>
                        <input
                            type="password"
                            id="password"
                            name="password"
                            required
                            class="form-control"
                            placeholder="Votre mot de passe"
                        >
                    </div>
                    
                    <div class="form-group">
                        <button type="submit" class="btn btn-primary btn-block">
                            <i data-feather="log-in"></i>
                            Se connecter
                        </button>
                    </div>
                </form>
            </div>
            
            <div class="auth-footer">
                <p>
                    <i data-feather="user-plus"></i>
                    Pas encore de compte ?
                    <a href="/intervention/pages/auth/register.php">S'inscrire</a>
                </p>
                <p>
                    <i data-feather="help-circle"></i>
                    Besoin d'aide ? Contactez votre administrateur système.
                </p>
                <?php if (APP_ENV === 'development'): ?>
                    <div class="dev-info">
                        <h4>
                            <i data-feather="users"></i>
                            Comptes de test (développement)
                        </h4>
                        <ul>
                            <li>
                                <i data-feather="shield"></i>
                                <strong>Admin:</strong> admin@agence-urbaine.ma / admin123
                            </li>
                            <li>
                                <i data-feather="tool"></i>
                                <strong>Technicien:</strong> ahmed.benali@agence-urbaine.ma / tech123
                            </li>
                            <li>
                                <i data-feather="user"></i>
                                <strong>Demandeur:</strong> fatima.alami@agence-urbaine.ma / user123
                            </li>
                            <li>
                                <i data-feather="eye"></i>
                                <strong>Superviseur:</strong> mohamed.tazi@agence-urbaine.ma / super123
                            </li>
                        </ul>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <script>
        // Auto-focus on email field if empty
        document.addEventListener('DOMContentLoaded', function() {
            const emailField = document.getElementById('email');
            if (emailField && !emailField.value) {
                emailField.focus();
            }
        });
        
        // Form validation
        document.querySelector('.auth-form').addEventListener('submit', function(e) {
            const email = document.getElementById('email').value.trim();
            const password = document.getElementById('password').value;
            
            if (!email || !password) {
                e.preventDefault();
                alert('Veuillez remplir tous les champs.');
                return false;
            }
            
            // Basic email validation
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(email)) {
                e.preventDefault();
                alert('Veuillez saisir une adresse email valide.');
                return false;
            }
        });

        // Initialize Feather Icons
        feather.replace();
    </script>
</body>
</html>

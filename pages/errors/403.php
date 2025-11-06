<?php
/**
 * Page 403 - Accès Interdit
 */

$pageTitle = 'Accès Interdit';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> - <?= e(APP_NAME) ?></title>
    <link rel="stylesheet" href="/intervention/assets/css/main.css">
    <link rel="stylesheet" href="/intervention/assets/css/auth.css">
</head>
<body class="auth-page">
    <div class="auth-container">
        <div class="auth-card">
            <div class="auth-header">
                <h1>403</h1>
                <p>Accès Interdit</p>
            </div>
            
            <div class="auth-body">
                <h2>Vous n'avez pas l'autorisation</h2>
                
                <div class="alert alert-danger">
                    Vous n'avez pas les permissions nécessaires pour accéder à cette page.
                </div>
                
                <div class="form-actions">
                    <a href="/intervention/" class="btn btn-primary">
                        🏠 Retour à l'Accueil
                    </a>
                    
                    <a href="/intervention/pages/auth/logout.php" class="btn btn-secondary">
                        🚪 Se Déconnecter
                    </a>
                </div>
            </div>
            
            <div class="auth-footer">
                <p>Contactez votre administrateur si vous pensez avoir besoin d'accéder à cette page.</p>
            </div>
        </div>
    </div>
</body>
</html>

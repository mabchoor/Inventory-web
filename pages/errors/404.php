<?php
/**
 * Page 404 - Page Non Trouvée
 */

$pageTitle = 'Page Non Trouvée';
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
                <h1>404</h1>
                <p>Page Non Trouvée</p>
            </div>
            
            <div class="auth-body">
                <h2>Oups ! Cette page n'existe pas</h2>
                
                <div class="alert alert-warning">
                    La page que vous recherchez est introuvable ou a été déplacée.
                </div>
                
                <div class="form-actions">
                    <a href="/intervention/" class="btn btn-primary">
                        🏠 Retour à l'Accueil
                    </a>
                    
                    <a href="/intervention/pages/auth/login.php" class="btn btn-secondary">
                        🔐 Se Connecter
                    </a>
                </div>
            </div>
            
            <div class="auth-footer">
                <p>Si vous pensez qu'il s'agit d'une erreur, contactez l'administrateur système.</p>
            </div>
        </div>
    </div>
</body>
</html>

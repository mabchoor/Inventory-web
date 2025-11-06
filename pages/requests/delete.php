<?php
/**
 * Suppression d'une Demande
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/models/User.php';
require_once __DIR__ . '/../../includes/models/Demande.php';

// Vérifier l'authentification
requireAuth();

$user = getCurrentUser();
$demandeModel = new Demande();

// Obtenir l'ID de la demande
$requestId = (int)($_GET['id'] ?? 0);

if (!$requestId) {
    setFlashMessage('error', 'Demande non trouvée.');
    redirect('/intervention/pages/requests/index.php');
}

// Obtenir les détails de la demande
$request = $demandeModel->getRequestDetails($requestId);

if (!$request) {
    setFlashMessage('error', 'Demande non trouvée.');
    redirect('/intervention/pages/requests/index.php');
}

// Vérifier les permissions d'accès selon le rôle
$hasAccess = false;

if (in_array($user['role'], ['Administrateur', 'Superviseur'])) {
    // Admin et Superviseur peuvent supprimer toutes les demandes
    $hasAccess = true;
} elseif ($user['role'] === 'Demandeur') {
    // Demandeur peut supprimer seulement ses propres demandes
    $userModel = new User();
    $userProfile = $userModel->getUserProfile($user['ID_User']);
    $hasAccess = ($userProfile && isset($userProfile['profile']['ID_Employee']) &&
                  $request['ID_Employee'] == $userProfile['profile']['ID_Employee']);
}

if (!$hasAccess) {
    http_response_code(403);
    include __DIR__ . '/../errors/403.php';
    exit;
}

// Vérifier si la demande peut être supprimée
if (in_array($request['nom_statut'], ['En cours', 'Terminée'])) {
    setFlashMessage('error', 'Cette demande ne peut pas être supprimée car elle est ' . strtolower($request['nom_statut']) . '.');
    redirect('/intervention/pages/requests/view.php?id=' . $requestId);
}

$errors = [];

// Traitement de la suppression
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Valider le token CSRF
    if (!isset($_POST['csrf_token']) || !validateCSRFToken($_POST['csrf_token'])) {
        $errors[] = 'Token de sécurité invalide. Veuillez réessayer.';
    } else {
        $reason = sanitizeInput($_POST['reason'] ?? '');
        
        try {
            $success = $demandeModel->deleteRequest($requestId, $user['ID_User'], $reason);
            
            if ($success) {
                setFlashMessage('success', 'La demande #' . $requestId . ' a été annulée avec succès.');
                redirect('/intervention/pages/requests/index.php');
            } else {
                $errors[] = 'Erreur lors de l\'annulation de la demande. Veuillez réessayer.';
            }
        } catch (Exception $e) {
            $errors[] = 'Erreur: ' . $e->getMessage();
            logMessage('error', 'Error deleting request', ['user_id' => $user['ID_User'], 'request_id' => $requestId, 'error' => $e->getMessage()]);
        }
    }
}

$pageTitle = 'Annuler la Demande #' . $requestId;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> - <?= e(APP_NAME) ?></title>
    <link rel="stylesheet" href="/intervention/assets/css/main.css">
    <link rel="stylesheet" href="/intervention/assets/css/dashboard.css">
    <link rel="stylesheet" href="/intervention/assets/css/forms.css">
</head>
<body>
    <div class="app-layout">
        <!-- Sidebar -->
        <nav class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <img src="/intervention/assets/images/logo (1).png" alt="Agence Urbaine" class="sidebar-logo">
                <h3 class="sidebar-title">Agence Urbaine</h3>
            </div>
            
            <div class="sidebar-nav">
                <div class="nav-item">
                    <a href="/intervention/pages/dashboard/index.php" class="nav-link">
                        <span class="nav-icon">🏠</span>
                        <span class="nav-text">Tableau de Bord</span>
                    </a>
                </div>
                
                <div class="nav-item">
                    <a href="/intervention/pages/requests/index.php" class="nav-link active">
                        <span class="nav-icon">📋</span>
                        <span class="nav-text">Mes Demandes</span>
                    </a>
                </div>
                
                <div class="nav-item">
                    <a href="/intervention/pages/auth/logout.php" class="nav-link">
                        <span class="nav-icon">🚪</span>
                        <span class="nav-text">Déconnexion</span>
                    </a>
                </div>
            </div>
        </nav>
        
        <!-- Contenu Principal -->
        <main class="main-content" id="mainContent">
            <!-- Header -->
            <header class="header">
                <div class="header-content">
                    <div class="header-left">
                        <button class="sidebar-toggle" id="sidebarToggle">☰</button>
                        <h1 class="page-title"><?= e($pageTitle) ?></h1>
                    </div>
                    
                    <div class="header-right">
                        <div class="user-menu">
                            <img src="<?= getUserAvatar($user) ?>" alt="Avatar" class="user-avatar">
                            <span class="user-name"><?= e($user['prenom'] . ' ' . $user['nom']) ?></span>
                        </div>
                    </div>
                </div>
            </header>
            
            <!-- Zone de Contenu -->
            <div class="content">
                <!-- Actions -->
                <div style="margin-bottom: 1rem;">
                    <a href="/intervention/pages/requests/view.php?id=<?= $requestId ?>" class="btn btn-secondary">
                        ← Retour à la Demande
                    </a>
                </div>
                
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <h4>Erreurs :</h4>
                        <ul>
                            <?php foreach ($errors as $error): ?>
                                <li><?= e($error) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>
                
                <!-- Confirmation de Suppression -->
                <div class="card">
                    <div class="card-header" style="background-color: #f8d7da; border-color: #f5c6cb;">
                        <h3 style="color: #721c24;">⚠️ Confirmation d'Annulation</h3>
                    </div>
                    
                    <div class="card-body">
                        <div class="alert alert-warning">
                            <h4>Attention !</h4>
                            <p>Vous êtes sur le point d'annuler la demande suivante :</p>
                        </div>
                        
                        <!-- Informations de la Demande -->
                        <div style="background-color: #f8f9fa; padding: 1.5rem; border-radius: var(--border-radius); margin-bottom: 2rem;">
                            <h4><?= e($request['titre']) ?></h4>
                            <table class="table">
                                <tr>
                                    <td><strong>Numéro:</strong></td>
                                    <td>#<?= $request['ID_Demande'] ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Statut actuel:</strong></td>
                                    <td>
                                        <span class="badge" style="background-color: <?= $request['couleur_statut'] ?>">
                                            <?= e($request['nom_statut']) ?>
                                        </span>
                                    </td>
                                </tr>
                                <tr>
                                    <td><strong>Date de création:</strong></td>
                                    <td><?= formatDateTime($request['date_creation']) ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Type:</strong></td>
                                    <td><?= e($request['type_materiel']) ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Localisation:</strong></td>
                                    <td><?= e($request['localisation']) ?></td>
                                </tr>
                            </table>
                        </div>
                        
                        <!-- Formulaire de Confirmation -->
                        <form method="POST" action="" class="form-card">
                            <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                            
                            <div class="form-group">
                                <label for="reason">Raison de l'annulation (optionnel)</label>
                                <textarea id="reason" name="reason" class="form-control" rows="3"
                                          placeholder="Expliquez pourquoi vous annulez cette demande..."></textarea>
                                <small class="form-text">Cette information sera enregistrée dans l'historique de la demande.</small>
                            </div>
                            
                            <div class="alert alert-danger">
                                <h5>⚠️ Cette action est irréversible</h5>
                                <p>Une fois annulée, la demande ne pourra plus être modifiée ou réactivée. Elle restera visible dans l'historique avec le statut "Annulée".</p>
                            </div>
                            
                            <!-- Actions -->
                            <div class="form-actions">
                                <button type="submit" class="btn btn-danger" onclick="return confirm('Êtes-vous sûr de vouloir annuler cette demande ?')">
                                    🗑️ Confirmer l'Annulation
                                </button>
                                <a href="/intervention/pages/requests/view.php?id=<?= $requestId ?>" class="btn btn-secondary">
                                    ❌ Annuler
                                </a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </main>
    </div>
    
    <script>
        // Toggle Sidebar
        document.getElementById('sidebarToggle').addEventListener('click', function() {
            const sidebar = document.getElementById('sidebar');
            const mainContent = document.getElementById('mainContent');
            
            sidebar.classList.toggle('collapsed');
            mainContent.classList.toggle('expanded');
        });
    </script>
</body>
</html>

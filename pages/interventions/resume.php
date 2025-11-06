<?php
/**
 * Reprendre une Intervention
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/models/User.php';
require_once __DIR__ . '/../../includes/models/Intervention.php';

// Vérifier l'authentification et les permissions
requireAuth();
requirePermission('update_interventions');

$user = getCurrentUser();
$userModel = new User();
$interventionModel = new Intervention();

// Obtenir le profil complet de l'utilisateur
$userProfile = $userModel->getUserProfile($user['ID_User']);

if (!$userProfile || !isset($userProfile['profile']['ID_Technicien'])) {
    setFlashMessage('error', 'Profil technicien non trouvé.');
    redirect('/intervention/pages/dashboard/index.php');
}

$technicianId = $userProfile['profile']['ID_Technicien'];

// Obtenir l'ID de l'intervention
$interventionId = (int)($_GET['id'] ?? 0);

if (!$interventionId) {
    setFlashMessage('error', 'Intervention non trouvée.');
    redirect('/intervention/pages/interventions/index.php');
}

// Obtenir les détails de l'intervention
$intervention = $interventionModel->getInterventionDetails($interventionId);

if (!$intervention) {
    setFlashMessage('error', 'Intervention non trouvée.');
    redirect('/intervention/pages/interventions/index.php');
}

// Vérifier que l'intervention appartient à ce technicien
if ($intervention['ID_Technicien'] != $technicianId) {
    setFlashMessage('error', 'Cette intervention ne vous appartient pas.');
    redirect('/intervention/pages/interventions/index.php');
}

// Vérifier que l'intervention est en pause
if ($intervention['statut_intervention'] !== 'En pause') {
    setFlashMessage('error', 'Cette intervention n\'est pas en pause.');
    redirect('/intervention/pages/interventions/view.php?id=' . $interventionId);
}

$errors = [];
$formData = [
    'commentaire_reprise' => ''
];

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Valider le token CSRF
    if (!isset($_POST['csrf_token']) || !validateCSRFToken($_POST['csrf_token'])) {
        $errors[] = 'Token de sécurité invalide. Veuillez réessayer.';
    } else {
        // Récupérer et nettoyer les données
        $formData = [
            'commentaire_reprise' => sanitizeInput($_POST['commentaire_reprise'] ?? '')
        ];
        
        // Si pas d'erreurs, reprendre l'intervention
        if (empty($errors)) {
            try {
                $success = $interventionModel->resumeIntervention($interventionId);
                
                if ($success && !empty($formData['commentaire_reprise'])) {
                    // Ajouter le commentaire de reprise
                    $currentComment = $intervention['commentaire_technicien'] ?? '';
                    $newComment = $currentComment . "\n\nReprise: " . $formData['commentaire_reprise'];
                    $interventionModel->updateIntervention($interventionId, ['commentaire_technicien' => $newComment]);
                }
                
                if ($success) {
                    setFlashMessage('success', 'L\'intervention a été reprise avec succès. Vous pouvez continuer votre travail.');
                    redirect('/intervention/pages/interventions/view.php?id=' . $interventionId);
                } else {
                    $errors[] = 'Erreur lors de la reprise de l\'intervention. Veuillez réessayer.';
                }
            } catch (Exception $e) {
                $errors[] = 'Erreur: ' . $e->getMessage();
                logMessage('error', 'Error resuming intervention', ['user_id' => $user['ID_User'], 'intervention_id' => $interventionId, 'error' => $e->getMessage()]);
            }
        }
    }
}

$pageTitle = 'Reprendre l\'Intervention #' . $interventionId;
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
                    <a href="/intervention/pages/interventions/index.php" class="nav-link active">
                        <span class="nav-icon">🔧</span>
                        <span class="nav-text">Mes Interventions</span>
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
                    <a href="/intervention/pages/interventions/view.php?id=<?= $interventionId ?>" class="btn btn-secondary">
                        ← Retour à l'Intervention
                    </a>
                </div>
                
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <h4>Erreurs de validation :</h4>
                        <ul>
                            <?php foreach ($errors as $error): ?>
                                <li><?= e($error) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>
                
                <!-- Informations sur l'Intervention -->
                <div class="card">
                    <div class="card-header">
                        <h3>▶️ Intervention en Pause</h3>
                    </div>
                    <div class="card-body">
                        <div class="form-row">
                            <div class="form-col-6">
                                <table class="table">
                                    <tr>
                                        <td><strong>N° Intervention:</strong></td>
                                        <td>#<?= $intervention['ID_Intervention'] ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Demande:</strong></td>
                                        <td><?= e($intervention['demande_titre']) ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Début:</strong></td>
                                        <td><?= formatDateTime($intervention['date_debut']) ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Statut:</strong></td>
                                        <td>
                                            <span class="badge" style="background-color: #6c757d">
                                                ⏸️ En pause
                                            </span>
                                        </td>
                                    </tr>
                                </table>
                            </div>
                            
                            <div class="form-col-6">
                                <table class="table">
                                    <tr>
                                        <td><strong>Demandeur:</strong></td>
                                        <td><?= e($intervention['demandeur_prenom'] . ' ' . $intervention['demandeur_nom']) ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Localisation:</strong></td>
                                        <td><?= e($intervention['localisation']) ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Priorité:</strong></td>
                                        <td>
                                            <span class="badge" style="background-color: <?= $intervention['couleur_gravite'] ?>">
                                                <?= e($intervention['nom_gravite']) ?>
                                            </span>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td><strong>Temps Estimé:</strong></td>
                                        <td><?= $intervention['temps_estime_heures'] ?>h</td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                        
                        <?php if ($intervention['commentaire_technicien']): ?>
                        <div style="margin-top: 1rem;">
                            <h4>Derniers Commentaires</h4>
                            <div class="alert alert-info">
                                <?= nl2br(e($intervention['commentaire_technicien'])) ?>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Formulaire de Reprise -->
                <form method="POST" action="" class="form-card">
                    <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                    
                    <div class="form-card-header">
                        <h3>▶️ Reprendre l'Intervention</h3>
                        <p>Vous pouvez reprendre cette intervention et continuer votre travail.</p>
                    </div>
                    
                    <div class="form-group">
                        <label for="commentaire_reprise">Commentaire de Reprise (optionnel)</label>
                        <textarea id="commentaire_reprise" name="commentaire_reprise" class="form-control" rows="3"
                                  placeholder="Notez ce que vous allez faire maintenant, l'état actuel, les prochaines étapes..."><?= e($formData['commentaire_reprise']) ?></textarea>
                        <small class="form-text">Informations utiles pour documenter la reprise de l'intervention</small>
                    </div>
                    
                    <div class="alert alert-success">
                        <h5>▶️ Reprise de l'Intervention</h5>
                        <p>En reprenant cette intervention :</p>
                        <ul>
                            <li>Le statut repassera à "En cours"</li>
                            <li>Le compteur de temps reprendra automatiquement</li>
                            <li>Vous pourrez continuer à mettre à jour le progrès</li>
                            <li>Le demandeur sera informé de la reprise</li>
                            <li>L'historique de la pause sera conservé</li>
                        </ul>
                    </div>
                    
                    <!-- Actions -->
                    <div class="form-actions">
                        <button type="submit" class="btn btn-success">
                            ▶️ Reprendre l'Intervention
                        </button>
                        <a href="/intervention/pages/interventions/view.php?id=<?= $interventionId ?>" class="btn btn-secondary">
                            ❌ Annuler
                        </a>
                        <a href="/intervention/pages/interventions/update.php?id=<?= $interventionId ?>" class="btn btn-primary">
                            ✏️ Mettre à jour d'abord
                        </a>
                    </div>
                </form>
                
                <!-- Suggestions -->
                <div class="card">
                    <div class="card-header">
                        <h3>💡 Suggestions pour la Reprise</h3>
                    </div>
                    <div class="card-body">
                        <div class="form-row">
                            <div class="form-col-6">
                                <h4>Avant de Reprendre</h4>
                                <ul>
                                    <li>✅ Vérifiez l'état du matériel</li>
                                    <li>✅ Relisez vos dernières notes</li>
                                    <li>✅ Contactez le demandeur si nécessaire</li>
                                    <li>✅ Préparez les outils nécessaires</li>
                                </ul>
                            </div>
                            
                            <div class="form-col-6">
                                <h4>Après la Reprise</h4>
                                <ul>
                                    <li>📝 Documentez immédiatement vos actions</li>
                                    <li>⏱️ Surveillez le temps restant</li>
                                    <li>💬 Communiquez avec le demandeur</li>
                                    <li>🔄 Mettez à jour régulièrement le progrès</li>
                                </ul>
                            </div>
                        </div>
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
        
        // Auto-resize textarea
        document.getElementById('commentaire_reprise').addEventListener('input', function() {
            this.style.height = 'auto';
            this.style.height = this.scrollHeight + 'px';
        });
        
        // Focus on comment field when page loads
        document.addEventListener('DOMContentLoaded', function() {
            document.getElementById('commentaire_reprise').focus();
        });
    </script>
</body>
</html>

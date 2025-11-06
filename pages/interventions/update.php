<?php
/**
 * Mettre à jour une Intervention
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

// Vérifier que l'intervention est en cours
if ($intervention['statut_intervention'] !== 'En cours') {
    setFlashMessage('error', 'Cette intervention n\'est pas en cours.');
    redirect('/intervention/pages/interventions/view.php?id=' . $interventionId);
}

$errors = [];
$formData = [
    'actions_realisees' => $intervention['actions_realisees'] ?? '',
    'materiel_utilise' => $intervention['materiel_utilise'] ?? '',
    'commentaire_technicien' => $intervention['commentaire_technicien'] ?? '',
    'temps_estime_heures' => $intervention['temps_estime_heures'] ?? ''
];

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Valider le token CSRF
    if (!isset($_POST['csrf_token']) || !validateCSRFToken($_POST['csrf_token'])) {
        $errors[] = 'Token de sécurité invalide. Veuillez réessayer.';
    } else {
        // Récupérer et nettoyer les données
        $formData = [
            'actions_realisees' => sanitizeInput($_POST['actions_realisees'] ?? ''),
            'materiel_utilise' => sanitizeInput($_POST['materiel_utilise'] ?? ''),
            'commentaire_technicien' => sanitizeInput($_POST['commentaire_technicien'] ?? ''),
            'temps_estime_heures' => (float)($_POST['temps_estime_heures'] ?? 0)
        ];
        
        // Validation
        if ($formData['temps_estime_heures'] <= 0) {
            $errors[] = 'Le temps estimé doit être supérieur à 0.';
        }
        
        // Si pas d'erreurs, mettre à jour l'intervention
        if (empty($errors)) {
            try {
                $success = $interventionModel->updateIntervention($interventionId, $formData);
                
                if ($success) {
                    setFlashMessage('success', 'L\'intervention a été mise à jour avec succès.');
                    redirect('/intervention/pages/interventions/view.php?id=' . $interventionId);
                } else {
                    $errors[] = 'Erreur lors de la mise à jour de l\'intervention. Veuillez réessayer.';
                }
            } catch (Exception $e) {
                $errors[] = 'Erreur: ' . $e->getMessage();
                logMessage('error', 'Error updating intervention', ['user_id' => $user['ID_User'], 'intervention_id' => $interventionId, 'error' => $e->getMessage()]);
            }
        }
    }
}

$pageTitle = 'Mettre à jour l\'Intervention #' . $interventionId;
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
                        <h3>📋 Intervention en Cours</h3>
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
                                        <td><strong>Localisation:</strong></td>
                                        <td><?= e($intervention['localisation']) ?></td>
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
                                        <td><strong>Priorité:</strong></td>
                                        <td>
                                            <span class="badge" style="background-color: <?= $intervention['couleur_gravite'] ?>">
                                                <?= e($intervention['nom_gravite']) ?>
                                            </span>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td><strong>Type:</strong></td>
                                        <td><?= e($intervention['type_materiel']) ?></td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Formulaire de Mise à jour -->
                <form method="POST" action="" class="form-card">
                    <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                    
                    <div class="form-card-header">
                        <h3>✏️ Mettre à jour l'Intervention</h3>
                        <p>Documentez le progrès de votre intervention et les actions réalisées.</p>
                    </div>
                    
                    <div class="form-group">
                        <label for="temps_estime_heures" class="required">Temps Estimé (en heures)</label>
                        <input type="number" id="temps_estime_heures" name="temps_estime_heures" class="form-control" 
                               value="<?= e($formData['temps_estime_heures']) ?>" required
                               min="0.5" max="40" step="0.5">
                        <small class="form-text">Ajustez l'estimation si nécessaire</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="actions_realisees">Actions Réalisées</label>
                        <textarea id="actions_realisees" name="actions_realisees" class="form-control" rows="4"
                                  placeholder="Décrivez les actions que vous avez effectuées..."><?= e($formData['actions_realisees']) ?></textarea>
                        <small class="form-text">Documentez chaque étape de votre intervention</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="materiel_utilise">Matériel Utilisé</label>
                        <textarea id="materiel_utilise" name="materiel_utilise" class="form-control" rows="3"
                                  placeholder="Listez le matériel, les pièces, les outils utilisés..."><?= e($formData['materiel_utilise']) ?></textarea>
                        <small class="form-text">Important pour la traçabilité et la facturation</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="commentaire_technicien">Commentaires et Observations</label>
                        <textarea id="commentaire_technicien" name="commentaire_technicien" class="form-control" rows="4"
                                  placeholder="Ajoutez vos observations, difficultés rencontrées, recommandations..."><?= e($formData['commentaire_technicien']) ?></textarea>
                        <small class="form-text">Ces informations aideront pour les interventions futures</small>
                    </div>
                    
                    <div class="alert alert-info">
                        <h5>💡 Conseils</h5>
                        <ul>
                            <li>Documentez régulièrement votre progression</li>
                            <li>Notez les difficultés rencontrées et leurs solutions</li>
                            <li>Listez précisément le matériel utilisé</li>
                            <li>Ajoutez des recommandations pour éviter la récurrence</li>
                        </ul>
                    </div>
                    
                    <!-- Actions -->
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            ✅ Enregistrer les Modifications
                        </button>
                        <a href="/intervention/pages/interventions/view.php?id=<?= $interventionId ?>" class="btn btn-secondary">
                            ❌ Annuler
                        </a>
                        <a href="/intervention/pages/interventions/complete.php?id=<?= $interventionId ?>" class="btn btn-success">
                            🏁 Terminer l'Intervention
                        </a>
                    </div>
                </form>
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
        
        // Auto-resize textareas
        document.querySelectorAll('textarea').forEach(function(textarea) {
            textarea.addEventListener('input', function() {
                this.style.height = 'auto';
                this.style.height = this.scrollHeight + 'px';
            });
        });
    </script>
</body>
</html>

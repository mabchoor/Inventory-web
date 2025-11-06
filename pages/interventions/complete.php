<?php
/**
 * Terminer une Intervention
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

// Calculer le temps réel
$dureeIntervention = null;
$tempsReelHeures = 0;
if ($intervention['date_debut']) {
    $dateDebut = new DateTime($intervention['date_debut']);
    $dateFin = new DateTime();
    $dureeIntervention = $dateDebut->diff($dateFin);
    $tempsReelHeures = ($dureeIntervention->days * 24) + $dureeIntervention->h + ($dureeIntervention->i / 60);
    $tempsReelHeures = round($tempsReelHeures, 2);
}

$errors = [];
$formData = [
    'temps_reel_heures' => $tempsReelHeures,
    'actions_realisees' => $intervention['actions_realisees'] ?? '',
    'materiel_utilise' => $intervention['materiel_utilise'] ?? '',
    'commentaire_technicien' => $intervention['commentaire_technicien'] ?? '',
    'resolution' => '',
    'satisfaction_technicien' => 4
];

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Valider le token CSRF
    if (!isset($_POST['csrf_token']) || !validateCSRFToken($_POST['csrf_token'])) {
        $errors[] = 'Token de sécurité invalide. Veuillez réessayer.';
    } else {
        // Récupérer et nettoyer les données
        $formData = [
            'temps_reel_heures' => (float)($_POST['temps_reel_heures'] ?? 0),
            'actions_realisees' => sanitizeInput($_POST['actions_realisees'] ?? ''),
            'materiel_utilise' => sanitizeInput($_POST['materiel_utilise'] ?? ''),
            'commentaire_technicien' => sanitizeInput($_POST['commentaire_technicien'] ?? ''),
            'resolution' => sanitizeInput($_POST['resolution'] ?? ''),
            'satisfaction_technicien' => (int)($_POST['satisfaction_technicien'] ?? 4),
            'user_id' => $user['ID_User']
        ];
        
        // Validation
        if ($formData['temps_reel_heures'] <= 0) {
            $errors[] = 'Le temps réel doit être supérieur à 0.';
        }
        
        if (empty($formData['actions_realisees'])) {
            $errors[] = 'Les actions réalisées sont obligatoires.';
        }
        
        if (empty($formData['resolution'])) {
            $errors[] = 'La description de la résolution est obligatoire.';
        }
        
        // Si pas d'erreurs, terminer l'intervention
        if (empty($errors)) {
            try {
                $success = $interventionModel->completeIntervention($interventionId, $formData);
                
                if ($success) {
                    setFlashMessage('success', 'L\'intervention a été terminée avec succès. La demande est maintenant résolue.');
                    redirect('/intervention/pages/interventions/view.php?id=' . $interventionId);
                } else {
                    $errors[] = 'Erreur lors de la finalisation de l\'intervention. Veuillez réessayer.';
                }
            } catch (Exception $e) {
                $errors[] = 'Erreur: ' . $e->getMessage();
                logMessage('error', 'Error completing intervention', ['user_id' => $user['ID_User'], 'intervention_id' => $interventionId, 'error' => $e->getMessage()]);
            }
        }
    }
}

$pageTitle = 'Terminer l\'Intervention #' . $interventionId;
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
                
                <!-- Résumé de l'Intervention -->
                <div class="card">
                    <div class="card-header">
                        <h3>📋 Résumé de l'Intervention</h3>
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
                                        <td><strong>Durée:</strong></td>
                                        <td>
                                            <?php if ($dureeIntervention): ?>
                                                <?php if ($dureeIntervention->days > 0): ?>
                                                    <?= $dureeIntervention->days ?>j 
                                                <?php endif; ?>
                                                <?= $dureeIntervention->h ?>h <?= $dureeIntervention->i ?>min
                                            <?php endif; ?>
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
                                        <td><strong>Temps Estimé:</strong></td>
                                        <td><?= $intervention['temps_estime_heures'] ?>h</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Temps Calculé:</strong></td>
                                        <td><?= $tempsReelHeures ?>h</td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Formulaire de Finalisation -->
                <form method="POST" action="" class="form-card">
                    <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                    
                    <div class="form-card-header">
                        <h3>🏁 Finaliser l'Intervention</h3>
                        <p>Complétez les informations finales pour terminer cette intervention.</p>
                    </div>
                    
                    <div class="form-group">
                        <label for="temps_reel_heures" class="required">Temps Réel (en heures)</label>
                        <input type="number" id="temps_reel_heures" name="temps_reel_heures" class="form-control" 
                               value="<?= e($formData['temps_reel_heures']) ?>" required
                               min="0.1" max="100" step="0.1">
                        <small class="form-text">Temps réellement passé sur cette intervention (calculé automatiquement)</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="actions_realisees" class="required">Actions Réalisées (Résumé Final)</label>
                        <textarea id="actions_realisees" name="actions_realisees" class="form-control" required rows="4"
                                  placeholder="Résumez toutes les actions effectuées pour résoudre le problème..."><?= e($formData['actions_realisees']) ?></textarea>
                        <small class="form-text">Description complète de toutes les étapes de résolution</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="resolution" class="required">Description de la Résolution</label>
                        <textarea id="resolution" name="resolution" class="form-control" required rows="4"
                                  placeholder="Expliquez comment le problème a été résolu et quelle était la cause..."><?= e($formData['resolution']) ?></textarea>
                        <small class="form-text">Explication claire de la solution apportée</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="materiel_utilise">Matériel Utilisé (Final)</label>
                        <textarea id="materiel_utilise" name="materiel_utilise" class="form-control" rows="3"
                                  placeholder="Liste complète du matériel, pièces, outils utilisés..."><?= e($formData['materiel_utilise']) ?></textarea>
                        <small class="form-text">Important pour la traçabilité et la facturation</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="commentaire_technicien">Commentaires et Recommandations</label>
                        <textarea id="commentaire_technicien" name="commentaire_technicien" class="form-control" rows="4"
                                  placeholder="Recommandations pour éviter la récurrence, observations importantes..."><?= e($formData['commentaire_technicien']) ?></textarea>
                        <small class="form-text">Conseils pour le demandeur et notes pour les futures interventions</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="satisfaction_technicien">Évaluation de l'Intervention</label>
                        <select id="satisfaction_technicien" name="satisfaction_technicien" class="form-control">
                            <option value="5" <?= $formData['satisfaction_technicien'] == 5 ? 'selected' : '' ?>>5 - Excellente (résolution complète, aucun problème)</option>
                            <option value="4" <?= $formData['satisfaction_technicien'] == 4 ? 'selected' : '' ?>>4 - Bonne (résolution satisfaisante)</option>
                            <option value="3" <?= $formData['satisfaction_technicien'] == 3 ? 'selected' : '' ?>>3 - Correcte (résolution avec quelques difficultés)</option>
                            <option value="2" <?= $formData['satisfaction_technicien'] == 2 ? 'selected' : '' ?>>2 - Difficile (résolution partielle ou complexe)</option>
                            <option value="1" <?= $formData['satisfaction_technicien'] == 1 ? 'selected' : '' ?>>1 - Problématique (résolution incomplète)</option>
                        </select>
                        <small class="form-text">Votre évaluation de la qualité de cette intervention</small>
                    </div>
                    
                    <div class="alert alert-success">
                        <h5>✅ Finalisation</h5>
                        <p>En terminant cette intervention :</p>
                        <ul>
                            <li>Le statut de la demande passera à "Terminée"</li>
                            <li>L'heure de fin sera enregistrée automatiquement</li>
                            <li>Le demandeur sera notifié de la résolution</li>
                            <li>L'intervention ne pourra plus être modifiée</li>
                        </ul>
                    </div>
                    
                    <!-- Actions -->
                    <div class="form-actions">
                        <button type="submit" class="btn btn-success" onclick="return confirm('Êtes-vous sûr de vouloir terminer cette intervention ? Cette action est irréversible.')">
                            🏁 Terminer l'Intervention
                        </button>
                        <a href="/intervention/pages/interventions/view.php?id=<?= $interventionId ?>" class="btn btn-secondary">
                            ❌ Annuler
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

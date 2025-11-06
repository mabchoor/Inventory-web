<?php
/**
 * Mettre en Pause une Intervention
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

// Calculer la durée actuelle
$dureeIntervention = null;
$tempsEcouleHeures = 0;
if ($intervention['date_debut']) {
    $dateDebut = new DateTime($intervention['date_debut']);
    $dateFin = new DateTime();
    $dureeIntervention = $dateDebut->diff($dateFin);
    $tempsEcouleHeures = ($dureeIntervention->days * 24) + $dureeIntervention->h + ($dureeIntervention->i / 60);
    $tempsEcouleHeures = round($tempsEcouleHeures, 2);
}

$errors = [];
$formData = [
    'raison_pause' => '',
    'commentaire_pause' => ''
];

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Valider le token CSRF
    if (!isset($_POST['csrf_token']) || !validateCSRFToken($_POST['csrf_token'])) {
        $errors[] = 'Token de sécurité invalide. Veuillez réessayer.';
    } else {
        // Récupérer et nettoyer les données
        $formData = [
            'raison_pause' => sanitizeInput($_POST['raison_pause'] ?? ''),
            'commentaire_pause' => sanitizeInput($_POST['commentaire_pause'] ?? '')
        ];
        
        // Validation
        if (empty($formData['raison_pause'])) {
            $errors[] = 'La raison de la pause est obligatoire.';
        }
        
        // Si pas d'erreurs, mettre en pause l'intervention
        if (empty($errors)) {
            try {
                $reasonText = $formData['raison_pause'];
                if (!empty($formData['commentaire_pause'])) {
                    $reasonText .= " - " . $formData['commentaire_pause'];
                }
                
                $success = $interventionModel->pauseIntervention($interventionId, $reasonText);
                
                if ($success) {
                    setFlashMessage('success', 'L\'intervention a été mise en pause. Vous pouvez la reprendre à tout moment.');
                    redirect('/intervention/pages/interventions/view.php?id=' . $interventionId);
                } else {
                    $errors[] = 'Erreur lors de la mise en pause de l\'intervention. Veuillez réessayer.';
                }
            } catch (Exception $e) {
                $errors[] = 'Erreur: ' . $e->getMessage();
                logMessage('error', 'Error pausing intervention', ['user_id' => $user['ID_User'], 'intervention_id' => $interventionId, 'error' => $e->getMessage()]);
            }
        }
    }
}

$pageTitle = 'Mettre en Pause l\'Intervention #' . $interventionId;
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
                        <h3>⏸️ Intervention en Cours</h3>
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
                                        <td><strong>Temps Écoulé:</strong></td>
                                        <td>
                                            <span id="temps-ecoule">
                                                <?php if ($dureeIntervention): ?>
                                                    <?php if ($dureeIntervention->days > 0): ?>
                                                        <?= $dureeIntervention->days ?>j
                                                    <?php endif; ?>
                                                    <?= $dureeIntervention->h ?>h <?= $dureeIntervention->i ?>min
                                                <?php endif; ?>
                                            </span>
                                            <br><small class="text-muted">(<span id="temps-total"><?= $tempsEcouleHeures ?></span>h au total)</small>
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
                                        <td>
                                            <?= $intervention['temps_estime_heures'] ?>h
                                            <?php if ($intervention['temps_estime_heures'] && $tempsEcouleHeures): ?>
                                                <?php $pourcentage = ($tempsEcouleHeures / $intervention['temps_estime_heures']) * 100; ?>
                                                <br><small class="text-muted">
                                                    Progression: <?= round($pourcentage, 1) ?>%
                                                </small>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Formulaire de Pause -->
                <form method="POST" action="" class="form-card">
                    <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                    
                    <div class="form-card-header">
                        <h3>⏸️ Mettre en Pause l'Intervention</h3>
                        <p>Indiquez la raison de la pause pour assurer un bon suivi de l'intervention.</p>
                    </div>
                    
                    <div class="form-group">
                        <label for="raison_pause" class="required">Raison de la Pause</label>
                        <select id="raison_pause" name="raison_pause" class="form-control" required>
                            <option value="">Sélectionnez une raison</option>
                            <option value="Pause déjeuner" <?= $formData['raison_pause'] == 'Pause déjeuner' ? 'selected' : '' ?>>🍽️ Pause déjeuner</option>
                            <option value="Réunion urgente" <?= $formData['raison_pause'] == 'Réunion urgente' ? 'selected' : '' ?>>👥 Réunion urgente</option>
                            <option value="Autre intervention prioritaire" <?= $formData['raison_pause'] == 'Autre intervention prioritaire' ? 'selected' : '' ?>>🚨 Autre intervention prioritaire</option>
                            <option value="Attente de pièces" <?= $formData['raison_pause'] == 'Attente de pièces' ? 'selected' : '' ?>>📦 Attente de pièces/matériel</option>
                            <option value="Attente validation" <?= $formData['raison_pause'] == 'Attente validation' ? 'selected' : '' ?>>✅ Attente de validation</option>
                            <option value="Problème technique" <?= $formData['raison_pause'] == 'Problème technique' ? 'selected' : '' ?>>⚠️ Problème technique complexe</option>
                            <option value="Fin de journée" <?= $formData['raison_pause'] == 'Fin de journée' ? 'selected' : '' ?>>🌅 Fin de journée</option>
                            <option value="Demandeur absent" <?= $formData['raison_pause'] == 'Demandeur absent' ? 'selected' : '' ?>>👤 Demandeur absent</option>
                            <option value="Autre" <?= $formData['raison_pause'] == 'Autre' ? 'selected' : '' ?>>🔧 Autre raison</option>
                        </select>
                        <small class="form-text">Sélectionnez la raison principale de la pause</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="commentaire_pause">Commentaire Détaillé (optionnel)</label>
                        <textarea id="commentaire_pause" name="commentaire_pause" class="form-control" rows="3"
                                  placeholder="Ajoutez des détails sur la raison de la pause, durée estimée, prochaines étapes..."><?= e($formData['commentaire_pause']) ?></textarea>
                        <small class="form-text">Informations supplémentaires pour faciliter la reprise</small>
                    </div>
                    
                    <div class="alert alert-warning">
                        <h5>⏸️ Information sur la Pause</h5>
                        <p>En mettant cette intervention en pause :</p>
                        <ul>
                            <li>Le statut passera à "En pause"</li>
                            <li>Le temps écoulé sera conservé (<?= $tempsEcouleHeures ?>h actuellement)</li>
                            <li>Vous pourrez reprendre l'intervention à tout moment</li>
                            <li>La raison de la pause sera enregistrée dans l'historique</li>
                            <li>Le demandeur pourra voir que l'intervention est temporairement suspendue</li>
                        </ul>
                    </div>
                    
                    <!-- Actions -->
                    <div class="form-actions">
                        <button type="submit" class="btn btn-warning">
                            ⏸️ Mettre en Pause
                        </button>
                        <a href="/intervention/pages/interventions/view.php?id=<?= $interventionId ?>" class="btn btn-secondary">
                            ❌ Annuler
                        </a>
                        <a href="/intervention/pages/interventions/update.php?id=<?= $interventionId ?>" class="btn btn-primary">
                            ✏️ Mettre à jour avant pause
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
        
        // Auto-resize textarea
        document.getElementById('commentaire_pause').addEventListener('input', function() {
            this.style.height = 'auto';
            this.style.height = this.scrollHeight + 'px';
        });
        
        // Show/hide comment field based on selection
        document.getElementById('raison_pause').addEventListener('change', function() {
            const commentField = document.getElementById('commentaire_pause');
            const commentGroup = commentField.closest('.form-group');

            if (this.value === 'Autre' || this.value === 'Problème technique') {
                commentGroup.style.display = 'block';
                commentField.focus();
            }
        });

        // Real-time elapsed time update
        const startTime = new Date('<?= date('c', strtotime($intervention['date_debut'])) ?>');

        function updateElapsedTime() {
            const now = new Date();
            const elapsedMs = now - startTime;

            // Calculate elapsed time
            const elapsedMinutes = Math.floor(elapsedMs / (1000 * 60));
            const elapsedHours = Math.floor(elapsedMinutes / 60);
            const remainingMinutes = elapsedMinutes % 60;
            const elapsedDays = Math.floor(elapsedHours / 24);
            const remainingHours = elapsedHours % 24;

            // Format elapsed time display
            let elapsedText = '';
            if (elapsedDays > 0) {
                elapsedText += elapsedDays + 'j ';
            }
            elapsedText += remainingHours + 'h ' + remainingMinutes + 'min';

            // Calculate total hours
            const totalHours = (elapsedHours + (remainingMinutes / 60)).toFixed(2);

            // Update displays
            document.getElementById('temps-ecoule').textContent = elapsedText;
            document.getElementById('temps-total').textContent = totalHours;
        }

        // Update immediately and every minute
        updateElapsedTime();
        setInterval(updateElapsedTime, 60000);

        // Update when page becomes visible
        document.addEventListener('visibilitychange', function() {
            if (!document.hidden) {
                updateElapsedTime();
            }
        });
    </script>
</body>
</html>

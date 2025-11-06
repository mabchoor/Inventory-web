<?php
/**
 * Affichage d'une Intervention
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

// Calculer la durée
$dureeIntervention = null;
if ($intervention['date_debut']) {
    $dateDebut = new DateTime($intervention['date_debut']);
    $dateFin = $intervention['date_fin'] ? new DateTime($intervention['date_fin']) : new DateTime();
    $dureeIntervention = $dateDebut->diff($dateFin);
}

$pageTitle = 'Intervention #' . $interventionId;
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
                    <a href="/intervention/pages/interventions/index.php" class="btn btn-secondary">
                        ← Retour aux Interventions
                    </a>
                    
                    <?php if ($intervention['statut_intervention'] === 'En cours'): ?>
                        <a href="/intervention/pages/interventions/update.php?id=<?= $interventionId ?>" class="btn btn-primary">
                            ✏️ Mettre à jour
                        </a>
                        <a href="/intervention/pages/interventions/pause.php?id=<?= $interventionId ?>" class="btn btn-warning">
                            ⏸️ Mettre en pause
                        </a>
                        <a href="/intervention/pages/interventions/complete.php?id=<?= $interventionId ?>" class="btn btn-success">
                            ✅ Terminer
                        </a>
                    <?php elseif ($intervention['statut_intervention'] === 'En pause'): ?>
                        <a href="/intervention/pages/interventions/resume.php?id=<?= $interventionId ?>" class="btn btn-warning">
                            ▶️ Reprendre
                        </a>
                    <?php endif; ?>
                </div>
                
                <!-- Informations Principales -->
                <div class="card">
                    <div class="card-header">
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <h3>🔧 <?= e($intervention['demande_titre']) ?></h3>
                            <div>
                                <span class="badge" style="background-color: 
                                    <?= $intervention['statut_intervention'] === 'En cours' ? '#ffc107' : 
                                        ($intervention['statut_intervention'] === 'Terminée' ? '#28a745' : '#6c757d') ?>">
                                    <?= e($intervention['statut_intervention']) ?>
                                </span>
                                <span class="badge" style="background-color: <?= $intervention['couleur_gravite'] ?>; margin-left: 0.5rem;">
                                    <?= e($intervention['nom_gravite']) ?>
                                </span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="card-body">
                        <div class="form-row">
                            <div class="form-col-6">
                                <h4>Informations sur l'Intervention</h4>
                                <table class="table">
                                    <tr>
                                        <td><strong>N° Intervention:</strong></td>
                                        <td>#<?= $intervention['ID_Intervention'] ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>N° Demande:</strong></td>
                                        <td>
                                            <a href="/intervention/pages/requests/view.php?id=<?= $intervention['ID_Demande'] ?>">
                                                #<?= $intervention['ID_Demande'] ?>
                                            </a>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td><strong>Statut:</strong></td>
                                        <td>
                                            <span class="badge" style="background-color: 
                                                <?= $intervention['statut_intervention'] === 'En cours' ? '#ffc107' : 
                                                    ($intervention['statut_intervention'] === 'Terminée' ? '#28a745' : '#6c757d') ?>">
                                                <?= e($intervention['statut_intervention']) ?>
                                            </span>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td><strong>Date Début:</strong></td>
                                        <td><?= formatDateTime($intervention['date_debut']) ?></td>
                                    </tr>
                                    <?php if ($intervention['date_fin']): ?>
                                    <tr>
                                        <td><strong>Date Fin:</strong></td>
                                        <td><?= formatDateTime($intervention['date_fin']) ?></td>
                                    </tr>
                                    <?php endif; ?>
                                    <tr>
                                        <td><strong>Temps Estimé:</strong></td>
                                        <td><?= $intervention['temps_estime_heures'] ? $intervention['temps_estime_heures'] . 'h' : 'Non estimé' ?></td>
                                    </tr>
                                    <?php if ($intervention['temps_reel_heures']): ?>
                                    <tr>
                                        <td><strong>Temps Réel:</strong></td>
                                        <td><?= $intervention['temps_reel_heures'] ?>h</td>
                                    </tr>
                                    <?php endif; ?>
                                    <?php if ($dureeIntervention): ?>
                                    <tr>
                                        <td><strong>Durée:</strong></td>
                                        <td>
                                            <?php if ($dureeIntervention->days > 0): ?>
                                                <?= $dureeIntervention->days ?>j 
                                            <?php endif; ?>
                                            <?= $dureeIntervention->h ?>h <?= $dureeIntervention->i ?>min
                                        </td>
                                    </tr>
                                    <?php endif; ?>
                                </table>
                            </div>
                            
                            <div class="form-col-6">
                                <h4>Informations sur la Demande</h4>
                                <table class="table">
                                    <tr>
                                        <td><strong>Type:</strong></td>
                                        <td><?= e($intervention['type_materiel']) ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Localisation:</strong></td>
                                        <td><?= e($intervention['localisation']) ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Demandeur:</strong></td>
                                        <td>
                                            <?= e($intervention['demandeur_prenom'] . ' ' . $intervention['demandeur_nom']) ?><br>
                                            <small class="text-muted"><?= e($intervention['demandeur_email']) ?></small>
                                            <?php if ($intervention['demandeur_telephone']): ?>
                                                <br><small class="text-muted">📞 <?= e($intervention['demandeur_telephone']) ?></small>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td><strong>Département:</strong></td>
                                        <td><?= e($intervention['nom_departement']) ?></td>
                                    </tr>
                                    <?php if ($intervention['numero_inventaire']): ?>
                                    <tr>
                                        <td><strong>N° Inventaire:</strong></td>
                                        <td><?= e($intervention['numero_inventaire']) ?></td>
                                    </tr>
                                    <?php endif; ?>
                                </table>
                            </div>
                        </div>
                        
                        <div style="margin-top: 2rem;">
                            <h4>Description du Problème (Demande)</h4>
                            <div class="alert alert-info">
                                <?= nl2br(e($intervention['demande_description'])) ?>
                            </div>
                        </div>
                        
                        <?php if ($intervention['actions_realisees'] && strpos($intervention['actions_realisees'], 'Analyse initiale:') !== false): ?>
                        <div style="margin-top: 2rem;">
                            <h4>Analyse Initiale (Technicien)</h4>
                            <div class="alert alert-warning">
                                <?= nl2br(e($intervention['actions_realisees'])) ?>
                            </div>
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($intervention['actions_realisees']): ?>
                        <div style="margin-top: 2rem;">
                            <h4>Actions Réalisées</h4>
                            <div class="alert alert-success">
                                <?= nl2br(e($intervention['actions_realisees'])) ?>
                            </div>
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($intervention['materiel_utilise']): ?>
                        <div style="margin-top: 2rem;">
                            <h4>Matériel Utilisé</h4>
                            <div class="alert alert-secondary">
                                <?= nl2br(e($intervention['materiel_utilise'])) ?>
                            </div>
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($intervention['commentaire_technicien']): ?>
                        <div style="margin-top: 2rem;">
                            <h4>Commentaires du Technicien</h4>
                            <div class="alert alert-primary">
                                <?= nl2br(e($intervention['commentaire_technicien'])) ?>
                            </div>
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($intervention['resolution']): ?>
                        <div style="margin-top: 2rem;">
                            <h4>Résolution</h4>
                            <div class="alert alert-success">
                                <?= nl2br(e($intervention['resolution'])) ?>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Progression -->
                <?php if ($intervention['statut_intervention'] === 'En cours'): ?>
                <div class="card">
                    <div class="card-header">
                        <h3>📊 Progression de l'Intervention</h3>
                    </div>
                    <div class="card-body">
                        <div class="progress-info">
                            <p><strong>Temps écoulé:</strong>
                                <span id="temps-ecoule">
                                    <?php if ($dureeIntervention): ?>
                                        <?php if ($dureeIntervention->days > 0): ?>
                                            <?= $dureeIntervention->days ?>j
                                        <?php endif; ?>
                                        <?= $dureeIntervention->h ?>h <?= $dureeIntervention->i ?>min
                                    <?php else: ?>
                                        Non calculé
                                    <?php endif; ?>
                                </span>
                            </p>

                            <?php if ($intervention['temps_estime_heures']): ?>
                                <?php
                                $tempsEcouleHeures = 0;
                                if ($dureeIntervention) {
                                    $tempsEcouleHeures = ($dureeIntervention->days * 24) + $dureeIntervention->h + ($dureeIntervention->i / 60);
                                }
                                $pourcentage = min(100, ($tempsEcouleHeures / $intervention['temps_estime_heures']) * 100);
                                ?>
                                <p><strong>Progression estimée:</strong> <span id="progression-pourcentage"><?= round($pourcentage, 1) ?>%</span></p>
                                <div class="progress" style="height: 20px; background-color: #e9ecef; border-radius: 10px; overflow: hidden;">
                                    <div id="progress-bar" class="progress-bar" style="width: <?= $pourcentage ?>%; background-color:
                                        <?= $pourcentage < 50 ? '#28a745' : ($pourcentage < 80 ? '#ffc107' : '#dc3545') ?>;
                                        height: 100%; transition: width 0.3s ease;">
                                    </div>
                                </div>
                                <small class="text-muted">
                                    Temps estimé: <?= $intervention['temps_estime_heures'] ?>h
                                    <span id="depassement-info">
                                        <?php if ($pourcentage > 100): ?>
                                            <span style="color: #dc3545;"> - Dépassement de <?= round($pourcentage - 100, 1) ?>%</span>
                                        <?php endif; ?>
                                    </span>
                                </small>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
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
        
        // Real-time progress tracking for ongoing interventions
        <?php if ($intervention['statut_intervention'] === 'En cours'): ?>

        // Store start time and estimated time
        const startTime = new Date('<?= date('c', strtotime($intervention['date_debut'])) ?>');
        const estimatedHours = <?= $intervention['temps_estime_heures'] ?? 0 ?>;

        function updateProgress() {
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

            // Update elapsed time display
            document.getElementById('temps-ecoule').textContent = elapsedText;

            // Calculate and update progress if estimated time exists
            if (estimatedHours > 0) {
                const elapsedHoursDecimal = elapsedHours + (remainingMinutes / 60);
                const percentage = Math.min(100, (elapsedHoursDecimal / estimatedHours) * 100);

                // Update percentage display
                document.getElementById('progression-pourcentage').textContent = percentage.toFixed(1) + '%';

                // Update progress bar
                const progressBar = document.getElementById('progress-bar');
                progressBar.style.width = percentage + '%';

                // Update progress bar color based on percentage
                if (percentage < 50) {
                    progressBar.style.backgroundColor = '#28a745'; // Green
                } else if (percentage < 80) {
                    progressBar.style.backgroundColor = '#ffc107'; // Yellow
                } else {
                    progressBar.style.backgroundColor = '#dc3545'; // Red
                }

                // Update overtime information
                const depassementInfo = document.getElementById('depassement-info');
                if (percentage > 100) {
                    const overtime = percentage - 100;
                    depassementInfo.innerHTML = '<span style="color: #dc3545;"> - Dépassement de ' + overtime.toFixed(1) + '%</span>';
                } else {
                    depassementInfo.innerHTML = '';
                }
            }
        }

        // Update immediately
        updateProgress();

        // Update every minute
        setInterval(updateProgress, 60000);

        // Update when page becomes visible (tab switching)
        document.addEventListener('visibilitychange', function() {
            if (!document.hidden) {
                updateProgress();
            }
        });

        <?php endif; ?>
    </script>
</body>
</html>

<?php
/**
 * Démarrer une Intervention
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/models/User.php';
require_once __DIR__ . '/../../includes/models/Intervention.php';
require_once __DIR__ . '/../../includes/models/Demande.php';

// Vérifier l'authentification et les permissions
requireAuth();
requirePermission('update_interventions');

$user = getCurrentUser();
$userModel = new User();
$interventionModel = new Intervention();
$demandeModel = new Demande();

// Obtenir le profil complet de l'utilisateur
$userProfile = $userModel->getUserProfile($user['ID_User']);

if (!$userProfile || !isset($userProfile['profile']['ID_Technicien'])) {
    setFlashMessage('error', 'Profil technicien non trouvé.');
    redirect('/intervention/pages/dashboard/index.php');
}

$technicianId = $userProfile['profile']['ID_Technicien'];

// Obtenir l'ID de la demande
$requestId = (int)($_GET['request_id'] ?? 0);

if (!$requestId) {
    setFlashMessage('error', 'Demande non trouvée.');
    redirect('/intervention/pages/interventions/index.php');
}

// Obtenir les détails de la demande
$request = $demandeModel->getRequestDetails($requestId);

if (!$request) {
    setFlashMessage('error', 'Demande non trouvée.');
    redirect('/intervention/pages/interventions/index.php');
}

// Vérifier que la demande est assignée à ce technicien
if ($request['ID_Technicien'] != $technicianId) {
    setFlashMessage('error', 'Cette demande ne vous est pas assignée.');
    redirect('/intervention/pages/interventions/index.php');
}

// Vérifier que la demande n'a pas déjà une intervention en cours
if ($request['nom_statut'] !== 'Assignée') {
    setFlashMessage('error', 'Cette demande a déjà une intervention en cours ou est terminée.');
    redirect('/intervention/pages/interventions/index.php');
}

$errors = [];
$formData = [
    'temps_estime_heures' => '',
    'description_probleme' => ''
];

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Valider le token CSRF
    if (!isset($_POST['csrf_token']) || !validateCSRFToken($_POST['csrf_token'])) {
        $errors[] = 'Token de sécurité invalide. Veuillez réessayer.';
    } else {
        // Récupérer et nettoyer les données
        $formData = [
            'temps_estime_heures' => (float)($_POST['temps_estime_heures'] ?? 0),
            'description_probleme' => sanitizeInput($_POST['analyse_initiale'] ?? '')
        ];

        // Validation
        if ($formData['temps_estime_heures'] <= 0) {
            $errors[] = 'Le temps estimé doit être supérieur à 0.';
        }

        if (empty($formData['description_probleme'])) {
            $errors[] = 'L\'analyse initiale est obligatoire.';
        }
        
        // Si pas d'erreurs, démarrer l'intervention
        if (empty($errors)) {
            try {
                $formData['user_id'] = $user['ID_User'];
                
                $interventionId = $interventionModel->startIntervention($requestId, $technicianId, $formData);
                
                if ($interventionId) {
                    setFlashMessage('success', 'Intervention démarrée avec succès. Numéro d\'intervention: #' . $interventionId);
                    redirect('/intervention/pages/interventions/view.php?id=' . $interventionId);
                } else {
                    $errors[] = 'Erreur lors du démarrage de l\'intervention. Veuillez réessayer.';
                }
            } catch (Exception $e) {
                $errors[] = 'Erreur: ' . $e->getMessage();
                logMessage('error', 'Error starting intervention', ['user_id' => $user['ID_User'], 'request_id' => $requestId, 'error' => $e->getMessage()]);
            }
        }
    }
}

$pageTitle = 'Démarrer l\'Intervention - Demande #' . $requestId;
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
                
                <!-- Informations sur la Demande -->
                <div class="card">
                    <div class="card-header">
                        <h3>📋 Informations sur la Demande</h3>
                    </div>
                    <div class="card-body">
                        <div class="form-row">
                            <div class="form-col-6">
                                <table class="table">
                                    <tr>
                                        <td><strong>Numéro:</strong></td>
                                        <td>#<?= $request['ID_Demande'] ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Titre:</strong></td>
                                        <td><?= e($request['titre']) ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Type:</strong></td>
                                        <td><?= e($request['type_materiel']) ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Priorité:</strong></td>
                                        <td>
                                            <span class="badge" style="background-color: <?= $request['couleur_gravite'] ?>">
                                                <?= e($request['nom_gravite']) ?>
                                            </span>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td><strong>Localisation:</strong></td>
                                        <td><?= e($request['localisation']) ?></td>
                                    </tr>
                                </table>
                            </div>
                            
                            <div class="form-col-6">
                                <table class="table">
                                    <tr>
                                        <td><strong>Demandeur:</strong></td>
                                        <td>
                                            <?= e($request['demandeur_prenom'] . ' ' . $request['demandeur_nom']) ?><br>
                                            <small class="text-muted"><?= e($request['demandeur_email']) ?></small>
                                            <?php if ($request['demandeur_telephone']): ?>
                                                <br><small class="text-muted">📞 <?= e($request['demandeur_telephone']) ?></small>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td><strong>Département:</strong></td>
                                        <td><?= e($request['nom_departement']) ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Date Création:</strong></td>
                                        <td><?= formatDateTime($request['date_creation']) ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Date Assignation:</strong></td>
                                        <td><?= formatDateTime($request['date_assignation']) ?></td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                        
                        <div style="margin-top: 1rem;">
                            <h4>Description du Problème</h4>
                            <div class="alert alert-info">
                                <?= nl2br(e($request['description'])) ?>
                            </div>
                        </div>
                        
                        <?php if ($request['materiel_concerne'] || $request['numero_inventaire']): ?>
                        <div style="margin-top: 1rem;">
                            <h4>Informations sur le Matériel</h4>
                            <table class="table">
                                <?php if ($request['numero_inventaire']): ?>
                                <tr>
                                    <td><strong>N° Inventaire:</strong></td>
                                    <td><?= e($request['numero_inventaire']) ?></td>
                                </tr>
                                <?php endif; ?>
                                <?php if ($request['materiel_concerne']): ?>
                                <tr>
                                    <td><strong>Description:</strong></td>
                                    <td><?= nl2br(e($request['materiel_concerne'])) ?></td>
                                </tr>
                                <?php endif; ?>
                            </table>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Formulaire de Démarrage -->
                <form method="POST" action="" class="form-card">
                    <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                    
                    <div class="form-card-header">
                        <h3>🚀 Démarrer l'Intervention</h3>
                        <p>Remplissez les informations pour démarrer votre intervention sur cette demande.</p>
                    </div>
                    
                    <div class="form-group">
                        <label for="temps_estime_heures" class="required">Temps Estimé (en heures)</label>
                        <input type="number" id="temps_estime_heures" name="temps_estime_heures" class="form-control" 
                               value="<?= e($formData['temps_estime_heures']) ?>" required
                               min="0.5" max="40" step="0.5"
                               placeholder="Ex: 2.5">
                        <small class="form-text">Estimation du temps nécessaire pour résoudre le problème</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="analyse_initiale" class="required">Analyse Initiale du Problème</label>
                        <textarea id="analyse_initiale" name="analyse_initiale" class="form-control" required
                                  placeholder="Décrivez votre première analyse du problème, les vérifications que vous allez effectuer..."><?= e($formData['description_probleme']) ?></textarea>
                        <small class="form-text">Cette information sera enregistrée dans les actions réalisées</small>
                    </div>
                    
                    <div class="alert alert-info">
                        <h5>ℹ️ Information</h5>
                        <p>En démarrant cette intervention :</p>
                        <ul>
                            <li>Le statut de la demande passera à "En cours"</li>
                            <li>L'heure de début sera enregistrée automatiquement</li>
                            <li>Vous pourrez mettre à jour le progrès à tout moment</li>
                            <li>Le demandeur pourra suivre l'avancement</li>
                        </ul>
                    </div>
                    
                    <!-- Actions -->
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            🚀 Démarrer l'Intervention
                        </button>
                        <a href="/intervention/pages/interventions/index.php" class="btn btn-secondary">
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
        
        // Auto-resize textarea
        document.getElementById('analyse_initiale').addEventListener('input', function() {
            this.style.height = 'auto';
            this.style.height = this.scrollHeight + 'px';
        });
    </script>
</body>
</html>

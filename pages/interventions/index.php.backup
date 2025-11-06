<?php
/**
 * Tableau de Bord des Interventions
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

// Filtres
$filters = [
    'status' => $_GET['status'] ?? '',
    'priority' => $_GET['priority'] ?? '',
    'search' => $_GET['search'] ?? ''
];

// Obtenir les interventions du technicien
$interventions = $interventionModel->getInterventionsByTechnician($technicianId, $filters);

// Obtenir les demandes assignées sans intervention
$assignedRequests = $demandeModel->getRequestsByTechnician($technicianId);
$requestsWithoutIntervention = array_filter($assignedRequests, function($request) {
    return $request['nom_statut'] === 'Assignée';
});

// Statistiques
$stats = $interventionModel->getTechnicianStats($technicianId);

$pageTitle = 'Mes Interventions';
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
                    <a href="/intervention/pages/requests/index.php" class="nav-link">
                        <span class="nav-icon">📋</span>
                        <span class="nav-text">Demandes Assignées</span>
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
                <?php if (hasFlashMessage('success')): ?>
                    <div class="alert alert-success">
                        <?= e(getFlashMessage('success')) ?>
                    </div>
                <?php endif; ?>
                
                <?php if (hasFlashMessage('error')): ?>
                    <div class="alert alert-danger">
                        <?= e(getFlashMessage('error')) ?>
                    </div>
                <?php endif; ?>
                
                <!-- Statistiques -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon">🔧</div>
                        <div class="stat-content">
                            <h3><?= $stats['total_interventions'] ?? 0 ?></h3>
                            <p>Total Interventions</p>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon">⏳</div>
                        <div class="stat-content">
                            <h3><?= $stats['en_cours'] ?? 0 ?></h3>
                            <p>En Cours</p>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon">✅</div>
                        <div class="stat-content">
                            <h3><?= $stats['terminees'] ?? 0 ?></h3>
                            <p>Terminées</p>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon">⏸️</div>
                        <div class="stat-content">
                            <h3><?= $stats['en_pause'] ?? 0 ?></h3>
                            <p>En Pause</p>
                        </div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-icon">⏱️</div>
                        <div class="stat-content">
                            <h3><?= $stats['temps_moyen'] ? round($stats['temps_moyen'], 1) . 'h' : '0h' ?></h3>
                            <p>Temps Moyen</p>
                        </div>
                    </div>
                </div>
                
                <!-- Demandes en Attente d'Intervention -->
                <?php if (!empty($requestsWithoutIntervention)): ?>
                <div class="card">
                    <div class="card-header">
                        <h3>🚀 Demandes à Démarrer (<?= count($requestsWithoutIntervention) ?>)</h3>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>N°</th>
                                        <th>Titre</th>
                                        <th>Priorité</th>
                                        <th>Demandeur</th>
                                        <th>Date Assignation</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($requestsWithoutIntervention as $request): ?>
                                        <tr>
                                            <td><strong>#<?= $request['ID_Demande'] ?></strong></td>
                                            <td>
                                                <strong><?= e($request['titre']) ?></strong>
                                                <br><small class="text-muted"><?= e($request['localisation']) ?></small>
                                            </td>
                                            <td>
                                                <span class="badge" style="background-color: <?= $request['couleur_gravite'] ?>">
                                                    <?= e($request['nom_gravite']) ?>
                                                </span>
                                            </td>
                                            <td><?= e($request['demandeur_nom'] . ' ' . $request['demandeur_prenom']) ?></td>
                                            <td><?= formatDateTime($request['date_assignation']) ?></td>
                                            <td>
                                                <a href="/intervention/pages/interventions/start.php?request_id=<?= $request['ID_Demande'] ?>" 
                                                   class="btn btn-sm btn-primary">🚀 Démarrer</a>
                                                <a href="/intervention/pages/requests/view.php?id=<?= $request['ID_Demande'] ?>" 
                                                   class="btn btn-sm btn-info">👁️ Voir</a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
                
                <!-- Interventions en Cours et Historique -->
                <div class="card">
                    <div class="card-header">
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <h3>🔧 Mes Interventions</h3>
                        </div>
                    </div>
                    
                    <div class="card-body">
                        <!-- Filtres -->
                        <form method="GET" class="filters-form" style="margin-bottom: 2rem;">
                            <div class="form-row">
                                <div class="form-col-4">
                                    <label for="search">Recherche</label>
                                    <input type="text" id="search" name="search" class="form-control" 
                                           placeholder="Titre, description..." 
                                           value="<?= e($filters['search']) ?>">
                                </div>
                                
                                <div class="form-col-4">
                                    <label for="status">Statut Intervention</label>
                                    <select id="status" name="status" class="form-control">
                                        <option value="">Tous les statuts</option>
                                        <option value="En cours" <?= $filters['status'] == 'En cours' ? 'selected' : '' ?>>En cours</option>
                                        <option value="En pause" <?= $filters['status'] == 'En pause' ? 'selected' : '' ?>>En pause</option>
                                        <option value="Terminée" <?= $filters['status'] == 'Terminée' ? 'selected' : '' ?>>Terminée</option>
                                    </select>
                                </div>
                                
                                <div class="form-col-4">
                                    <label for="priority">Priorité</label>
                                    <select id="priority" name="priority" class="form-control">
                                        <option value="">Toutes les priorités</option>
                                        <option value="1" <?= $filters['priority'] == '1' ? 'selected' : '' ?>>Faible</option>
                                        <option value="2" <?= $filters['priority'] == '2' ? 'selected' : '' ?>>Moyenne</option>
                                        <option value="3" <?= $filters['priority'] == '3' ? 'selected' : '' ?>>Élevée</option>
                                        <option value="4" <?= $filters['priority'] == '4' ? 'selected' : '' ?>>Critique</option>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="form-actions">
                                <button type="submit" class="btn btn-primary">🔍 Filtrer</button>
                                <a href="/intervention/pages/interventions/index.php" class="btn btn-secondary">🔄 Réinitialiser</a>
                            </div>
                        </form>
                        
                        <!-- Liste des Interventions -->
                        <?php if (empty($interventions)): ?>
                            <div class="alert alert-info">
                                <h4>Aucune intervention trouvée</h4>
                                <p>Vous n'avez pas encore d'intervention en cours ou terminée.</p>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>N°</th>
                                            <th>Demande</th>
                                            <th>Priorité</th>
                                            <th>Statut</th>
                                            <th>Début</th>
                                            <th>Temps Estimé</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($interventions as $intervention): ?>
                                            <tr class="<?= $intervention['statut_intervention'] === 'En cours' ? 'table-warning' : '' ?>">
                                                <td><strong>#<?= $intervention['ID_Intervention'] ?></strong></td>
                                                <td>
                                                    <strong><?= e($intervention['demande_titre']) ?></strong>
                                                    <br><small class="text-muted">Demande #<?= $intervention['ID_Demande'] ?></small>
                                                    <br><small class="text-muted"><?= e($intervention['localisation']) ?></small>
                                                </td>
                                                <td>
                                                    <span class="badge" style="background-color: <?= $intervention['couleur_gravite'] ?>">
                                                        <?= e($intervention['nom_gravite']) ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <span class="badge" style="background-color: 
                                                        <?= $intervention['statut_intervention'] === 'En cours' ? '#ffc107' : 
                                                            ($intervention['statut_intervention'] === 'Terminée' ? '#28a745' : '#6c757d') ?>">
                                                        <?= e($intervention['statut_intervention']) ?>
                                                    </span>
                                                </td>
                                                <td><?= formatDateTime($intervention['date_debut']) ?></td>
                                                <td>
                                                    <?= $intervention['temps_estime_heures'] ? $intervention['temps_estime_heures'] . 'h' : 'Non estimé' ?>
                                                </td>
                                                <td>
                                                    <a href="/intervention/pages/interventions/view.php?id=<?= $intervention['ID_Intervention'] ?>" 
                                                       class="btn btn-sm btn-info">👁️ Voir</a>
                                                    
                                                    <?php if ($intervention['statut_intervention'] === 'En cours'): ?>
                                                        <a href="/intervention/pages/interventions/update.php?id=<?= $intervention['ID_Intervention'] ?>" 
                                                           class="btn btn-sm btn-primary">✏️ Mettre à jour</a>
                                                        <a href="/intervention/pages/interventions/complete.php?id=<?= $intervention['ID_Intervention'] ?>" 
                                                           class="btn btn-sm btn-success">✅ Terminer</a>
                                                    <?php elseif ($intervention['statut_intervention'] === 'En pause'): ?>
                                                        <a href="/intervention/pages/interventions/resume.php?id=<?= $intervention['ID_Intervention'] ?>" 
                                                           class="btn btn-sm btn-warning">▶️ Reprendre</a>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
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

<?php
/**
 * Supervision des Interventions - Administration
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/models/User.php';
require_once __DIR__ . '/../../includes/models/Demande.php';
require_once __DIR__ . '/../../includes/models/Intervention.php';

// Vérifier l'authentification et les permissions
requireAuth();
if (!hasPermission('view_reports') && !hasPermission('all')) {
    setFlashMessage('error', 'Accès non autorisé.');
    redirect('/intervention/pages/dashboard/index.php');
}

$user = getCurrentUser();
$userModel = new User();
$demandeModel = new Demande();
$interventionModel = new Intervention();

// Filtres
$filters = [
    'status' => $_GET['status'] ?? '',
    'priority' => $_GET['priority'] ?? '',
    'technician' => $_GET['technician'] ?? '',
    'search' => $_GET['search'] ?? '',
    'date_range' => $_GET['date_range'] ?? ''
];

// Pagination
$page = (int)($_GET['page'] ?? 1);
$perPage = 20;

// Obtenir toutes les interventions avec filtres
$interventions = [];
$totalInterventions = 0;

try {
    $sql = "SELECT i.*, 
                   d.titre as demande_titre, d.description as demande_description,
                   d.localisation, d.numero_inventaire, d.ID_Demande,
                   tm.nom_type as type_materiel,
                   ng.nom_gravite, ng.couleur as couleur_gravite, ng.niveau,
                   sd.nom_statut as statut_demande, sd.couleur as couleur_statut,
                   u_tech.nom as technicien_nom, u_tech.prenom as technicien_prenom,
                   u_demandeur.nom as demandeur_nom, u_demandeur.prenom as demandeur_prenom,
                   dep.nom_departement
            FROM intervention i
            JOIN demande d ON i.ID_Demande = d.ID_Demande
            JOIN types_materiel tm ON d.ID_Type_Materiel = tm.ID_Type_Materiel
            JOIN niveaux_gravite ng ON d.ID_Gravite = ng.ID_Gravite
            JOIN statuts_demande sd ON d.ID_Statut = sd.ID_Statut
            JOIN technicien tech ON i.ID_Technicien = tech.ID_Technicien
            JOIN user u_tech ON tech.ID_User = u_tech.ID_User
            JOIN demandeur emp ON d.ID_Employee = emp.ID_Employee
            JOIN user u_demandeur ON emp.ID_User = u_demandeur.ID_User
            JOIN departements dep ON emp.ID_Departement = dep.ID_Departement
            WHERE 1=1";
    
    $params = [];
    
    // Appliquer les filtres
    if (!empty($filters['status']) && $filters['status'] !== '') {
        $sql .= " AND i.statut_intervention = ?";
        $params[] = $filters['status'];
    }
    
    if (!empty($filters['priority']) && $filters['priority'] !== '') {
        $sql .= " AND d.ID_Gravite = ?";
        $params[] = (int)$filters['priority'];
    }
    
    if (!empty($filters['technician']) && $filters['technician'] !== '') {
        $sql .= " AND i.ID_Technicien = ?";
        $params[] = (int)$filters['technician'];
    }
    
    if (!empty($filters['search']) && trim($filters['search']) !== '') {
        $sql .= " AND (d.titre LIKE ? OR d.description LIKE ? OR i.actions_realisees LIKE ?)";
        $searchTerm = "%" . trim($filters['search']) . "%";
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $params[] = $searchTerm;
    }
    
    if (!empty($filters['date_range']) && $filters['date_range'] !== '') {
        switch ($filters['date_range']) {
            case 'today':
                $sql .= " AND DATE(i.date_debut) = CURDATE()";
                break;
            case 'week':
                $sql .= " AND i.date_debut >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
                break;
            case 'month':
                $sql .= " AND i.date_debut >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
                break;
        }
    }
    
    // Compter le total
    $countSql = "SELECT COUNT(*) as total
                 FROM intervention i
                 JOIN demande d ON i.ID_Demande = d.ID_Demande
                 JOIN types_materiel tm ON d.ID_Type_Materiel = tm.ID_Type_Materiel
                 JOIN niveaux_gravite ng ON d.ID_Gravite = ng.ID_Gravite
                 JOIN statuts_demande sd ON d.ID_Statut = sd.ID_Statut
                 JOIN technicien tech ON i.ID_Technicien = tech.ID_Technicien
                 JOIN user u_tech ON tech.ID_User = u_tech.ID_User
                 JOIN demandeur emp ON d.ID_Employee = emp.ID_Employee
                 JOIN user u_demandeur ON emp.ID_User = u_demandeur.ID_User
                 JOIN departements dep ON emp.ID_Departement = dep.ID_Departement
                 WHERE 1=1";

    // Appliquer les mêmes filtres pour le comptage
    if (!empty($filters['status']) && $filters['status'] !== '') {
        $countSql .= " AND i.statut_intervention = ?";
    }
    if (!empty($filters['priority']) && $filters['priority'] !== '') {
        $countSql .= " AND d.ID_Gravite = ?";
    }
    if (!empty($filters['technician']) && $filters['technician'] !== '') {
        $countSql .= " AND i.ID_Technicien = ?";
    }
    if (!empty($filters['search']) && trim($filters['search']) !== '') {
        $countSql .= " AND (d.titre LIKE ? OR d.description LIKE ? OR i.actions_realisees LIKE ?)";
    }
    if (!empty($filters['date_range']) && $filters['date_range'] !== '') {
        switch ($filters['date_range']) {
            case 'today':
                $countSql .= " AND DATE(i.date_debut) = CURDATE()";
                break;
            case 'week':
                $countSql .= " AND i.date_debut >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
                break;
            case 'month':
                $countSql .= " AND i.date_debut >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
                break;
        }
    }

    $pdo = getDbConnection();
    $stmt = $pdo->prepare($countSql);
    $stmt->execute($params);
    $totalInterventions = $stmt->fetch()['total'];
    
    // Obtenir les résultats avec pagination
    $sql .= " ORDER BY ng.niveau ASC, i.date_debut DESC LIMIT ? OFFSET ?";
    $params[] = $perPage;
    $params[] = ($page - 1) * $perPage;
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $interventions = $stmt->fetchAll();
    
} catch (Exception $e) {
    logMessage('error', 'Error fetching interventions', ['error' => $e->getMessage()]);
    setFlashMessage('error', 'Erreur lors de la récupération des interventions: ' . $e->getMessage());
    error_log('Interventions error: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
}

// Obtenir la liste des techniciens pour le filtre
$technicians = [];
try {
    $technicians = $userModel->getUsersByRole('Technicien');
} catch (Exception $e) {
    logMessage('error', 'Error fetching technicians', ['error' => $e->getMessage()]);
}

// Calculer la pagination
$totalPages = ceil($totalInterventions / $perPage);

// Statistiques des interventions
$interventionStats = [
    'total' => $totalInterventions,
    'en_cours' => 0,
    'en_pause' => 0,
    'terminees' => 0,
    'temps_moyen' => 0
];

try {
    $statsSql = "SELECT 
                    SUM(CASE WHEN statut_intervention = 'En cours' THEN 1 ELSE 0 END) as en_cours,
                    SUM(CASE WHEN statut_intervention = 'En pause' THEN 1 ELSE 0 END) as en_pause,
                    SUM(CASE WHEN statut_intervention = 'Terminée' THEN 1 ELSE 0 END) as terminees,
                    AVG(temps_reel_heures) as temps_moyen
                 FROM intervention";
    
    $statsResult = $pdo->query($statsSql)->fetch();
    $interventionStats = array_merge($interventionStats, $statsResult);
    
} catch (Exception $e) {
    logMessage('error', 'Error fetching intervention stats', ['error' => $e->getMessage()]);
}

$pageTitle = 'Supervision des Interventions';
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
                    <a href="/intervention/pages/admin/index.php" class="nav-link">
                        <span class="nav-icon">⚙️</span>
                        <span class="nav-text">Administration</span>
                    </a>
                </div>
                
                <div class="nav-item">
                    <a href="/intervention/pages/admin/users.php" class="nav-link">
                        <span class="nav-icon">👥</span>
                        <span class="nav-text">Gestion Utilisateurs</span>
                    </a>
                </div>
                
                <div class="nav-item">
                    <a href="/intervention/pages/admin/requests.php" class="nav-link">
                        <span class="nav-icon">📋</span>
                        <span class="nav-text">Toutes les Demandes</span>
                    </a>
                </div>
                
                <div class="nav-item">
                    <a href="/intervention/pages/admin/interventions.php" class="nav-link active">
                        <span class="nav-icon">🔧</span>
                        <span class="nav-text">Supervision Interventions</span>
                    </a>
                </div>
                
                <div class="nav-item">
                    <a href="/intervention/pages/admin/assign.php" class="nav-link">
                        <span class="nav-icon">👨‍🔧</span>
                        <span class="nav-text">Assigner Techniciens</span>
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
                        <h1 class="page-title">🔧 Supervision des Interventions</h1>
                    </div>
                    
                    <div class="header-right">
                        <div class="user-menu">
                            <img src="<?= getUserAvatar($user) ?>" alt="Avatar" class="user-avatar">
                            <span class="user-name"><?= e($user['prenom'] . ' ' . $user['nom']) ?></span>
                            <span class="user-role"><?= e($user['role']) ?></span>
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
                
                <!-- Statistiques des Interventions -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon">🔧</div>
                        <div class="stat-content">
                            <h3><?= $interventionStats['total'] ?></h3>
                            <p>Total Interventions</p>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon">⏳</div>
                        <div class="stat-content">
                            <h3><?= $interventionStats['en_cours'] ?></h3>
                            <p>En Cours</p>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon">⏸️</div>
                        <div class="stat-content">
                            <h3><?= $interventionStats['en_pause'] ?></h3>
                            <p>En Pause</p>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon">✅</div>
                        <div class="stat-content">
                            <h3><?= $interventionStats['terminees'] ?></h3>
                            <p>Terminées</p>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon">⏱️</div>
                        <div class="stat-content">
                            <h3><?= $interventionStats['temps_moyen'] ? round($interventionStats['temps_moyen'], 1) . 'h' : '0h' ?></h3>
                            <p>Temps Moyen</p>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon">👨‍🔧</div>
                        <div class="stat-content">
                            <h3><?= count($technicians) ?></h3>
                            <p>Techniciens Actifs</p>
                        </div>
                    </div>
                </div>
                
                <!-- Actions Rapides -->
                <div class="card">
                    <div class="card-header">
                        <h3>🚀 Actions de Supervision</h3>
                    </div>
                    <div class="card-body">
                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem;">
                            <a href="/intervention/pages/admin/assign.php" class="btn btn-primary">
                                👨‍🔧 Assigner aux Techniciens
                            </a>
                            <a href="/intervention/pages/admin/requests.php?status=1" class="btn btn-warning">
                                ⏳ Demandes en Attente
                            </a>
                            <a href="/intervention/pages/admin/interventions.php?status=En cours" class="btn btn-info">
                                🔧 Interventions Actives
                            </a>
                            <a href="/intervention/pages/admin/reports.php" class="btn btn-success">
                                📊 Rapports de Performance
                            </a>
                        </div>
                    </div>
                </div>
                
                <!-- Filtres et Liste -->
                <div class="card">
                    <div class="card-header">
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <h3>🔧 Interventions (<?= $totalInterventions ?> total)</h3>
                            <div>
                                <a href="/intervention/pages/admin/assign.php" class="btn btn-primary">
                                    👨‍🔧 Assigner Techniciens
                                </a>
                            </div>
                        </div>
                    </div>
                    
                    <div class="card-body">
                        <!-- Filtres -->
                        <form method="GET" class="filters-form" style="margin-bottom: 2rem;">
                            <div class="form-row">
                                <div class="form-col-3">
                                    <label for="search">Recherche</label>
                                    <input type="text" id="search" name="search" class="form-control" 
                                           placeholder="Titre, description, actions..." 
                                           value="<?= e($filters['search']) ?>">
                                </div>
                                
                                <div class="form-col-3">
                                    <label for="status">Statut Intervention</label>
                                    <select id="status" name="status" class="form-control">
                                        <option value="">Tous les statuts</option>
                                        <option value="En cours" <?= $filters['status'] == 'En cours' ? 'selected' : '' ?>>En cours</option>
                                        <option value="En pause" <?= $filters['status'] == 'En pause' ? 'selected' : '' ?>>En pause</option>
                                        <option value="Terminée" <?= $filters['status'] == 'Terminée' ? 'selected' : '' ?>>Terminée</option>
                                        <option value="Annulée" <?= $filters['status'] == 'Annulée' ? 'selected' : '' ?>>Annulée</option>
                                    </select>
                                </div>
                                
                                <div class="form-col-3">
                                    <label for="technician">Technicien</label>
                                    <select id="technician" name="technician" class="form-control">
                                        <option value="">Tous les techniciens</option>
                                        <?php foreach ($technicians as $tech): ?>
                                            <?php 
                                            $techProfile = $userModel->getUserProfile($tech['ID_User']);
                                            $techId = $techProfile['profile']['ID_Technicien'] ?? 0;
                                            ?>
                                            <option value="<?= $techId ?>" <?= $filters['technician'] == $techId ? 'selected' : '' ?>>
                                                <?= e($tech['prenom'] . ' ' . $tech['nom']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <div class="form-col-3">
                                    <label for="date_range">Période</label>
                                    <select id="date_range" name="date_range" class="form-control">
                                        <option value="">Toutes les périodes</option>
                                        <option value="today" <?= $filters['date_range'] == 'today' ? 'selected' : '' ?>>Aujourd'hui</option>
                                        <option value="week" <?= $filters['date_range'] == 'week' ? 'selected' : '' ?>>Cette semaine</option>
                                        <option value="month" <?= $filters['date_range'] == 'month' ? 'selected' : '' ?>>Ce mois</option>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="form-actions">
                                <button type="submit" class="btn btn-primary">🔍 Filtrer</button>
                                <a href="/intervention/pages/admin/interventions.php" class="btn btn-secondary">🔄 Réinitialiser</a>
                            </div>
                        </form>
                        
                        <!-- Liste des Interventions -->
                        <?php if (empty($interventions)): ?>
                            <div class="alert alert-info">
                                <h4>Aucune intervention trouvée</h4>
                                <p>Aucune intervention ne correspond aux critères de recherche.</p>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>N°</th>
                                            <th>Demande</th>
                                            <th>Technicien</th>
                                            <th>Demandeur</th>
                                            <th>Priorité</th>
                                            <th>Statut</th>
                                            <th>Début</th>
                                            <th>Temps</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($interventions as $intervention): ?>
                                            <tr class="<?= $intervention['statut_intervention'] === 'En cours' ? 'table-warning' : 
                                                           ($intervention['statut_intervention'] === 'En pause' ? 'table-secondary' : '') ?>">
                                                <td><strong>#<?= $intervention['ID_Intervention'] ?></strong></td>
                                                <td>
                                                    <strong><?= e($intervention['demande_titre']) ?></strong>
                                                    <br><small class="text-muted">Demande #<?= $intervention['ID_Demande'] ?></small>
                                                    <br><small class="text-muted"><?= e($intervention['localisation']) ?></small>
                                                </td>
                                                <td>
                                                    <strong><?= e($intervention['technicien_prenom'] . ' ' . $intervention['technicien_nom']) ?></strong>
                                                </td>
                                                <td>
                                                    <?= e($intervention['demandeur_prenom'] . ' ' . $intervention['demandeur_nom']) ?>
                                                    <br><small class="text-muted"><?= e($intervention['nom_departement']) ?></small>
                                                </td>
                                                <td>
                                                    <span class="badge" style="background-color: <?= $intervention['couleur_gravite'] ?>">
                                                        <?= e($intervention['nom_gravite']) ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <span class="badge" style="background-color: 
                                                        <?= $intervention['statut_intervention'] === 'En cours' ? '#ffc107' : 
                                                            ($intervention['statut_intervention'] === 'En pause' ? '#6c757d' : 
                                                            ($intervention['statut_intervention'] === 'Terminée' ? '#28a745' : '#dc3545')) ?>">
                                                        <?= e($intervention['statut_intervention']) ?>
                                                    </span>
                                                </td>
                                                <td><?= formatDateTime($intervention['date_debut']) ?></td>
                                                <td>
                                                    <?php if ($intervention['temps_estime_heures']): ?>
                                                        <small>Est: <?= $intervention['temps_estime_heures'] ?>h</small><br>
                                                    <?php endif; ?>
                                                    <?php if ($intervention['temps_reel_heures']): ?>
                                                        <small>Réel: <?= $intervention['temps_reel_heures'] ?>h</small>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <a href="/intervention/pages/interventions/view.php?id=<?= $intervention['ID_Intervention'] ?>" 
                                                       class="btn btn-sm btn-info">👁️ Voir</a>
                                                    <a href="/intervention/pages/requests/view.php?id=<?= $intervention['ID_Demande'] ?>" 
                                                       class="btn btn-sm btn-secondary">📋 Demande</a>
                                                    <?php if ($intervention['statut_intervention'] === 'En cours' || $intervention['statut_intervention'] === 'En pause'): ?>
                                                        <a href="/intervention/pages/admin/reassign.php?intervention_id=<?= $intervention['ID_Intervention'] ?>" 
                                                           class="btn btn-sm btn-warning">🔄 Réassigner</a>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            
                            <!-- Pagination -->
                            <?php if ($totalPages > 1): ?>
                                <div class="pagination-wrapper">
                                    <nav aria-label="Navigation des pages">
                                        <ul class="pagination">
                                            <?php if ($page > 1): ?>
                                                <li class="page-item">
                                                    <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>">Précédent</a>
                                                </li>
                                            <?php endif; ?>
                                            
                                            <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                                                <li class="page-item <?= $i == $page ? 'active' : '' ?>">
                                                    <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>"><?= $i ?></a>
                                                </li>
                                            <?php endfor; ?>
                                            
                                            <?php if ($page < $totalPages): ?>
                                                <li class="page-item">
                                                    <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>">Suivant</a>
                                                </li>
                                            <?php endif; ?>
                                        </ul>
                                    </nav>
                                    
                                    <div class="pagination-info">
                                        Page <?= $page ?> sur <?= $totalPages ?> (<?= $totalInterventions ?> interventions au total)
                                    </div>
                                </div>
                            <?php endif; ?>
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
        
        // Auto-refresh every 2 minutes for active interventions
        setInterval(function() {
            if (document.visibilityState === 'visible') {
                location.reload();
            }
        }, 120000);
    </script>
</body>
</html>

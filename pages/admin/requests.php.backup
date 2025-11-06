<?php
/**
 * Toutes les Demandes - Administration
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/models/User.php';
require_once __DIR__ . '/../../includes/models/Demande.php';

// Vérifier l'authentification et les permissions admin
requireAuth();
if (!hasPermission('view_reports') && !hasPermission('all')) {
    setFlashMessage('error', 'Accès non autorisé.');
    redirect('/intervention/pages/dashboard/index.php');
}

$user = getCurrentUser();
$demandeModel = new Demande();

// Filtres
$filters = [
    'status' => $_GET['status'] ?? '',
    'priority' => $_GET['priority'] ?? '',
    'type' => $_GET['type'] ?? '',
    'search' => $_GET['search'] ?? '',
    'technician' => $_GET['technician'] ?? '',
    'department' => $_GET['department'] ?? ''
];

// Pagination
$page = (int)($_GET['page'] ?? 1);
$perPage = 20;

// Obtenir toutes les demandes avec filtres
$requests = [];
$totalRequests = 0;

try {
    $requests = $demandeModel->getAllRequests($filters, $page, $perPage);
    
    // Compter le total pour la pagination
    $countSql = "SELECT COUNT(*) as total FROM demande d
                 JOIN demandeur emp ON d.ID_Employee = emp.ID_Employee
                 JOIN user u_demandeur ON emp.ID_User = u_demandeur.ID_User
                 JOIN departements dep ON emp.ID_Departement = dep.ID_Departement
                 JOIN types_materiel tm ON d.ID_Type_Materiel = tm.ID_Type_Materiel
                 JOIN niveaux_gravite ng ON d.ID_Gravite = ng.ID_Gravite
                 JOIN statuts_demande sd ON d.ID_Statut = sd.ID_Statut
                 LEFT JOIN technicien tech ON d.ID_Technicien = tech.ID_Technicien
                 LEFT JOIN user u_tech ON tech.ID_User = u_tech.ID_User
                 WHERE 1=1";
    
    $countParams = [];
    
    // Appliquer les mêmes filtres pour le comptage
    if (!empty($filters['status']) && $filters['status'] !== '') {
        $countSql .= " AND d.ID_Statut = ?";
        $countParams[] = (int)$filters['status'];
    }
    
    if (!empty($filters['priority']) && $filters['priority'] !== '') {
        $countSql .= " AND d.ID_Gravite = ?";
        $countParams[] = (int)$filters['priority'];
    }
    
    if (!empty($filters['search']) && trim($filters['search']) !== '') {
        $countSql .= " AND (d.titre LIKE ? OR d.description LIKE ? OR d.numero_inventaire LIKE ?)";
        $searchTerm = "%" . trim($filters['search']) . "%";
        $countParams[] = $searchTerm;
        $countParams[] = $searchTerm;
        $countParams[] = $searchTerm;
    }
    
    $pdo = getDbConnection();
    $stmt = $pdo->prepare($countSql);
    $stmt->execute($countParams);
    $totalRequests = $stmt->fetch()['total'];
    
} catch (Exception $e) {
    logMessage('error', 'Error fetching admin requests', ['error' => $e->getMessage()]);
    setFlashMessage('error', 'Erreur lors de la récupération des demandes: ' . $e->getMessage());
    error_log('Admin requests error: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
}

// Calculer la pagination
$totalPages = ceil($totalRequests / $perPage);

// Statistiques des demandes
$requestStats = [
    'total' => $totalRequests,
    'en_attente' => 0,
    'assignees' => 0,
    'en_cours' => 0,
    'terminees' => 0,
    'annulees' => 0
];

try {
    $statsSql = "SELECT 
                    SUM(CASE WHEN ID_Statut = 1 THEN 1 ELSE 0 END) as en_attente,
                    SUM(CASE WHEN ID_Statut = 2 THEN 1 ELSE 0 END) as assignees,
                    SUM(CASE WHEN ID_Statut = 3 THEN 1 ELSE 0 END) as en_cours,
                    SUM(CASE WHEN ID_Statut = 5 THEN 1 ELSE 0 END) as terminees,
                    SUM(CASE WHEN ID_Statut = 6 THEN 1 ELSE 0 END) as annulees
                 FROM demande";
    
    $statsResult = $pdo->query($statsSql)->fetch();
    $requestStats = array_merge($requestStats, $statsResult);
    
} catch (Exception $e) {
    logMessage('error', 'Error fetching request stats', ['error' => $e->getMessage()]);
    setFlashMessage('error', 'Erreur lors du calcul des statistiques: ' . $e->getMessage());
}

$pageTitle = 'Toutes les Demandes';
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
                    <a href="/intervention/pages/admin/requests.php" class="nav-link active">
                        <span class="nav-icon">📋</span>
                        <span class="nav-text">Toutes les Demandes</span>
                    </a>
                </div>
                
                <div class="nav-item">
                    <a href="/intervention/pages/admin/interventions.php" class="nav-link">
                        <span class="nav-icon">🔧</span>
                        <span class="nav-text">Toutes les Interventions</span>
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
                        <h1 class="page-title">📋 Toutes les Demandes</h1>
                    </div>
                    
                    <div class="header-right">
                        <div class="user-menu">
                            <img src="<?= getUserAvatar($user) ?>" alt="Avatar" class="user-avatar">
                            <span class="user-name"><?= e($user['prenom'] . ' ' . $user['nom']) ?></span>
                            <span class="user-role">Administrateur</span>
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
                
                <!-- Statistiques des Demandes -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon">📋</div>
                        <div class="stat-content">
                            <h3><?= $requestStats['total'] ?></h3>
                            <p>Total Demandes</p>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon">⏳</div>
                        <div class="stat-content">
                            <h3><?= $requestStats['en_attente'] ?></h3>
                            <p>En Attente</p>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon">👨‍🔧</div>
                        <div class="stat-content">
                            <h3><?= $requestStats['assignees'] ?></h3>
                            <p>Assignées</p>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon">🔧</div>
                        <div class="stat-content">
                            <h3><?= $requestStats['en_cours'] ?></h3>
                            <p>En Cours</p>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon">✅</div>
                        <div class="stat-content">
                            <h3><?= $requestStats['terminees'] ?></h3>
                            <p>Terminées</p>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon">❌</div>
                        <div class="stat-content">
                            <h3><?= $requestStats['annulees'] ?></h3>
                            <p>Annulées</p>
                        </div>
                    </div>
                </div>
                
                <!-- Filtres et Liste -->
                <div class="card">
                    <div class="card-header">
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <h3>📋 Liste des Demandes (<?= $totalRequests ?> total)</h3>
                            <div>
                                <a href="/intervention/pages/requests/create.php" class="btn btn-primary">
                                    ➕ Nouvelle Demande
                                </a>
                                <a href="/intervention/pages/admin/reports.php" class="btn btn-success">
                                    📊 Rapports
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
                                           placeholder="Titre, description, N° inventaire..." 
                                           value="<?= e($filters['search']) ?>">
                                </div>
                                
                                <div class="form-col-3">
                                    <label for="status">Statut</label>
                                    <select id="status" name="status" class="form-control">
                                        <option value="">Tous les statuts</option>
                                        <option value="1" <?= $filters['status'] == '1' ? 'selected' : '' ?>>En attente</option>
                                        <option value="2" <?= $filters['status'] == '2' ? 'selected' : '' ?>>Assignée</option>
                                        <option value="3" <?= $filters['status'] == '3' ? 'selected' : '' ?>>En cours</option>
                                        <option value="5" <?= $filters['status'] == '5' ? 'selected' : '' ?>>Terminée</option>
                                        <option value="6" <?= $filters['status'] == '6' ? 'selected' : '' ?>>Annulée</option>
                                    </select>
                                </div>
                                
                                <div class="form-col-3">
                                    <label for="priority">Priorité</label>
                                    <select id="priority" name="priority" class="form-control">
                                        <option value="">Toutes les priorités</option>
                                        <option value="1" <?= $filters['priority'] == '1' ? 'selected' : '' ?>>Faible</option>
                                        <option value="2" <?= $filters['priority'] == '2' ? 'selected' : '' ?>>Moyenne</option>
                                        <option value="3" <?= $filters['priority'] == '3' ? 'selected' : '' ?>>Élevée</option>
                                        <option value="4" <?= $filters['priority'] == '4' ? 'selected' : '' ?>>Critique</option>
                                    </select>
                                </div>
                                
                                <div class="form-col-3">
                                    <label for="type">Type</label>
                                    <select id="type" name="type" class="form-control">
                                        <option value="">Tous les types</option>
                                        <option value="1" <?= $filters['type'] == '1' ? 'selected' : '' ?>>Informatique</option>
                                        <option value="2" <?= $filters['type'] == '2' ? 'selected' : '' ?>>Électricité</option>
                                        <option value="3" <?= $filters['type'] == '3' ? 'selected' : '' ?>>Plomberie</option>
                                        <option value="4" <?= $filters['type'] == '4' ? 'selected' : '' ?>>Climatisation</option>
                                        <option value="5" <?= $filters['type'] == '5' ? 'selected' : '' ?>>Mobilier</option>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="form-actions">
                                <button type="submit" class="btn btn-primary">🔍 Filtrer</button>
                                <a href="/intervention/pages/admin/requests.php" class="btn btn-secondary">🔄 Réinitialiser</a>
                            </div>
                        </form>
                        
                        <!-- Liste des Demandes -->
                        <?php if (empty($requests)): ?>
                            <div class="alert alert-info">
                                <h4>Aucune demande trouvée</h4>
                                <p>Aucune demande ne correspond aux critères de recherche.</p>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>N°</th>
                                            <th>Titre</th>
                                            <th>Demandeur</th>
                                            <th>Département</th>
                                            <th>Priorité</th>
                                            <th>Statut</th>
                                            <th>Technicien</th>
                                            <th>Date</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($requests as $request): ?>
                                            <tr>
                                                <td><strong>#<?= $request['ID_Demande'] ?></strong></td>
                                                <td>
                                                    <strong><?= e($request['titre']) ?></strong>
                                                    <br><small class="text-muted"><?= e($request['localisation']) ?></small>
                                                </td>
                                                <td><?= e($request['demandeur_nom'] . ' ' . $request['demandeur_prenom']) ?></td>
                                                <td><?= e($request['nom_departement']) ?></td>
                                                <td>
                                                    <span class="badge" style="background-color: <?= $request['couleur_gravite'] ?>">
                                                        <?= e($request['nom_gravite']) ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <span class="badge" style="background-color: <?= $request['couleur_statut'] ?>">
                                                        <?= e($request['nom_statut']) ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <?php if ($request['technicien_nom']): ?>
                                                        <?= e($request['technicien_prenom'] . ' ' . $request['technicien_nom']) ?>
                                                    <?php else: ?>
                                                        <span class="text-muted">Non assigné</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?= formatDateTime($request['date_creation']) ?></td>
                                                <td>
                                                    <a href="/intervention/pages/requests/view.php?id=<?= $request['ID_Demande'] ?>" 
                                                       class="btn btn-sm btn-info">👁️ Voir</a>
                                                    <a href="/intervention/pages/requests/edit.php?id=<?= $request['ID_Demande'] ?>" 
                                                       class="btn btn-sm btn-primary">✏️ Modifier</a>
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
                                        Page <?= $page ?> sur <?= $totalPages ?> (<?= $totalRequests ?> demandes au total)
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
    </script>
</body>
</html>

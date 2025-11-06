<?php
/**
 * Tableau de Bord Administrateur
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/models/User.php';
require_once __DIR__ . '/../../includes/models/Demande.php';
require_once __DIR__ . '/../../includes/models/Intervention.php';

// Vérifier l'authentification et les permissions admin
requireAuth();
requirePermission('all');

$user = getCurrentUser();
$userModel = new User();
$demandeModel = new Demande();
$interventionModel = new Intervention();

// Obtenir les statistiques globales
$globalStats = [
    'total_users' => 0,
    'total_requests' => 0,
    'total_interventions' => 0,
    'active_interventions' => 0,
    'pending_requests' => 0,
    'completed_today' => 0
];

try {
    $pdo = getDbConnection();
    
    // Statistiques utilisateurs
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM user WHERE actif = 1");
    $globalStats['total_users'] = $stmt->fetch()['total'];
    
    // Statistiques demandes
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM demande");
    $globalStats['total_requests'] = $stmt->fetch()['total'];
    
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM demande WHERE ID_Statut IN (1, 2)"); // En attente, Assignée
    $globalStats['pending_requests'] = $stmt->fetch()['total'];
    
    // Statistiques interventions
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM intervention");
    $globalStats['total_interventions'] = $stmt->fetch()['total'];
    
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM intervention WHERE statut_intervention = 'En cours'");
    $globalStats['active_interventions'] = $stmt->fetch()['total'];
    
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM intervention WHERE statut_intervention = 'Terminée' AND DATE(date_fin) = CURDATE()");
    $globalStats['completed_today'] = $stmt->fetch()['total'];
    
} catch (Exception $e) {
    logMessage('error', 'Error fetching admin stats', ['error' => $e->getMessage()]);
}

// Obtenir les demandes récentes
$recentRequests = [];
try {
    $recentRequests = $demandeModel->getAllRequests([], 1, 10);
} catch (Exception $e) {
    logMessage('error', 'Error fetching recent requests', ['error' => $e->getMessage()]);
}

// Obtenir les interventions actives
$activeInterventions = [];
try {
    $sql = "SELECT i.*, d.titre as demande_titre, d.localisation,
                   u_tech.nom as technicien_nom, u_tech.prenom as technicien_prenom,
                   u_demandeur.nom as demandeur_nom, u_demandeur.prenom as demandeur_prenom,
                   ng.nom_gravite, ng.couleur as couleur_gravite
            FROM intervention i
            JOIN demande d ON i.ID_Demande = d.ID_Demande
            JOIN technicien tech ON i.ID_Technicien = tech.ID_Technicien
            JOIN user u_tech ON tech.ID_User = u_tech.ID_User
            JOIN demandeur emp ON d.ID_Employee = emp.ID_Employee
            JOIN user u_demandeur ON emp.ID_User = u_demandeur.ID_User
            JOIN niveaux_gravite ng ON d.ID_Gravite = ng.ID_Gravite
            WHERE i.statut_intervention IN ('En cours', 'En pause')
            ORDER BY ng.niveau ASC, i.date_debut DESC
            LIMIT 10";
    
    $activeInterventions = $pdo->query($sql)->fetchAll();
} catch (Exception $e) {
    logMessage('error', 'Error fetching active interventions', ['error' => $e->getMessage()]);
}

$pageTitle = 'Administration - Tableau de Bord';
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
                    <a href="/intervention/pages/admin/index.php" class="nav-link active">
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
                    <a href="/intervention/pages/admin/interventions.php" class="nav-link">
                        <span class="nav-icon">🔧</span>
                        <span class="nav-text">Toutes les Interventions</span>
                    </a>
                </div>
                
                <div class="nav-item">
                    <a href="/intervention/pages/admin/reports.php" class="nav-link">
                        <span class="nav-icon">📊</span>
                        <span class="nav-text">Rapports</span>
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
                        <h1 class="page-title">⚙️ Administration</h1>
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
                
                <!-- Statistiques Globales -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon">👥</div>
                        <div class="stat-content">
                            <h3><?= $globalStats['total_users'] ?></h3>
                            <p>Utilisateurs Actifs</p>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon">📋</div>
                        <div class="stat-content">
                            <h3><?= $globalStats['total_requests'] ?></h3>
                            <p>Total Demandes</p>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon">⏳</div>
                        <div class="stat-content">
                            <h3><?= $globalStats['pending_requests'] ?></h3>
                            <p>En Attente</p>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon">🔧</div>
                        <div class="stat-content">
                            <h3><?= $globalStats['active_interventions'] ?></h3>
                            <p>Interventions Actives</p>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon">✅</div>
                        <div class="stat-content">
                            <h3><?= $globalStats['completed_today'] ?></h3>
                            <p>Terminées Aujourd'hui</p>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon">📊</div>
                        <div class="stat-content">
                            <h3><?= $globalStats['total_interventions'] ?></h3>
                            <p>Total Interventions</p>
                        </div>
                    </div>
                </div>
                
                <!-- Actions Rapides -->
                <div class="card">
                    <div class="card-header">
                        <h3>🚀 Actions Rapides</h3>
                    </div>
                    <div class="card-body">
                        <div class="quick-actions" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem;">
                            <a href="/intervention/pages/admin/users.php" class="btn btn-primary">
                                👥 Gérer les Utilisateurs
                            </a>
                            <a href="/intervention/pages/admin/requests.php" class="btn btn-info">
                                📋 Voir Toutes les Demandes
                            </a>
                            <a href="/intervention/pages/admin/interventions.php" class="btn btn-warning">
                                🔧 Superviser les Interventions
                            </a>
                            <a href="/intervention/pages/admin/reports.php" class="btn btn-success">
                                📊 Générer des Rapports
                            </a>
                        </div>
                    </div>
                </div>
                
                <!-- Interventions Actives -->
                <?php if (!empty($activeInterventions)): ?>
                <div class="card">
                    <div class="card-header">
                        <h3>🔧 Interventions en Cours (<?= count($activeInterventions) ?>)</h3>
                    </div>
                    <div class="card-body">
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
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($activeInterventions as $intervention): ?>
                                        <tr>
                                            <td><strong>#<?= $intervention['ID_Intervention'] ?></strong></td>
                                            <td>
                                                <strong><?= e($intervention['demande_titre']) ?></strong>
                                                <br><small class="text-muted"><?= e($intervention['localisation']) ?></small>
                                            </td>
                                            <td><?= e($intervention['technicien_prenom'] . ' ' . $intervention['technicien_nom']) ?></td>
                                            <td><?= e($intervention['demandeur_prenom'] . ' ' . $intervention['demandeur_nom']) ?></td>
                                            <td>
                                                <span class="badge" style="background-color: <?= $intervention['couleur_gravite'] ?>">
                                                    <?= e($intervention['nom_gravite']) ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span class="badge" style="background-color: 
                                                    <?= $intervention['statut_intervention'] === 'En cours' ? '#ffc107' : '#6c757d' ?>">
                                                    <?= e($intervention['statut_intervention']) ?>
                                                </span>
                                            </td>
                                            <td><?= formatDateTime($intervention['date_debut']) ?></td>
                                            <td>
                                                <a href="/intervention/pages/interventions/view.php?id=<?= $intervention['ID_Intervention'] ?>" 
                                                   class="btn btn-sm btn-info">👁️ Voir</a>
                                                <a href="/intervention/pages/requests/view.php?id=<?= $intervention['ID_Demande'] ?>" 
                                                   class="btn btn-sm btn-secondary">📋 Demande</a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
                
                <!-- Demandes Récentes -->
                <?php if (!empty($recentRequests)): ?>
                <div class="card">
                    <div class="card-header">
                        <h3>📋 Demandes Récentes (<?= count($recentRequests) ?>)</h3>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>N°</th>
                                        <th>Titre</th>
                                        <th>Demandeur</th>
                                        <th>Priorité</th>
                                        <th>Statut</th>
                                        <th>Date</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach (array_slice($recentRequests, 0, 10) as $request): ?>
                                        <tr>
                                            <td><strong>#<?= $request['ID_Demande'] ?></strong></td>
                                            <td><?= e($request['titre']) ?></td>
                                            <td><?= e($request['demandeur_nom'] . ' ' . $request['demandeur_prenom']) ?></td>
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
                                            <td><?= formatDateTime($request['date_creation']) ?></td>
                                            <td>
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
        
        // Auto-refresh stats every 5 minutes
        setInterval(function() {
            if (document.visibilityState === 'visible') {
                location.reload();
            }
        }, 300000);
    </script>
</body>
</html>

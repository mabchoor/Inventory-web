<?php
/**
 * Gestion des Utilisateurs - Administration
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/models/User.php';

// Vérifier l'authentification et les permissions admin
requireAuth();
if (!hasPermission('view_reports') && !hasPermission('all')) {
    setFlashMessage('error', 'Accès non autorisé.');
    redirect('/intervention/pages/dashboard/index.php');
}

$user = getCurrentUser();
$userModel = new User();

// Filtres
$filters = [
    'role' => $_GET['role'] ?? '',
    'status' => $_GET['status'] ?? '',
    'search' => $_GET['search'] ?? ''
];

// Obtenir tous les utilisateurs avec filtres
$users = [];
try {
    $sql = "SELECT u.*, r.nom_role,
                   CASE
                       WHEN r.nom_role = 'Demandeur' THEN dep.nom_departement
                       WHEN r.nom_role = 'Technicien' THEN t.specialite
                       WHEN r.nom_role = 'Superviseur' THEN 'Supervision'
                       ELSE 'Administration'
                   END as additional_info
            FROM user u
            JOIN roles r ON u.ID_Role = r.ID_Role
            LEFT JOIN demandeur d ON u.ID_User = d.ID_User
            LEFT JOIN departements dep ON d.ID_Departement = dep.ID_Departement
            LEFT JOIN technicien t ON u.ID_User = t.ID_User
            WHERE 1=1";
    
    $params = [];
    
    // Appliquer les filtres
    if (!empty($filters['role'])) {
        $sql .= " AND r.nom_role = ?";
        $params[] = $filters['role'];
    }
    
    if (!empty($filters['status'])) {
        if ($filters['status'] === 'active') {
            $sql .= " AND u.actif = 1";
        } else {
            $sql .= " AND u.actif = 0";
        }
    }
    
    if (!empty($filters['search'])) {
        $sql .= " AND (u.nom LIKE ? OR u.prenom LIKE ? OR u.email LIKE ?)";
        $searchTerm = "%" . $filters['search'] . "%";
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $params[] = $searchTerm;
    }
    
    $sql .= " ORDER BY r.nom_role, u.nom, u.prenom";
    
    $pdo = getDbConnection();
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $users = $stmt->fetchAll();
    
} catch (Exception $e) {
    logMessage('error', 'Error fetching users', ['error' => $e->getMessage()]);
    setFlashMessage('error', 'Erreur lors de la récupération des utilisateurs.');
}

// Statistiques utilisateurs
$userStats = [
    'total' => 0,
    'active' => 0,
    'inactive' => 0,
    'demandeurs' => 0,
    'techniciens' => 0,
    'superviseurs' => 0,
    'admins' => 0
];

foreach ($users as $u) {
    $userStats['total']++;
    if ($u['actif']) {
        $userStats['active']++;
    } else {
        $userStats['inactive']++;
    }
    
    switch ($u['nom_role']) {
        case 'Demandeur':
            $userStats['demandeurs']++;
            break;
        case 'Technicien':
            $userStats['techniciens']++;
            break;
        case 'Superviseur':
            $userStats['superviseurs']++;
            break;
        case 'Administrateur':
            $userStats['admins']++;
            break;
    }
}

$pageTitle = 'Gestion des Utilisateurs';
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
                    <a href="/intervention/pages/admin/users.php" class="nav-link active">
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
                        <h1 class="page-title">👥 Gestion des Utilisateurs</h1>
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
                
                <!-- Statistiques Utilisateurs -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon">👥</div>
                        <div class="stat-content">
                            <h3><?= $userStats['total'] ?></h3>
                            <p>Total Utilisateurs</p>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon">✅</div>
                        <div class="stat-content">
                            <h3><?= $userStats['active'] ?></h3>
                            <p>Actifs</p>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon">👤</div>
                        <div class="stat-content">
                            <h3><?= $userStats['demandeurs'] ?></h3>
                            <p>Demandeurs</p>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon">🔧</div>
                        <div class="stat-content">
                            <h3><?= $userStats['techniciens'] ?></h3>
                            <p>Techniciens</p>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon">👨‍💼</div>
                        <div class="stat-content">
                            <h3><?= $userStats['superviseurs'] ?></h3>
                            <p>Superviseurs</p>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon">⚙️</div>
                        <div class="stat-content">
                            <h3><?= $userStats['admins'] ?></h3>
                            <p>Administrateurs</p>
                        </div>
                    </div>
                </div>
                
                <!-- Actions et Filtres -->
                <div class="card">
                    <div class="card-header">
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <h3>👥 Liste des Utilisateurs</h3>
                            <a href="/intervention/pages/admin/user-create.php" class="btn btn-primary">
                                ➕ Nouvel Utilisateur
                            </a>
                        </div>
                    </div>
                    
                    <div class="card-body">
                        <!-- Filtres -->
                        <form method="GET" class="filters-form" style="margin-bottom: 2rem;">
                            <div class="form-row">
                                <div class="form-col-4">
                                    <label for="search">Recherche</label>
                                    <input type="text" id="search" name="search" class="form-control" 
                                           placeholder="Nom, prénom, email..." 
                                           value="<?= e($filters['search']) ?>">
                                </div>
                                
                                <div class="form-col-4">
                                    <label for="role">Rôle</label>
                                    <select id="role" name="role" class="form-control">
                                        <option value="">Tous les rôles</option>
                                        <option value="Demandeur" <?= $filters['role'] == 'Demandeur' ? 'selected' : '' ?>>Demandeur</option>
                                        <option value="Technicien" <?= $filters['role'] == 'Technicien' ? 'selected' : '' ?>>Technicien</option>
                                        <option value="Superviseur" <?= $filters['role'] == 'Superviseur' ? 'selected' : '' ?>>Superviseur</option>
                                        <option value="Administrateur" <?= $filters['role'] == 'Administrateur' ? 'selected' : '' ?>>Administrateur</option>
                                    </select>
                                </div>
                                
                                <div class="form-col-4">
                                    <label for="status">Statut</label>
                                    <select id="status" name="status" class="form-control">
                                        <option value="">Tous les statuts</option>
                                        <option value="active" <?= $filters['status'] == 'active' ? 'selected' : '' ?>>Actif</option>
                                        <option value="inactive" <?= $filters['status'] == 'inactive' ? 'selected' : '' ?>>Inactif</option>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="form-actions">
                                <button type="submit" class="btn btn-primary">🔍 Filtrer</button>
                                <a href="/intervention/pages/admin/users.php" class="btn btn-secondary">🔄 Réinitialiser</a>
                            </div>
                        </form>
                        
                        <!-- Liste des Utilisateurs -->
                        <?php if (empty($users)): ?>
                            <div class="alert alert-info">
                                <h4>Aucun utilisateur trouvé</h4>
                                <p>Aucun utilisateur ne correspond aux critères de recherche.</p>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Nom Complet</th>
                                            <th>Email</th>
                                            <th>Rôle</th>
                                            <th>Informations</th>
                                            <th>Statut</th>
                                            <th>Dernière Connexion</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($users as $u): ?>
                                            <tr class="<?= !$u['actif'] ? 'table-secondary' : '' ?>">
                                                <td><strong>#<?= $u['ID_User'] ?></strong></td>
                                                <td>
                                                    <strong><?= e($u['prenom'] . ' ' . $u['nom']) ?></strong>
                                                    <?php if (!$u['actif']): ?>
                                                        <br><small class="text-muted">Compte désactivé</small>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?= e($u['email']) ?></td>
                                                <td>
                                                    <span class="badge" style="background-color:
                                                        <?= $u['nom_role'] === 'Administrateur' ? '#dc3545' :
                                                            ($u['nom_role'] === 'Superviseur' ? '#fd7e14' :
                                                            ($u['nom_role'] === 'Technicien' ? '#007fa3' : '#28a745')) ?>">
                                                        <?= e($u['nom_role']) ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <small class="text-muted"><?= e($u['additional_info']) ?></small>
                                                </td>
                                                <td>
                                                    <span class="badge" style="background-color: <?= $u['actif'] ? '#28a745' : '#6c757d' ?>">
                                                        <?= $u['actif'] ? 'Actif' : 'Inactif' ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <?= $u['derniere_connexion'] ? formatDateTime($u['derniere_connexion']) : 'Jamais' ?>
                                                </td>
                                                <td>
                                                    <a href="/intervention/pages/admin/user-view.php?id=<?= $u['ID_User'] ?>" 
                                                       class="btn btn-sm btn-info">👁️ Voir</a>
                                                    <a href="/intervention/pages/admin/user-edit.php?id=<?= $u['ID_User'] ?>" 
                                                       class="btn btn-sm btn-primary">✏️ Modifier</a>
                                                    <?php if ($u['actif']): ?>
                                                        <a href="/intervention/pages/admin/user-deactivate.php?id=<?= $u['ID_User'] ?>" 
                                                           class="btn btn-sm btn-warning"
                                                           onclick="return confirm('Désactiver cet utilisateur ?')">🚫 Désactiver</a>
                                                    <?php else: ?>
                                                        <a href="/intervention/pages/admin/user-activate.php?id=<?= $u['ID_User'] ?>" 
                                                           class="btn btn-sm btn-success">✅ Activer</a>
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

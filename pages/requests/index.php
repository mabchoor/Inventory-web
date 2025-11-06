<?php
/**
 * Liste des Demandes
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/models/User.php';
require_once __DIR__ . '/../../includes/models/Demande.php';

// Vérifier l'authentification
requireAuth();

$user = getCurrentUser();
$userModel = new User();
$demandeModel = new Demande();

// Obtenir le profil complet de l'utilisateur
$userProfile = $userModel->getUserProfile($user['ID_User']);

// Paramètres de pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 20;

// Filtres
$filters = [
    'status' => $_GET['status'] ?? '',
    'priority' => $_GET['priority'] ?? '',
    'type' => $_GET['type'] ?? '',
    'search' => $_GET['search'] ?? ''
];

// Debug filters
if (!empty($_GET)) {
    error_log('Filters received: ' . print_r($filters, true));
    error_log('User role: ' . $user['role']);
    error_log('User profile: ' . print_r($userProfile, true));
}

// Obtenir les demandes selon le rôle avec filtres
$requests = [];

// Add role-based filters
if ($user['role'] === 'Demandeur') {
    // Demandeur voit seulement ses propres demandes
    $filters['user_id'] = $user['ID_User'];
    $requests = $demandeModel->getAllRequests($filters, $page, $limit);
} elseif ($user['role'] === 'Technicien') {
    // Technicien voit seulement les demandes qui lui sont assignées
    if (isset($userProfile['profile']['ID_Technicien'])) {
        $filters['technician_id'] = $userProfile['profile']['ID_Technicien'];
        $requests = $demandeModel->getAllRequests($filters, $page, $limit);
    }
} else {
    // Admin et Superviseur voient toutes les demandes
    $requests = $demandeModel->getAllRequests($filters, $page, $limit);
}

// Obtenir les données pour les filtres
$pdo = getDbConnection();

// Types de matériel
$stmt = $pdo->query("SELECT * FROM types_materiel WHERE actif = 1 ORDER BY nom_type");
$materialTypes = $stmt->fetchAll();

// Statuts
$stmt = $pdo->query("SELECT * FROM statuts_demande ORDER BY ordre_affichage");
$statuses = $stmt->fetchAll();

// Niveaux de gravité
$stmt = $pdo->query("SELECT * FROM niveaux_gravite ORDER BY niveau");
$priorities = $stmt->fetchAll();

$pageTitle = 'Gestion des Demandes';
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
                
                <?php if (hasPermission('create_requests')): ?>
                <div class="nav-item">
                    <a href="/intervention/pages/requests/create.php" class="nav-link">
                        <span class="nav-icon">➕</span>
                        <span class="nav-text">Nouvelle Demande</span>
                    </a>
                </div>
                <?php endif; ?>
                
                <div class="nav-item">
                    <a href="/intervention/pages/requests/index.php" class="nav-link active">
                        <span class="nav-icon">📋</span>
                        <span class="nav-text">Mes Demandes</span>
                    </a>
                </div>
                
                <?php if (hasPermission('update_interventions')): ?>
                <div class="nav-item">
                    <a href="/intervention/pages/interventions/index.php" class="nav-link">
                        <span class="nav-icon">🔧</span>
                        <span class="nav-text">Interventions</span>
                    </a>
                </div>
                <?php endif; ?>
                
                <?php if (hasPermission('all')): ?>
                <div class="nav-item">
                    <a href="/intervention/pages/admin/index.php" class="nav-link">
                        <span class="nav-icon">⚙️</span>
                        <span class="nav-text">Administration</span>
                    </a>
                </div>
                <?php endif; ?>
                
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
                
                <!-- Actions et Filtres -->
                <div class="card">
                    <div class="card-header">
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <h3>
                                <?php if ($user['role'] === 'Demandeur'): ?>
                                    Mes Demandes d'Intervention
                                <?php elseif ($user['role'] === 'Technicien'): ?>
                                    Demandes Assignées
                                <?php else: ?>
                                    Toutes les Demandes
                                <?php endif; ?>
                            </h3>
                            
                            <?php if (hasPermission('create_requests')): ?>
                                <a href="/intervention/pages/requests/create.php" class="btn btn-primary">
                                    ➕ Nouvelle Demande
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="card-body">
                        <!-- Filtres -->
                        <?php
                        $hasActiveFilters = !empty($filters['search']) || !empty($filters['status']) || !empty($filters['priority']) || !empty($filters['type']);
                        ?>

                        <?php if ($hasActiveFilters): ?>
                            <div class="alert alert-info" style="margin-bottom: 1rem;">
                                <strong>Filtres actifs:</strong>
                                <?php if (!empty($filters['search'])): ?>
                                    <span class="badge" style="background-color: var(--teal-blue); margin-right: 0.5rem;">
                                        Recherche: "<?= e($filters['search']) ?>"
                                    </span>
                                <?php endif; ?>
                                <?php if (!empty($filters['status'])): ?>
                                    <span class="badge" style="background-color: var(--gold-brown); margin-right: 0.5rem;">
                                        Statut filtré
                                    </span>
                                <?php endif; ?>
                                <?php if (!empty($filters['priority'])): ?>
                                    <span class="badge" style="background-color: var(--green); margin-right: 0.5rem;">
                                        Priorité filtrée
                                    </span>
                                <?php endif; ?>
                                <?php if (!empty($filters['type'])): ?>
                                    <span class="badge" style="background-color: var(--dark-red); margin-right: 0.5rem;">
                                        Type filtré
                                    </span>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>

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
                                        <?php foreach ($statuses as $status): ?>
                                            <option value="<?= $status['ID_Statut'] ?>" 
                                                    <?= $filters['status'] == $status['ID_Statut'] ? 'selected' : '' ?>>
                                                <?= e($status['nom_statut']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <div class="form-col-3">
                                    <label for="priority">Priorité</label>
                                    <select id="priority" name="priority" class="form-control">
                                        <option value="">Toutes les priorités</option>
                                        <?php foreach ($priorities as $priority): ?>
                                            <option value="<?= $priority['ID_Gravite'] ?>" 
                                                    <?= $filters['priority'] == $priority['ID_Gravite'] ? 'selected' : '' ?>>
                                                <?= e($priority['nom_gravite']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <div class="form-col-3">
                                    <label for="type">Type de Matériel</label>
                                    <select id="type" name="type" class="form-control">
                                        <option value="">Tous les types</option>
                                        <?php foreach ($materialTypes as $type): ?>
                                            <option value="<?= $type['ID_Type_Materiel'] ?>" 
                                                    <?= $filters['type'] == $type['ID_Type_Materiel'] ? 'selected' : '' ?>>
                                                <?= e($type['nom_type']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="form-actions">
                                <button type="submit" class="btn btn-primary">🔍 Filtrer</button>
                                <a href="/intervention/pages/requests/index.php" class="btn btn-secondary">🔄 Réinitialiser</a>
                            </div>
                        </form>
                        
                        <!-- Liste des Demandes -->
                        <?php if (empty($requests)): ?>
                            <div class="alert alert-info">
                                <h4>Aucune demande trouvée</h4>
                                <p>
                                    <?php if ($user['role'] === 'Demandeur'): ?>
                                        Vous n'avez pas encore créé de demande d'intervention.
                                        <a href="/intervention/pages/requests/create.php">Créer votre première demande</a>
                                    <?php else: ?>
                                        Aucune demande ne correspond à vos critères de recherche.
                                    <?php endif; ?>
                                </p>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>N°</th>
                                            <th>Titre</th>
                                            <th>Type</th>
                                            <th>Priorité</th>
                                            <th>Statut</th>
                                            <?php if ($user['role'] !== 'Demandeur'): ?>
                                                <th>Demandeur</th>
                                            <?php endif; ?>
                                            <?php if ($user['role'] !== 'Technicien'): ?>
                                                <th>Technicien</th>
                                            <?php endif; ?>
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
                                                    <?php if ($request['numero_inventaire']): ?>
                                                        <br><small class="text-muted">N° <?= e($request['numero_inventaire']) ?></small>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?= e($request['type_materiel']) ?></td>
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
                                                <?php if ($user['role'] !== 'Demandeur'): ?>
                                                    <td><?= e($request['demandeur_nom'] . ' ' . $request['demandeur_prenom']) ?></td>
                                                <?php endif; ?>
                                                <?php if ($user['role'] !== 'Technicien'): ?>
                                                    <td>
                                                        <?php if ($request['technicien_nom']): ?>
                                                            <?= e($request['technicien_nom'] . ' ' . $request['technicien_prenom']) ?>
                                                        <?php else: ?>
                                                            <em class="text-muted">Non assigné</em>
                                                        <?php endif; ?>
                                                    </td>
                                                <?php endif; ?>
                                                <td><?= formatDate($request['date_creation']) ?></td>
                                                <td>
                                                    <a href="/intervention/pages/requests/view.php?id=<?= $request['ID_Demande'] ?>"
                                                       class="btn btn-sm btn-info">👁️ Voir</a>

                                                    <?php
                                                    // Check if user can edit this request
                                                    $canEdit = false;
                                                    if ($user['role'] === 'Demandeur') {
                                                        // Demandeur can edit their own requests if not completed
                                                        $canEdit = ($request['ID_Employee'] == $userProfile['profile']['ID_Employee']) &&
                                                                  !in_array($request['nom_statut'], ['Terminée', 'Annulée']);
                                                    } elseif (in_array($user['role'], ['Administrateur', 'Superviseur'])) {
                                                        // Admin/Superviseur can edit any request if not completed
                                                        $canEdit = !in_array($request['nom_statut'], ['Terminée', 'Annulée']);
                                                    }
                                                    ?>

                                                    <?php if ($canEdit): ?>
                                                        <a href="/intervention/pages/requests/edit.php?id=<?= $request['ID_Demande'] ?>"
                                                           class="btn btn-sm btn-secondary">✏️ Modifier</a>
                                                    <?php endif; ?>

                                                    <?php
                                                    // Check if user can delete this request
                                                    $canDelete = false;
                                                    if ($user['role'] === 'Demandeur') {
                                                        // Demandeur can delete their own requests if not in progress/completed
                                                        $canDelete = ($request['ID_Employee'] == $userProfile['profile']['ID_Employee']) &&
                                                                    !in_array($request['nom_statut'], ['En cours', 'Terminée', 'Annulée']);
                                                    } elseif (in_array($user['role'], ['Administrateur', 'Superviseur'])) {
                                                        // Admin/Superviseur can delete any request if not in progress/completed
                                                        $canDelete = !in_array($request['nom_statut'], ['En cours', 'Terminée', 'Annulée']);
                                                    }
                                                    ?>

                                                    <?php if ($canDelete): ?>
                                                        <a href="/intervention/pages/requests/delete.php?id=<?= $request['ID_Demande'] ?>"
                                                           class="btn btn-sm btn-danger">🗑️ Annuler</a>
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

        // Debug filter form
        document.querySelector('.filters-form').addEventListener('submit', function(e) {
            console.log('Filter form submitted');
            const formData = new FormData(this);
            for (let [key, value] of formData.entries()) {
                console.log(key + ': ' + value);
            }
        });

        // Auto-submit on filter change (optional)
        document.querySelectorAll('.filters-form select, .filters-form input').forEach(function(element) {
            element.addEventListener('change', function() {
                console.log('Filter changed: ' + this.name + ' = ' + this.value);
            });
        });
    </script>
</body>
</html>

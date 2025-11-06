<?php
/**
 * Assignation des Techniciens - Administration
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/models/User.php';
require_once __DIR__ . '/../../includes/models/Demande.php';

// Vérifier l'authentification et les permissions
requireAuth();
if (!hasPermission('view_reports') && !hasPermission('all')) {
    setFlashMessage('error', 'Accès non autorisé.');
    redirect('/intervention/pages/dashboard/index.php');
}

$user = getCurrentUser();
$userModel = new User();
$demandeModel = new Demande();

// Traitement de l'assignation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['assign_requests'])) {
    if (!isset($_POST['csrf_token']) || !validateCSRFToken($_POST['csrf_token'])) {
        setFlashMessage('error', 'Token de sécurité invalide.');
    } else {
        $assignments = $_POST['assignments'] ?? [];
        $successCount = 0;
        $errorCount = 0;
        
        foreach ($assignments as $requestId => $technicianId) {
            if (!empty($technicianId) && $technicianId > 0) {
                try {
                    $success = $demandeModel->assignTechnician($requestId, $technicianId, $user['ID_User']);
                    if ($success) {
                        $successCount++;
                    } else {
                        $errorCount++;
                    }
                } catch (Exception $e) {
                    $errorCount++;
                    logMessage('error', 'Error assigning request', [
                        'request_id' => $requestId,
                        'technician_id' => $technicianId,
                        'error' => $e->getMessage()
                    ]);
                }
            }
        }
        
        if ($successCount > 0) {
            setFlashMessage('success', "$successCount demande(s) assignée(s) avec succès.");
        }
        if ($errorCount > 0) {
            setFlashMessage('error', "$errorCount erreur(s) lors de l'assignation.");
        }
        
        redirect('/intervention/pages/admin/assign.php');
    }
}

// Filtres
$filters = [
    'priority' => $_GET['priority'] ?? '',
    'type' => $_GET['type'] ?? '',
    'department' => $_GET['department'] ?? '',
    'search' => $_GET['search'] ?? ''
];

// Obtenir les demandes en attente d'assignation
$pendingRequests = [];
try {
    $sql = "SELECT d.*,
                   tm.nom_type as type_materiel,
                   ng.nom_gravite, ng.couleur as couleur_gravite, ng.niveau,
                   u_demandeur.nom as demandeur_nom, u_demandeur.prenom as demandeur_prenom,
                   u_demandeur.email as demandeur_email,
                   dep.nom_departement
            FROM demande d
            JOIN types_materiel tm ON d.ID_Type_Materiel = tm.ID_Type_Materiel
            JOIN niveaux_gravite ng ON d.ID_Gravite = ng.ID_Gravite
            JOIN demandeur emp ON d.ID_Employee = emp.ID_Employee
            JOIN user u_demandeur ON emp.ID_User = u_demandeur.ID_User
            JOIN departements dep ON emp.ID_Departement = dep.ID_Departement
            WHERE d.ID_Statut = 1"; // En attente
    
    $params = [];
    
    // Appliquer les filtres
    if (!empty($filters['priority']) && $filters['priority'] !== '') {
        $sql .= " AND d.ID_Gravite = ?";
        $params[] = (int)$filters['priority'];
    }
    
    if (!empty($filters['type']) && $filters['type'] !== '') {
        $sql .= " AND d.ID_Type_Materiel = ?";
        $params[] = (int)$filters['type'];
    }
    
    if (!empty($filters['department']) && $filters['department'] !== '') {
        $sql .= " AND emp.ID_Departement = ?";
        $params[] = (int)$filters['department'];
    }
    
    if (!empty($filters['search']) && trim($filters['search']) !== '') {
        $sql .= " AND (d.titre LIKE ? OR d.description LIKE ? OR d.numero_inventaire LIKE ?)";
        $searchTerm = "%" . trim($filters['search']) . "%";
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $params[] = $searchTerm;
    }
    
    $sql .= " ORDER BY ng.niveau ASC, d.date_creation ASC";
    
    $pdo = getDbConnection();
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $pendingRequests = $stmt->fetchAll();
    
} catch (Exception $e) {
    logMessage('error', 'Error fetching pending requests', ['error' => $e->getMessage()]);
    setFlashMessage('error', 'Erreur lors de la récupération des demandes.');
}

// Obtenir la liste des techniciens avec leurs spécialités et charges de travail
$technicians = [];
try {
    $sql = "SELECT u.*, t.specialite, t.niveau_competence,
                   COUNT(d.ID_Demande) as charge_actuelle,
                   AVG(CASE WHEN i.statut_intervention = 'Terminée' THEN i.temps_reel_heures END) as temps_moyen
            FROM user u
            JOIN technicien t ON u.ID_User = t.ID_User
            LEFT JOIN demande d ON t.ID_Technicien = d.ID_Technicien AND d.ID_Statut IN (2, 3)
            LEFT JOIN intervention i ON t.ID_Technicien = i.ID_Technicien
            WHERE u.actif = 1 AND u.ID_Role = 2
            GROUP BY u.ID_User, t.ID_Technicien
            ORDER BY charge_actuelle ASC, t.niveau_competence DESC";
    
    $technicians = $pdo->query($sql)->fetchAll();
    
    // Obtenir l'ID_Technicien pour chaque utilisateur
    foreach ($technicians as &$tech) {
        $profile = $userModel->getUserProfile($tech['ID_User']);
        $tech['ID_Technicien'] = $profile['profile']['ID_Technicien'] ?? 0;
    }
    
} catch (Exception $e) {
    logMessage('error', 'Error fetching technicians', ['error' => $e->getMessage()]);
}

// Obtenir les départements pour le filtre
$departments = [];
try {
    $departments = $pdo->query("SELECT * FROM departements ORDER BY nom_departement")->fetchAll();
} catch (Exception $e) {
    logMessage('error', 'Error fetching departments', ['error' => $e->getMessage()]);
}

$pageTitle = 'Assignation des Techniciens';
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
    <style>
        .technician-card {
            border: 1px solid #ddd;
            border-radius: 8px;
            padding: 1rem;
            margin-bottom: 1rem;
            background: #f8f9fa;
        }
        .technician-info {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 0.5rem;
        }
        .workload-indicator {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .workload-bar {
            width: 100px;
            height: 8px;
            background: #e9ecef;
            border-radius: 4px;
            overflow: hidden;
        }
        .workload-fill {
            height: 100%;
            transition: width 0.3s ease;
        }
        .assignment-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 2rem;
        }
        @media (max-width: 768px) {
            .assignment-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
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
                    <a href="/intervention/pages/admin/requests.php" class="nav-link">
                        <span class="nav-icon">📋</span>
                        <span class="nav-text">Toutes les Demandes</span>
                    </a>
                </div>
                
                <div class="nav-item">
                    <a href="/intervention/pages/admin/interventions.php" class="nav-link">
                        <span class="nav-icon">🔧</span>
                        <span class="nav-text">Supervision Interventions</span>
                    </a>
                </div>
                
                <div class="nav-item">
                    <a href="/intervention/pages/admin/assign.php" class="nav-link active">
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
                        <h1 class="page-title">👨‍🔧 Assignation des Techniciens</h1>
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
                
                <!-- Statistiques -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon">⏳</div>
                        <div class="stat-content">
                            <h3><?= count($pendingRequests) ?></h3>
                            <p>Demandes en Attente</p>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon">👨‍🔧</div>
                        <div class="stat-content">
                            <h3><?= count($technicians) ?></h3>
                            <p>Techniciens Disponibles</p>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon">🚨</div>
                        <div class="stat-content">
                            <h3><?= count(array_filter($pendingRequests, function($r) { return $r['niveau'] >= 3; })) ?></h3>
                            <p>Priorité Élevée/Critique</p>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon">📅</div>
                        <div class="stat-content">
                            <h3><?= count(array_filter($pendingRequests, function($r) { 
                                return strtotime($r['date_creation']) < strtotime('-24 hours'); 
                            })) ?></h3>
                            <p>Plus de 24h</p>
                        </div>
                    </div>
                </div>
                
                <div class="assignment-grid">
                    <!-- Demandes à Assigner -->
                    <div class="card">
                        <div class="card-header">
                            <h3>📋 Demandes en Attente d'Assignation (<?= count($pendingRequests) ?>)</h3>
                        </div>
                        
                        <div class="card-body">
                            <!-- Filtres -->
                            <form method="GET" class="filters-form" style="margin-bottom: 2rem;">
                                <div class="form-row">
                                    <div class="form-col-6">
                                        <label for="search">Recherche</label>
                                        <input type="text" id="search" name="search" class="form-control" 
                                               placeholder="Titre, description..." 
                                               value="<?= e($filters['search']) ?>">
                                    </div>
                                    
                                    <div class="form-col-6">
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
                                    <a href="/intervention/pages/admin/assign.php" class="btn btn-secondary">🔄 Réinitialiser</a>
                                </div>
                            </form>
                            
                            <!-- Formulaire d'Assignation -->
                            <?php if (!empty($pendingRequests)): ?>
                                <form method="POST" action="">
                                    <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                                    
                                    <div class="table-responsive">
                                        <table class="table table-hover">
                                            <thead>
                                                <tr>
                                                    <th>Demande</th>
                                                    <th>Priorité</th>
                                                    <th>Type</th>
                                                    <th>Demandeur</th>
                                                    <th>Assigner à</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($pendingRequests as $request): ?>
                                                    <tr class="<?= $request['niveau'] >= 3 ? 'table-danger' : '' ?>">
                                                        <td>
                                                            <strong><?= e($request['titre']) ?></strong>
                                                            <br><small class="text-muted">#<?= $request['ID_Demande'] ?> - <?= e($request['localisation']) ?></small>
                                                            <br><small class="text-muted"><?= formatDateTime($request['date_creation']) ?></small>
                                                        </td>
                                                        <td>
                                                            <span class="badge" style="background-color: <?= $request['couleur_gravite'] ?>">
                                                                <?= e($request['nom_gravite']) ?>
                                                            </span>
                                                        </td>
                                                        <td><?= e($request['type_materiel']) ?></td>
                                                        <td>
                                                            <?= e($request['demandeur_prenom'] . ' ' . $request['demandeur_nom']) ?>
                                                            <br><small class="text-muted"><?= e($request['nom_departement']) ?></small>
                                                        </td>
                                                        <td>
                                                            <select name="assignments[<?= $request['ID_Demande'] ?>]" class="form-control">
                                                                <option value="">Sélectionner un technicien</option>
                                                                <?php foreach ($technicians as $tech): ?>
                                                                    <option value="<?= $tech['ID_Technicien'] ?>">
                                                                        <?= e($tech['prenom'] . ' ' . $tech['nom']) ?> 
                                                                        (<?= e($tech['specialite']) ?>) 
                                                                        - Charge: <?= $tech['charge_actuelle'] ?>
                                                                    </option>
                                                                <?php endforeach; ?>
                                                            </select>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                    
                                    <div class="form-actions">
                                        <button type="submit" name="assign_requests" class="btn btn-success">
                                            👨‍🔧 Assigner les Demandes Sélectionnées
                                        </button>
                                    </div>
                                </form>
                            <?php else: ?>
                                <div class="alert alert-success">
                                    <h4>✅ Aucune demande en attente</h4>
                                    <p>Toutes les demandes ont été assignées à des techniciens.</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <!-- Techniciens Disponibles -->
                    <div class="card">
                        <div class="card-header">
                            <h3>👨‍🔧 Techniciens Disponibles</h3>
                        </div>
                        
                        <div class="card-body">
                            <?php foreach ($technicians as $tech): ?>
                                <div class="technician-card">
                                    <div class="technician-info">
                                        <div>
                                            <strong><?= e($tech['prenom'] . ' ' . $tech['nom']) ?></strong>
                                            <br><small class="text-muted"><?= e($tech['specialite']) ?></small>
                                        </div>
                                        <div class="workload-indicator">
                                            <span><?= $tech['charge_actuelle'] ?></span>
                                            <div class="workload-bar">
                                                <div class="workload-fill" style="width: <?= min(100, $tech['charge_actuelle'] * 20) ?>%; 
                                                     background-color: <?= $tech['charge_actuelle'] <= 2 ? '#28a745' : 
                                                                          ($tech['charge_actuelle'] <= 4 ? '#ffc107' : '#dc3545') ?>">
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div style="display: flex; justify-content: space-between; font-size: 0.875rem; color: #6c757d;">
                                        <span>Niveau: <?= e($tech['niveau_competence']) ?>/5</span>
                                        <span>Temps moyen: <?= $tech['temps_moyen'] ? round($tech['temps_moyen'], 1) . 'h' : 'N/A' ?></span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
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
        
        // Auto-assign suggestions based on speciality and workload
        document.addEventListener('DOMContentLoaded', function() {
            const assignSelects = document.querySelectorAll('select[name^="assignments"]');
            
            assignSelects.forEach(function(select) {
                const row = select.closest('tr');
                const typeCell = row.querySelector('td:nth-child(3)');
                const type = typeCell.textContent.trim();
                
                // Auto-suggest based on type and workload
                const options = Array.from(select.options);
                options.forEach(function(option) {
                    if (option.value && option.textContent.includes(type)) {
                        option.style.fontWeight = 'bold';
                        option.style.color = '#007fa3';
                    }
                });
            });
        });
    </script>
</body>
</html>

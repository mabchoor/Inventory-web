<?php
/**
 * Tableau de Bord Principal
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

// Statistiques selon le rôle
$stats = [];
if ($user['role'] === 'Demandeur') {
    $stats = [
        'mes_demandes' => $demandeModel->count(['ID_Employee' => $userProfile['profile']['ID_Employee']]),
        'en_cours' => $demandeModel->count(['ID_Employee' => $userProfile['profile']['ID_Employee'], 'ID_Statut' => 3]),
        'terminees' => $demandeModel->count(['ID_Employee' => $userProfile['profile']['ID_Employee'], 'ID_Statut' => 5])
    ];
} elseif ($user['role'] === 'Technicien') {
    $stats = [
        'assignees' => $demandeModel->count(['ID_Technicien' => $userProfile['profile']['ID_Technicien']]),
        'en_cours' => $demandeModel->count(['ID_Technicien' => $userProfile['profile']['ID_Technicien'], 'ID_Statut' => 3]),
        'terminees' => $demandeModel->count(['ID_Technicien' => $userProfile['profile']['ID_Technicien'], 'ID_Statut' => 5])
    ];
} else {
    $stats = [
        'total_demandes' => $demandeModel->count(),
        'en_attente' => $demandeModel->count(['ID_Statut' => 1]),
        'en_cours' => $demandeModel->count(['ID_Statut' => 3]),
        'terminees' => $demandeModel->count(['ID_Statut' => 5])
    ];
}

$pageTitle = 'Tableau de Bord';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> - <?= e(APP_NAME) ?></title>
    <link rel="stylesheet" href="/intervention/assets/css/main.css">
    <link rel="stylesheet" href="/intervention/assets/css/dashboard.css">
    <!-- Feather Icons -->
    <script src="https://unpkg.com/feather-icons"></script>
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
                    <a href="/intervention/pages/dashboard/index.php" class="nav-link active">
                        <span class="nav-icon"><i data-feather="home"></i></span>
                        <span class="nav-text">Tableau de Bord</span>
                    </a>
                </div>

                <?php if (hasPermission('create_requests')): ?>
                <div class="nav-item">
                    <a href="/intervention/pages/requests/create.php" class="nav-link">
                        <span class="nav-icon"><i data-feather="plus-circle"></i></span>
                        <span class="nav-text">Nouvelle Demande</span>
                    </a>
                </div>
                <?php endif; ?>

                <div class="nav-item">
                    <a href="/intervention/pages/requests/index.php" class="nav-link">
                        <span class="nav-icon"><i data-feather="clipboard"></i></span>
                        <span class="nav-text">Mes Demandes</span>
                    </a>
                </div>

                <?php if (hasPermission('update_interventions')): ?>
                <div class="nav-item">
                    <a href="/intervention/pages/interventions/index.php" class="nav-link">
                        <span class="nav-icon"><i data-feather="tool"></i></span>
                        <span class="nav-text">Interventions</span>
                    </a>
                </div>
                <?php endif; ?>

                <?php if (hasPermission('view_reports')): ?>
                <div class="nav-item">
                    <a href="/intervention/pages/reports/index.php" class="nav-link">
                        <span class="nav-icon"><i data-feather="bar-chart-2"></i></span>
                        <span class="nav-text">Rapports</span>
                    </a>
                </div>
                <?php endif; ?>

                <?php if (hasPermission('all')): ?>
                <div class="nav-item">
                    <a href="/intervention/pages/admin/index.php" class="nav-link">
                        <span class="nav-icon"><i data-feather="settings"></i></span>
                        <span class="nav-text">Administration</span>
                    </a>
                </div>
                <?php endif; ?>

                <div class="nav-item">
                    <a href="/intervention/pages/auth/logout.php" class="nav-link">
                        <span class="nav-icon"><i data-feather="log-out"></i></span>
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
                        <button class="sidebar-toggle" id="sidebarToggle">
                            <i data-feather="menu"></i>
                        </button>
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
                
                <!-- Message de Bienvenue -->
                <div class="welcome-section">
                    <h2>Bienvenue, <?= e($user['prenom']) ?> !</h2>
                    <p>Vous êtes connecté en tant que <strong><?= e($user['role']) ?></strong></p>
                    <?php if (isset($userProfile['profile']['nom_departement'])): ?>
                        <p>Département: <strong><?= e($userProfile['profile']['nom_departement']) ?></strong></p>
                    <?php endif; ?>
                </div>
                
                <!-- Statistiques -->
                <div class="stats-grid">
                    <?php if ($user['role'] === 'Demandeur'): ?>
                        <div class="stat-card">
                            <div class="stat-icon"><i data-feather="clipboard"></i></div>
                            <div class="stat-content">
                                <h3><?= $stats['mes_demandes'] ?></h3>
                                <p>Mes Demandes</p>
                            </div>
                        </div>

                        <div class="stat-card">
                            <div class="stat-icon"><i data-feather="clock"></i></div>
                            <div class="stat-content">
                                <h3><?= $stats['en_cours'] ?></h3>
                                <p>En Cours</p>
                            </div>
                        </div>

                        <div class="stat-card">
                            <div class="stat-icon"><i data-feather="check-circle"></i></div>
                            <div class="stat-content">
                                <h3><?= $stats['terminees'] ?></h3>
                                <p>Terminées</p>
                            </div>
                        </div>
                        
                    <?php elseif ($user['role'] === 'Technicien'): ?>
                        <div class="stat-card">
                            <div class="stat-icon"><i data-feather="tool"></i></div>
                            <div class="stat-content">
                                <h3><?= $stats['assignees'] ?></h3>
                                <p>Assignées</p>
                            </div>
                        </div>

                        <div class="stat-card">
                            <div class="stat-icon"><i data-feather="clock"></i></div>
                            <div class="stat-content">
                                <h3><?= $stats['en_cours'] ?></h3>
                                <p>En Cours</p>
                            </div>
                        </div>

                        <div class="stat-card">
                            <div class="stat-icon"><i data-feather="check-circle"></i></div>
                            <div class="stat-content">
                                <h3><?= $stats['terminees'] ?></h3>
                                <p>Terminées</p>
                            </div>
                        </div>
                        
                    <?php else: ?>
                        <div class="stat-card">
                            <div class="stat-icon"><i data-feather="bar-chart-2"></i></div>
                            <div class="stat-content">
                                <h3><?= $stats['total_demandes'] ?></h3>
                                <p>Total Demandes</p>
                            </div>
                        </div>

                        <div class="stat-card">
                            <div class="stat-icon"><i data-feather="pause-circle"></i></div>
                            <div class="stat-content">
                                <h3><?= $stats['en_attente'] ?></h3>
                                <p>En Attente</p>
                            </div>
                        </div>

                        <div class="stat-card">
                            <div class="stat-icon"><i data-feather="clock"></i></div>
                            <div class="stat-content">
                                <h3><?= $stats['en_cours'] ?></h3>
                                <p>En Cours</p>
                            </div>
                        </div>

                        <div class="stat-card">
                            <div class="stat-icon"><i data-feather="check-circle"></i></div>
                            <div class="stat-content">
                                <h3><?= $stats['terminees'] ?></h3>
                                <p>Terminées</p>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
                
                <!-- Actions Rapides -->
                <div class="quick-actions">
                    <h3>Actions Rapides</h3>
                    <div class="action-buttons">
                        <?php if (hasPermission('create_requests')): ?>
                            <a href="/intervention/pages/requests/create.php" class="btn btn-primary">
                                <i data-feather="plus-circle"></i> Nouvelle Demande
                            </a>
                        <?php endif; ?>

                        <a href="/intervention/pages/requests/index.php" class="btn btn-secondary">
                            <i data-feather="clipboard"></i> Voir les Demandes
                        </a>

                        <?php if (hasPermission('update_interventions')): ?>
                            <a href="/intervention/pages/interventions/index.php" class="btn btn-info">
                                <i data-feather="tool"></i> Mes Interventions
                            </a>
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

        // Initialize Feather Icons
        feather.replace();
    </script>
</body>
</html>

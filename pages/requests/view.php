<?php
/**
 * Affichage d'une Demande
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/models/User.php';
require_once __DIR__ . '/../../includes/models/Demande.php';

// Vérifier l'authentification
requireAuth();

$user = getCurrentUser();
$userModel = new User();
$demandeModel = new Demande();

// Obtenir l'ID de la demande
$requestId = (int)($_GET['id'] ?? 0);

if (!$requestId) {
    setFlashMessage('error', 'Demande non trouvée.');
    redirect('/intervention/pages/requests/index.php');
}

// Obtenir les détails de la demande
$request = $demandeModel->getRequestDetails($requestId);

if (!$request) {
    setFlashMessage('error', 'Demande non trouvée.');
    redirect('/intervention/pages/requests/index.php');
}

// Vérifier les permissions d'accès selon le rôle
$hasAccess = false;

if (in_array($user['role'], ['Administrateur', 'Superviseur'])) {
    // Admin et Superviseur peuvent voir toutes les demandes
    $hasAccess = true;
} elseif ($user['role'] === 'Demandeur') {
    // Demandeur peut voir seulement ses propres demandes
    $userProfile = $userModel->getUserProfile($user['ID_User']);
    $hasAccess = ($userProfile && isset($userProfile['profile']['ID_Employee']) &&
                  $request['ID_Employee'] == $userProfile['profile']['ID_Employee']);
} elseif ($user['role'] === 'Technicien') {
    // Technicien peut voir les demandes qui lui sont assignées
    $userProfile = $userModel->getUserProfile($user['ID_User']);
    $hasAccess = ($userProfile && isset($userProfile['profile']['ID_Technicien']) &&
                  $request['ID_Technicien'] == $userProfile['profile']['ID_Technicien']);
}

if (!$hasAccess) {
    http_response_code(403);
    include __DIR__ . '/../errors/403.php';
    exit;
}

// Obtenir l'historique des statuts
$statusHistory = $demandeModel->getStatusHistory($requestId);

// Obtenir les interventions liées
$pdo = getDbConnection();
$stmt = $pdo->prepare("
    SELECT i.*, u.nom, u.prenom 
    FROM intervention i 
    JOIN technicien t ON i.ID_Technicien = t.ID_Technicien 
    JOIN user u ON t.ID_User = u.ID_User 
    WHERE i.ID_Demande = ? 
    ORDER BY i.date_debut DESC
");
$stmt->execute([$requestId]);
$interventions = $stmt->fetchAll();

$pageTitle = 'Demande #' . $requestId;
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
                    <a href="/intervention/pages/requests/index.php" class="btn btn-secondary">
                        ← Retour à la Liste
                    </a>
                    
                    <?php
                    // Check if user can edit this request
                    $canEdit = false;
                    if ($user['role'] === 'Demandeur') {
                        $userProfile = $userModel->getUserProfile($user['ID_User']);
                        $canEdit = ($userProfile && isset($userProfile['profile']['ID_Employee']) &&
                                   $request['ID_Employee'] == $userProfile['profile']['ID_Employee']) &&
                                  !in_array($request['nom_statut'], ['Terminée', 'Annulée']);
                    } elseif (in_array($user['role'], ['Administrateur', 'Superviseur'])) {
                        $canEdit = !in_array($request['nom_statut'], ['Terminée', 'Annulée']);
                    }
                    ?>

                    <?php if ($canEdit): ?>
                        <a href="/intervention/pages/requests/edit.php?id=<?= $requestId ?>" class="btn btn-primary">
                            ✏️ Modifier
                        </a>
                    <?php endif; ?>

                    <?php
                    // Check if user can delete this request
                    $canDelete = false;
                    if ($user['role'] === 'Demandeur') {
                        $userProfile = $userModel->getUserProfile($user['ID_User']);
                        $canDelete = ($userProfile && isset($userProfile['profile']['ID_Employee']) &&
                                     $request['ID_Employee'] == $userProfile['profile']['ID_Employee']) &&
                                    !in_array($request['nom_statut'], ['En cours', 'Terminée', 'Annulée']);
                    } elseif (in_array($user['role'], ['Administrateur', 'Superviseur'])) {
                        $canDelete = !in_array($request['nom_statut'], ['En cours', 'Terminée', 'Annulée']);
                    }
                    ?>

                    <?php if ($canDelete): ?>
                        <a href="/intervention/pages/requests/delete.php?id=<?= $requestId ?>" class="btn btn-danger">
                            🗑️ Annuler la Demande
                        </a>
                    <?php endif; ?>

                    <?php if (hasPermission('assign_technicians') && $request['nom_statut'] === 'En attente'): ?>
                        <a href="/intervention/pages/requests/assign.php?id=<?= $requestId ?>" class="btn btn-info">
                            👤 Assigner un Technicien
                        </a>
                    <?php endif; ?>
                </div>
                
                <!-- Informations Principales -->
                <div class="card">
                    <div class="card-header">
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <h3><?= e($request['titre']) ?></h3>
                            <div>
                                <span class="badge" style="background-color: <?= $request['couleur_statut'] ?>; margin-right: 0.5rem;">
                                    <?= e($request['nom_statut']) ?>
                                </span>
                                <span class="badge" style="background-color: <?= $request['couleur_gravite'] ?>">
                                    <?= e($request['nom_gravite']) ?>
                                </span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="card-body">
                        <div class="form-row">
                            <div class="form-col-6">
                                <h4>Informations Générales</h4>
                                <table class="table">
                                    <tr>
                                        <td><strong>Numéro de Demande:</strong></td>
                                        <td>#<?= $request['ID_Demande'] ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Date de Création:</strong></td>
                                        <td><?= formatDateTime($request['date_creation']) ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Type de Matériel:</strong></td>
                                        <td><?= e($request['type_materiel']) ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Priorité:</strong></td>
                                        <td>
                                            <span class="badge" style="background-color: <?= $request['couleur_gravite'] ?>">
                                                <?= e($request['nom_gravite']) ?>
                                            </span>
                                            <?php if ($request['delai_resolution_heures']): ?>
                                                <br><small class="text-muted">SLA: <?= $request['delai_resolution_heures'] ?>h</small>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td><strong>Localisation:</strong></td>
                                        <td><?= e($request['localisation']) ?></td>
                                    </tr>
                                    <?php if ($request['date_souhaite']): ?>
                                    <tr>
                                        <td><strong>Date Souhaitée:</strong></td>
                                        <td><?= formatDate($request['date_souhaite']) ?></td>
                                    </tr>
                                    <?php endif; ?>
                                </table>
                            </div>
                            
                            <div class="form-col-6">
                                <h4>Personnes Impliquées</h4>
                                <table class="table">
                                    <tr>
                                        <td><strong>Demandeur:</strong></td>
                                        <td>
                                            <?= e($request['demandeur_prenom'] . ' ' . $request['demandeur_nom']) ?><br>
                                            <small class="text-muted"><?= e($request['demandeur_email']) ?></small><br>
                                            <small class="text-muted"><?= e($request['nom_departement']) ?></small>
                                            <?php if ($request['demandeur_telephone']): ?>
                                                <br><small class="text-muted">📞 <?= e($request['demandeur_telephone']) ?></small>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td><strong>Technicien Assigné:</strong></td>
                                        <td>
                                            <?php if ($request['technicien_nom']): ?>
                                                <?= e($request['technicien_prenom'] . ' ' . $request['technicien_nom']) ?><br>
                                                <small class="text-muted"><?= e($request['technicien_specialite']) ?></small>
                                                <?php if ($request['date_assignation']): ?>
                                                    <br><small class="text-muted">Assigné le <?= formatDateTime($request['date_assignation']) ?></small>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                <em class="text-muted">Non assigné</em>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                        
                        <div style="margin-top: 2rem;">
                            <h4>Description du Problème</h4>
                            <div class="alert alert-info">
                                <?= nl2br(e($request['description'])) ?>
                            </div>
                        </div>
                        
                        <?php if ($request['numero_inventaire'] || $request['materiel_concerne'] || $request['numero_serie'] || $request['marque_modele']): ?>
                        <div style="margin-top: 2rem;">
                            <h4>Informations sur le Matériel</h4>
                            <table class="table">
                                <?php if ($request['numero_inventaire']): ?>
                                <tr>
                                    <td><strong>Numéro d'Inventaire:</strong></td>
                                    <td><?= e($request['numero_inventaire']) ?></td>
                                </tr>
                                <?php endif; ?>
                                <?php if ($request['numero_serie']): ?>
                                <tr>
                                    <td><strong>Numéro de Série:</strong></td>
                                    <td><?= e($request['numero_serie']) ?></td>
                                </tr>
                                <?php endif; ?>
                                <?php if ($request['marque_modele']): ?>
                                <tr>
                                    <td><strong>Marque et Modèle:</strong></td>
                                    <td><?= e($request['marque_modele']) ?></td>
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
                
                <!-- Historique des Statuts -->
                <?php if (!empty($statusHistory)): ?>
                <div class="card">
                    <div class="card-header">
                        <h3>Historique des Statuts</h3>
                    </div>
                    <div class="card-body">
                        <div class="timeline">
                            <?php foreach ($statusHistory as $history): ?>
                                <div class="timeline-item">
                                    <div class="timeline-marker"></div>
                                    <div class="timeline-content">
                                        <h5>
                                            <?php if ($history['ancien_statut']): ?>
                                                <?= e($history['ancien_statut']) ?> → <?= e($history['nouveau_statut']) ?>
                                            <?php else: ?>
                                                <?= e($history['nouveau_statut']) ?>
                                            <?php endif; ?>
                                        </h5>
                                        <p class="text-muted">
                                            Par <?= e($history['prenom'] . ' ' . $history['nom']) ?> 
                                            le <?= formatDateTime($history['date_changement']) ?>
                                        </p>
                                        <?php if ($history['commentaire']): ?>
                                            <p><?= e($history['commentaire']) ?></p>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
                
                <!-- Interventions -->
                <?php if (!empty($interventions)): ?>
                <div class="card">
                    <div class="card-header">
                        <h3>Interventions</h3>
                    </div>
                    <div class="card-body">
                        <?php foreach ($interventions as $intervention): ?>
                            <div class="intervention-item" style="border-left: 4px solid var(--teal-blue); padding-left: 1rem; margin-bottom: 1.5rem;">
                                <h5>Intervention par <?= e($intervention['prenom'] . ' ' . $intervention['nom']) ?></h5>
                                <p class="text-muted">
                                    Début: <?= formatDateTime($intervention['date_debut']) ?>
                                    <?php if ($intervention['date_fin']): ?>
                                        - Fin: <?= formatDateTime($intervention['date_fin']) ?>
                                    <?php endif; ?>
                                </p>
                                
                                <?php if ($intervention['actions_realisees']): ?>
                                    <p><strong>Actions réalisées:</strong><br>
                                    <?= nl2br(e($intervention['actions_realisees'])) ?></p>
                                <?php endif; ?>
                                
                                <?php if ($intervention['materiel_utilise']): ?>
                                    <p><strong>Matériel utilisé:</strong><br>
                                    <?= nl2br(e($intervention['materiel_utilise'])) ?></p>
                                <?php endif; ?>
                                
                                <?php if ($intervention['commentaire_technicien']): ?>
                                    <p><strong>Commentaire du technicien:</strong><br>
                                    <?= nl2br(e($intervention['commentaire_technicien'])) ?></p>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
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
    </script>
    
    <style>
        .timeline {
            position: relative;
            padding-left: 2rem;
        }
        
        .timeline::before {
            content: '';
            position: absolute;
            left: 1rem;
            top: 0;
            bottom: 0;
            width: 2px;
            background: var(--teal-blue);
        }
        
        .timeline-item {
            position: relative;
            margin-bottom: 2rem;
        }
        
        .timeline-marker {
            position: absolute;
            left: -2rem;
            top: 0.5rem;
            width: 12px;
            height: 12px;
            background: var(--teal-blue);
            border-radius: 50%;
            border: 3px solid white;
            box-shadow: 0 0 0 3px var(--teal-blue);
        }
        
        .timeline-content h5 {
            margin-bottom: 0.5rem;
            color: var(--dark-gray);
        }
        
        .intervention-item {
            background: rgba(0, 127, 163, 0.05);
            padding: 1rem;
            border-radius: var(--border-radius);
        }
    </style>
</body>
</html>

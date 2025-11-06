<?php
/**
 * Modification d'une Demande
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
    // Admin et Superviseur peuvent modifier toutes les demandes
    $hasAccess = true;
} elseif ($user['role'] === 'Demandeur') {
    // Demandeur peut modifier seulement ses propres demandes
    $userProfile = $userModel->getUserProfile($user['ID_User']);
    $hasAccess = ($userProfile && isset($userProfile['profile']['ID_Employee']) &&
                  $request['ID_Employee'] == $userProfile['profile']['ID_Employee']);
}

if (!$hasAccess) {
    http_response_code(403);
    include __DIR__ . '/../errors/403.php';
    exit;
}

// Vérifier si la demande peut être modifiée
if (in_array($request['nom_statut'], ['Terminée', 'Annulée'])) {
    setFlashMessage('error', 'Cette demande ne peut plus être modifiée car elle est ' . strtolower($request['nom_statut']) . '.');
    redirect('/intervention/pages/requests/view.php?id=' . $requestId);
}

$errors = [];
$formData = [
    'titre' => $request['titre'],
    'description' => $request['description'],
    'ID_Type_Materiel' => $request['ID_Type_Materiel'],
    'ID_Gravite' => $request['ID_Gravite'],
    'numero_inventaire' => $request['numero_inventaire'],
    'materiel_concerne' => $request['materiel_concerne'],
    'numero_serie' => $request['numero_serie'],
    'marque_modele' => $request['marque_modele'],
    'localisation' => $request['localisation'],
    'date_souhaite' => $request['date_souhaite']
];

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Valider le token CSRF
    if (!isset($_POST['csrf_token']) || !validateCSRFToken($_POST['csrf_token'])) {
        $errors[] = 'Token de sécurité invalide. Veuillez réessayer.';
    } else {
        // Récupérer et nettoyer les données
        $formData = [
            'titre' => sanitizeInput($_POST['titre'] ?? ''),
            'description' => sanitizeInput($_POST['description'] ?? ''),
            'ID_Type_Materiel' => (int)($_POST['ID_Type_Materiel'] ?? 0),
            'ID_Gravite' => (int)($_POST['ID_Gravite'] ?? 3),
            'numero_inventaire' => sanitizeInput($_POST['numero_inventaire'] ?? ''),
            'materiel_concerne' => sanitizeInput($_POST['materiel_concerne'] ?? ''),
            'numero_serie' => sanitizeInput($_POST['numero_serie'] ?? ''),
            'marque_modele' => sanitizeInput($_POST['marque_modele'] ?? ''),
            'localisation' => sanitizeInput($_POST['localisation'] ?? ''),
            'date_souhaite' => $_POST['date_souhaite'] ?? ''
        ];
        
        // Validation
        if (empty($formData['titre'])) {
            $errors[] = 'Le titre est obligatoire.';
        }
        
        if (empty($formData['description'])) {
            $errors[] = 'La description est obligatoire.';
        }
        
        if (empty($formData['ID_Type_Materiel'])) {
            $errors[] = 'Le type de matériel est obligatoire.';
        }
        
        if (empty($formData['localisation'])) {
            $errors[] = 'La localisation est obligatoire.';
        }
        
        // Validation de la date souhaitée
        if (!empty($formData['date_souhaite'])) {
            $dateTime = DateTime::createFromFormat('Y-m-d', $formData['date_souhaite']);
            if (!$dateTime || $dateTime < new DateTime('today')) {
                $errors[] = 'La date souhaitée doit être dans le futur.';
            }
        }
        
        // Si pas d'erreurs, mettre à jour la demande
        if (empty($errors)) {
            try {
                $success = $demandeModel->updateRequest($requestId, $formData);
                
                if ($success) {
                    setFlashMessage('success', 'La demande a été mise à jour avec succès.');
                    redirect('/intervention/pages/requests/view.php?id=' . $requestId);
                } else {
                    $errors[] = 'Erreur lors de la mise à jour de la demande. Veuillez réessayer.';
                }
            } catch (Exception $e) {
                $errors[] = 'Erreur: ' . $e->getMessage();
                logMessage('error', 'Error updating request', ['user_id' => $user['ID_User'], 'request_id' => $requestId, 'error' => $e->getMessage()]);
            }
        }
    }
}

// Obtenir les données pour les formulaires
$pdo = getDbConnection();

// Types de matériel
$stmt = $pdo->query("SELECT * FROM types_materiel WHERE actif = 1 ORDER BY nom_type");
$materialTypes = $stmt->fetchAll();

// Niveaux de gravité
$stmt = $pdo->query("SELECT * FROM niveaux_gravite ORDER BY niveau");
$priorities = $stmt->fetchAll();

$pageTitle = 'Modifier la Demande #' . $requestId;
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
                    <a href="/intervention/pages/requests/create.php" class="nav-link">
                        <span class="nav-icon">➕</span>
                        <span class="nav-text">Nouvelle Demande</span>
                    </a>
                </div>
                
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
                    <a href="/intervention/pages/requests/view.php?id=<?= $requestId ?>" class="btn btn-secondary">
                        ← Retour à la Demande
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
                
                <!-- Informations sur le Statut -->
                <div class="alert alert-info">
                    <strong>Statut actuel:</strong> 
                    <span class="badge" style="background-color: <?= $request['couleur_statut'] ?>">
                        <?= e($request['nom_statut']) ?>
                    </span>
                    <br>
                    <small>Créée le <?= formatDateTime($request['date_creation']) ?></small>
                </div>
                
                <!-- Formulaire de Modification -->
                <form method="POST" action="" class="form-card">
                    <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                    
                    <div class="form-card-header">
                        <h3>Modifier la Demande d'Intervention</h3>
                        <p>Modifiez les informations de votre demande d'intervention.</p>
                    </div>
                    
                    <!-- Informations Générales -->
                    <div class="form-section">
                        <h4>Informations Générales</h4>
                        
                        <div class="form-group">
                            <label for="titre" class="required">Titre de la Demande</label>
                            <input type="text" id="titre" name="titre" class="form-control" 
                                   value="<?= e($formData['titre']) ?>" required
                                   placeholder="Ex: Problème d'impression, Ordinateur lent...">
                        </div>
                        
                        <div class="form-group">
                            <label for="description" class="required">Description Détaillée</label>
                            <textarea id="description" name="description" class="form-control" required
                                      placeholder="Décrivez en détail le problème..."><?= e($formData['description']) ?></textarea>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-col-6">
                                <label for="ID_Type_Materiel" class="required">Type de Matériel</label>
                                <select id="ID_Type_Materiel" name="ID_Type_Materiel" class="form-control" required>
                                    <option value="">Sélectionnez un type</option>
                                    <?php foreach ($materialTypes as $type): ?>
                                        <option value="<?= $type['ID_Type_Materiel'] ?>" 
                                                <?= $formData['ID_Type_Materiel'] == $type['ID_Type_Materiel'] ? 'selected' : '' ?>>
                                            <?= e($type['nom_type']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="form-col-6">
                                <label for="ID_Gravite">Niveau de Priorité</label>
                                <select id="ID_Gravite" name="ID_Gravite" class="form-control">
                                    <?php foreach ($priorities as $priority): ?>
                                        <option value="<?= $priority['ID_Gravite'] ?>" 
                                                <?= $formData['ID_Gravite'] == $priority['ID_Gravite'] ? 'selected' : '' ?>>
                                            <?= e($priority['nom_gravite']) ?> - <?= e($priority['description']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Informations sur le Matériel -->
                    <div class="form-section" style="margin-top: 2rem;">
                        <h4>Informations sur le Matériel</h4>
                        
                        <div class="form-row">
                            <div class="form-col-6">
                                <label for="numero_inventaire">Numéro d'Inventaire</label>
                                <input type="text" id="numero_inventaire" name="numero_inventaire" class="form-control" 
                                       value="<?= e($formData['numero_inventaire']) ?>">
                            </div>
                            
                            <div class="form-col-6">
                                <label for="numero_serie">Numéro de Série</label>
                                <input type="text" id="numero_serie" name="numero_serie" class="form-control" 
                                       value="<?= e($formData['numero_serie']) ?>">
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-col-6">
                                <label for="marque_modele">Marque et Modèle</label>
                                <input type="text" id="marque_modele" name="marque_modele" class="form-control" 
                                       value="<?= e($formData['marque_modele']) ?>">
                            </div>
                            
                            <div class="form-col-6">
                                <label for="localisation" class="required">Localisation</label>
                                <input type="text" id="localisation" name="localisation" class="form-control" 
                                       value="<?= e($formData['localisation']) ?>" required>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="materiel_concerne">Description du Matériel</label>
                            <textarea id="materiel_concerne" name="materiel_concerne" class="form-control"><?= e($formData['materiel_concerne']) ?></textarea>
                        </div>
                    </div>
                    
                    <!-- Planification -->
                    <div class="form-section" style="margin-top: 2rem;">
                        <h4>Planification</h4>
                        
                        <div class="form-group">
                            <label for="date_souhaite">Date Souhaitée d'Intervention</label>
                            <input type="date" id="date_souhaite" name="date_souhaite" class="form-control" 
                                   value="<?= e($formData['date_souhaite']) ?>"
                                   min="<?= date('Y-m-d') ?>">
                        </div>
                    </div>
                    
                    <!-- Actions -->
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            ✅ Enregistrer les Modifications
                        </button>
                        <a href="/intervention/pages/requests/view.php?id=<?= $requestId ?>" class="btn btn-secondary">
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
        document.getElementById('description').addEventListener('input', function() {
            this.style.height = 'auto';
            this.style.height = this.scrollHeight + 'px';
        });
    </script>
</body>
</html>

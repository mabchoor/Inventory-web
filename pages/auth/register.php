<?php
/**
 * Registration Page
 */

require_once __DIR__ . '/../../config.php';

// Redirect if already logged in
if (isLoggedIn()) {
    redirect(getDashboardUrl());
}

$errors = [];
$success = '';
$formData = [
    'nom' => '',
    'prenom' => '',
    'email' => '',
    'password' => '',
    'confirm_password' => '',
    'role' => 'Demandeur',
    'poste' => '',
    'departement' => '',
    'specialite' => '',
    'niveau_competence' => '3'
];

// Get departments for dropdown
try {
    $pdo = getDbConnection();
    $stmt = $pdo->query("SELECT * FROM departements ORDER BY nom_departement");
    $departements = $stmt->fetchAll();
} catch (Exception $e) {
    $departements = [];
    $errors[] = "Erreur lors du chargement des départements.";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get form data
    $formData = [
        'nom' => trim($_POST['nom'] ?? ''),
        'prenom' => trim($_POST['prenom'] ?? ''),
        'email' => trim($_POST['email'] ?? ''),
        'password' => $_POST['password'] ?? '',
        'confirm_password' => $_POST['confirm_password'] ?? '',
        'role' => $_POST['role'] ?? 'Demandeur',
        'poste' => trim($_POST['poste'] ?? ''),
        'departement' => $_POST['departement'] ?? '',
        'specialite' => trim($_POST['specialite'] ?? ''),
        'niveau_competence' => $_POST['niveau_competence'] ?? '3'
    ];
    
    // Validation
    if (empty($formData['nom'])) {
        $errors[] = "Le nom est requis.";
    }
    
    if (empty($formData['prenom'])) {
        $errors[] = "Le prénom est requis.";
    }
    
    if (empty($formData['email'])) {
        $errors[] = "L'email est requis.";
    } elseif (!filter_var($formData['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = "L'email n'est pas valide.";
    }
    
    if (empty($formData['password'])) {
        $errors[] = "Le mot de passe est requis.";
    } elseif (strlen($formData['password']) < 6) {
        $errors[] = "Le mot de passe doit contenir au moins 6 caractères.";
    }
    
    if ($formData['password'] !== $formData['confirm_password']) {
        $errors[] = "Les mots de passe ne correspondent pas.";
    }
    
    if ($formData['role'] === 'Demandeur') {
        if (empty($formData['poste'])) {
            $errors[] = "Le poste est requis pour les demandeurs.";
        }
        if (empty($formData['departement'])) {
            $errors[] = "Le département est requis pour les demandeurs.";
        }
    } elseif ($formData['role'] === 'Technicien') {
        if (empty($formData['specialite'])) {
            $errors[] = "La spécialité est requise pour les techniciens.";
        }
    }
    
    // Check if email already exists
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("SELECT ID_User FROM user WHERE email = ?");
            $stmt->execute([$formData['email']]);
            if ($stmt->fetch()) {
                $errors[] = "Cette adresse email est déjà utilisée.";
            }
        } catch (Exception $e) {
            $errors[] = "Erreur lors de la vérification de l'email.";
        }
    }
    
    // Create user if no errors
    if (empty($errors)) {
        try {
            $pdo->beginTransaction();
            
            // Create user
            $hashedPassword = password_hash($formData['password'], PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("
                INSERT INTO user (nom, prenom, email, password, ID_Role, actif) 
                VALUES (?, ?, ?, ?, ?, 1)
            ");
            
            // Get role ID
            $roleStmt = $pdo->prepare("SELECT ID_Role FROM roles WHERE nom_role = ?");
            $roleStmt->execute([$formData['role']]);
            $roleData = $roleStmt->fetch();
            $roleId = $roleData ? $roleData['ID_Role'] : 4; // Default to Demandeur
            
            $stmt->execute([
                $formData['nom'],
                $formData['prenom'],
                $formData['email'],
                $hashedPassword,
                $roleId
            ]);
            
            $userId = $pdo->lastInsertId();
            
            // Create role-specific record
            if ($formData['role'] === 'Demandeur') {
                $stmt = $pdo->prepare("
                    INSERT INTO demandeur (ID_User, ID_Departement, poste) 
                    VALUES (?, ?, ?)
                ");
                $stmt->execute([$userId, $formData['departement'], $formData['poste']]);
            } elseif ($formData['role'] === 'Technicien') {
                $stmt = $pdo->prepare("
                    INSERT INTO technicien (ID_User, specialite, niveau_competence) 
                    VALUES (?, ?, ?)
                ");
                $stmt->execute([$userId, $formData['specialite'], $formData['niveau_competence']]);
            }
            
            $pdo->commit();

            // Set success message for login page
            setFlashMessage('success', "Inscription réussie ! Bienvenue " . $formData['prenom'] . " " . $formData['nom'] . ". Vous pouvez maintenant vous connecter.");

            // Redirect to login page
            redirect('/intervention/pages/auth/login.php');
            
        } catch (Exception $e) {
            $pdo->rollback();
            $errors[] = "Erreur lors de l'inscription: " . $e->getMessage();
        }
    }
}

$pageTitle = "Inscription - Système d'Intervention";
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    <link rel="stylesheet" href="/intervention/assets/css/main.css">
    <link rel="stylesheet" href="/intervention/assets/css/auth.css">
    <!-- Feather Icons -->
    <script src="https://unpkg.com/feather-icons"></script>
</head>
<body class="auth-page">
    <!-- Urban Floating Icons -->
    <div class="urban-icons">
        <i data-feather="home" class="urban-icon"></i>
        <i data-feather="tool" class="urban-icon"></i>
        <i data-feather="clipboard" class="urban-icon"></i>
        <i data-feather="settings" class="urban-icon"></i>
        <i data-feather="users" class="urban-icon"></i>
        <i data-feather="bar-chart-2" class="urban-icon"></i>
        <i data-feather="briefcase" class="urban-icon"></i>
        <i data-feather="monitor" class="urban-icon"></i>
    </div>

    <div class="auth-container">
        <div class="auth-card register">
            <div class="auth-header">
                <h1>Système d'Intervention</h1>
                <p>Créer un nouveau compte</p>
            </div>

            <div class="auth-body">
                <h2>
                    <i data-feather="user-plus"></i>
                    Inscription
                </h2>

                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <i data-feather="alert-circle"></i>
                        <ul>
                            <?php foreach ($errors as $error): ?>
                                <li><?= e($error) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <?php if ($success): ?>
                    <div class="alert alert-success">
                        <i data-feather="check-circle"></i>
                        <?= e($success) ?>
                    </div>
                <?php endif; ?>

            <form method="POST" class="auth-form" id="registerForm">
                <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">

                <!-- Role Selection -->
                <div class="form-group">
                    <label for="role">
                        <i data-feather="users"></i>
                        Type de compte
                    </label>
                    <select id="role" name="role" class="form-control" required>
                        <option value="Demandeur" <?= $formData['role'] === 'Demandeur' ? 'selected' : '' ?>>
                            Demandeur (Employé)
                        </option>
                        <option value="Technicien" <?= $formData['role'] === 'Technicien' ? 'selected' : '' ?>>
                            Technicien
                        </option>
                    </select>
                </div>

                <!-- Personal Information -->
                <div class="form-row">
                    <div class="form-group">
                        <label for="prenom">
                            <i data-feather="user"></i>
                            Prénom
                        </label>
                        <input 
                            type="text" 
                            id="prenom" 
                            name="prenom" 
                            value="<?= e($formData['prenom']) ?>" 
                            required 
                            class="form-control"
                            placeholder="Votre prénom"
                        >
                    </div>

                    <div class="form-group">
                        <label for="nom">
                            <i data-feather="user"></i>
                            Nom
                        </label>
                        <input 
                            type="text" 
                            id="nom" 
                            name="nom" 
                            value="<?= e($formData['nom']) ?>" 
                            required 
                            class="form-control"
                            placeholder="Votre nom"
                        >
                    </div>
                </div>

                <div class="form-group">
                    <label for="email">
                        <i data-feather="mail"></i>
                        Adresse email
                    </label>
                    <input 
                        type="email" 
                        id="email" 
                        name="email" 
                        value="<?= e($formData['email']) ?>" 
                        required 
                        class="form-control"
                        placeholder="votre.email@entreprise.com"
                    >
                </div>

                <!-- Password -->
                <div class="form-row">
                    <div class="form-group">
                        <label for="password">
                            <i data-feather="lock"></i>
                            Mot de passe
                        </label>
                        <input 
                            type="password" 
                            id="password" 
                            name="password" 
                            required 
                            class="form-control"
                            placeholder="Au moins 6 caractères"
                            minlength="6"
                        >
                    </div>

                    <div class="form-group">
                        <label for="confirm_password">
                            <i data-feather="lock"></i>
                            Confirmer le mot de passe
                        </label>
                        <input 
                            type="password" 
                            id="confirm_password" 
                            name="confirm_password" 
                            required 
                            class="form-control"
                            placeholder="Répéter le mot de passe"
                        >
                    </div>
                </div>

                <!-- Role-specific fields -->
                <div id="demandeur-fields" style="<?= $formData['role'] !== 'Demandeur' ? 'display: none;' : '' ?>">
                    <div class="form-group">
                        <label for="poste">
                            <i data-feather="briefcase"></i>
                            Poste
                        </label>
                        <input 
                            type="text" 
                            id="poste" 
                            name="poste" 
                            value="<?= e($formData['poste']) ?>" 
                            class="form-control"
                            placeholder="Votre poste dans l'entreprise"
                        >
                    </div>

                    <div class="form-group">
                        <label for="departement">
                            <i data-feather="building"></i>
                            Département
                        </label>
                        <select id="departement" name="departement" class="form-control">
                            <option value="">Sélectionner un département</option>
                            <?php foreach ($departements as $dept): ?>
                                <option value="<?= $dept['ID_Departement'] ?>" 
                                        <?= $formData['departement'] == $dept['ID_Departement'] ? 'selected' : '' ?>>
                                    <?= e($dept['nom_departement']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div id="technicien-fields" style="<?= $formData['role'] !== 'Technicien' ? 'display: none;' : '' ?>">
                    <div class="form-group">
                        <label for="specialite">
                            <i data-feather="tool"></i>
                            Spécialité
                        </label>
                        <input 
                            type="text" 
                            id="specialite" 
                            name="specialite" 
                            value="<?= e($formData['specialite']) ?>" 
                            class="form-control"
                            placeholder="Ex: Informatique, Électricité, Plomberie..."
                        >
                    </div>

                    <div class="form-group">
                        <label for="niveau_competence">
                            <i data-feather="star"></i>
                            Niveau de compétence
                        </label>
                        <select id="niveau_competence" name="niveau_competence" class="form-control">
                            <option value="1" <?= $formData['niveau_competence'] == '1' ? 'selected' : '' ?>>1 - Débutant</option>
                            <option value="2" <?= $formData['niveau_competence'] == '2' ? 'selected' : '' ?>>2 - Intermédiaire</option>
                            <option value="3" <?= $formData['niveau_competence'] == '3' ? 'selected' : '' ?>>3 - Confirmé</option>
                            <option value="4" <?= $formData['niveau_competence'] == '4' ? 'selected' : '' ?>>4 - Expert</option>
                            <option value="5" <?= $formData['niveau_competence'] == '5' ? 'selected' : '' ?>>5 - Maître</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <button type="submit" class="btn btn-primary btn-block">
                        <i data-feather="user-plus"></i>
                        S'inscrire
                    </button>
                </div>
            </form>
            </div>

            <div class="auth-footer">
                <p>
                    <i data-feather="log-in"></i>
                    Déjà un compte ? 
                    <a href="/intervention/pages/auth/login.php">Se connecter</a>
                </p>
            </div>
        </div>
    </div>

    <script>
        // Toggle role-specific fields
        document.getElementById('role').addEventListener('change', function() {
            const role = this.value;
            const demandeurFields = document.getElementById('demandeur-fields');
            const technicienFields = document.getElementById('technicien-fields');
            
            if (role === 'Demandeur') {
                demandeurFields.style.display = 'block';
                technicienFields.style.display = 'none';
                
                // Make demandeur fields required
                document.getElementById('poste').required = true;
                document.getElementById('departement').required = true;
                document.getElementById('specialite').required = false;
            } else if (role === 'Technicien') {
                demandeurFields.style.display = 'none';
                technicienFields.style.display = 'block';
                
                // Make technicien fields required
                document.getElementById('poste').required = false;
                document.getElementById('departement').required = false;
                document.getElementById('specialite').required = true;
            }
        });
        
        // Password confirmation validation
        document.getElementById('confirm_password').addEventListener('input', function() {
            const password = document.getElementById('password').value;
            const confirmPassword = this.value;
            
            if (password !== confirmPassword) {
                this.setCustomValidity('Les mots de passe ne correspondent pas');
            } else {
                this.setCustomValidity('');
            }
        });
        
        // Initialize Feather Icons
        feather.replace();
    </script>
</body>
</html>

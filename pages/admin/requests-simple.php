<?php
/**
 * Toutes les Demandes - Version Simplifiée pour Debug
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

echo "<h1>Debug Admin Requests - Version Simplifiée</h1>";
echo "<p>Utilisateur connecté: " . $user['prenom'] . " " . $user['nom'] . " (" . $user['role'] . ")</p>";

// Test simple
$requests = [];
$error = null;

try {
    echo "<h2>Test 1: getAllRequests sans filtres</h2>";
    $requests = $demandeModel->getAllRequests([], 1, 10);
    echo "<p>✅ Succès: " . count($requests) . " demandes récupérées</p>";
    
} catch (Exception $e) {
    $error = $e->getMessage();
    echo "<p style='color: red;'>❌ Erreur: " . $error . "</p>";
    echo "<pre>" . $e->getTraceAsString() . "</pre>";
}

if (!empty($requests)) {
    echo "<h2>Première demande:</h2>";
    echo "<pre>";
    print_r($requests[0]);
    echo "</pre>";
    
    echo "<h2>Affichage en tableau:</h2>";
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr>";
    echo "<th>ID</th>";
    echo "<th>Titre</th>";
    echo "<th>Demandeur</th>";
    echo "<th>Département</th>";
    echo "<th>Statut</th>";
    echo "<th>Date</th>";
    echo "</tr>";
    
    foreach ($requests as $request) {
        echo "<tr>";
        echo "<td>#" . $request['ID_Demande'] . "</td>";
        echo "<td>" . htmlspecialchars($request['titre']) . "</td>";
        echo "<td>" . htmlspecialchars($request['demandeur_prenom'] . ' ' . $request['demandeur_nom']) . "</td>";
        echo "<td>" . htmlspecialchars($request['nom_departement']) . "</td>";
        echo "<td>" . htmlspecialchars($request['nom_statut']) . "</td>";
        echo "<td>" . formatDateTime($request['date_creation']) . "</td>";
        echo "</tr>";
    }
    
    echo "</table>";
}

// Test des statistiques
echo "<h2>Test 2: Statistiques</h2>";

try {
    $pdo = getDbConnection();
    $statsSql = "SELECT 
                    COUNT(*) as total,
                    SUM(CASE WHEN ID_Statut = 1 THEN 1 ELSE 0 END) as en_attente,
                    SUM(CASE WHEN ID_Statut = 2 THEN 1 ELSE 0 END) as assignees,
                    SUM(CASE WHEN ID_Statut = 3 THEN 1 ELSE 0 END) as en_cours,
                    SUM(CASE WHEN ID_Statut = 5 THEN 1 ELSE 0 END) as terminees,
                    SUM(CASE WHEN ID_Statut = 6 THEN 1 ELSE 0 END) as annulees
                 FROM demande";
    
    $stats = $pdo->query($statsSql)->fetch();
    
    echo "<p>✅ Statistiques récupérées:</p>";
    echo "<ul>";
    echo "<li>Total: " . $stats['total'] . "</li>";
    echo "<li>En attente: " . $stats['en_attente'] . "</li>";
    echo "<li>Assignées: " . $stats['assignees'] . "</li>";
    echo "<li>En cours: " . $stats['en_cours'] . "</li>";
    echo "<li>Terminées: " . $stats['terminees'] . "</li>";
    echo "<li>Annulées: " . $stats['annulees'] . "</li>";
    echo "</ul>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Erreur statistiques: " . $e->getMessage() . "</p>";
}

// Test avec filtres
echo "<h2>Test 3: Avec filtres</h2>";

try {
    $filters = ['status' => '1']; // En attente
    $filteredRequests = $demandeModel->getAllRequests($filters, 1, 5);
    echo "<p>✅ Demandes en attente: " . count($filteredRequests) . "</p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Erreur avec filtres: " . $e->getMessage() . "</p>";
}

echo "<hr>";
echo "<h2>Actions</h2>";
echo "<p><a href='/intervention/pages/admin/requests.php'>🔄 Essayer la page normale</a></p>";
echo "<p><a href='/intervention/pages/admin/index.php'>← Retour admin</a></p>";
echo "<p><a href='/intervention/debug-admin-requests.php'>🔍 Debug détaillé</a></p>";

// Afficher les messages flash s'il y en a
if (hasFlashMessage('error')) {
    echo "<div style='background: #f8d7da; color: #721c24; padding: 1rem; border-radius: 4px; margin: 1rem 0;'>";
    echo "<strong>Message d'erreur:</strong> " . getFlashMessage('error');
    echo "</div>";
}

if (hasFlashMessage('success')) {
    echo "<div style='background: #d4edda; color: #155724; padding: 1rem; border-radius: 4px; margin: 1rem 0;'>";
    echo "<strong>Message de succès:</strong> " . getFlashMessage('success');
    echo "</div>";
}
?>

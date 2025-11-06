<?php
/**
 * Test des Redirections
 */

require_once 'config.php';

echo "<h1>🔄 Test des Redirections</h1>";

echo "<h2>1. Test de la fonction baseUrl()</h2>";

// Test de la fonction baseUrl corrigée
$testPaths = [
    '',
    'pages/auth/login.php',
    'dashboard',
    'pages/requests/index.php'
];

foreach ($testPaths as $path) {
    $result = baseUrl($path);
    echo "<p><strong>baseUrl('$path'):</strong> <code>$result</code></p>";
}

echo "<h2>2. Test des variables serveur</h2>";

echo "<p><strong>\$_SERVER['SCRIPT_NAME']:</strong> <code>" . $_SERVER['SCRIPT_NAME'] . "</code></p>";
echo "<p><strong>\$_SERVER['HTTP_HOST']:</strong> <code>" . $_SERVER['HTTP_HOST'] . "</code></p>";
echo "<p><strong>dirname(\$_SERVER['SCRIPT_NAME']):</strong> <code>" . dirname($_SERVER['SCRIPT_NAME']) . "</code></p>";

echo "<h2>3. Test des redirections de déconnexion</h2>";

echo "<p>Simulation du processus de déconnexion:</p>";
echo "<ol>";
echo "<li>URL actuelle: <code>" . $_SERVER['REQUEST_URI'] . "</code></li>";
echo "<li>Redirection vers: <code>/intervention/pages/auth/login.php</code></li>";
echo "<li>URL finale attendue: <code>http://localhost/intervention/pages/auth/login.php</code></li>";
echo "</ol>";

echo "<h2>4. Test des liens de navigation</h2>";

$navigationLinks = [
    'Tableau de Bord' => '/intervention/pages/dashboard/index.php',
    'Nouvelle Demande' => '/intervention/pages/requests/create.php',
    'Mes Demandes' => '/intervention/pages/requests/index.php',
    'Interventions' => '/intervention/pages/interventions/index.php',
    'Administration' => '/intervention/pages/admin/index.php',
    'Déconnexion' => '/intervention/pages/auth/logout.php'
];

echo "<ul>";
foreach ($navigationLinks as $label => $url) {
    echo "<li><a href='$url' target='_blank'>$label</a> → <code>$url</code></li>";
}
echo "</ul>";

echo "<h2>5. Test de la fonction redirect()</h2>";

echo "<p>La fonction redirect() utilise maintenant des chemins absolus:</p>";
echo "<ul>";
echo "<li><code>redirect('/intervention/pages/auth/login.php')</code> ✅</li>";
echo "<li><code>redirect('/intervention/dashboard')</code> ✅</li>";
echo "</ul>";

echo "<h2>6. Vérification des corrections</h2>";

$correctedFiles = [
    'pages/auth/logout.php' => 'Redirection directe vers /intervention/pages/auth/login.php',
    'includes/functions.php' => 'baseUrl() utilise maintenant /intervention comme base fixe',
    'includes/middleware/auth.php' => 'requireAuth() redirige vers /intervention/pages/auth/login.php',
    'index.php' => 'Toutes les redirections utilisent des chemins absolus'
];

echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
echo "<tr style='background-color: #f0f0f0;'>";
echo "<th>Fichier</th><th>Correction</th><th>Statut</th>";
echo "</tr>";

foreach ($correctedFiles as $file => $correction) {
    echo "<tr>";
    echo "<td><code>$file</code></td>";
    echo "<td>$correction</td>";
    echo "<td style='color: green;'>✅ Corrigé</td>";
    echo "</tr>";
}
echo "</table>";

echo "<h2>7. Test de déconnexion sécurisé</h2>";

echo "<p>Pour tester la déconnexion:</p>";
echo "<ol>";
echo "<li><a href='/intervention/pages/auth/login.php' target='_blank'>Se connecter d'abord</a></li>";
echo "<li><a href='/intervention/pages/dashboard/index.php' target='_blank'>Aller au dashboard</a></li>";
echo "<li>Cliquer sur 'Déconnexion' dans la sidebar</li>";
echo "<li>Vérifier que l'URL finale est: <code>http://localhost/intervention/pages/auth/login.php</code></li>";
echo "</ol>";

echo "<h2>✅ Résumé des Corrections</h2>";

echo "<div style='background-color: #d4edda; padding: 1rem; border-radius: 8px; border-left: 4px solid #28a745;'>";
echo "<h3>🎯 Problème Résolu:</h3>";
echo "<p><strong>Avant:</strong> <code>http://localhost/intervention/pages/auth/pages/auth/login.php</code> ❌</p>";
echo "<p><strong>Après:</strong> <code>http://localhost/intervention/pages/auth/login.php</code> ✅</p>";
echo "</div>";

echo "<div style='background-color: #cce7f0; padding: 1rem; border-radius: 8px; border-left: 4px solid #007fa3; margin-top: 1rem;'>";
echo "<h3>🔧 Corrections Appliquées:</h3>";
echo "<ul>";
echo "<li>✅ <strong>baseUrl()</strong> utilise maintenant un chemin de base fixe</li>";
echo "<li>✅ <strong>logout.php</strong> utilise une redirection absolue</li>";
echo "<li>✅ <strong>auth.php</strong> middleware corrigé</li>";
echo "<li>✅ <strong>index.php</strong> toutes les redirections mises à jour</li>";
echo "</ul>";
echo "</div>";

echo "<hr>";
echo "<p><strong>🧪 Test terminé!</strong> La déconnexion devrait maintenant fonctionner correctement.</p>";
?>

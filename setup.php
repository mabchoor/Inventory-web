<?php
/**
 * Intervention Management System Setup Script
 * 
 * This script will:
 * 1. Check database connection
 * 2. Create database if it doesn't exist
 * 3. Run all migrations
 * 4. Verify the setup
 */

require_once __DIR__ . '/config/database.php';

echo "=== Intervention Management System Setup ===\n\n";

// Step 1: Check .env file
echo "Step 1: Checking configuration...\n";
if (!file_exists(__DIR__ . '/.env')) {
    echo "   ✗ .env file not found!\n";
    echo "   Please copy .env.example to .env and configure your database settings.\n";
    exit(1);
}
echo "   ✓ .env file found\n";

// Display current configuration
$config = getDbConfig();
echo "   Database Host: {$config['host']}\n";
echo "   Database Port: {$config['port']}\n";
echo "   Database Name: {$config['database']}\n";
echo "   Database User: {$config['username']}\n";
echo "\n";

// Step 2: Test MySQL connection (without database)
echo "Step 2: Testing MySQL server connection...\n";
try {
    $dsn = "mysql:host={$config['host']};port={$config['port']};charset={$config['charset']}";
    $testPdo = new PDO($dsn, $config['username'], $config['password'], $config['options']);
    echo "   ✓ MySQL server connection successful\n";
} catch (PDOException $e) {
    echo "   ✗ MySQL server connection failed: " . $e->getMessage() . "\n";
    echo "   Please check your database server settings in .env file\n";
    exit(1);
}

// Step 3: Create database if needed
echo "\nStep 3: Ensuring database exists...\n";
if (ensureDatabaseExists()) {
    echo "   ✓ Database is ready\n";
} else {
    echo "   ✗ Failed to create or access database\n";
    exit(1);
}

// Step 4: Test database connection
echo "\nStep 4: Testing database connection...\n";
try {
    $pdo = getDbConnection();
    echo "   ✓ Database connection successful\n";
    
    // Get database info
    $stmt = $pdo->query("SELECT VERSION() as version, DATABASE() as current_db");
    $result = $stmt->fetch();
    echo "   ✓ MySQL Version: " . $result['version'] . "\n";
    echo "   ✓ Connected to database: " . $result['current_db'] . "\n";
} catch (Exception $e) {
    echo "   ✗ Database connection failed: " . $e->getMessage() . "\n";
    exit(1);
}

// Step 5: Run migrations
echo "\nStep 5: Running database migrations...\n";
try {
    require_once __DIR__ . '/migrations/Migration.php';
    require_once __DIR__ . '/migrations/migrate.php';
    
    $runner = new MigrationRunner();
    
    // Check if migrations are needed
    $files = glob(__DIR__ . '/migrations/versions/*.php');
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM migrations");
    $executedCount = $stmt->fetch()['count'];
    
    if (count($files) > $executedCount) {
        echo "   Running pending migrations...\n";
        $runner->up();
        echo "   ✓ All migrations completed successfully\n";
    } else {
        echo "   ✓ All migrations are already up to date\n";
    }
    
} catch (Exception $e) {
    echo "   ✗ Migration failed: " . $e->getMessage() . "\n";
    exit(1);
}

// Step 6: Verify setup
echo "\nStep 6: Verifying setup...\n";

// Check tables
$expectedTables = [
    'roles', 'departements', 'types_materiel', 'statuts_demande', 'niveaux_gravite',
    'user', 'admin', 'demandeur', 'technicien', 'demande', 'intervention',
    'historique_statuts', 'pieces_detachees', 'notifications', 'migrations'
];

$stmt = $pdo->query("SHOW TABLES");
$existingTables = $stmt->fetchAll(PDO::FETCH_COLUMN);

$missingTables = array_diff($expectedTables, $existingTables);

if (empty($missingTables)) {
    echo "   ✓ All required tables present (" . count($existingTables) . " tables)\n";
} else {
    echo "   ✗ Missing tables: " . implode(', ', $missingTables) . "\n";
    exit(1);
}

// Check sample data
$sampleDataTables = ['roles', 'departements', 'types_materiel', 'statuts_demande', 'niveaux_gravite'];
foreach ($sampleDataTables as $table) {
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM `{$table}`");
    $count = $stmt->fetch()['count'];
    if ($count > 0) {
        echo "   ✓ Table '{$table}' has {$count} sample records\n";
    } else {
        echo "   ! Table '{$table}' is empty\n";
    }
}

// Step 7: Create directories
echo "\nStep 7: Creating required directories...\n";
$directories = [
    __DIR__ . '/storage',
    __DIR__ . '/storage/logs',
    __DIR__ . '/storage/cache',
    __DIR__ . '/storage/sessions',
    __DIR__ . '/assets/uploads'
];

foreach ($directories as $dir) {
    if (!is_dir($dir)) {
        if (mkdir($dir, 0755, true)) {
            echo "   ✓ Created directory: " . basename($dir) . "\n";
        } else {
            echo "   ✗ Failed to create directory: " . basename($dir) . "\n";
        }
    } else {
        echo "   ✓ Directory exists: " . basename($dir) . "\n";
    }
}

// Final summary
echo "\n=== Setup Complete! ===\n";
echo "✓ Database: {$config['database']} is ready\n";
echo "✓ Tables: " . count($existingTables) . " tables created\n";
echo "✓ Sample data: Loaded in reference tables\n";
echo "✓ Directories: Created for storage and uploads\n";

echo "\nNext steps:\n";
echo "1. Configure your web server to point to this directory\n";
echo "2. Access the application: " . ($_ENV['APP_URL'] ?? 'http://localhost') . "\n";
echo "3. Create your first admin user (you can add directly to the database)\n";
echo "4. Start using the intervention management system!\n";

echo "\nUseful commands:\n";
echo "- Test setup: php test-migration.php\n";
echo "- Check migrations: php migrations/migrate.php status\n";
echo "- Create new migration: php migrations/migrate.php create \"description\"\n";

echo "\n=== Setup Completed Successfully! ===\n";
?>

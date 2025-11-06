<?php
/**
 * Migration Runner
 * 
 * This script handles running database migrations
 * Usage: php migrate.php [up|down|status|create] [version]
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/Migration.php';

class MigrationRunner {
    private $pdo;
    private $migrationsPath;

    public function __construct() {
        // Ensure database exists before trying to connect
        if (!ensureDatabaseExists()) {
            echo "✗ Cannot proceed without a database connection.\n";
            exit(1);
        }

        $this->pdo = getDbConnection();
        $this->migrationsPath = __DIR__ . '/versions/';
        $this->ensureMigrationsTable();
    }
    
    /**
     * Create migrations table if it doesn't exist
     */
    private function ensureMigrationsTable() {
        $sql = "CREATE TABLE IF NOT EXISTS `migrations` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `version` varchar(255) NOT NULL,
            `description` text,
            `executed_at` timestamp NOT NULL DEFAULT current_timestamp(),
            PRIMARY KEY (`id`),
            UNIQUE KEY `version` (`version`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci";
        
        $this->pdo->exec($sql);
    }
    
    /**
     * Get all migration files
     */
    private function getMigrationFiles() {
        $files = glob($this->migrationsPath . '*.php');
        sort($files);
        return $files;
    }
    
    /**
     * Get executed migrations
     */
    private function getExecutedMigrations() {
        $stmt = $this->pdo->query("SELECT version FROM migrations ORDER BY version");
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }
    
    /**
     * Load migration class from file
     */
    private function loadMigration($file) {
        require_once $file;
        $className = $this->getClassNameFromFile($file);
        return new $className($this->pdo);
    }
    
    /**
     * Extract class name from file path
     */
    private function getClassNameFromFile($file) {
        $filename = basename($file, '.php');
        // Remove timestamp prefix (e.g., "20250623_CreateUsersTable" -> "CreateUsersTable")
        return preg_replace('/^\d+_/', '', $filename);
    }
    
    /**
     * Get version from filename
     */
    private function getVersionFromFile($file) {
        $filename = basename($file, '.php');
        return $filename;
    }
    
    /**
     * Run pending migrations
     */
    public function up($targetVersion = null) {
        $files = $this->getMigrationFiles();
        $executed = $this->getExecutedMigrations();
        
        echo "Running migrations...\n";
        
        foreach ($files as $file) {
            $version = $this->getVersionFromFile($file);
            
            if (in_array($version, $executed)) {
                continue; // Skip already executed migrations
            }
            
            if ($targetVersion && $version > $targetVersion) {
                break; // Stop if we've reached the target version
            }
            
            try {
                $migration = $this->loadMigration($file);

                echo "Executing migration: {$version} - {$migration->getDescription()}\n";

                $this->pdo->beginTransaction();
                $migration->up();

                // Record migration as executed
                $stmt = $this->pdo->prepare("INSERT INTO migrations (version, description) VALUES (?, ?)");
                $stmt->execute([$version, $migration->getDescription()]);

                $this->pdo->commit();

                echo "✓ Migration {$version} completed successfully\n";

            } catch (Exception $e) {
                if ($this->pdo->inTransaction()) {
                    $this->pdo->rollBack();
                }
                echo "✗ Migration {$version} failed: " . $e->getMessage() . "\n";
                exit(1);
            }
        }
        
        echo "All migrations completed successfully!\n";
    }
    
    /**
     * Rollback migrations
     */
    public function down($targetVersion = null) {
        $files = array_reverse($this->getMigrationFiles());
        $executed = $this->getExecutedMigrations();
        
        echo "Rolling back migrations...\n";
        
        foreach ($files as $file) {
            $version = $this->getVersionFromFile($file);
            
            if (!in_array($version, $executed)) {
                continue; // Skip non-executed migrations
            }
            
            if ($targetVersion && $version <= $targetVersion) {
                break; // Stop if we've reached the target version
            }
            
            try {
                $migration = $this->loadMigration($file);

                echo "Rolling back migration: {$version} - {$migration->getDescription()}\n";

                $this->pdo->beginTransaction();
                $migration->down();

                // Remove migration record
                $stmt = $this->pdo->prepare("DELETE FROM migrations WHERE version = ?");
                $stmt->execute([$version]);

                $this->pdo->commit();

                echo "✓ Migration {$version} rolled back successfully\n";

            } catch (Exception $e) {
                if ($this->pdo->inTransaction()) {
                    $this->pdo->rollBack();
                }
                echo "✗ Rollback {$version} failed: " . $e->getMessage() . "\n";
                exit(1);
            }
        }
        
        echo "Rollback completed successfully!\n";
    }
    
    /**
     * Show migration status
     */
    public function status() {
        $files = $this->getMigrationFiles();
        $executed = $this->getExecutedMigrations();
        
        echo "Migration Status:\n";
        echo str_repeat("-", 80) . "\n";
        printf("%-30s %-10s %s\n", "Version", "Status", "Description");
        echo str_repeat("-", 80) . "\n";
        
        foreach ($files as $file) {
            $version = $this->getVersionFromFile($file);
            $migration = $this->loadMigration($file);
            $status = in_array($version, $executed) ? "✓ Applied" : "✗ Pending";
            
            printf("%-30s %-10s %s\n", $version, $status, $migration->getDescription());
        }
        
        echo str_repeat("-", 80) . "\n";
    }
    
    /**
     * Create new migration file
     */
    public function create($name) {
        $timestamp = date('YmdHis');
        $className = $this->toCamelCase($name);
        $filename = "{$timestamp}_{$className}.php";
        $filepath = $this->migrationsPath . $filename;
        
        $template = $this->getMigrationTemplate($className, $name);
        
        if (!is_dir($this->migrationsPath)) {
            mkdir($this->migrationsPath, 0755, true);
        }
        
        file_put_contents($filepath, $template);
        
        echo "Created migration: {$filename}\n";
        echo "Edit the file at: {$filepath}\n";
    }
    
    /**
     * Convert string to CamelCase
     */
    private function toCamelCase($string) {
        return str_replace(' ', '', ucwords(str_replace(['_', '-'], ' ', $string)));
    }
    
    /**
     * Get migration template
     */
    private function getMigrationTemplate($className, $description) {
        return "<?php
/**
 * Migration: {$description}
 * Created: " . date('Y-m-d H:i:s') . "
 */

class {$className} extends Migration {
    protected \$version = '" . date('YmdHis') . "_{$className}';
    protected \$description = '{$description}';
    
    public function up() {
        // Add your migration logic here
        // Example:
        // \$this->execute(\"CREATE TABLE example (id INT AUTO_INCREMENT PRIMARY KEY)\");
    }
    
    public function down() {
        // Add your rollback logic here
        // Example:
        // \$this->execute(\"DROP TABLE IF EXISTS example\");
    }
}
";
    }
}

// Command line interface
if (php_sapi_name() === 'cli') {
    $runner = new MigrationRunner();
    
    $command = $argv[1] ?? 'status';
    $version = $argv[2] ?? null;
    
    switch ($command) {
        case 'up':
            $runner->up($version);
            break;
        case 'down':
            $runner->down($version);
            break;
        case 'status':
            $runner->status();
            break;
        case 'create':
            if (!$version) {
                echo "Usage: php migrate.php create <migration_name>\n";
                exit(1);
            }
            $runner->create($version);
            break;
        default:
            echo "Usage: php migrate.php [up|down|status|create] [version]\n";
            echo "Commands:\n";
            echo "  up [version]     - Run pending migrations (up to version if specified)\n";
            echo "  down [version]   - Rollback migrations (down to version if specified)\n";
            echo "  status          - Show migration status\n";
            echo "  create <name>   - Create new migration file\n";
            exit(1);
    }
}

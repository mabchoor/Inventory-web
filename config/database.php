<?php
/**
 * Database Configuration
 * 
 * This file contains database connection settings and PDO configuration
 */

// Load environment variables if .env file exists
if (file_exists(__DIR__ . '/../.env')) {
    $lines = file(__DIR__ . '/../.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos($line, '=') !== false && strpos($line, '#') !== 0) {
            list($key, $value) = explode('=', $line, 2);
            $_ENV[trim($key)] = trim($value);
        }
    }
}

// Database configuration
$config = [
    'host' => $_ENV['DB_HOST'] ?? 'localhost',
    'port' => $_ENV['DB_PORT'] ?? '3306',
    'database' => $_ENV['DB_NAME'] ?? 'intrventionbd',
    'username' => $_ENV['DB_USER'] ?? 'root',
    'password' => $_ENV['DB_PASS'] ?? '',
    'charset' => $_ENV['DB_CHARSET'] ?? 'utf8mb4',
    'options' => [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci"
    ]
];

/**
 * Get database connection
 *
 * @return PDO Database connection
 * @throws PDOException If connection fails
 */
function getDbConnection() {
    global $config;

    static $pdo = null;

    if ($pdo === null) {
        try {
            // First try to connect to the specific database
            $dsn = "mysql:host={$config['host']};port={$config['port']};dbname={$config['database']};charset={$config['charset']}";
            $pdo = new PDO($dsn, $config['username'], $config['password'], $config['options']);
        } catch (PDOException $e) {
            // If database doesn't exist, try to create it
            if ($e->getCode() == 1049) { // Unknown database error
                try {
                    echo "Database '{$config['database']}' not found. Creating it...\n";

                    // Connect without specifying database
                    $dsn = "mysql:host={$config['host']};port={$config['port']};charset={$config['charset']}";
                    $tempPdo = new PDO($dsn, $config['username'], $config['password'], $config['options']);

                    // Create the database
                    $dbName = $config['database'];
                    $sql = "CREATE DATABASE IF NOT EXISTS `{$dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci";
                    $tempPdo->exec($sql);

                    echo "✓ Database '{$dbName}' created successfully!\n";

                    // Now connect to the newly created database
                    $dsn = "mysql:host={$config['host']};port={$config['port']};dbname={$config['database']};charset={$config['charset']}";
                    $pdo = new PDO($dsn, $config['username'], $config['password'], $config['options']);

                } catch (PDOException $createError) {
                    error_log("Failed to create database: " . $createError->getMessage());
                    throw new PDOException("Database connection failed and could not create database. Error: " . $createError->getMessage());
                }
            } else {
                error_log("Database connection failed: " . $e->getMessage());
                throw new PDOException("Database connection failed. Please check your configuration. Error: " . $e->getMessage());
            }
        }
    }

    // Clean up any hanging transactions
    if ($pdo && $pdo->inTransaction()) {
        error_log("Warning: Found hanging transaction, rolling back");
        $pdo->rollback();
    }

    return $pdo;
}

/**
 * Test database connection
 * 
 * @return bool True if connection successful
 */
function testDbConnection() {
    try {
        $pdo = getDbConnection();
        $pdo->query("SELECT 1");
        return true;
    } catch (PDOException $e) {
        return false;
    }
}

/**
 * Ensure database exists, create if it doesn't
 *
 * @return bool True if database exists or was created successfully
 */
function ensureDatabaseExists() {
    global $config;

    try {
        // Try to connect to the specific database
        $dsn = "mysql:host={$config['host']};port={$config['port']};dbname={$config['database']};charset={$config['charset']}";
        $pdo = new PDO($dsn, $config['username'], $config['password'], $config['options']);
        return true;
    } catch (PDOException $e) {
        if ($e->getCode() == 1049) { // Unknown database error
            try {
                echo "Database '{$config['database']}' not found. Creating it...\n";

                // Connect without specifying database
                $dsn = "mysql:host={$config['host']};port={$config['port']};charset={$config['charset']}";
                $tempPdo = new PDO($dsn, $config['username'], $config['password'], $config['options']);

                // Create the database
                $dbName = $config['database'];
                $sql = "CREATE DATABASE IF NOT EXISTS `{$dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci";
                $tempPdo->exec($sql);

                echo "✓ Database '{$dbName}' created successfully!\n";
                return true;

            } catch (PDOException $createError) {
                echo "✗ Failed to create database: " . $createError->getMessage() . "\n";
                return false;
            }
        } else {
            echo "✗ Database connection error: " . $e->getMessage() . "\n";
            return false;
        }
    }
}

/**
 * Get database configuration
 *
 * @return array Database configuration
 */
function getDbConfig() {
    global $config;
    return $config;
}

// Export configuration for use in other files
return $config;

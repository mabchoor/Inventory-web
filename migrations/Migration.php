<?php
/**
 * Base Migration Class
 * 
 * This class provides the foundation for database migrations
 */

abstract class Migration {
    protected $pdo;
    protected $version;
    protected $description;
    
    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
    }
    
    /**
     * Execute the migration
     */
    abstract public function up();
    
    /**
     * Rollback the migration
     */
    abstract public function down();
    
    /**
     * Get migration version
     */
    public function getVersion() {
        return $this->version;
    }
    
    /**
     * Get migration description
     */
    public function getDescription() {
        return $this->description;
    }
    
    /**
     * Execute SQL statement with error handling
     */
    protected function execute($sql, $params = []) {
        try {
            $stmt = $this->pdo->prepare($sql);
            return $stmt->execute($params);
        } catch (PDOException $e) {
            throw new Exception("Migration SQL Error: " . $e->getMessage() . "\nSQL: " . $sql);
        }
    }
    
    /**
     * Check if table exists
     */
    protected function tableExists($tableName) {
        $sql = "SHOW TABLES LIKE ?";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$tableName]);
        return $stmt->rowCount() > 0;
    }
    
    /**
     * Check if column exists in table
     */
    protected function columnExists($tableName, $columnName) {
        $sql = "SHOW COLUMNS FROM `{$tableName}` LIKE ?";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$columnName]);
        return $stmt->rowCount() > 0;
    }
    
    /**
     * Check if index exists
     */
    protected function indexExists($tableName, $indexName) {
        $sql = "SHOW INDEX FROM `{$tableName}` WHERE Key_name = ?";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$indexName]);
        return $stmt->rowCount() > 0;
    }
    
    /**
     * Add column if it doesn't exist
     */
    protected function addColumnIfNotExists($tableName, $columnName, $columnDefinition) {
        if (!$this->columnExists($tableName, $columnName)) {
            $sql = "ALTER TABLE `{$tableName}` ADD COLUMN `{$columnName}` {$columnDefinition}";
            $this->execute($sql);
            return true;
        }
        return false;
    }
    
    /**
     * Drop column if it exists
     */
    protected function dropColumnIfExists($tableName, $columnName) {
        if ($this->columnExists($tableName, $columnName)) {
            $sql = "ALTER TABLE `{$tableName}` DROP COLUMN `{$columnName}`";
            $this->execute($sql);
            return true;
        }
        return false;
    }
    
    /**
     * Add index if it doesn't exist
     */
    protected function addIndexIfNotExists($tableName, $indexName, $columns, $type = 'INDEX') {
        if (!$this->indexExists($tableName, $indexName)) {
            $columnList = is_array($columns) ? implode('`, `', $columns) : $columns;
            $sql = "ALTER TABLE `{$tableName}` ADD {$type} `{$indexName}` (`{$columnList}`)";
            $this->execute($sql);
            return true;
        }
        return false;
    }
    
    /**
     * Drop index if it exists
     */
    protected function dropIndexIfExists($tableName, $indexName) {
        if ($this->indexExists($tableName, $indexName)) {
            $sql = "ALTER TABLE `{$tableName}` DROP INDEX `{$indexName}`";
            $this->execute($sql);
            return true;
        }
        return false;
    }
    
    /**
     * Log migration action
     */
    protected function log($message) {
        echo "[" . date('Y-m-d H:i:s') . "] " . $message . "\n";
    }
}

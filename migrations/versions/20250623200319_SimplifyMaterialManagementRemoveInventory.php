<?php
/**
 * Migration: Simplify material management remove inventory
 * Created: 2025-06-23 20:03:19
 */

class SimplifyMaterialManagementRemoveInventory extends Migration {
    protected $version = '20250623200319_SimplifyMaterialManagementRemoveInventory';
    protected $description = 'Simplify material management remove inventory';
    
    public function up() {
        $this->log("Simplifying material management...");

        // 1. Drop the pieces_detachees table (inventory management)
        $this->log("Removing inventory management table...");
        $this->execute("DROP TABLE IF EXISTS `pieces_detachees`");

        // 2. Modify the demande table to simplify material reference
        $this->log("Updating demande table structure...");

        // Add new columns for simplified material management
        try {
            $this->execute("ALTER TABLE `demande` ADD COLUMN `materiel_concerne` VARCHAR(200) DEFAULT NULL COMMENT 'Description du matériel concerné'");
        } catch (Exception $e) {
            // Column might already exist, ignore
        }
        try {
            $this->execute("ALTER TABLE `demande` ADD COLUMN `numero_serie` VARCHAR(100) DEFAULT NULL COMMENT 'Numéro de série du matériel'");
        } catch (Exception $e) {
            // Column might already exist, ignore
        }
        try {
            $this->execute("ALTER TABLE `demande` ADD COLUMN `marque_modele` VARCHAR(150) DEFAULT NULL COMMENT 'Marque et modèle du matériel'");
        } catch (Exception $e) {
            // Column might already exist, ignore
        }

        // Update numero_inventaire to be more clear
        $this->execute("ALTER TABLE `demande` MODIFY `numero_inventaire` VARCHAR(100) DEFAULT NULL COMMENT 'Numéro d\'inventaire ou identifiant du matériel'");

        // 3. Modify intervention table to remove parts tracking
        $this->log("Simplifying intervention tracking...");

        // Remove parts-related columns from intervention (ignore errors if columns don't exist)
        try {
            $this->execute("ALTER TABLE `intervention` DROP COLUMN `pieces_utilisees`");
        } catch (Exception $e) {
            // Column might not exist, ignore
        }
        try {
            $this->execute("ALTER TABLE `intervention` DROP COLUMN `cout_pieces`");
        } catch (Exception $e) {
            // Column might not exist, ignore
        }

        // Add simple material info to intervention
        try {
            $this->execute("ALTER TABLE `intervention` ADD COLUMN `materiel_utilise` TEXT DEFAULT NULL COMMENT 'Matériel ou pièces utilisées (description libre)'");
        } catch (Exception $e) {
            // Column might already exist, ignore
        }

        // 4. Update types_materiel to be more general
        $this->log("Updating material types...");

        // Add more general material types
        $this->execute("
            INSERT IGNORE INTO `types_materiel` (`nom_type`, `description`, `actif`) VALUES
            ('Mobilier', 'Mobilier de bureau et équipements', 1),
            ('Électroménager', 'Appareils électroménagers', 1),
            ('Véhicule', 'Véhicules et équipements de transport', 1),
            ('Outillage', 'Outils et équipements techniques', 1),
            ('Autre', 'Autres types de matériel', 1)
        ");

        $this->log("Material management simplified successfully");
    }

    public function down() {
        $this->log("Restoring complex material management...");

        // Restore pieces_detachees table
        $this->execute("
            CREATE TABLE IF NOT EXISTS `pieces_detachees` (
                `ID_Piece` int(11) NOT NULL AUTO_INCREMENT,
                `nom_piece` varchar(100) NOT NULL,
                `reference` varchar(50) NOT NULL,
                `ID_Type_Materiel` int(11) NOT NULL,
                `prix_unitaire` decimal(10,2) DEFAULT NULL,
                `stock_disponible` int(11) DEFAULT 0,
                `stock_minimum` int(11) DEFAULT 5,
                `fournisseur` varchar(100) DEFAULT NULL,
                `actif` tinyint(1) NOT NULL DEFAULT 1,
                PRIMARY KEY (`ID_Piece`),
                UNIQUE KEY `reference` (`reference`),
                KEY `ID_Type_Materiel` (`ID_Type_Materiel`),
                KEY `stock_disponible` (`stock_disponible`),
                CONSTRAINT `fk_pieces_type_materiel` FOREIGN KEY (`ID_Type_Materiel`) REFERENCES `types_materiel` (`ID_Type_Materiel`) ON DELETE RESTRICT ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
        ");

        // Remove added columns
        $this->dropColumnIfExists('demande', 'materiel_concerne');
        $this->dropColumnIfExists('demande', 'numero_serie');
        $this->dropColumnIfExists('demande', 'marque_modele');
        $this->dropColumnIfExists('intervention', 'materiel_utilise');

        // Restore intervention columns
        if (!$this->columnExists('intervention', 'pieces_utilisees')) {
            $this->execute("ALTER TABLE `intervention` ADD COLUMN `pieces_utilisees` TEXT DEFAULT NULL");
        }
        if (!$this->columnExists('intervention', 'cout_pieces')) {
            $this->execute("ALTER TABLE `intervention` ADD COLUMN `cout_pieces` DECIMAL(10,2) DEFAULT NULL");
        }

        // Remove added material types
        $this->execute("DELETE FROM `types_materiel` WHERE `nom_type` IN ('Mobilier', 'Électroménager', 'Véhicule', 'Outillage', 'Autre')");

        $this->log("Complex material management restored");
    }
}

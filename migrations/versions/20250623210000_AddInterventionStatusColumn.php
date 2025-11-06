<?php
/**
 * Migration: Add intervention status column
 * Created: 2025-06-23 21:00:00
 */

class AddInterventionStatusColumn extends Migration {
    protected $version = '20250623210000_AddInterventionStatusColumn';
    protected $description = 'Add statut_intervention column to intervention table';
    
    public function up() {
        $this->log("Adding statut_intervention column to intervention table...");
        
        // Add statut_intervention column
        $this->execute("
            ALTER TABLE `intervention` 
            ADD COLUMN `statut_intervention` enum('En cours','En pause','Terminée','Annulée') NOT NULL DEFAULT 'En cours' 
            AFTER `ID_Technicien`
        ");
        
        // Add resolution column for completed interventions
        $this->execute("
            ALTER TABLE `intervention` 
            ADD COLUMN `resolution` text DEFAULT NULL 
            AFTER `commentaire_demandeur`
        ");
        
        // Add satisfaction_technicien column
        $this->execute("
            ALTER TABLE `intervention` 
            ADD COLUMN `satisfaction_technicien` int(11) DEFAULT NULL 
            AFTER `note_satisfaction`
        ");
        
        // Add temps_reel_heures column
        $this->execute("
            ALTER TABLE `intervention` 
            ADD COLUMN `temps_reel_heures` decimal(5,2) DEFAULT NULL 
            AFTER `temps_estime_heures`
        ");
        
        // Rename existing columns to match our model
        $this->execute("
            ALTER TABLE `intervention` 
            CHANGE COLUMN `pieces_utilisees` `materiel_utilise` text DEFAULT NULL
        ");
        
        $this->log("Intervention table updated successfully");
    }
    
    public function down() {
        $this->log("Removing added columns from intervention table...");
        
        // Remove added columns
        $this->execute("ALTER TABLE `intervention` DROP COLUMN `statut_intervention`");
        $this->execute("ALTER TABLE `intervention` DROP COLUMN `resolution`");
        $this->execute("ALTER TABLE `intervention` DROP COLUMN `satisfaction_technicien`");
        $this->execute("ALTER TABLE `intervention` DROP COLUMN `temps_reel_heures`");
        
        // Rename back
        $this->execute("
            ALTER TABLE `intervention` 
            CHANGE COLUMN `materiel_utilise` `pieces_utilisees` text DEFAULT NULL
        ");
        
        $this->log("Intervention table reverted successfully");
    }
}
?>

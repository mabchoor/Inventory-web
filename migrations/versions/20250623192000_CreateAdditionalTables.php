<?php
/**
 * Migration: Create Additional Tables
 * Created: 2025-06-23 19:20:00
 */

class CreateAdditionalTables extends Migration {
    protected $version = '20250623192000_CreateAdditionalTables';
    protected $description = 'Create intervention, history, parts, and notification tables';
    
    public function up() {
        $this->log("Creating additional tables...");
        
        // Create intervention table
        $this->execute("
            CREATE TABLE IF NOT EXISTS `intervention` (
                `ID_Intervention` int(10) NOT NULL AUTO_INCREMENT,
                `ID_Demande` int(10) NOT NULL,
                `ID_Technicien` int(11) NOT NULL,
                `date_debut` timestamp NOT NULL DEFAULT current_timestamp(),
                `date_fin` timestamp NULL DEFAULT NULL,
                `temps_estime_heures` decimal(5,2) DEFAULT NULL,
                `temps_reel_heures` decimal(5,2) DEFAULT NULL,
                `actions_realisees` text NOT NULL,
                `etat_final` varchar(50) DEFAULT NULL,
                `commentaire_technicien` text DEFAULT NULL,
                `commentaire_demandeur` text DEFAULT NULL,
                `note_satisfaction` int(11) DEFAULT NULL,
                `pieces_utilisees` text DEFAULT NULL,
                `cout_pieces` decimal(10,2) DEFAULT NULL,
                PRIMARY KEY (`ID_Intervention`),
                KEY `ID_Demande` (`ID_Demande`),
                KEY `ID_Technicien` (`ID_Technicien`),
                KEY `date_debut` (`date_debut`),
                CONSTRAINT `fk_intervention_demande` FOREIGN KEY (`ID_Demande`) REFERENCES `demande` (`ID_Demande`) ON DELETE CASCADE ON UPDATE CASCADE,
                CONSTRAINT `fk_intervention_technicien` FOREIGN KEY (`ID_Technicien`) REFERENCES `technicien` (`ID_Technicien`) ON DELETE RESTRICT ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
        ");
        
        // Create historique_statuts table
        $this->execute("
            CREATE TABLE IF NOT EXISTS `historique_statuts` (
                `ID_Historique` int(11) NOT NULL AUTO_INCREMENT,
                `ID_Demande` int(10) NOT NULL,
                `ID_Statut_Ancien` int(11) DEFAULT NULL,
                `ID_Statut_Nouveau` int(11) NOT NULL,
                `ID_User_Modificateur` int(10) NOT NULL,
                `date_changement` timestamp NOT NULL DEFAULT current_timestamp(),
                `commentaire` text DEFAULT NULL,
                PRIMARY KEY (`ID_Historique`),
                KEY `ID_Demande` (`ID_Demande`),
                KEY `ID_Statut_Nouveau` (`ID_Statut_Nouveau`),
                KEY `ID_User_Modificateur` (`ID_User_Modificateur`),
                KEY `date_changement` (`date_changement`),
                CONSTRAINT `fk_historique_demande` FOREIGN KEY (`ID_Demande`) REFERENCES `demande` (`ID_Demande`) ON DELETE CASCADE ON UPDATE CASCADE,
                CONSTRAINT `fk_historique_statut_nouveau` FOREIGN KEY (`ID_Statut_Nouveau`) REFERENCES `statuts_demande` (`ID_Statut`) ON DELETE RESTRICT ON UPDATE CASCADE,
                CONSTRAINT `fk_historique_user` FOREIGN KEY (`ID_User_Modificateur`) REFERENCES `user` (`ID_User`) ON DELETE RESTRICT ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
        ");
        
        // Create pieces_detachees table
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
        
        // Create notifications table
        $this->execute("
            CREATE TABLE IF NOT EXISTS `notifications` (
                `ID_Notification` int(11) NOT NULL AUTO_INCREMENT,
                `ID_User` int(10) NOT NULL,
                `titre` varchar(200) NOT NULL,
                `message` text NOT NULL,
                `type_notification` varchar(50) DEFAULT 'info',
                `lu` tinyint(1) NOT NULL DEFAULT 0,
                `date_creation` timestamp NOT NULL DEFAULT current_timestamp(),
                `date_lecture` timestamp NULL DEFAULT NULL,
                `ID_Demande` int(10) DEFAULT NULL,
                PRIMARY KEY (`ID_Notification`),
                KEY `ID_User` (`ID_User`),
                KEY `ID_Demande` (`ID_Demande`),
                KEY `lu` (`lu`),
                KEY `date_creation` (`date_creation`),
                CONSTRAINT `fk_notifications_user` FOREIGN KEY (`ID_User`) REFERENCES `user` (`ID_User`) ON DELETE CASCADE ON UPDATE CASCADE,
                CONSTRAINT `fk_notifications_demande` FOREIGN KEY (`ID_Demande`) REFERENCES `demande` (`ID_Demande`) ON DELETE CASCADE ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
        ");
        
        $this->log("Additional tables created successfully");
    }
    
    public function down() {
        $this->log("Dropping additional tables...");
        
        // Drop in reverse order to avoid foreign key constraints
        $this->execute("SET FOREIGN_KEY_CHECKS = 0");
        $this->execute("DROP TABLE IF EXISTS `notifications`");
        $this->execute("DROP TABLE IF EXISTS `pieces_detachees`");
        $this->execute("DROP TABLE IF EXISTS `historique_statuts`");
        $this->execute("DROP TABLE IF EXISTS `intervention`");
        $this->execute("SET FOREIGN_KEY_CHECKS = 1");
        
        $this->log("Additional tables dropped successfully");
    }
}

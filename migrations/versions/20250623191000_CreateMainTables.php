<?php
/**
 * Migration: Create Main Tables
 * Created: 2025-06-23 19:10:00
 */

class CreateMainTables extends Migration {
    protected $version = '20250623191000_CreateMainTables';
    protected $description = 'Create main application tables with foreign key relationships';
    
    public function up() {
        $this->log("Creating main tables...");
        
        // Create user table
        $this->execute("
            CREATE TABLE IF NOT EXISTS `user` (
                `ID_User` int(10) NOT NULL AUTO_INCREMENT,
                `nom` varchar(50) NOT NULL,
                `prenom` varchar(50) NOT NULL,
                `email` varchar(255) NOT NULL,
                `password` varchar(255) NOT NULL,
                `ID_Role` int(11) NOT NULL DEFAULT 3,
                `actif` tinyint(1) NOT NULL DEFAULT 1,
                `date_creation` timestamp NOT NULL DEFAULT current_timestamp(),
                `derniere_connexion` timestamp NULL DEFAULT NULL,
                PRIMARY KEY (`ID_User`),
                UNIQUE KEY `email` (`email`),
                KEY `ID_Role` (`ID_Role`),
                CONSTRAINT `fk_user_role` FOREIGN KEY (`ID_Role`) REFERENCES `roles` (`ID_Role`) ON DELETE RESTRICT ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
        ");
        
        // Create admin table
        $this->execute("
            CREATE TABLE IF NOT EXISTS `admin` (
                `ID_Admin` int(11) NOT NULL AUTO_INCREMENT,
                `ID_User` int(11) NOT NULL,
                `niveau_acces` int(11) DEFAULT 1,
                `date_nomination` timestamp NOT NULL DEFAULT current_timestamp(),
                PRIMARY KEY (`ID_Admin`),
                UNIQUE KEY `ID_User` (`ID_User`),
                CONSTRAINT `fk_admin_user` FOREIGN KEY (`ID_User`) REFERENCES `user` (`ID_User`) ON DELETE CASCADE ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
        ");
        
        // Create demandeur table
        $this->execute("
            CREATE TABLE IF NOT EXISTS `demandeur` (
                `ID_Employee` int(11) NOT NULL AUTO_INCREMENT,
                `ID_User` int(11) NOT NULL,
                `ID_Departement` int(11) NOT NULL,
                `poste` varchar(100) DEFAULT NULL,
                `telephone` varchar(20) DEFAULT NULL,
                `date_embauche` date DEFAULT NULL,
                PRIMARY KEY (`ID_Employee`),
                UNIQUE KEY `ID_User` (`ID_User`),
                KEY `ID_Departement` (`ID_Departement`),
                CONSTRAINT `fk_demandeur_user` FOREIGN KEY (`ID_User`) REFERENCES `user` (`ID_User`) ON DELETE CASCADE ON UPDATE CASCADE,
                CONSTRAINT `fk_demandeur_departement` FOREIGN KEY (`ID_Departement`) REFERENCES `departements` (`ID_Departement`) ON DELETE RESTRICT ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
        ");
        
        // Create technicien table
        $this->execute("
            CREATE TABLE IF NOT EXISTS `technicien` (
                `ID_Technicien` int(11) NOT NULL AUTO_INCREMENT,
                `ID_User` int(11) NOT NULL,
                `specialite` varchar(100) DEFAULT NULL,
                `niveau_competence` int(11) DEFAULT 1,
                `disponible` tinyint(1) NOT NULL DEFAULT 1,
                `date_embauche` date DEFAULT NULL,
                PRIMARY KEY (`ID_Technicien`),
                UNIQUE KEY `ID_User` (`ID_User`),
                CONSTRAINT `fk_technicien_user` FOREIGN KEY (`ID_User`) REFERENCES `user` (`ID_User`) ON DELETE CASCADE ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
        ");
        
        // Create demande table
        $this->execute("
            CREATE TABLE IF NOT EXISTS `demande` (
                `ID_Demande` int(10) NOT NULL AUTO_INCREMENT,
                `titre` varchar(200) NOT NULL,
                `description` text NOT NULL,
                `ID_Gravite` int(11) NOT NULL DEFAULT 3,
                `ID_Type_Materiel` int(11) NOT NULL,
                `ID_Statut` int(11) NOT NULL DEFAULT 1,
                `ID_Employee` int(11) NOT NULL,
                `ID_Technicien` int(11) DEFAULT NULL,
                `numero_inventaire` varchar(50) DEFAULT NULL,
                `localisation` varchar(200) DEFAULT NULL,
                `date_creation` timestamp NOT NULL DEFAULT current_timestamp(),
                `date_souhaite` date DEFAULT NULL,
                `date_assignation` timestamp NULL DEFAULT NULL,
                `date_cloture` timestamp NULL DEFAULT NULL,
                `cout_estime` decimal(10,2) DEFAULT NULL,
                `cout_reel` decimal(10,2) DEFAULT NULL,
                PRIMARY KEY (`ID_Demande`),
                KEY `ID_Gravite` (`ID_Gravite`),
                KEY `ID_Type_Materiel` (`ID_Type_Materiel`),
                KEY `ID_Statut` (`ID_Statut`),
                KEY `ID_Employee` (`ID_Employee`),
                KEY `ID_Technicien` (`ID_Technicien`),
                KEY `date_creation` (`date_creation`),
                KEY `numero_inventaire` (`numero_inventaire`),
                CONSTRAINT `fk_demande_gravite` FOREIGN KEY (`ID_Gravite`) REFERENCES `niveaux_gravite` (`ID_Gravite`) ON DELETE RESTRICT ON UPDATE CASCADE,
                CONSTRAINT `fk_demande_type_materiel` FOREIGN KEY (`ID_Type_Materiel`) REFERENCES `types_materiel` (`ID_Type_Materiel`) ON DELETE RESTRICT ON UPDATE CASCADE,
                CONSTRAINT `fk_demande_statut` FOREIGN KEY (`ID_Statut`) REFERENCES `statuts_demande` (`ID_Statut`) ON DELETE RESTRICT ON UPDATE CASCADE,
                CONSTRAINT `fk_demande_employee` FOREIGN KEY (`ID_Employee`) REFERENCES `demandeur` (`ID_Employee`) ON DELETE RESTRICT ON UPDATE CASCADE,
                CONSTRAINT `fk_demande_technicien` FOREIGN KEY (`ID_Technicien`) REFERENCES `technicien` (`ID_Technicien`) ON DELETE SET NULL ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
        ");
        
        $this->log("Main tables created successfully");
    }
    
    public function down() {
        $this->log("Dropping main tables...");
        
        // Drop in reverse order to avoid foreign key constraints
        $this->execute("SET FOREIGN_KEY_CHECKS = 0");
        $this->execute("DROP TABLE IF EXISTS `demande`");
        $this->execute("DROP TABLE IF EXISTS `technicien`");
        $this->execute("DROP TABLE IF EXISTS `demandeur`");
        $this->execute("DROP TABLE IF EXISTS `admin`");
        $this->execute("DROP TABLE IF EXISTS `user`");
        $this->execute("SET FOREIGN_KEY_CHECKS = 1");
        
        $this->log("Main tables dropped successfully");
    }
}

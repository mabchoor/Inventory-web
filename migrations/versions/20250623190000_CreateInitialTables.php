<?php
/**
 * Migration: Create Initial Tables
 * Created: 2025-06-23 19:00:00
 */

class CreateInitialTables extends Migration {
    protected $version = '20250623190000_CreateInitialTables';
    protected $description = 'Create initial database structure with reference tables';
    
    public function up() {
        $this->log("Creating reference tables...");
        
        // Create roles table
        $this->execute("
            CREATE TABLE IF NOT EXISTS `roles` (
                `ID_Role` int(11) NOT NULL AUTO_INCREMENT,
                `nom_role` varchar(30) NOT NULL,
                `description` text DEFAULT NULL,
                `permissions` text DEFAULT NULL,
                PRIMARY KEY (`ID_Role`),
                UNIQUE KEY `nom_role` (`nom_role`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
        ");
        
        // Insert default roles
        $this->execute("
            INSERT IGNORE INTO `roles` (`ID_Role`, `nom_role`, `description`, `permissions`) VALUES
            (1, 'Administrateur', 'Accès complet au système', 'all'),
            (2, 'Technicien', 'Peut traiter les interventions', 'view_requests,update_interventions,create_interventions'),
            (3, 'Demandeur', 'Peut créer des demandes', 'create_requests,view_own_requests'),
            (4, 'Superviseur', 'Peut superviser les équipes', 'view_all_requests,assign_technicians,view_reports')
        ");
        
        // Create departements table
        $this->execute("
            CREATE TABLE IF NOT EXISTS `departements` (
                `ID_Departement` int(11) NOT NULL AUTO_INCREMENT,
                `nom_departement` varchar(100) NOT NULL,
                `description` text DEFAULT NULL,
                `chef_departement` varchar(100) DEFAULT NULL,
                `actif` tinyint(1) NOT NULL DEFAULT 1,
                `date_creation` timestamp NOT NULL DEFAULT current_timestamp(),
                PRIMARY KEY (`ID_Departement`),
                UNIQUE KEY `nom_departement` (`nom_departement`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
        ");
        
        // Insert default departments
        $this->execute("
            INSERT IGNORE INTO `departements` (`ID_Departement`, `nom_departement`, `description`, `chef_departement`, `actif`) VALUES
            (1, 'Informatique', 'Département des technologies de l\'information', 'Jean Dupont', 1),
            (2, 'Ressources Humaines', 'Gestion du personnel et recrutement', 'Marie Martin', 1),
            (3, 'Comptabilité', 'Gestion financière et comptable', 'Pierre Durand', 1),
            (4, 'Marketing', 'Promotion et communication', 'Sophie Bernard', 1),
            (5, 'Production', 'Fabrication et assemblage', 'Michel Rousseau', 1),
            (6, 'Maintenance', 'Entretien et réparation', 'Paul Moreau', 1)
        ");
        
        // Create types_materiel table
        $this->execute("
            CREATE TABLE IF NOT EXISTS `types_materiel` (
                `ID_Type_Materiel` int(11) NOT NULL AUTO_INCREMENT,
                `nom_type` varchar(50) NOT NULL,
                `description` text DEFAULT NULL,
                `actif` tinyint(1) NOT NULL DEFAULT 1,
                PRIMARY KEY (`ID_Type_Materiel`),
                UNIQUE KEY `nom_type` (`nom_type`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
        ");
        
        // Insert default material types
        $this->execute("
            INSERT IGNORE INTO `types_materiel` (`ID_Type_Materiel`, `nom_type`, `description`, `actif`) VALUES
            (1, 'Ordinateur', 'Ordinateurs de bureau et portables', 1),
            (2, 'Imprimante', 'Imprimantes et scanners', 1),
            (3, 'Réseau', 'Équipements réseau (routeurs, switches)', 1),
            (4, 'Téléphonie', 'Téléphones et équipements de communication', 1),
            (5, 'Serveur', 'Serveurs et équipements datacenter', 1),
            (6, 'Logiciel', 'Applications et systèmes logiciels', 1),
            (7, 'Périphérique', 'Écrans, claviers, souris, etc.', 1)
        ");
        
        // Create statuts_demande table
        $this->execute("
            CREATE TABLE IF NOT EXISTS `statuts_demande` (
                `ID_Statut` int(11) NOT NULL AUTO_INCREMENT,
                `nom_statut` varchar(30) NOT NULL,
                `description` text DEFAULT NULL,
                `couleur` varchar(7) DEFAULT NULL,
                `ordre_affichage` int(11) DEFAULT NULL,
                PRIMARY KEY (`ID_Statut`),
                UNIQUE KEY `nom_statut` (`nom_statut`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
        ");
        
        // Insert default statuses
        $this->execute("
            INSERT IGNORE INTO `statuts_demande` (`ID_Statut`, `nom_statut`, `description`, `couleur`, `ordre_affichage`) VALUES
            (1, 'En attente', 'Demande créée, en attente d\'assignation', '#FFA500', 1),
            (2, 'Assignée', 'Demande assignée à un technicien', '#0066CC', 2),
            (3, 'En cours', 'Intervention en cours de réalisation', '#FF6600', 3),
            (4, 'En pause', 'Intervention temporairement suspendue', '#CCCC00', 4),
            (5, 'Terminée', 'Intervention terminée avec succès', '#00CC00', 5),
            (6, 'Annulée', 'Demande annulée', '#CC0000', 6),
            (7, 'Reportée', 'Intervention reportée à une date ultérieure', '#9900CC', 7)
        ");
        
        // Create niveaux_gravite table
        $this->execute("
            CREATE TABLE IF NOT EXISTS `niveaux_gravite` (
                `ID_Gravite` int(11) NOT NULL AUTO_INCREMENT,
                `niveau` int(11) NOT NULL,
                `nom_gravite` varchar(30) NOT NULL,
                `description` text DEFAULT NULL,
                `couleur` varchar(7) DEFAULT NULL,
                `delai_resolution_heures` int(11) DEFAULT NULL,
                PRIMARY KEY (`ID_Gravite`),
                UNIQUE KEY `niveau` (`niveau`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
        ");
        
        // Insert default priority levels
        $this->execute("
            INSERT IGNORE INTO `niveaux_gravite` (`ID_Gravite`, `niveau`, `nom_gravite`, `description`, `couleur`, `delai_resolution_heures`) VALUES
            (1, 1, 'Critique', 'Panne bloquante, arrêt de production', '#FF0000', 4),
            (2, 2, 'Élevée', 'Problème majeur affectant plusieurs utilisateurs', '#FF6600', 24),
            (3, 3, 'Moyenne', 'Problème modéré, impact limité', '#FFCC00', 72),
            (4, 4, 'Faible', 'Problème mineur, pas d\'urgence', '#00CC00', 168),
            (5, 5, 'Très faible', 'Amélioration ou demande non urgente', '#0066CC', 720)
        ");
        
        $this->log("Reference tables created successfully");
    }

    public function down() {
        $this->log("Dropping reference tables...");

        // Drop in reverse order to avoid foreign key constraints
        $this->execute("SET FOREIGN_KEY_CHECKS = 0");
        $this->execute("DROP TABLE IF EXISTS `niveaux_gravite`");
        $this->execute("DROP TABLE IF EXISTS `statuts_demande`");
        $this->execute("DROP TABLE IF EXISTS `types_materiel`");
        $this->execute("DROP TABLE IF EXISTS `departements`");
        $this->execute("DROP TABLE IF EXISTS `roles`");
        $this->execute("SET FOREIGN_KEY_CHECKS = 1");

        $this->log("Reference tables dropped successfully");
    }
}

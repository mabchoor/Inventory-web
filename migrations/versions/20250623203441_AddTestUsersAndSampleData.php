<?php
/**
 * Migration: Add test users and sample data
 * Created: 2025-06-23 20:34:41
 */

class AddTestUsersAndSampleData extends Migration {
    protected $version = '20250623203441_AddTestUsersAndSampleData';
    protected $description = 'Add test users and sample data';
    
    public function up() {
        $this->log("Ajout des utilisateurs de test et données d'exemple...");

        // 1. Créer des utilisateurs de test
        $this->log("Création des utilisateurs de test...");

        // Admin
        $this->execute("
            INSERT IGNORE INTO `user` (ID_User, nom, prenom, email, password, ID_Role, actif) VALUES
            (1, 'Admin', 'Système', 'admin@agence-urbaine.ma', ?, 1, 1)
        ", [password_hash('admin123', PASSWORD_DEFAULT)]);

        // Technicien
        $this->execute("
            INSERT IGNORE INTO `user` (ID_User, nom, prenom, email, password, ID_Role, actif) VALUES
            (2, 'Benali', 'Ahmed', 'ahmed.benali@agence-urbaine.ma', ?, 2, 1)
        ", [password_hash('tech123', PASSWORD_DEFAULT)]);

        // Demandeur
        $this->execute("
            INSERT IGNORE INTO `user` (ID_User, nom, prenom, email, password, ID_Role, actif) VALUES
            (3, 'Alami', 'Fatima', 'fatima.alami@agence-urbaine.ma', ?, 3, 1)
        ", [password_hash('user123', PASSWORD_DEFAULT)]);

        // Superviseur
        $this->execute("
            INSERT IGNORE INTO `user` (ID_User, nom, prenom, email, password, ID_Role, actif) VALUES
            (4, 'Tazi', 'Mohamed', 'mohamed.tazi@agence-urbaine.ma', ?, 4, 1)
        ", [password_hash('super123', PASSWORD_DEFAULT)]);

        // 2. Créer les profils correspondants
        $this->log("Création des profils utilisateurs...");

        // Admin profile
        $this->execute("
            INSERT IGNORE INTO `admin` (ID_Admin, ID_User, niveau_acces) VALUES
            (1, 1, 1)
        ");

        // Technicien profile
        $this->execute("
            INSERT IGNORE INTO `technicien` (ID_Technicien, ID_User, specialite, niveau_competence, disponible) VALUES
            (1, 2, 'Informatique et Réseaux', 3, 1)
        ");

        // Demandeur profile
        $this->execute("
            INSERT IGNORE INTO `demandeur` (ID_Employee, ID_User, ID_Departement, poste, telephone) VALUES
            (1, 3, 1, 'Chargée de Communication', '+212 6 12 34 56 78')
        ");

        // 3. Créer quelques demandes d'exemple
        $this->log("Création de demandes d'exemple...");

        $this->execute("
            INSERT IGNORE INTO `demande` (
                ID_Demande, titre, description, ID_Gravite, ID_Type_Materiel, ID_Statut,
                ID_Employee, numero_inventaire, materiel_concerne, localisation
            ) VALUES
            (1, 'Problème d\'impression', 'L\'imprimante ne fonctionne plus depuis ce matin', 3, 2, 1, 1, 'IMP-001', 'Imprimante HP LaserJet Pro', 'Bureau 201'),
            (2, 'Ordinateur lent', 'L\'ordinateur est très lent au démarrage', 4, 1, 2, 1, 'PC-015', 'Dell OptiPlex 7090', 'Bureau 201'),
            (3, 'Problème de réseau', 'Pas d\'accès internet sur le poste', 2, 3, 3, 1, 'SW-003', 'Switch réseau principal', 'Salle serveur')
        ");

        // Assigner le technicien à quelques demandes
        $this->execute("UPDATE `demande` SET ID_Technicien = 1, date_assignation = NOW() WHERE ID_Demande IN (2, 3)");

        // 4. Créer l'historique des statuts
        $this->log("Création de l'historique des statuts...");

        $this->execute("
            INSERT IGNORE INTO `historique_statuts` (
                ID_Demande, ID_Statut_Ancien, ID_Statut_Nouveau, ID_User_Modificateur, commentaire
            ) VALUES
            (1, NULL, 1, 3, 'Demande créée'),
            (2, NULL, 1, 3, 'Demande créée'),
            (2, 1, 2, 4, 'Demande assignée au technicien Ahmed'),
            (3, NULL, 1, 3, 'Demande créée'),
            (3, 1, 2, 4, 'Demande assignée au technicien Ahmed'),
            (3, 2, 3, 2, 'Intervention démarrée')
        ");

        // 5. Créer une intervention d'exemple
        $this->log("Création d'une intervention d'exemple...");

        $this->execute("
            INSERT IGNORE INTO `intervention` (
                ID_Intervention, ID_Demande, ID_Technicien, date_debut,
                temps_estime_heures, actions_realisees, materiel_utilise
            ) VALUES
            (1, 3, 1, NOW(), 2.0, 'Diagnostic du problème réseau en cours', 'Câble réseau de test')
        ");

        $this->log("Utilisateurs de test et données d'exemple créés avec succès");
    }

    public function down() {
        $this->log("Suppression des utilisateurs de test et données d'exemple...");

        // Supprimer dans l'ordre inverse pour respecter les contraintes
        $this->execute("DELETE FROM `intervention` WHERE ID_Intervention = 1");
        $this->execute("DELETE FROM `historique_statuts` WHERE ID_Demande IN (1, 2, 3)");
        $this->execute("DELETE FROM `demande` WHERE ID_Demande IN (1, 2, 3)");
        $this->execute("DELETE FROM `admin` WHERE ID_Admin = 1");
        $this->execute("DELETE FROM `technicien` WHERE ID_Technicien = 1");
        $this->execute("DELETE FROM `demandeur` WHERE ID_Employee = 1");
        $this->execute("DELETE FROM `user` WHERE ID_User IN (1, 2, 3, 4)");

        $this->log("Utilisateurs de test et données d'exemple supprimés");
    }
}

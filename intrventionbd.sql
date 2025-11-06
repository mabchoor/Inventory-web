-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Hôte : 127.0.0.1
-- Généré le : lun. 23 juin 2025 à 19:22
-- Version du serveur : 10.4.32-MariaDB
-- Version de PHP : 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de données : `intrventionbd`
--

-- --------------------------------------------------------

--
-- Structure de la table `departements`
--

CREATE TABLE `departements` (
  `ID_Departement` int(11) NOT NULL,
  `nom_departement` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `chef_departement` varchar(100) DEFAULT NULL,
  `actif` tinyint(1) NOT NULL DEFAULT 1,
  `date_creation` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Données d'exemple pour la table `departements`
--

INSERT INTO `departements` (`ID_Departement`, `nom_departement`, `description`, `chef_departement`, `actif`) VALUES
(1, 'Informatique', 'Département des technologies de l\'information', 'Jean Dupont', 1),
(2, 'Ressources Humaines', 'Gestion du personnel et recrutement', 'Marie Martin', 1),
(3, 'Comptabilité', 'Gestion financière et comptable', 'Pierre Durand', 1),
(4, 'Marketing', 'Promotion et communication', 'Sophie Bernard', 1),
(5, 'Production', 'Fabrication et assemblage', 'Michel Rousseau', 1),
(6, 'Maintenance', 'Entretien et réparation', 'Paul Moreau', 1);

-- --------------------------------------------------------

--
-- Structure de la table `types_materiel`
--

CREATE TABLE `types_materiel` (
  `ID_Type_Materiel` int(11) NOT NULL,
  `nom_type` varchar(50) NOT NULL,
  `description` text DEFAULT NULL,
  `actif` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Données d'exemple pour la table `types_materiel`
--

INSERT INTO `types_materiel` (`ID_Type_Materiel`, `nom_type`, `description`, `actif`) VALUES
(1, 'Ordinateur', 'Ordinateurs de bureau et portables', 1),
(2, 'Imprimante', 'Imprimantes et scanners', 1),
(3, 'Réseau', 'Équipements réseau (routeurs, switches)', 1),
(4, 'Téléphonie', 'Téléphones et équipements de communication', 1),
(5, 'Serveur', 'Serveurs et équipements datacenter', 1),
(6, 'Logiciel', 'Applications et systèmes logiciels', 1),
(7, 'Périphérique', 'Écrans, claviers, souris, etc.', 1);

-- --------------------------------------------------------

--
-- Structure de la table `statuts_demande`
--

CREATE TABLE `statuts_demande` (
  `ID_Statut` int(11) NOT NULL,
  `nom_statut` varchar(30) NOT NULL,
  `description` text DEFAULT NULL,
  `couleur` varchar(7) DEFAULT NULL,
  `ordre_affichage` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Données d'exemple pour la table `statuts_demande`
--

INSERT INTO `statuts_demande` (`ID_Statut`, `nom_statut`, `description`, `couleur`, `ordre_affichage`) VALUES
(1, 'En attente', 'Demande créée, en attente d\'assignation', '#FFA500', 1),
(2, 'Assignée', 'Demande assignée à un technicien', '#0066CC', 2),
(3, 'En cours', 'Intervention en cours de réalisation', '#FF6600', 3),
(4, 'En pause', 'Intervention temporairement suspendue', '#CCCC00', 4),
(5, 'Terminée', 'Intervention terminée avec succès', '#00CC00', 5),
(6, 'Annulée', 'Demande annulée', '#CC0000', 6),
(7, 'Reportée', 'Intervention reportée à une date ultérieure', '#9900CC', 7);

-- --------------------------------------------------------

--
-- Structure de la table `niveaux_gravite`
--

CREATE TABLE `niveaux_gravite` (
  `ID_Gravite` int(11) NOT NULL,
  `niveau` int(11) NOT NULL,
  `nom_gravite` varchar(30) NOT NULL,
  `description` text DEFAULT NULL,
  `couleur` varchar(7) DEFAULT NULL,
  `delai_resolution_heures` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Données d'exemple pour la table `niveaux_gravite`
--

INSERT INTO `niveaux_gravite` (`ID_Gravite`, `niveau`, `nom_gravite`, `description`, `couleur`, `delai_resolution_heures`) VALUES
(1, 1, 'Critique', 'Panne bloquante, arrêt de production', '#FF0000', 4),
(2, 2, 'Élevée', 'Problème majeur affectant plusieurs utilisateurs', '#FF6600', 24),
(3, 3, 'Moyenne', 'Problème modéré, impact limité', '#FFCC00', 72),
(4, 4, 'Faible', 'Problème mineur, pas d\'urgence', '#00CC00', 168),
(5, 5, 'Très faible', 'Amélioration ou demande non urgente', '#0066CC', 720);

-- --------------------------------------------------------

--
-- Structure de la table `roles`
--

CREATE TABLE `roles` (
  `ID_Role` int(11) NOT NULL,
  `nom_role` varchar(30) NOT NULL,
  `description` text DEFAULT NULL,
  `permissions` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Données d'exemple pour la table `roles`
--

INSERT INTO `roles` (`ID_Role`, `nom_role`, `description`, `permissions`) VALUES
(1, 'Administrateur', 'Accès complet au système', 'all'),
(2, 'Technicien', 'Peut traiter les interventions', 'view_requests,update_interventions,create_interventions'),
(3, 'Demandeur', 'Peut créer des demandes', 'create_requests,view_own_requests'),
(4, 'Superviseur', 'Peut superviser les équipes', 'view_all_requests,assign_technicians,view_reports');

-- --------------------------------------------------------

--
-- Structure de la table `user`
--

CREATE TABLE `user` (
  `ID_User` int(10) NOT NULL,
  `nom` varchar(50) NOT NULL,
  `prenom` varchar(50) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `ID_Role` int(11) NOT NULL DEFAULT 3,
  `actif` tinyint(1) NOT NULL DEFAULT 1,
  `date_creation` timestamp NOT NULL DEFAULT current_timestamp(),
  `derniere_connexion` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `admin`
--

CREATE TABLE `admin` (
  `ID_Admin` int(11) NOT NULL,
  `ID_User` int(11) NOT NULL,
  `niveau_acces` int(11) DEFAULT 1,
  `date_nomination` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `demandeur`
--

CREATE TABLE `demandeur` (
  `ID_Employee` int(11) NOT NULL,
  `ID_User` int(11) NOT NULL,
  `ID_Departement` int(11) NOT NULL,
  `poste` varchar(100) DEFAULT NULL,
  `telephone` varchar(20) DEFAULT NULL,
  `date_embauche` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `technicien`
--

CREATE TABLE `technicien` (
  `ID_Technicien` int(11) NOT NULL,
  `ID_User` int(11) NOT NULL,
  `specialite` varchar(100) DEFAULT NULL,
  `niveau_competence` int(11) DEFAULT 1,
  `disponible` tinyint(1) NOT NULL DEFAULT 1,
  `date_embauche` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `demande`
--

CREATE TABLE `demande` (
  `ID_Demande` int(10) NOT NULL,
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
  `cout_reel` decimal(10,2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `intervention`
--

CREATE TABLE `intervention` (
  `ID_Intervention` int(10) NOT NULL,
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
  `cout_pieces` decimal(10,2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `historique_statuts`
--

CREATE TABLE `historique_statuts` (
  `ID_Historique` int(11) NOT NULL,
  `ID_Demande` int(10) NOT NULL,
  `ID_Statut_Ancien` int(11) DEFAULT NULL,
  `ID_Statut_Nouveau` int(11) NOT NULL,
  `ID_User_Modificateur` int(10) NOT NULL,
  `date_changement` timestamp NOT NULL DEFAULT current_timestamp(),
  `commentaire` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `pieces_detachees`
--

CREATE TABLE `pieces_detachees` (
  `ID_Piece` int(11) NOT NULL,
  `nom_piece` varchar(100) NOT NULL,
  `reference` varchar(50) NOT NULL,
  `ID_Type_Materiel` int(11) NOT NULL,
  `prix_unitaire` decimal(10,2) DEFAULT NULL,
  `stock_disponible` int(11) DEFAULT 0,
  `stock_minimum` int(11) DEFAULT 5,
  `fournisseur` varchar(100) DEFAULT NULL,
  `actif` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `notifications`
--

CREATE TABLE `notifications` (
  `ID_Notification` int(11) NOT NULL,
  `ID_User` int(10) NOT NULL,
  `titre` varchar(200) NOT NULL,
  `message` text NOT NULL,
  `type_notification` varchar(50) DEFAULT 'info',
  `lu` tinyint(1) NOT NULL DEFAULT 0,
  `date_creation` timestamp NOT NULL DEFAULT current_timestamp(),
  `date_lecture` timestamp NULL DEFAULT NULL,
  `ID_Demande` int(10) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Index pour les tables déchargées
--

--
-- Index pour la table `departements`
--
ALTER TABLE `departements`
  ADD PRIMARY KEY (`ID_Departement`),
  ADD UNIQUE KEY `nom_departement` (`nom_departement`);

--
-- Index pour la table `types_materiel`
--
ALTER TABLE `types_materiel`
  ADD PRIMARY KEY (`ID_Type_Materiel`),
  ADD UNIQUE KEY `nom_type` (`nom_type`);

--
-- Index pour la table `statuts_demande`
--
ALTER TABLE `statuts_demande`
  ADD PRIMARY KEY (`ID_Statut`),
  ADD UNIQUE KEY `nom_statut` (`nom_statut`);

--
-- Index pour la table `niveaux_gravite`
--
ALTER TABLE `niveaux_gravite`
  ADD PRIMARY KEY (`ID_Gravite`),
  ADD UNIQUE KEY `niveau` (`niveau`);

--
-- Index pour la table `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`ID_Role`),
  ADD UNIQUE KEY `nom_role` (`nom_role`);

--
-- Index pour la table `user`
--
ALTER TABLE `user`
  ADD PRIMARY KEY (`ID_User`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `ID_Role` (`ID_Role`);

--
-- Index pour la table `admin`
--
ALTER TABLE `admin`
  ADD PRIMARY KEY (`ID_Admin`),
  ADD UNIQUE KEY `ID_User` (`ID_User`);

--
-- Index pour la table `demandeur`
--
ALTER TABLE `demandeur`
  ADD PRIMARY KEY (`ID_Employee`),
  ADD UNIQUE KEY `ID_User` (`ID_User`),
  ADD KEY `ID_Departement` (`ID_Departement`);

--
-- Index pour la table `technicien`
--
ALTER TABLE `technicien`
  ADD PRIMARY KEY (`ID_Technicien`),
  ADD UNIQUE KEY `ID_User` (`ID_User`);

--
-- Index pour la table `demande`
--
ALTER TABLE `demande`
  ADD PRIMARY KEY (`ID_Demande`),
  ADD KEY `ID_Gravite` (`ID_Gravite`),
  ADD KEY `ID_Type_Materiel` (`ID_Type_Materiel`),
  ADD KEY `ID_Statut` (`ID_Statut`),
  ADD KEY `ID_Employee` (`ID_Employee`),
  ADD KEY `ID_Technicien` (`ID_Technicien`),
  ADD KEY `date_creation` (`date_creation`),
  ADD KEY `numero_inventaire` (`numero_inventaire`);

--
-- Index pour la table `intervention`
--
ALTER TABLE `intervention`
  ADD PRIMARY KEY (`ID_Intervention`),
  ADD KEY `ID_Demande` (`ID_Demande`),
  ADD KEY `ID_Technicien` (`ID_Technicien`),
  ADD KEY `date_debut` (`date_debut`);

--
-- Index pour la table `historique_statuts`
--
ALTER TABLE `historique_statuts`
  ADD PRIMARY KEY (`ID_Historique`),
  ADD KEY `ID_Demande` (`ID_Demande`),
  ADD KEY `ID_Statut_Nouveau` (`ID_Statut_Nouveau`),
  ADD KEY `ID_User_Modificateur` (`ID_User_Modificateur`),
  ADD KEY `date_changement` (`date_changement`);

--
-- Index pour la table `pieces_detachees`
--
ALTER TABLE `pieces_detachees`
  ADD PRIMARY KEY (`ID_Piece`),
  ADD UNIQUE KEY `reference` (`reference`),
  ADD KEY `ID_Type_Materiel` (`ID_Type_Materiel`),
  ADD KEY `stock_disponible` (`stock_disponible`);

--
-- Index pour la table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`ID_Notification`),
  ADD KEY `ID_User` (`ID_User`),
  ADD KEY `ID_Demande` (`ID_Demande`),
  ADD KEY `lu` (`lu`),
  ADD KEY `date_creation` (`date_creation`);

--
-- AUTO_INCREMENT pour les tables déchargées
--

--
-- AUTO_INCREMENT pour la table `departements`
--
ALTER TABLE `departements`
  MODIFY `ID_Departement` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT pour la table `types_materiel`
--
ALTER TABLE `types_materiel`
  MODIFY `ID_Type_Materiel` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT pour la table `statuts_demande`
--
ALTER TABLE `statuts_demande`
  MODIFY `ID_Statut` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT pour la table `niveaux_gravite`
--
ALTER TABLE `niveaux_gravite`
  MODIFY `ID_Gravite` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT pour la table `roles`
--
ALTER TABLE `roles`
  MODIFY `ID_Role` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT pour la table `user`
--
ALTER TABLE `user`
  MODIFY `ID_User` int(10) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `admin`
--
ALTER TABLE `admin`
  MODIFY `ID_Admin` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `demandeur`
--
ALTER TABLE `demandeur`
  MODIFY `ID_Employee` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `technicien`
--
ALTER TABLE `technicien`
  MODIFY `ID_Technicien` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `demande`
--
ALTER TABLE `demande`
  MODIFY `ID_Demande` int(10) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `intervention`
--
ALTER TABLE `intervention`
  MODIFY `ID_Intervention` int(10) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `historique_statuts`
--
ALTER TABLE `historique_statuts`
  MODIFY `ID_Historique` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `pieces_detachees`
--
ALTER TABLE `pieces_detachees`
  MODIFY `ID_Piece` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `ID_Notification` int(11) NOT NULL AUTO_INCREMENT;

--
-- Contraintes pour les tables déchargées
--

--
-- Contraintes pour la table `user`
--
ALTER TABLE `user`
  ADD CONSTRAINT `fk_user_role` FOREIGN KEY (`ID_Role`) REFERENCES `roles` (`ID_Role`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Contraintes pour la table `admin`
--
ALTER TABLE `admin`
  ADD CONSTRAINT `fk_admin_user` FOREIGN KEY (`ID_User`) REFERENCES `user` (`ID_User`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Contraintes pour la table `demandeur`
--
ALTER TABLE `demandeur`
  ADD CONSTRAINT `fk_demandeur_user` FOREIGN KEY (`ID_User`) REFERENCES `user` (`ID_User`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_demandeur_departement` FOREIGN KEY (`ID_Departement`) REFERENCES `departements` (`ID_Departement`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Contraintes pour la table `technicien`
--
ALTER TABLE `technicien`
  ADD CONSTRAINT `fk_technicien_user` FOREIGN KEY (`ID_User`) REFERENCES `user` (`ID_User`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Contraintes pour la table `demande`
--
ALTER TABLE `demande`
  ADD CONSTRAINT `fk_demande_gravite` FOREIGN KEY (`ID_Gravite`) REFERENCES `niveaux_gravite` (`ID_Gravite`) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_demande_type_materiel` FOREIGN KEY (`ID_Type_Materiel`) REFERENCES `types_materiel` (`ID_Type_Materiel`) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_demande_statut` FOREIGN KEY (`ID_Statut`) REFERENCES `statuts_demande` (`ID_Statut`) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_demande_employee` FOREIGN KEY (`ID_Employee`) REFERENCES `demandeur` (`ID_Employee`) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_demande_technicien` FOREIGN KEY (`ID_Technicien`) REFERENCES `technicien` (`ID_Technicien`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Contraintes pour la table `intervention`
--
ALTER TABLE `intervention`
  ADD CONSTRAINT `fk_intervention_demande` FOREIGN KEY (`ID_Demande`) REFERENCES `demande` (`ID_Demande`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_intervention_technicien` FOREIGN KEY (`ID_Technicien`) REFERENCES `technicien` (`ID_Technicien`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Contraintes pour la table `historique_statuts`
--
ALTER TABLE `historique_statuts`
  ADD CONSTRAINT `fk_historique_demande` FOREIGN KEY (`ID_Demande`) REFERENCES `demande` (`ID_Demande`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_historique_statut_nouveau` FOREIGN KEY (`ID_Statut_Nouveau`) REFERENCES `statuts_demande` (`ID_Statut`) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_historique_user` FOREIGN KEY (`ID_User_Modificateur`) REFERENCES `user` (`ID_User`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Contraintes pour la table `pieces_detachees`
--
ALTER TABLE `pieces_detachees`
  ADD CONSTRAINT `fk_pieces_type_materiel` FOREIGN KEY (`ID_Type_Materiel`) REFERENCES `types_materiel` (`ID_Type_Materiel`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Contraintes pour la table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `fk_notifications_user` FOREIGN KEY (`ID_User`) REFERENCES `user` (`ID_User`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_notifications_demande` FOREIGN KEY (`ID_Demande`) REFERENCES `demande` (`ID_Demande`) ON DELETE CASCADE ON UPDATE CASCADE;

COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;

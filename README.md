# 🏢 Système de Gestion d'Interventions - Agence Urbaine

## 📋 Description

Système complet de gestion des demandes d'intervention technique développé pour l'Agence Urbaine. Permet la gestion du cycle complet depuis la création d'une demande jusqu'à la finalisation de l'intervention par les techniciens.

## ✨ Fonctionnalités Principales

### 🔐 **Gestion Multi-Rôles**
- **Administrateur** - Gestion complète du système
- **Superviseur** - Supervision et assignation des interventions
- **Technicien** - Réalisation des interventions (inscription libre)
- **Demandeur** - Création et suivi des demandes (inscription libre)

### 📋 **Gestion des Demandes**
- Création de demandes avec priorités
- Suivi en temps réel des statuts
- Filtrage et recherche avancée
- Assignation intelligente aux techniciens

### 🔧 **Gestion des Interventions**
- Démarrage et suivi des interventions
- Gestion des temps (estimé vs réel)
- Mise à jour des statuts
- Rapports d'intervention

### 👨‍💼 **Administration Avancée**
- Supervision en temps réel
- Tableaux de bord avec métriques
- Gestion des utilisateurs
- Assignation optimisée

## 🚀 Installation

### Prérequis
- PHP 7.4+
- MySQL 5.7+
- Apache/Nginx
- XAMPP (recommandé pour développement)

### Étapes d'Installation

1. **Cloner le projet**
```bash
git clone [repository-url]
cd intervention
```

2. **Configuration de la base de données**
```bash
# Importer le fichier SQL
mysql -u root -p < database/intervention_db.sql
```

3. **Configuration**
```bash
# Copier et modifier le fichier de configuration
cp config/database.example.php config/database.php
# Modifier les paramètres de connexion DB
```

4. **Accès**
```
URL: http://localhost/intervention/
```

## 🔐 Comptes de Test

### Administrateur
- **Email:** admin@agence-urbaine.ma
- **Mot de passe:** admin123

### Superviseur
- **Email:** mohamed.tazi@agence-urbaine.ma
- **Mot de passe:** super123

### Technicien
- **Email:** ahmed.benali@agence-urbaine.ma
- **Mot de passe:** tech123

### Demandeur
- **Email:** fatima.alami@agence-urbaine.ma
- **Mot de passe:** demandeur123

## 📁 Structure du Projet

```
intervention/
├── assets/                 # CSS, JS, images
├── config/                 # Configuration
├── includes/
│   ├── models/            # Modèles de données
│   ├── auth.php           # Authentification
│   ├── functions.php      # Fonctions utilitaires
│   └── header.php         # En-tête commun
├── pages/
│   ├── admin/             # Interface administration
│   ├── dashboard/         # Tableaux de bord
│   ├── interventions/     # Gestion interventions
│   └── requests/          # Gestion demandes
├── database/              # Scripts SQL
├── devprogress.md         # Documentation développement
└── README.md              # Ce fichier
```

## 🎯 Utilisation

### Inscription (Nouveaux Utilisateurs)
1. Accéder à la page d'inscription: `http://localhost/intervention/register`
2. Choisir le type de compte (Technicien ou Demandeur)
3. Remplir les informations personnelles
4. Compléter les champs spécifiques au rôle
5. Créer un compte et se connecter

### Pour les Demandeurs
1. S'inscrire ou se connecter avec ses identifiants
2. Créer une nouvelle demande d'intervention
3. Suivre l'évolution de ses demandes
4. Consulter les rapports d'intervention

### Pour les Techniciens
1. Se connecter et voir les demandes assignées
2. Démarrer les interventions
3. Mettre à jour le statut et les actions réalisées
4. Finaliser les interventions avec rapport

### Pour les Superviseurs/Admins
1. Superviser toutes les demandes et interventions
2. Assigner les demandes aux techniciens
3. Suivre les performances et métriques
4. Gérer les utilisateurs du système

## 🔧 Technologies Utilisées

- **Backend:** PHP 7.4+
- **Base de données:** MySQL
- **Frontend:** HTML5, CSS3, JavaScript
- **Icônes:** Feather Icons (moderne et léger)
- **Framework CSS:** Custom (couleurs Agence Urbaine)
- **Architecture:** MVC Pattern
- **Sécurité:** CSRF Protection, XSS Prevention

## 📊 Fonctionnalités Avancées

### Intelligence d'Assignation
- Suggestions automatiques basées sur les spécialités
- Équilibrage de la charge de travail
- Priorisation intelligente des demandes

### Monitoring en Temps Réel
- Tableaux de bord dynamiques
- Alertes pour demandes critiques
- Métriques de performance

### Interface Responsive
- Adaptation mobile et tablette
- Navigation intuitive avec icônes Feather
- Design moderne

## 🎨 Design et Interface

### Palette de Couleurs Agence Urbaine
- **Gold Brown:** #b88c45
- **Teal Blue:** #007fa3
- **Green:** #4c9f38
- **Dark Red:** #912423
- **Light Red:** #b44036
- **Dark Gray:** #4a4a4a

### Système d'Icônes
- **Bibliothèque:** Feather Icons
- **Style:** Moderne, minimaliste, cohérent
- **Tailles:** Adaptatives selon le contexte
- **Couleurs:** Intégrées à la palette Agence Urbaine

## 📈 Métriques

- **50+ fonctionnalités** implémentées
- **4 rôles utilisateur** distincts
- **6 statuts de demandes** gérés
- **4 statuts d'interventions** suivis
- **Interface responsive** complète
- **60+ icônes** Feather intégrées

## 🔍 Dépannage

### Problèmes Courants

1. **Erreur de connexion DB**
   - Vérifier les paramètres dans `config/database.php`
   - S'assurer que MySQL est démarré

2. **Page blanche**
   - Activer l'affichage des erreurs PHP
   - Vérifier les logs d'erreur

3. **Icônes non affichées**
   - Vérifier la connexion internet (CDN Feather Icons)
   - S'assurer que `feather.replace()` est appelé

4. **Problème de permissions**
   - Vérifier les permissions des fichiers
   - S'assurer que le serveur web peut écrire

## 📞 Support

Pour toute question ou problème:
- Consulter la documentation dans `devprogress.md`
- Vérifier les logs d'erreur
- Contacter l'équipe de développement

## 📄 Licence

Projet développé pour l'Agence Urbaine. Tous droits réservés.

---

**Système de Gestion d'Interventions v1.0**  
*Développé avec ❤️ pour l'Agence Urbaine*  
*Interface moderne avec Feather Icons*
"# Inventory-web" 

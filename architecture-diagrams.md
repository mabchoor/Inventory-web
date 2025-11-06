# 🏗️ Architecture et Workflows - Système de Gestion d'Interventions

## 📋 Vue d'Ensemble

Ce document présente l'architecture technique et les workflows du système de gestion d'interventions à travers des diagrammes Mermaid interactifs.

---

## 🏛️ Architecture Système

### Architecture Globale

```mermaid
graph TB
    subgraph "Frontend"
        UI[Interface Web]
        Mobile[Interface Mobile]
    end
    
    subgraph "Backend PHP"
        Auth[Authentification]
        API[Controllers]
        Models[Modèles]
        DB[Base de Données]
    end
    
    subgraph "Stockage"
        MySQL[(MySQL Database)]
        Files[Fichiers/Images]
        Sessions[Sessions]
    end
    
    UI --> Auth
    Mobile --> Auth
    Auth --> API
    API --> Models
    Models --> MySQL
    API --> Files
    Auth --> Sessions
    
    style UI fill:#e1f5fe
    style Mobile fill:#e8f5e8
    style Auth fill:#fff3e0
    style API fill:#f3e5f5
    style Models fill:#e0f2f1
    style MySQL fill:#ffebee
```

### Architecture MVC

```mermaid
graph LR
    subgraph "Model (Modèles)"
        User[User.php]
        Demande[Demande.php]
        Intervention[Intervention.php]
        BaseModel[BaseModel.php]
    end
    
    subgraph "View (Vues)"
        Pages[Pages PHP]
        Templates[Templates]
        Assets[CSS/JS]
    end
    
    subgraph "Controller (Contrôleurs)"
        Auth[auth.php]
        Functions[functions.php]
        Config[config.php]
    end
    
    Pages --> Auth
    Auth --> User
    Pages --> Demande
    Pages --> Intervention
    User --> BaseModel
    Demande --> BaseModel
    Intervention --> BaseModel
    BaseModel --> MySQL[(Database)]
    
    style User fill:#e3f2fd
    style Demande fill:#e8f5e8
    style Intervention fill:#fff3e0
    style BaseModel fill:#f3e5f5
```

---

## 👥 Gestion des Rôles et Permissions

### Hiérarchie des Rôles

```mermaid
graph TD
    Admin[👨‍💼 Administrateur]
    Supervisor[👨‍💼 Superviseur]
    Technician[👨‍🔧 Technicien]
    Requester[👤 Demandeur]
    
    Admin --> Supervisor
    Admin --> Technician
    Admin --> Requester
    Supervisor --> Technician
    Supervisor --> Requester
    
    Admin -.-> AdminPerms[Gestion complète du système]
    Supervisor -.-> SuperPerms[Supervision et assignation]
    Technician -.-> TechPerms[Réalisation interventions]
    Requester -.-> ReqPerms[Création et suivi demandes]
    
    style Admin fill:#ffcdd2
    style Supervisor fill:#fff3e0
    style Technician fill:#e1f5fe
    style Requester fill:#e8f5e8
```

### Matrice des Permissions

```mermaid
graph LR
    subgraph "Fonctionnalités"
        CreateReq[Créer Demande]
        ViewReq[Voir Demandes]
        AssignReq[Assigner Demandes]
        StartInt[Démarrer Intervention]
        ManageUsers[Gérer Utilisateurs]
        ViewReports[Voir Rapports]
    end
    
    subgraph "Rôles"
        Admin[Admin]
        Super[Superviseur]
        Tech[Technicien]
        Req[Demandeur]
    end
    
    Admin --> CreateReq
    Admin --> ViewReq
    Admin --> AssignReq
    Admin --> StartInt
    Admin --> ManageUsers
    Admin --> ViewReports
    
    Super --> ViewReq
    Super --> AssignReq
    Super --> ViewReports
    
    Tech --> ViewReq
    Tech --> StartInt
    
    Req --> CreateReq
    Req --> ViewReq
    
    style Admin fill:#ffcdd2
    style Super fill:#fff3e0
    style Tech fill:#e1f5fe
    style Req fill:#e8f5e8
```

---

## 🔄 Workflows Métier

### Cycle de Vie d'une Demande

```mermaid
stateDiagram-v2
    [*] --> EnAttente : Création demande
    EnAttente --> Assignée : Assignation technicien
    Assignée --> EnCours : Démarrage intervention
    EnCours --> EnPause : Pause intervention
    EnPause --> EnCours : Reprise intervention
    EnCours --> Terminée : Finalisation
    EnAttente --> Annulée : Annulation
    Assignée --> Annulée : Annulation
    Terminée --> [*]
    Annulée --> [*]
    
    note right of EnAttente
        Demande créée par
        le demandeur
    end note
    
    note right of Assignée
        Technicien assigné
        par superviseur
    end note
    
    note right of EnCours
        Intervention active
        par technicien
    end note
```

### Processus d'Assignation

```mermaid
flowchart TD
    Start([Nouvelle Demande]) --> CheckPriority{Vérifier Priorité}
    CheckPriority -->|Critique| UrgentAssign[Assignation Immédiate]
    CheckPriority -->|Normale| CheckWorkload{Vérifier Charge Travail}
    
    CheckWorkload --> FindTech[Trouver Technicien Disponible]
    FindTech --> CheckSkills{Compétences Requises?}
    CheckSkills -->|Oui| Assign[Assigner Technicien]
    CheckSkills -->|Non| FindOther[Chercher Autre Technicien]
    FindOther --> CheckSkills
    
    UrgentAssign --> Assign
    Assign --> Notify[Notifier Technicien]
    Notify --> End([Demande Assignée])
    
    style Start fill:#e8f5e8
    style UrgentAssign fill:#ffcdd2
    style Assign fill:#e1f5fe
    style End fill:#e8f5e8
```

### Workflow d'Intervention

```mermaid
sequenceDiagram
    participant D as Demandeur
    participant S as Superviseur
    participant T as Technicien
    participant Sys as Système
    
    D->>Sys: Créer demande
    Sys->>S: Notification nouvelle demande
    S->>Sys: Assigner à technicien
    Sys->>T: Notification assignation
    
    T->>Sys: Démarrer intervention
    Sys->>D: Notification début intervention
    
    loop Mise à jour progression
        T->>Sys: Mettre à jour statut
        Sys->>S: Notification progression
    end
    
    T->>Sys: Finaliser intervention
    Sys->>D: Notification fin intervention
    Sys->>S: Rapport final
```

---

## 🗄️ Modèle de Données

### Schéma de Base de Données

```mermaid
erDiagram
    USER {
        int ID_User PK
        string nom
        string prenom
        string email
        string password
        int ID_Role FK
        boolean actif
    }
    
    DEMANDEUR {
        int ID_Employee PK
        int ID_User FK
        int ID_Departement FK
        string poste
    }
    
    TECHNICIEN {
        int ID_Technicien PK
        int ID_User FK
        string specialite
        int niveau_competence
    }
    
    DEMANDE {
        int ID_Demande PK
        string titre
        text description
        int ID_Type_Materiel FK
        int ID_Gravite FK
        int ID_Employee FK
        int ID_Technicien FK
        int ID_Statut FK
        datetime date_creation
        datetime date_assignation
    }
    
    INTERVENTION {
        int ID_Intervention PK
        int ID_Demande FK
        int ID_Technicien FK
        datetime date_debut
        datetime date_fin
        decimal temps_estime_heures
        decimal temps_reel_heures
        string statut_intervention
        text actions_realisees
    }
    
    USER ||--o{ DEMANDEUR : "est"
    USER ||--o{ TECHNICIEN : "est"
    DEMANDEUR ||--o{ DEMANDE : "crée"
    TECHNICIEN ||--o{ DEMANDE : "assigné à"
    TECHNICIEN ||--o{ INTERVENTION : "réalise"
    DEMANDE ||--|| INTERVENTION : "génère"
```

### Relations Principales

```mermaid
graph LR
    subgraph "Utilisateurs"
        User[User]
        Demandeur[Demandeur]
        Technicien[Technicien]
    end
    
    subgraph "Processus"
        Demande[Demande]
        Intervention[Intervention]
        Historique[Historique]
    end
    
    subgraph "Référentiels"
        TypeMateriel[Type Matériel]
        Gravite[Gravité]
        Statut[Statut]
        Departement[Département]
    end
    
    User --> Demandeur
    User --> Technicien
    Demandeur --> Demande
    Technicien --> Demande
    Demande --> Intervention
    Intervention --> Historique
    
    TypeMateriel --> Demande
    Gravite --> Demande
    Statut --> Demande
    Departement --> Demandeur
    
    style User fill:#e3f2fd
    style Demande fill:#e8f5e8
    style Intervention fill:#fff3e0
```

---

## 🔐 Flux d'Authentification

### Processus de Connexion

```mermaid
flowchart TD
    Start([Utilisateur se connecte]) --> ValidateForm{Formulaire valide?}
    ValidateForm -->|Non| ShowError[Afficher erreurs]
    ShowError --> Start
    
    ValidateForm -->|Oui| CheckUser{Utilisateur existe?}
    CheckUser -->|Non| InvalidUser[Utilisateur invalide]
    InvalidUser --> Start
    
    CheckUser -->|Oui| CheckPassword{Mot de passe correct?}
    CheckPassword -->|Non| InvalidPassword[Mot de passe invalide]
    InvalidPassword --> Start
    
    CheckPassword -->|Oui| CheckActive{Compte actif?}
    CheckActive -->|Non| AccountDisabled[Compte désactivé]
    AccountDisabled --> Start
    
    CheckActive -->|Oui| CreateSession[Créer session]
    CreateSession --> CheckRole{Vérifier rôle}
    CheckRole --> RedirectDashboard[Rediriger vers tableau de bord]
    RedirectDashboard --> End([Connexion réussie])
    
    style Start fill:#e8f5e8
    style ShowError fill:#ffcdd2
    style InvalidUser fill:#ffcdd2
    style InvalidPassword fill:#ffcdd2
    style AccountDisabled fill:#ffcdd2
    style End fill:#e8f5e8
```

### Gestion des Sessions

```mermaid
sequenceDiagram
    participant U as Utilisateur
    participant F as Frontend
    participant A as Auth System
    participant DB as Database
    participant S as Session Store
    
    U->>F: Login request
    F->>A: Validate credentials
    A->>DB: Check user
    DB-->>A: User data
    A->>S: Create session
    S-->>A: Session ID
    A-->>F: Session token
    F-->>U: Redirect to dashboard
    
    Note over U,S: Session active
    
    U->>F: Request page
    F->>A: Validate session
    A->>S: Check session
    S-->>A: Session valid
    A-->>F: Access granted
    F-->>U: Page content
```

---

## 📊 Architecture des Données

### Flux de Données

```mermaid
graph TD
    subgraph "Couche Présentation"
        UI[Interface Utilisateur]
        Forms[Formulaires]
        Tables[Tableaux]
    end
    
    subgraph "Couche Logique"
        Controllers[Contrôleurs]
        Validation[Validation]
        Business[Logique Métier]
    end
    
    subgraph "Couche Données"
        Models[Modèles]
        DAO[Data Access]
        Cache[Cache]
    end
    
    subgraph "Stockage"
        MySQL[(MySQL)]
        Files[(Fichiers)]
        Sessions[(Sessions)]
    end
    
    UI --> Controllers
    Forms --> Validation
    Tables --> Business
    Controllers --> Models
    Validation --> Models
    Business --> Models
    Models --> DAO
    DAO --> MySQL
    DAO --> Files
    Controllers --> Sessions
    Models --> Cache
    
    style UI fill:#e1f5fe
    style Controllers fill:#f3e5f5
    style Models fill:#e0f2f1
    style MySQL fill:#ffebee
```

Ce document fournit une vue complète de l'architecture système avec des diagrammes interactifs Mermaid pour faciliter la compréhension et la maintenance du système.

# 🔄 Workflows Métier et Processus - Système de Gestion d'Interventions

## 📋 Vue d'Ensemble

Ce document détaille les workflows métier, les processus utilisateur et les interactions du système à travers des diagrammes Mermaid.

---

## 🎯 Parcours Utilisateur par Rôle

### Parcours Demandeur

```mermaid
journey
    title Parcours du Demandeur
    section Connexion
      Se connecter: 5: Demandeur
      Accéder au dashboard: 4: Demandeur
    section Création Demande
      Cliquer "Nouvelle demande": 5: Demandeur
      Remplir formulaire: 3: Demandeur
      Sélectionner priorité: 4: Demandeur
      Soumettre demande: 5: Demandeur
    section Suivi
      Voir statut demande: 5: Demandeur
      Recevoir notifications: 4: Demandeur
      Consulter progression: 4: Demandeur
    section Finalisation
      Évaluer intervention: 4: Demandeur
      Confirmer résolution: 5: Demandeur
```

### Parcours Technicien

```mermaid
journey
    title Parcours du Technicien
    section Connexion
      Se connecter: 5: Technicien
      Voir demandes assignées: 5: Technicien
    section Intervention
      Sélectionner demande: 4: Technicien
      Démarrer intervention: 5: Technicien
      Estimer temps: 3: Technicien
    section Réalisation
      Mettre à jour progression: 4: Technicien
      Ajouter commentaires: 4: Technicien
      Pause si nécessaire: 3: Technicien
    section Finalisation
      Compléter intervention: 5: Technicien
      Rédiger rapport: 3: Technicien
      Clôturer demande: 5: Technicien
```

### Parcours Superviseur

```mermaid
journey
    title Parcours du Superviseur
    section Supervision
      Voir tableau de bord: 5: Superviseur
      Analyser demandes: 4: Superviseur
      Identifier priorités: 4: Superviseur
    section Assignation
      Sélectionner demande: 4: Superviseur
      Choisir technicien: 3: Superviseur
      Assigner intervention: 5: Superviseur
    section Monitoring
      Suivre progression: 5: Superviseur
      Vérifier délais: 4: Superviseur
      Réassigner si besoin: 2: Superviseur
    section Reporting
      Générer rapports: 4: Superviseur
      Analyser performances: 4: Superviseur
```

---

## 🔄 Processus Détaillés

### Processus de Création de Demande

```mermaid
flowchart TD
    Start([Demandeur connecté]) --> Dashboard[Accès Dashboard]
    Dashboard --> NewRequest[Clic "Nouvelle Demande"]
    NewRequest --> Form[Formulaire de Création]
    
    Form --> FillTitle[Saisir Titre]
    FillTitle --> FillDesc[Saisir Description]
    FillDesc --> SelectType[Sélectionner Type Matériel]
    SelectType --> SelectPriority[Sélectionner Priorité]
    SelectPriority --> FillLocation[Saisir Localisation]
    FillLocation --> FillInventory[Numéro Inventaire]
    
    FillInventory --> Validate{Validation}
    Validate -->|Erreurs| ShowErrors[Afficher Erreurs]
    ShowErrors --> Form
    
    Validate -->|OK| Save[Sauvegarder Demande]
    Save --> GenerateID[Générer ID Demande]
    GenerateID --> SetStatus[Statut: En Attente]
    SetStatus --> LogHistory[Historique: Création]
    LogHistory --> NotifySuper[Notifier Superviseur]
    NotifySuper --> Success[Message Succès]
    Success --> ViewRequest[Voir Demande Créée]
    ViewRequest --> End([Fin])
    
    style Start fill:#e8f5e8
    style ShowErrors fill:#ffcdd2
    style Success fill:#e8f5e8
    style End fill:#e8f5e8
```

### Processus d'Assignation Intelligente

```mermaid
flowchart TD
    NewRequest([Nouvelle Demande]) --> AnalyzePriority{Analyser Priorité}
    
    AnalyzePriority -->|Critique| UrgentPath[Chemin Urgent]
    AnalyzePriority -->|Normale| NormalPath[Chemin Normal]
    
    UrgentPath --> FindAvailable[Trouver Technicien Disponible]
    FindAvailable --> CheckOnline{En ligne?}
    CheckOnline -->|Oui| AssignImmediate[Assignation Immédiate]
    CheckOnline -->|Non| NotifyUrgent[Notification Urgente]
    NotifyUrgent --> AssignImmediate
    
    NormalPath --> AnalyzeType[Analyser Type Matériel]
    AnalyzeType --> FindSpecialist[Trouver Spécialiste]
    FindSpecialist --> CheckWorkload[Vérifier Charge]
    CheckWorkload --> BalanceLoad[Équilibrer Charge]
    BalanceLoad --> OptimalAssign[Assignation Optimale]
    
    AssignImmediate --> UpdateStatus[Statut: Assignée]
    OptimalAssign --> UpdateStatus
    UpdateStatus --> NotifyTech[Notifier Technicien]
    NotifyTech --> LogAssignment[Log Assignation]
    LogAssignment --> End([Assignation Terminée])
    
    style NewRequest fill:#e8f5e8
    style UrgentPath fill:#ffcdd2
    style NormalPath fill:#e1f5fe
    style End fill:#e8f5e8
```

### Processus de Démarrage d'Intervention

```mermaid
stateDiagram-v2
    [*] --> Assigned : Demande assignée
    
    state Assigned {
        [*] --> ViewRequest : Technicien consulte
        ViewRequest --> AnalyzeProblem : Analyse problème
        AnalyzeProblem --> EstimateTime : Estimation temps
        EstimateTime --> ReadyToStart : Prêt à démarrer
    }
    
    Assigned --> Starting : Clic "Démarrer"
    
    state Starting {
        [*] --> ValidateForm : Validation formulaire
        ValidateForm --> CreateIntervention : Création intervention
        CreateIntervention --> UpdateStatus : Mise à jour statut
        UpdateStatus --> StartTimer : Démarrage chrono
    }
    
    Starting --> InProgress : Intervention démarrée
    
    state InProgress {
        [*] --> Working : Travail en cours
        Working --> UpdateProgress : Mise à jour
        UpdateProgress --> Working
        Working --> Pause : Pause temporaire
        Pause --> Working : Reprise
        Working --> Complete : Finalisation
    }
    
    InProgress --> Completed : Intervention terminée
    Completed --> [*]
```

---

## 📊 Flux de Données en Temps Réel

### Mise à Jour Temps Réel des Statuts

```mermaid
sequenceDiagram
    participant T as Technicien
    participant UI as Interface
    participant Server as Serveur
    participant DB as Base de Données
    participant S as Superviseur
    participant D as Demandeur
    
    T->>UI: Mise à jour statut
    UI->>Server: POST /update-status
    Server->>DB: UPDATE intervention
    DB-->>Server: Confirmation
    Server-->>UI: Statut mis à jour
    UI-->>T: Confirmation visuelle
    
    par Notifications parallèles
        Server->>S: Notification superviseur
        Server->>D: Notification demandeur
    end
    
    Note over T,D: Tous les acteurs sont informés en temps réel
```

### Calcul de Progression Automatique

```mermaid
graph LR
    subgraph "Données d'Entrée"
        StartTime[Heure Début]
        EstimatedTime[Temps Estimé]
        CurrentTime[Heure Actuelle]
    end
    
    subgraph "Calculs"
        ElapsedCalc[Temps Écoulé = Current - Start]
        ProgressCalc[Progression = Elapsed / Estimated * 100]
        StatusCalc[Statut = f(Progression)]
    end
    
    subgraph "Affichage"
        ProgressBar[Barre de Progression]
        TimeDisplay[Affichage Temps]
        ColorCode[Code Couleur]
    end
    
    StartTime --> ElapsedCalc
    CurrentTime --> ElapsedCalc
    ElapsedCalc --> ProgressCalc
    EstimatedTime --> ProgressCalc
    ProgressCalc --> StatusCalc
    
    ProgressCalc --> ProgressBar
    ElapsedCalc --> TimeDisplay
    StatusCalc --> ColorCode
    
    style StartTime fill:#e8f5e8
    style ProgressBar fill:#e1f5fe
    style ColorCode fill:#fff3e0
```

---

## 🎨 Architecture Interface Utilisateur

### Structure des Pages

```mermaid
graph TD
    subgraph "Layout Principal"
        Header[En-tête]
        Sidebar[Barre Latérale]
        Main[Contenu Principal]
        Footer[Pied de Page]
    end
    
    subgraph "En-tête"
        Logo[Logo Agence]
        UserMenu[Menu Utilisateur]
        Notifications[Notifications]
        Search[Recherche]
    end
    
    subgraph "Barre Latérale"
        Navigation[Navigation]
        QuickActions[Actions Rapides]
        Stats[Statistiques]
    end
    
    subgraph "Contenu Principal"
        Breadcrumb[Fil d'Ariane]
        PageTitle[Titre Page]
        Content[Contenu]
        Actions[Actions]
    end
    
    Header --> Logo
    Header --> UserMenu
    Header --> Notifications
    Header --> Search
    
    Sidebar --> Navigation
    Sidebar --> QuickActions
    Sidebar --> Stats
    
    Main --> Breadcrumb
    Main --> PageTitle
    Main --> Content
    Main --> Actions
    
    style Header fill:#e3f2fd
    style Sidebar fill:#e8f5e8
    style Main fill:#fff3e0
    style Footer fill:#f3e5f5
```

### Navigation Contextuelle par Rôle

```mermaid
graph LR
    subgraph "Navigation Demandeur"
        D1[Dashboard]
        D2[Mes Demandes]
        D3[Nouvelle Demande]
        D4[Historique]
    end
    
    subgraph "Navigation Technicien"
        T1[Dashboard]
        T2[Mes Interventions]
        T3[Demandes Assignées]
        T4[Historique]
    end
    
    subgraph "Navigation Superviseur"
        S1[Dashboard]
        S2[Toutes Demandes]
        S3[Assignation]
        S4[Supervision]
        S5[Rapports]
    end
    
    subgraph "Navigation Admin"
        A1[Dashboard]
        A2[Utilisateurs]
        A3[Demandes]
        A4[Interventions]
        A5[Configuration]
        A6[Rapports]
    end
    
    style D1 fill:#e8f5e8
    style T1 fill:#e1f5fe
    style S1 fill:#fff3e0
    style A1 fill:#ffcdd2
```

---

## 🔍 Processus de Recherche et Filtrage

### Système de Filtres Avancés

```mermaid
flowchart TD
    Start([Utilisateur sur liste]) --> FilterPanel[Panneau de Filtres]
    FilterPanel --> SelectFilters[Sélection Critères]
    
    SelectFilters --> StatusFilter[Filtre Statut]
    SelectFilters --> PriorityFilter[Filtre Priorité]
    SelectFilters --> DateFilter[Filtre Date]
    SelectFilters --> TechFilter[Filtre Technicien]
    SelectFilters --> TypeFilter[Filtre Type]
    
    StatusFilter --> ApplyFilters[Appliquer Filtres]
    PriorityFilter --> ApplyFilters
    DateFilter --> ApplyFilters
    TechFilter --> ApplyFilters
    TypeFilter --> ApplyFilters
    
    ApplyFilters --> BuildQuery[Construire Requête SQL]
    BuildQuery --> ExecuteQuery[Exécuter Requête]
    ExecuteQuery --> FormatResults[Formater Résultats]
    FormatResults --> UpdateUI[Mettre à Jour Interface]
    UpdateUI --> SavePrefs[Sauvegarder Préférences]
    SavePrefs --> End([Résultats Filtrés])
    
    style Start fill:#e8f5e8
    style ApplyFilters fill:#e1f5fe
    style End fill:#e8f5e8
```

### Recherche Textuelle

```mermaid
graph LR
    subgraph "Saisie Utilisateur"
        SearchBox[Zone de Recherche]
        Keywords[Mots-clés]
        Operators[Opérateurs]
    end
    
    subgraph "Traitement"
        Parse[Analyse Syntaxe]
        Tokenize[Tokenisation]
        Normalize[Normalisation]
    end
    
    subgraph "Recherche"
        FullText[Recherche Full-Text]
        Fuzzy[Recherche Floue]
        Weighted[Pondération]
    end
    
    subgraph "Résultats"
        Ranking[Classement]
        Highlight[Surlignage]
        Pagination[Pagination]
    end
    
    SearchBox --> Parse
    Keywords --> Tokenize
    Operators --> Normalize
    
    Parse --> FullText
    Tokenize --> Fuzzy
    Normalize --> Weighted
    
    FullText --> Ranking
    Fuzzy --> Highlight
    Weighted --> Pagination
    
    style SearchBox fill:#e8f5e8
    style FullText fill:#e1f5fe
    style Ranking fill:#fff3e0
```

Ce document complète la documentation technique avec des workflows détaillés et des processus métier visualisés pour faciliter la compréhension et la maintenance du système.

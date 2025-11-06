<?php
/**
 * Modèle Intervention
 * 
 * Gère les interventions techniques
 */

require_once __DIR__ . '/BaseModel.php';

class Intervention extends BaseModel {
    
    protected $table = 'intervention';
    protected $primaryKey = 'ID_Intervention';
    
    /**
     * Create a new intervention
     */
    public function createIntervention($data) {
        $requiredFields = ['ID_Demande', 'ID_Technicien'];
        
        foreach ($requiredFields as $field) {
            if (!isset($data[$field]) || empty($data[$field])) {
                throw new Exception("Le champ {$field} est obligatoire");
            }
        }
        
        // Set default values
        $interventionData = [
            'ID_Demande' => $data['ID_Demande'],
            'ID_Technicien' => $data['ID_Technicien'],
            'date_debut' => $data['date_debut'] ?? date('Y-m-d H:i:s'),
            'temps_estime_heures' => $data['temps_estime_heures'] ?? null,
            'actions_realisees' => $data['actions_realisees'] ?? '',
            'materiel_utilise' => $data['materiel_utilise'] ?? '',
            'commentaire_technicien' => $data['commentaire_technicien'] ?? '',
            'statut_intervention' => $data['statut_intervention'] ?? 'En cours'
        ];
        
        return $this->create($interventionData);
    }
    
    /**
     * Get intervention details with related information
     */
    public function getInterventionDetails($interventionId) {
        $sql = "SELECT i.*, 
                       d.titre as demande_titre, d.description as demande_description,
                       d.localisation, d.numero_inventaire, d.materiel_concerne,
                       tm.nom_type as type_materiel,
                       ng.nom_gravite, ng.couleur as couleur_gravite,
                       sd.nom_statut as statut_demande, sd.couleur as couleur_statut,
                       u_tech.nom as technicien_nom, u_tech.prenom as technicien_prenom,
                       u_demandeur.nom as demandeur_nom, u_demandeur.prenom as demandeur_prenom,
                       u_demandeur.email as demandeur_email,
                       emp.telephone as demandeur_telephone,
                       dep.nom_departement
                FROM `intervention` i
                JOIN `demande` d ON i.ID_Demande = d.ID_Demande
                JOIN `types_materiel` tm ON d.ID_Type_Materiel = tm.ID_Type_Materiel
                JOIN `niveaux_gravite` ng ON d.ID_Gravite = ng.ID_Gravite
                JOIN `statuts_demande` sd ON d.ID_Statut = sd.ID_Statut
                JOIN `technicien` tech ON i.ID_Technicien = tech.ID_Technicien
                JOIN `user` u_tech ON tech.ID_User = u_tech.ID_User
                JOIN `demandeur` emp ON d.ID_Employee = emp.ID_Employee
                JOIN `user` u_demandeur ON emp.ID_User = u_demandeur.ID_User
                JOIN `departements` dep ON emp.ID_Departement = dep.ID_Departement
                WHERE i.ID_Intervention = ?";
        
        $result = $this->query($sql, [$interventionId]);
        return $result ? $result[0] : null;
    }
    
    /**
     * Get interventions for a technician
     */
    public function getInterventionsByTechnician($technicianId, $filters = []) {
        $sql = "SELECT i.*, 
                       d.titre as demande_titre, d.description as demande_description,
                       d.localisation, d.numero_inventaire,
                       tm.nom_type as type_materiel,
                       ng.nom_gravite, ng.couleur as couleur_gravite,
                       sd.nom_statut as statut_demande, sd.couleur as couleur_statut,
                       u_demandeur.nom as demandeur_nom, u_demandeur.prenom as demandeur_prenom,
                       dep.nom_departement
                FROM `intervention` i
                JOIN `demande` d ON i.ID_Demande = d.ID_Demande
                JOIN `types_materiel` tm ON d.ID_Type_Materiel = tm.ID_Type_Materiel
                JOIN `niveaux_gravite` ng ON d.ID_Gravite = ng.ID_Gravite
                JOIN `statuts_demande` sd ON d.ID_Statut = sd.ID_Statut
                JOIN `demandeur` emp ON d.ID_Employee = emp.ID_Employee
                JOIN `user` u_demandeur ON emp.ID_User = u_demandeur.ID_User
                JOIN `departements` dep ON emp.ID_Departement = dep.ID_Departement
                WHERE i.ID_Technicien = ?";
        
        $params = [$technicianId];
        $whereConditions = [];
        
        // Apply filters
        if (!empty($filters['status']) && $filters['status'] !== '') {
            $whereConditions[] = "i.statut_intervention = ?";
            $params[] = $filters['status'];
        }
        
        if (!empty($filters['priority']) && $filters['priority'] !== '') {
            $whereConditions[] = "d.ID_Gravite = ?";
            $params[] = (int)$filters['priority'];
        }
        
        if (!empty($filters['search']) && trim($filters['search']) !== '') {
            $whereConditions[] = "(d.titre LIKE ? OR d.description LIKE ? OR i.actions_realisees LIKE ?)";
            $searchTerm = "%" . trim($filters['search']) . "%";
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $params[] = $searchTerm;
        }
        
        if (!empty($whereConditions)) {
            $sql .= " AND " . implode(' AND ', $whereConditions);
        }
        
        $sql .= " ORDER BY ng.niveau ASC, i.date_debut DESC";
        
        return $this->query($sql, $params);
    }
    
    /**
     * Update intervention progress
     */
    public function updateIntervention($interventionId, $data) {
        $allowedFields = [
            'temps_estime_heures', 'actions_realisees',
            'materiel_utilise', 'commentaire_technicien', 'statut_intervention',
            'temps_reel_heures', 'date_fin'
        ];
        
        $fields = [];
        $params = [];
        
        foreach ($allowedFields as $field) {
            if (array_key_exists($field, $data)) {
                $fields[] = "`{$field}` = ?";
                $params[] = $data[$field];
            }
        }
        
        if (empty($fields)) {
            return false;
        }
        
        $params[] = $interventionId;
        
        $sql = "UPDATE `intervention` SET " . implode(', ', $fields) . " WHERE ID_Intervention = ?";
        
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute($params);
    }
    
    /**
     * Complete an intervention
     */
    public function completeIntervention($interventionId, $data) {
        $this->beginTransaction();
        
        try {
            // Update intervention
            $interventionData = [
                'date_fin' => date('Y-m-d H:i:s'),
                'temps_reel_heures' => $data['temps_reel_heures'] ?? null,
                'actions_realisees' => $data['actions_realisees'] ?? '',
                'materiel_utilise' => $data['materiel_utilise'] ?? '',
                'commentaire_technicien' => $data['commentaire_technicien'] ?? '',
                'statut_intervention' => 'Terminée',
                'resolution' => $data['resolution'] ?? '',
                'satisfaction_technicien' => $data['satisfaction_technicien'] ?? null
            ];
            
            $result = $this->updateIntervention($interventionId, $interventionData);
            
            if ($result) {
                // Update request status to completed
                $intervention = $this->find($interventionId);
                if ($intervention) {
                    require_once __DIR__ . '/Demande.php';
                    $demandeModel = new Demande();
                    $demandeModel->updateStatus($intervention['ID_Demande'], 5, $data['user_id'], 'Intervention terminée');
                }
                
                $this->commit();
                return true;
            }
            
            $this->rollback();
            return false;
            
        } catch (Exception $e) {
            $this->rollback();
            throw $e;
        }
    }
    
    /**
     * Start an intervention
     */
    public function startIntervention($requestId, $technicianId, $data) {
        $this->beginTransaction();

        try {
            // Create intervention
            $initialAnalysis = $data['description_probleme'] ?? '';
            $actionsRealisees = $initialAnalysis ? "Analyse initiale: " . $initialAnalysis : '';

            $interventionData = [
                'ID_Demande' => $requestId,
                'ID_Technicien' => $technicianId,
                'date_debut' => date('Y-m-d H:i:s'),
                'temps_estime_heures' => $data['temps_estime_heures'] ?? null,
                'actions_realisees' => $actionsRealisees,
                'statut_intervention' => 'En cours'
            ];

            $interventionId = $this->createIntervention($interventionData);

            if ($interventionId) {
                // Update request status to "En cours" - Direct SQL to avoid transaction conflicts
                $sql = "UPDATE demande SET ID_Statut = 3 WHERE ID_Demande = ?";
                $stmt = $this->pdo->prepare($sql);
                $statusUpdated = $stmt->execute([$requestId]);

                if ($statusUpdated) {
                    $this->commit();
                    return $interventionId;
                } else {
                    $this->rollback();
                    return false;
                }
            }

            $this->rollback();
            return false;

        } catch (Exception $e) {
            $this->rollback();
            throw $e;
        }
    }
    
    /**
     * Get intervention statistics for a technician
     */
    public function getTechnicianStats($technicianId) {
        $sql = "SELECT
                    COUNT(*) as total_interventions,
                    SUM(CASE WHEN statut_intervention = 'En cours' THEN 1 ELSE 0 END) as en_cours,
                    SUM(CASE WHEN statut_intervention = 'Terminée' THEN 1 ELSE 0 END) as terminees,
                    SUM(CASE WHEN statut_intervention = 'En pause' THEN 1 ELSE 0 END) as en_pause,
                    SUM(CASE WHEN statut_intervention = 'Annulée' THEN 1 ELSE 0 END) as annulees,
                    AVG(temps_reel_heures) as temps_moyen,
                    SUM(temps_reel_heures) as temps_total
                FROM `intervention`
                WHERE ID_Technicien = ?";
        
        $result = $this->query($sql, [$technicianId]);
        return $result ? $result[0] : null;
    }
    
    /**
     * Pause an intervention
     */
    public function pauseIntervention($interventionId, $reason = null) {
        $data = [
            'statut_intervention' => 'En pause',
            'commentaire_technicien' => $reason ? "Intervention mise en pause: " . $reason : "Intervention mise en pause"
        ];
        
        return $this->updateIntervention($interventionId, $data);
    }
    
    /**
     * Resume an intervention
     */
    public function resumeIntervention($interventionId) {
        $data = [
            'statut_intervention' => 'En cours'
        ];
        
        return $this->updateIntervention($interventionId, $data);
    }
}
?>

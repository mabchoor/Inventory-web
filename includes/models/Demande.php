<?php
/**
 * Demande (Request) Model
 * 
 * Handles service request operations
 */

require_once __DIR__ . '/BaseModel.php';

class Demande extends BaseModel {
    protected $table = 'demande';
    protected $primaryKey = 'ID_Demande';
    
    /**
     * Create new request
     */
    public function createRequest($data) {
        // Validate required fields
        $required = ['titre', 'description', 'ID_Type_Materiel', 'ID_Employee'];
        $missing = $this->validateRequired($data, $required);
        
        if (!empty($missing)) {
            throw new Exception('Missing required fields: ' . implode(', ', $missing));
        }
        
        // Set default values
        if (!isset($data['ID_Gravite'])) {
            $data['ID_Gravite'] = 3; // Medium priority by default
        }
        
        if (!isset($data['ID_Statut'])) {
            $data['ID_Statut'] = 1; // "En attente" by default
        }
        
        // Sanitize data
        $data = $this->sanitizeData($data);
        
        $requestId = $this->create($data);
        
        if ($requestId) {
            // Log status change
            $this->logStatusChange($requestId, null, $data['ID_Statut'], $data['ID_Employee'], 'Demande créée');
        }
        
        return $requestId;
    }
    
    /**
     * Get request with all related information
     */
    public function getRequestDetails($requestId) {
        $sql = "SELECT d.*, 
                       tm.nom_type as type_materiel,
                       ng.nom_gravite, ng.couleur as couleur_gravite, ng.delai_resolution_heures,
                       sd.nom_statut, sd.couleur as couleur_statut,
                       u_demandeur.nom as demandeur_nom, u_demandeur.prenom as demandeur_prenom,
                       u_demandeur.email as demandeur_email,
                       emp.poste as demandeur_poste, emp.telephone as demandeur_telephone,
                       dep.nom_departement,
                       u_tech.nom as technicien_nom, u_tech.prenom as technicien_prenom,
                       tech.specialite as technicien_specialite
                FROM `demande` d
                JOIN `types_materiel` tm ON d.ID_Type_Materiel = tm.ID_Type_Materiel
                JOIN `niveaux_gravite` ng ON d.ID_Gravite = ng.ID_Gravite
                JOIN `statuts_demande` sd ON d.ID_Statut = sd.ID_Statut
                JOIN `demandeur` emp ON d.ID_Employee = emp.ID_Employee
                JOIN `user` u_demandeur ON emp.ID_User = u_demandeur.ID_User
                JOIN `departements` dep ON emp.ID_Departement = dep.ID_Departement
                LEFT JOIN `technicien` tech ON d.ID_Technicien = tech.ID_Technicien
                LEFT JOIN `user` u_tech ON tech.ID_User = u_tech.ID_User
                WHERE d.ID_Demande = ?";
        
        return $this->queryOne($sql, [$requestId]);
    }
    
    /**
     * Get requests for a specific user (demandeur)
     */
    public function getRequestsByUser($userId) {
        $sql = "SELECT d.*, 
                       tm.nom_type as type_materiel,
                       ng.nom_gravite, ng.couleur as couleur_gravite,
                       sd.nom_statut, sd.couleur as couleur_statut,
                       u_tech.nom as technicien_nom, u_tech.prenom as technicien_prenom
                FROM `demande` d
                JOIN `types_materiel` tm ON d.ID_Type_Materiel = tm.ID_Type_Materiel
                JOIN `niveaux_gravite` ng ON d.ID_Gravite = ng.ID_Gravite
                JOIN `statuts_demande` sd ON d.ID_Statut = sd.ID_Statut
                JOIN `demandeur` emp ON d.ID_Employee = emp.ID_Employee
                LEFT JOIN `technicien` tech ON d.ID_Technicien = tech.ID_Technicien
                LEFT JOIN `user` u_tech ON tech.ID_User = u_tech.ID_User
                WHERE emp.ID_User = ?
                ORDER BY d.date_creation DESC";
        
        return $this->query($sql, [$userId]);
    }
    
    /**
     * Get requests assigned to a technician
     */
    public function getRequestsByTechnician($technicianId) {
        $sql = "SELECT d.*, 
                       tm.nom_type as type_materiel,
                       ng.nom_gravite, ng.couleur as couleur_gravite,
                       sd.nom_statut, sd.couleur as couleur_statut,
                       u_demandeur.nom as demandeur_nom, u_demandeur.prenom as demandeur_prenom,
                       dep.nom_departement
                FROM `demande` d
                JOIN `types_materiel` tm ON d.ID_Type_Materiel = tm.ID_Type_Materiel
                JOIN `niveaux_gravite` ng ON d.ID_Gravite = ng.ID_Gravite
                JOIN `statuts_demande` sd ON d.ID_Statut = sd.ID_Statut
                JOIN `demandeur` emp ON d.ID_Employee = emp.ID_Employee
                JOIN `user` u_demandeur ON emp.ID_User = u_demandeur.ID_User
                JOIN `departements` dep ON emp.ID_Departement = dep.ID_Departement
                WHERE d.ID_Technicien = ?
                ORDER BY ng.niveau ASC, d.date_creation ASC";
        
        return $this->query($sql, [$technicianId]);
    }
    
    /**
     * Get all requests with filters
     */
    public function getAllRequests($filters = [], $page = 1, $limit = 20) {
        $offset = ($page - 1) * $limit;
        
        $sql = "SELECT d.*, 
                       tm.nom_type as type_materiel,
                       ng.nom_gravite, ng.couleur as couleur_gravite,
                       sd.nom_statut, sd.couleur as couleur_statut,
                       u_demandeur.nom as demandeur_nom, u_demandeur.prenom as demandeur_prenom,
                       dep.nom_departement,
                       u_tech.nom as technicien_nom, u_tech.prenom as technicien_prenom
                FROM `demande` d
                JOIN `types_materiel` tm ON d.ID_Type_Materiel = tm.ID_Type_Materiel
                JOIN `niveaux_gravite` ng ON d.ID_Gravite = ng.ID_Gravite
                JOIN `statuts_demande` sd ON d.ID_Statut = sd.ID_Statut
                JOIN `demandeur` emp ON d.ID_Employee = emp.ID_Employee
                JOIN `user` u_demandeur ON emp.ID_User = u_demandeur.ID_User
                JOIN `departements` dep ON emp.ID_Departement = dep.ID_Departement
                LEFT JOIN `technicien` tech ON d.ID_Technicien = tech.ID_Technicien
                LEFT JOIN `user` u_tech ON tech.ID_User = u_tech.ID_User";
        
        $whereConditions = [];
        $params = [];
        
        // Apply filters
        if (!empty($filters['status']) && $filters['status'] !== '') {
            $whereConditions[] = "d.ID_Statut = ?";
            $params[] = (int)$filters['status'];
        }

        if (!empty($filters['priority']) && $filters['priority'] !== '') {
            $whereConditions[] = "d.ID_Gravite = ?";
            $params[] = (int)$filters['priority'];
        }

        if (!empty($filters['type']) && $filters['type'] !== '') {
            $whereConditions[] = "d.ID_Type_Materiel = ?";
            $params[] = (int)$filters['type'];
        }

        if (!empty($filters['department']) && $filters['department'] !== '') {
            $whereConditions[] = "emp.ID_Departement = ?";
            $params[] = (int)$filters['department'];
        }

        if (!empty($filters['technician']) && $filters['technician'] !== '') {
            $whereConditions[] = "d.ID_Technicien = ?";
            $params[] = (int)$filters['technician'];
        }

        // Role-based filters
        if (!empty($filters['user_id'])) {
            $whereConditions[] = "u_demandeur.ID_User = ?";
            $params[] = (int)$filters['user_id'];
        }

        if (!empty($filters['technician_id'])) {
            $whereConditions[] = "d.ID_Technicien = ?";
            $params[] = (int)$filters['technician_id'];
        }

        if (!empty($filters['search']) && trim($filters['search']) !== '') {
            $whereConditions[] = "(d.titre LIKE ? OR d.description LIKE ? OR d.numero_inventaire LIKE ?)";
            $searchTerm = "%" . trim($filters['search']) . "%";
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $params[] = $searchTerm;
        }
        
        if (!empty($whereConditions)) {
            $sql .= " WHERE " . implode(' AND ', $whereConditions);
        }
        
        $sql .= " ORDER BY ng.niveau ASC, d.date_creation DESC LIMIT ? OFFSET ?";
        $params[] = $limit;
        $params[] = $offset;
        
        return $this->query($sql, $params);
    }
    
    /**
     * Update a request
     */
    public function updateRequest($requestId, $data) {
        $fields = [];
        $params = [];

        $allowedFields = [
            'titre', 'description', 'ID_Type_Materiel', 'ID_Gravite',
            'numero_inventaire', 'materiel_concerne', 'numero_serie',
            'marque_modele', 'localisation', 'date_souhaite'
        ];

        foreach ($allowedFields as $field) {
            if (array_key_exists($field, $data)) {
                $fields[] = "`{$field}` = ?";
                $params[] = $data[$field];
            }
        }

        if (empty($fields)) {
            return false;
        }

        $params[] = $requestId;

        $sql = "UPDATE `demande` SET " . implode(', ', $fields) . " WHERE ID_Demande = ?";

        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute($params);
    }



    /**
     * Delete a request (soft delete by changing status)
     */
    public function deleteRequest($requestId, $userId, $reason = null) {
        $request = $this->find($requestId);
        if (!$request) {
            throw new Exception('Request not found');
        }

        // Check if request can be deleted (only if not in progress or completed)
        if (in_array($request['ID_Statut'], [3, 5])) { // En cours, Terminée
            throw new Exception('Cannot delete a request that is in progress or completed');
        }

        $this->beginTransaction();

        try {
            $oldStatus = $request['ID_Statut'];

            // Update status to "Annulée" (6)
            $result = $this->update($requestId, ['ID_Statut' => 6]);

            if ($result) {
                // Log status change
                $comment = $reason ? "Demande annulée: " . $reason : "Demande annulée";
                $this->logStatusChange($requestId, $oldStatus, 6, $userId, $comment);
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
     * Assign technician to request
     */
    public function assignTechnician($requestId, $technicianId, $assignedBy) {
        $this->beginTransaction();
        
        try {
            // Update request
            $result = $this->update($requestId, [
                'ID_Technicien' => $technicianId,
                'ID_Statut' => 2, // "Assignée"
                'date_assignation' => date('Y-m-d H:i:s')
            ]);
            
            if ($result) {
                // Log status change
                $this->logStatusChange($requestId, 1, 2, $assignedBy, 'Demande assignée au technicien');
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
     * Update request status
     */
    public function updateStatus($requestId, $newStatus, $userId, $comment = null) {
        $request = $this->find($requestId);
        if (!$request) {
            throw new Exception('Request not found');
        }
        
        $oldStatus = $request['ID_Statut'];
        
        $this->beginTransaction();
        
        try {
            $updateData = ['ID_Statut' => $newStatus];
            
            // Set closure date if completed
            if ($newStatus == 5) { // "Terminée"
                $updateData['date_cloture'] = date('Y-m-d H:i:s');
            }
            
            $result = $this->update($requestId, $updateData);
            
            if ($result) {
                // Log status change
                $this->logStatusChange($requestId, $oldStatus, $newStatus, $userId, $comment);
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
     * Log status change in history
     */
    private function logStatusChange($requestId, $oldStatus, $newStatus, $userId, $comment = null) {
        $sql = "INSERT INTO `historique_statuts` 
                (ID_Demande, ID_Statut_Ancien, ID_Statut_Nouveau, ID_User_Modificateur, commentaire) 
                VALUES (?, ?, ?, ?, ?)";
        
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([$requestId, $oldStatus, $newStatus, $userId, $comment]);
    }
    
    /**
     * Get request status history
     */
    public function getStatusHistory($requestId) {
        $sql = "SELECT hs.*, 
                       sd_old.nom_statut as ancien_statut,
                       sd_new.nom_statut as nouveau_statut,
                       u.nom, u.prenom
                FROM `historique_statuts` hs
                LEFT JOIN `statuts_demande` sd_old ON hs.ID_Statut_Ancien = sd_old.ID_Statut
                JOIN `statuts_demande` sd_new ON hs.ID_Statut_Nouveau = sd_new.ID_Statut
                JOIN `user` u ON hs.ID_User_Modificateur = u.ID_User
                WHERE hs.ID_Demande = ?
                ORDER BY hs.date_changement ASC";
        
        return $this->query($sql, [$requestId]);
    }
}

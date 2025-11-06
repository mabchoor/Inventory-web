<?php
/**
 * User Model
 * 
 * Handles user authentication and management
 */

require_once __DIR__ . '/BaseModel.php';

class User extends BaseModel {
    protected $table = 'user';
    protected $primaryKey = 'ID_User';
    
    /**
     * Authenticate user with email and password
     */
    public function authenticate($email, $password) {
        $sql = "SELECT u.*, r.nom_role, r.permissions 
                FROM `user` u 
                JOIN `roles` r ON u.ID_Role = r.ID_Role 
                WHERE u.email = ? AND u.actif = 1";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($password, $user['password'])) {
            // Update last login
            $this->updateLastLogin($user['ID_User']);
            
            // Remove password from returned data
            unset($user['password']);
            return $user;
        }
        
        return false;
    }
    
    /**
     * Create new user
     */
    public function createUser($data) {
        // Validate required fields
        $required = ['nom', 'prenom', 'email', 'password'];
        $missing = $this->validateRequired($data, $required);
        
        if (!empty($missing)) {
            throw new Exception('Missing required fields: ' . implode(', ', $missing));
        }
        
        // Check if email already exists
        if ($this->emailExists($data['email'])) {
            throw new Exception('Email already exists');
        }
        
        // Hash password
        $data['password'] = password_hash($data['password'], PASSWORD_DEFAULT);
        
        // Set default role if not provided
        if (!isset($data['ID_Role'])) {
            $data['ID_Role'] = 3; // Demandeur by default
        }
        
        // Sanitize data
        $data = $this->sanitizeData($data);
        
        return $this->create($data);
    }
    
    /**
     * Check if email exists
     */
    public function emailExists($email) {
        $sql = "SELECT COUNT(*) as count FROM `user` WHERE email = ?";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$email]);
        $result = $stmt->fetch();
        return $result['count'] > 0;
    }
    
    /**
     * Update last login timestamp
     */
    public function updateLastLogin($userId) {
        $sql = "UPDATE `user` SET derniere_connexion = NOW() WHERE ID_User = ?";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([$userId]);
    }
    
    /**
     * Get user with role information
     */
    public function getUserWithRole($userId) {
        $sql = "SELECT u.*, r.nom_role, r.permissions 
                FROM `user` u 
                JOIN `roles` r ON u.ID_Role = r.ID_Role 
                WHERE u.ID_User = ?";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$userId]);
        $user = $stmt->fetch();
        
        if ($user) {
            unset($user['password']);
        }
        
        return $user;
    }
    
    /**
     * Get all users with role information
     */
    public function getAllUsersWithRoles() {
        $sql = "SELECT u.ID_User, u.nom, u.prenom, u.email, u.actif, u.date_creation, u.derniere_connexion,
                       r.nom_role
                FROM `user` u
                JOIN `roles` r ON u.ID_Role = r.ID_Role
                ORDER BY u.nom, u.prenom";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Get all users (alias for getAllUsersWithRoles)
     */
    public function getAllUsers() {
        return $this->getAllUsersWithRoles();
    }
    
    /**
     * Get users by role (accepts role ID or role name)
     */
    public function getUsersByRole($role) {
        if (is_numeric($role)) {
            // Role ID provided
            $sql = "SELECT u.*, r.nom_role
                    FROM `user` u
                    JOIN `roles` r ON u.ID_Role = r.ID_Role
                    WHERE u.ID_Role = ? AND u.actif = 1
                    ORDER BY u.nom, u.prenom";
            $params = [$role];
        } else {
            // Role name provided
            $sql = "SELECT u.*, r.nom_role
                    FROM `user` u
                    JOIN `roles` r ON u.ID_Role = r.ID_Role
                    WHERE r.nom_role = ? AND u.actif = 1
                    ORDER BY u.nom, u.prenom";
            $params = [$role];
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
    
    /**
     * Get technicians
     */
    public function getTechnicians() {
        return $this->getUsersByRole(2); // Role ID 2 = Technicien
    }
    
    /**
     * Update user password
     */
    public function updatePassword($userId, $newPassword) {
        $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
        
        $sql = "UPDATE `user` SET password = ? WHERE ID_User = ?";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([$hashedPassword, $userId]);
    }
    
    /**
     * Activate/Deactivate user
     */
    public function setUserStatus($userId, $active) {
        $sql = "UPDATE `user` SET actif = ? WHERE ID_User = ?";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([$active ? 1 : 0, $userId]);
    }
    
    /**
     * Get user profile (demandeur or technicien details)
     */
    public function getUserProfile($userId) {
        $user = $this->getUserWithRole($userId);
        
        if (!$user) {
            return null;
        }
        
        // Get additional profile information based on role
        if ($user['nom_role'] === 'Demandeur') {
            $sql = "SELECT d.*, dep.nom_departement 
                    FROM `demandeur` d 
                    JOIN `departements` dep ON d.ID_Departement = dep.ID_Departement 
                    WHERE d.ID_User = ?";
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([$userId]);
            $profile = $stmt->fetch();
            
            if ($profile) {
                $user['profile'] = $profile;
            }
        } elseif ($user['nom_role'] === 'Technicien') {
            $sql = "SELECT * FROM `technicien` WHERE ID_User = ?";
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([$userId]);
            $profile = $stmt->fetch();
            
            if ($profile) {
                $user['profile'] = $profile;
            }
        }
        
        return $user;
    }
    
    /**
     * Search users
     */
    public function searchUsers($searchTerm) {
        $sql = "SELECT u.ID_User, u.nom, u.prenom, u.email, r.nom_role 
                FROM `user` u 
                JOIN `roles` r ON u.ID_Role = r.ID_Role 
                WHERE (u.nom LIKE ? OR u.prenom LIKE ? OR u.email LIKE ?) 
                AND u.actif = 1
                ORDER BY u.nom, u.prenom";
        
        $searchPattern = "%{$searchTerm}%";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$searchPattern, $searchPattern, $searchPattern]);
        return $stmt->fetchAll();
    }
}

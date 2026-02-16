<?php
require_once 'config/database.php';

class ElderlyFunctions {
    private $conn;
    private $user_id;

    public function __construct($user_id) {
        $database = new Database();
        $this->conn = $database->getConnection();
        $this->user_id = $user_id;
    }

    public function getElderlyProfile() {
        $query = "SELECT ep.*, u.full_name, u.email, u.phone 
                  FROM elderly_profiles ep 
                  JOIN users u ON ep.user_id = u.id 
                  WHERE ep.user_id = :user_id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $this->user_id);
        $stmt->execute();
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getTodaysMedications() {
        $query = "SELECT m.*, 
                  CASE 
                    WHEN ml.id IS NOT NULL THEN 'taken'
                    WHEN TIME(NOW()) > JSON_UNQUOTE(JSON_EXTRACT(m.time_slots, '$[0]')) THEN 'missed'
                    ELSE 'pending'
                  END as status
                  FROM medications m
                  LEFT JOIN medication_logs ml ON m.id = ml.medication_id 
                  AND DATE(ml.taken_at) = CURDATE() 
                  AND ml.status = 'taken'
                  WHERE m.elderly_id = (SELECT id FROM elderly_profiles WHERE user_id = :user_id)
                  AND m.is_active = 1
                  AND CURDATE() BETWEEN m.start_date AND COALESCE(m.end_date, CURDATE())
                  ORDER BY JSON_UNQUOTE(JSON_EXTRACT(m.time_slots, '$[0]'))";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $this->user_id);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function markMedicationTaken($medication_id) {
        $query = "INSERT INTO medication_logs (medication_id, elderly_id, status, confirmed_by) 
                  VALUES (:medication_id, 
                          (SELECT id FROM elderly_profiles WHERE user_id = :user_id), 
                          'taken', 'elderly')";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':medication_id', $medication_id);
        $stmt->bindParam(':user_id', $this->user_id);
        
        return $stmt->execute();
    }

    public function createEmergencyAlert() {
        $elderly_id = $this->getElderlyId();
        
        $query = "INSERT INTO alerts (elderly_id, alert_type, title, message, priority, status) 
                  VALUES (:elderly_id, 'emergency_sos', 'Emergency SOS Alert', 
                          'Elderly has triggered emergency SOS button', 'critical', 'active')";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':elderly_id', $elderly_id);
        
        return $stmt->execute();
    }

    public function getRecentVitals() {
        $query = "SELECT vs.*, u.full_name as recorded_by_name
                  FROM vital_signs vs
                  JOIN users u ON vs.recorded_by = u.id
                  WHERE vs.elderly_id = (SELECT id FROM elderly_profiles WHERE user_id = :user_id)
                  ORDER BY vs.recorded_at DESC
                  LIMIT 5";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $this->user_id);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getActiveAlerts() {
        $query = "SELECT * FROM alerts 
                  WHERE elderly_id = (SELECT id FROM elderly_profiles WHERE user_id = :user_id)
                  AND status = 'active'
                  ORDER BY created_at DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $this->user_id);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function getElderlyId() {
        $query = "SELECT id FROM elderly_profiles WHERE user_id = :user_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $this->user_id);
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result['id'];
    }
}
?>

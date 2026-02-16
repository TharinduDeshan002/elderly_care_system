<?php
require_once 'config/database.php';

class FamilyFunctions {
    private $conn;
    private $user_id;

    public function __construct($user_id) {
        $database = new Database();
        $this->conn = $database->getConnection();
        $this->user_id = $user_id;
    }

    public function getLinkedElderly() {
        $query = "SELECT ep.*, u.full_name, u.email, u.phone 
                  FROM elderly_profiles ep 
                  JOIN users u ON ep.user_id = u.id 
                  WHERE ep.family_member_id = :user_id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $this->user_id);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getElderlyVitals($elderly_id) {
        $query = "SELECT vs.*, u.full_name as recorded_by_name
                  FROM vital_signs vs
                  JOIN users u ON vs.recorded_by = u.id
                  WHERE vs.elderly_id = :elderly_id
                  ORDER BY vs.recorded_at DESC
                  LIMIT 10";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':elderly_id', $elderly_id);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getElderlyMedications($elderly_id) {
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
                  WHERE m.elderly_id = :elderly_id
                  AND m.is_active = 1
                  ORDER BY JSON_UNQUOTE(JSON_EXTRACT(m.time_slots, '$[0]'))";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':elderly_id', $elderly_id);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getActiveAlerts($elderly_id = null) {
        if ($elderly_id) {
            $query = "SELECT a.*, u.full_name as elderly_name
                      FROM alerts a
                      JOIN elderly_profiles ep ON a.elderly_id = ep.id
                      JOIN users u ON ep.user_id = u.id
                      WHERE a.elderly_id = :elderly_id
                      AND a.status = 'active'
                      ORDER BY a.created_at DESC";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':elderly_id', $elderly_id);
        } else {
            $query = "SELECT a.*, u.full_name as elderly_name
                      FROM alerts a
                      JOIN elderly_profiles ep ON a.elderly_id = ep.id
                      JOIN users u ON ep.user_id = u.id
                      WHERE ep.family_member_id = :user_id
                      AND a.status = 'active'
                      ORDER BY a.created_at DESC";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':user_id', $this->user_id);
        }
        
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getMedicationHistory($elderly_id, $days = 7) {
        $query = "SELECT ml.*, m.medication_name, m.dosage
                  FROM medication_logs ml
                  JOIN medications m ON ml.medication_id = m.id
                  WHERE ml.elderly_id = :elderly_id
                  AND ml.taken_at >= DATE_SUB(CURDATE(), INTERVAL :days DAY)
                  ORDER BY ml.taken_at DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':elderly_id', $elderly_id);
        $stmt->bindParam(':days', $days);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getCaregiverInfo($elderly_id) {
        $query = "SELECT u.full_name, u.email, u.phone
                  FROM elderly_profiles ep
                  JOIN users u ON ep.caregiver_id = u.id
                  WHERE ep.id = :elderly_id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':elderly_id', $elderly_id);
        $stmt->execute();
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function sendMessageToCaregiver($elderly_id, $subject, $message) {
        $caregiver_id = $this->getCaregiverId($elderly_id);
        
        $query = "INSERT INTO messages (sender_id, receiver_id, elderly_id, subject, message) 
                  VALUES (:sender_id, :receiver_id, :elderly_id, :subject, :message)";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':sender_id', $this->user_id);
        $stmt->bindParam(':receiver_id', $caregiver_id);
        $stmt->bindParam(':elderly_id', $elderly_id);
        $stmt->bindParam(':subject', $subject);
        $stmt->bindParam(':message', $message);
        
        return $stmt->execute();
    }

    private function getCaregiverId($elderly_id) {
        $query = "SELECT caregiver_id FROM elderly_profiles WHERE id = :elderly_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':elderly_id', $elderly_id);
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result['caregiver_id'];
    }
}
?>

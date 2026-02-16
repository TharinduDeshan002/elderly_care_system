<?php
require_once 'config/database.php';

class NotificationSystem {
    private $conn;

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    public function checkMissedMedications() {
        // Check for medications that should have been taken but weren't
        $query = "SELECT m.id, m.elderly_id, m.medication_name, ep.family_member_id, ep.caregiver_id
                  FROM medications m
                  JOIN elderly_profiles ep ON m.elderly_id = ep.id
                  WHERE m.is_active = 1
                  AND CURDATE() BETWEEN m.start_date AND COALESCE(m.end_date, CURDATE())
                  AND NOT EXISTS (
                      SELECT 1 FROM medication_logs ml 
                      WHERE ml.medication_id = m.id 
                      AND DATE(ml.taken_at) = CURDATE() 
                      AND ml.status = 'taken'
                  )
                  AND TIME(NOW()) > JSON_UNQUOTE(JSON_EXTRACT(m.time_slots, '$[0]'))
                  AND NOT EXISTS (
                      SELECT 1 FROM alerts a 
                      WHERE a.elderly_id = m.elderly_id 
                      AND a.alert_type = 'medication_missed' 
                      AND a.status = 'active'
                      AND DATE(a.created_at) = CURDATE()
                  )";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        $missed_meds = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($missed_meds as $med) {
            $this->createAlert(
                $med['elderly_id'],
                'medication_missed',
                'Missed Medication Alert',
                "Medication '{$med['medication_name']}' was not taken as scheduled",
                'high'
            );
        }
        
        return count($missed_meds);
    }

    public function createAlert($elderly_id, $alert_type, $title, $message, $priority = 'medium') {
        $query = "INSERT INTO alerts (elderly_id, alert_type, title, message, priority, status) 
                  VALUES (:elderly_id, :alert_type, :title, :message, :priority, 'active')";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':elderly_id', $elderly_id);
        $stmt->bindParam(':alert_type', $alert_type);
        $stmt->bindParam(':title', $title);
        $stmt->bindParam(':message', $message);
        $stmt->bindParam(':priority', $priority);
        
        return $stmt->execute();
    }

    public function sendNotificationToFamily($elderly_id, $subject, $message) {
        $query = "SELECT ep.family_member_id 
                  FROM elderly_profiles ep 
                  WHERE ep.id = :elderly_id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':elderly_id', $elderly_id);
        $stmt->execute();
        $family_member = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($family_member && $family_member['family_member_id']) {
            $insert_query = "INSERT INTO messages (sender_id, receiver_id, elderly_id, subject, message) 
                            VALUES (1, :receiver_id, :elderly_id, :subject, :message)";
            
            $insert_stmt = $this->conn->prepare($insert_query);
            $insert_stmt->bindParam(':receiver_id', $family_member['family_member_id']);
            $insert_stmt->bindParam(':elderly_id', $elderly_id);
            $insert_stmt->bindParam(':subject', $subject);
            $insert_stmt->bindParam(':message', $message);
            
            return $insert_stmt->execute();
        }
        
        return false;
    }

    public function sendNotificationToCaregiver($elderly_id, $subject, $message) {
        $query = "SELECT ep.caregiver_id 
                  FROM elderly_profiles ep 
                  WHERE ep.id = :elderly_id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':elderly_id', $elderly_id);
        $stmt->execute();
        $caregiver = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($caregiver && $caregiver['caregiver_id']) {
            $insert_query = "INSERT INTO messages (sender_id, receiver_id, elderly_id, subject, message) 
                            VALUES (1, :receiver_id, :elderly_id, :subject, :message)";
            
            $insert_stmt = $this->conn->prepare($insert_query);
            $insert_stmt->bindParam(':receiver_id', $caregiver['caregiver_id']);
            $insert_stmt->bindParam(':elderly_id', $elderly_id);
            $insert_stmt->bindParam(':subject', $subject);
            $insert_stmt->bindParam(':message', $message);
            
            return $insert_stmt->execute();
        }
        
        return false;
    }

    public function getUnreadMessageCount($user_id) {
        $query = "SELECT COUNT(*) as count 
                  FROM messages 
                  WHERE receiver_id = :user_id 
                  AND is_read = 0";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->execute();
        
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result['count'];
    }

    public function markMessageAsRead($message_id, $user_id) {
        $query = "UPDATE messages 
                  SET is_read = 1 
                  WHERE id = :message_id 
                  AND receiver_id = :user_id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':message_id', $message_id);
        $stmt->bindParam(':user_id', $user_id);
        
        return $stmt->execute();
    }
}
?>

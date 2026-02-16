<?php
require_once 'config/database.php';

class CaregiverFunctions {
    private $conn;
    private $user_id;

    public function __construct($user_id) {
        $database = new Database();
        $this->conn = $database->getConnection();
        $this->user_id = $user_id;
    }

    public function getAssignedElderly() {
        $query = "SELECT ep.*, u.full_name, u.email, u.phone 
                  FROM elderly_profiles ep 
                  JOIN users u ON ep.user_id = u.id 
                  WHERE ep.caregiver_id = :user_id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $this->user_id);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getTodaysTasks($elderly_id = null) {
        if ($elderly_id) {
            $query = "SELECT t.*, u.full_name as elderly_name
                      FROM tasks t
                      JOIN elderly_profiles ep ON t.elderly_id = ep.id
                      JOIN users u ON ep.user_id = u.id
                      WHERE t.caregiver_id = :user_id 
                      AND t.elderly_id = :elderly_id
                      AND t.scheduled_date = CURDATE()
                      ORDER BY t.scheduled_time";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':user_id', $this->user_id);
            $stmt->bindParam(':elderly_id', $elderly_id);
        } else {
            $query = "SELECT t.*, u.full_name as elderly_name
                      FROM tasks t
                      JOIN elderly_profiles ep ON t.elderly_id = ep.id
                      JOIN users u ON ep.user_id = u.id
                      WHERE t.caregiver_id = :user_id 
                      AND t.scheduled_date = CURDATE()
                      ORDER BY t.scheduled_time";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':user_id', $this->user_id);
        }
        
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function markTaskCompleted($task_id, $notes = '') {
        $query = "UPDATE tasks 
                  SET status = 'completed', 
                      completed_at = NOW(), 
                      completed_by = :user_id,
                      notes = :notes
                  WHERE id = :task_id AND caregiver_id = :user_id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $this->user_id);
        $stmt->bindParam(':task_id', $task_id);
        $stmt->bindParam(':notes', $notes);
        
        return $stmt->execute();
    }

    public function recordVitalSigns($elderly_id, $vital_data) {
        $query = "INSERT INTO vital_signs (elderly_id, blood_pressure_systolic, blood_pressure_diastolic, 
                  heart_rate, blood_sugar, temperature, weight, recorded_by, notes) 
                  VALUES (:elderly_id, :bp_systolic, :bp_diastolic, :heart_rate, :blood_sugar, 
                          :temperature, :weight, :recorded_by, :notes)";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':elderly_id', $elderly_id);
        $stmt->bindParam(':bp_systolic', $vital_data['bp_systolic']);
        $stmt->bindParam(':bp_diastolic', $vital_data['bp_diastolic']);
        $stmt->bindParam(':heart_rate', $vital_data['heart_rate']);
        $stmt->bindParam(':blood_sugar', $vital_data['blood_sugar']);
        $stmt->bindParam(':temperature', $vital_data['temperature']);
        $stmt->bindParam(':weight', $vital_data['weight']);
        $stmt->bindParam(':recorded_by', $this->user_id);
        $stmt->bindParam(':notes', $vital_data['notes']);
        
        return $stmt->execute();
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
                      WHERE ep.caregiver_id = :user_id
                      AND a.status = 'active'
                      ORDER BY a.created_at DESC";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':user_id', $this->user_id);
        }
        
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getMessages() {
        $query = "SELECT m.*, u.full_name as sender_name, ep.id as elderly_id, eu.full_name as elderly_name
                  FROM messages m
                  JOIN users u ON m.sender_id = u.id
                  LEFT JOIN elderly_profiles ep ON m.elderly_id = ep.id
                  LEFT JOIN users eu ON ep.user_id = eu.id
                  WHERE m.receiver_id = :user_id
                  ORDER BY m.created_at DESC
                  LIMIT 10";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $this->user_id);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getTaskReports($elderly_id, $days = 7) {
        $query = "SELECT t.*, u.full_name as elderly_name
                  FROM tasks t
                  JOIN elderly_profiles ep ON t.elderly_id = ep.id
                  JOIN users u ON ep.user_id = u.id
                  WHERE t.caregiver_id = :user_id 
                  AND t.elderly_id = :elderly_id
                  AND t.scheduled_date >= DATE_SUB(CURDATE(), INTERVAL :days DAY)
                  ORDER BY t.scheduled_date DESC, t.scheduled_time";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $this->user_id);
        $stmt->bindParam(':elderly_id', $elderly_id);
        $stmt->bindParam(':days', $days);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function acknowledgeAlert($alert_id) {
        $query = "UPDATE alerts 
                  SET status = 'acknowledged', 
                      acknowledged_at = NOW(), 
                      acknowledged_by = :user_id
                  WHERE id = :alert_id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $this->user_id);
        $stmt->bindParam(':alert_id', $alert_id);
        
        return $stmt->execute();
    }

    // Get N latest vital_signs records for a specific elderly_id
    public function getRecentVitals($elderly_id, $limit = 5) {
        if (empty($elderly_id) || !is_numeric($elderly_id)) return [];
        $query = "SELECT * FROM vital_signs WHERE elderly_id = :elderly_id ORDER BY recorded_at DESC LIMIT :lim";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':elderly_id', $elderly_id, PDO::PARAM_INT);
        $lim = (int)$limit;
        $stmt->bindParam(':lim', $lim, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>

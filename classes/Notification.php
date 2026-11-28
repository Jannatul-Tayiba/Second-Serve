<?php

class Notification {

    private $conn;
    private $table = "notifications";

    public function __construct($db) {
        $this->conn = $db;
    }

    // Save a new notification for one user
    public function create($userId, $message) {

        // The database column holds at most 255 characters
        $message = mb_substr($message, 0, 255);

        $query = "INSERT INTO " . $this->table . "
                  (user_id, message)
                  VALUES
                  (:user_id, :message)";

        $stmt = $this->conn->prepare($query);

        return $stmt->execute([
            ':user_id' => $userId,
            ':message' => $message
        ]);
    }

    // Get the latest notifications of a user (newest first)
    public function getForUser($userId, $limit = 50) {

        $query = "SELECT id, message, is_read, created_at
                  FROM " . $this->table . "
                  WHERE user_id = :user_id
                  ORDER BY created_at DESC, id DESC
                  LIMIT :limit";

        $stmt = $this->conn->prepare($query);

        $stmt->bindValue(":user_id", $userId, PDO::PARAM_INT);
        $stmt->bindValue(":limit", (int) $limit, PDO::PARAM_INT);

        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Count notifications that are not read yet
    public function countUnread($userId) {

        $query = "SELECT COUNT(*)
                  FROM " . $this->table . "
                  WHERE user_id = :user_id
                  AND is_read = 0";

        $stmt = $this->conn->prepare($query);

        $stmt->execute([
            ':user_id' => $userId
        ]);

        return (int) $stmt->fetchColumn();
    }

    // Mark all notifications of a user as read
    public function markAllRead($userId) {

        $query = "UPDATE " . $this->table . "
                  SET is_read = 1
                  WHERE user_id = :user_id
                  AND is_read = 0";

        $stmt = $this->conn->prepare($query);

        return $stmt->execute([
            ':user_id' => $userId
        ]);
    }

}
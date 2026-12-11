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

    // Create a reminder for approved requests whose pickup time is close.
    // Each request gets only one reminder (reminder_sent becomes 1).
    public function createPickupReminders($recipientId, $hoursBefore = 3) {

        try {

            $this->conn->beginTransaction();

            // Approved requests with a pickup time in the next few hours.
            // FOR UPDATE locks the rows so two page loads cannot send it twice.
            $stmt = $this->conn->prepare(
                "SELECT dr.id, d.food_name, d.pickup_time
                 FROM donation_requests dr
                 INNER JOIN donations d
                     ON dr.donation_id = d.id
                 WHERE dr.recipient_id = :recipient_id
                 AND dr.status = 'approved'
                 AND dr.reminder_sent = 0
                 AND d.pickup_time > NOW()
                 AND d.pickup_time <= NOW() + INTERVAL :hours HOUR
                 FOR UPDATE"
            );

            $stmt->bindValue(":recipient_id", $recipientId, PDO::PARAM_INT);
            $stmt->bindValue(":hours", (int) $hoursBefore, PDO::PARAM_INT);
            $stmt->execute();

            $dueRequests = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $markSent = $this->conn->prepare(
                "UPDATE donation_requests
                 SET reminder_sent = 1
                 WHERE id = :id"
            );

            foreach ($dueRequests as $row) {

                $this->create(
                    $recipientId,
                    "Reminder: pick up " . $row['food_name'] . " before " .
                    date("d M Y, h:i A", strtotime($row['pickup_time'])) . "."
                );

                $markSent->execute([':id' => $row['id']]);
            }

            $this->conn->commit();

        } catch (Exception $e) {

            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }

            throw $e;
        }
    }

}

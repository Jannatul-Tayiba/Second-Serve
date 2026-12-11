<?php

class Admin {

    private $conn;

    public function __construct($db) {
        $this->conn = $db;
    }

    // Numbers for the dashboard cards
    public function getStats() {

        $stats = [];

        // Users: total, donors and recipients
        $row = $this->conn->query(
            "SELECT COUNT(*) AS total,
                    COALESCE(SUM(role = 'donor'), 0) AS donors,
                    COALESCE(SUM(role = 'recipient'), 0) AS recipients
             FROM users"
        )->fetch(PDO::FETCH_ASSOC);

        $stats['total_users'] = (int) $row['total'];
        $stats['donors'] = (int) $row['donors'];
        $stats['recipients'] = (int) $row['recipients'];

        // Donations: total and completed
        $row = $this->conn->query(
            "SELECT COUNT(*) AS total,
                    COALESCE(SUM(status = 'completed'), 0) AS completed
             FROM donations"
        )->fetch(PDO::FETCH_ASSOC);

        $stats['total_donations'] = (int) $row['total'];
        $stats['completed_donations'] = (int) $row['completed'];

        // Requests waiting for a donor's decision
        $stats['pending_requests'] = (int) $this->conn->query(
            "SELECT COUNT(*) FROM donation_requests WHERE status = 'pending'"
        )->fetchColumn();

        // Food rescued = portions in completed pickups
        $stats['food_rescued'] = (int) $this->conn->query(
            "SELECT COALESCE(SUM(requested_quantity), 0)
             FROM donation_requests
             WHERE status = 'completed'"
        )->fetchColumn();

        // Feedback: how many and the average rating
        $row = $this->conn->query(
            "SELECT COUNT(*) AS total,
                    COALESCE(AVG(rating), 0) AS average
             FROM feedback"
        )->fetch(PDO::FETCH_ASSOC);

        $stats['feedback_count'] = (int) $row['total'];
        $stats['feedback_average'] = round((float) $row['average'], 1);

        return $stats;
    }

    // Latest donations with their donor and category
    public function getRecentDonations($limit = 20) {

        $query = "SELECT donations.id,
                         donations.food_name,
                         donations.quantity,
                         donations.status,
                         donations.created_at,
                         categories.category_name,
                         users.name AS donor_name
                  FROM donations
                  JOIN categories
                    ON donations.category_id = categories.id
                  JOIN users
                    ON donations.user_id = users.id
                  ORDER BY donations.created_at DESC, donations.id DESC
                  LIMIT :limit";

        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(":limit", (int) $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Latest feedback with who wrote it and for which food
    public function getRecentFeedback($limit = 20) {

        $query = "SELECT feedback.rating,
                         feedback.comment,
                         feedback.created_at,
                         users.name AS author_name,
                         users.role AS author_role,
                         donations.food_name
                  FROM feedback
                  JOIN users
                    ON feedback.user_id = users.id
                  JOIN donations
                    ON feedback.donation_id = donations.id
                  ORDER BY feedback.created_at DESC, feedback.id DESC
                  LIMIT :limit";

        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(":limit", (int) $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Newest users
    public function getRecentUsers($limit = 10) {

        $query = "SELECT id, name, email, role, created_at
                  FROM users
                  ORDER BY created_at DESC, id DESC
                  LIMIT :limit";

        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(":limit", (int) $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Remove a donation together with its requests and feedback
    public function removeDonation($donationId) {

        try {

            $this->conn->beginTransaction();

            // Find and lock the donation
            $stmt = $this->conn->prepare(
                "SELECT id, user_id, food_name
                 FROM donations
                 WHERE id = :id
                 FOR UPDATE"
            );

            $stmt->execute([':id' => $donationId]);

            $donation = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$donation) {
                throw new Exception("Donation not found.");
            }

            // Tell the donor
            $donorMessage = mb_substr(
                'Your donation "' . $donation['food_name'] . '" was removed by an admin.',
                0,
                255
            );

            $this->conn->prepare(
                "INSERT INTO notifications (user_id, message)
                 VALUES (:user_id, :message)"
            )->execute([
                ':user_id' => $donation['user_id'],
                ':message' => $donorMessage
            ]);

            // Tell recipients who were waiting for this food
            $recipientMessage = mb_substr(
                'The donation "' . $donation['food_name'] . '" you requested was removed by an admin.',
                0,
                255
            );

            $this->conn->prepare(
                "INSERT INTO notifications (user_id, message)
                 SELECT DISTINCT recipient_id, :message
                 FROM donation_requests
                 WHERE donation_id = :donation_id
                 AND status IN ('pending', 'approved')"
            )->execute([
                ':message' => $recipientMessage,
                ':donation_id' => $donationId
            ]);

            // Delete rows that point to this donation first (foreign keys)
            $this->conn->prepare(
                "DELETE FROM feedback WHERE donation_id = :id"
            )->execute([':id' => $donationId]);

            $this->conn->prepare(
                "DELETE FROM donation_requests WHERE donation_id = :id"
            )->execute([':id' => $donationId]);

            $this->conn->prepare(
                "DELETE FROM donations WHERE id = :id"
            )->execute([':id' => $donationId]);

            $this->conn->commit();

            return $donation['food_name'];

        } catch (Exception $e) {

            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }

            throw $e;
        }
    }

}
<?php

class Feedback {

    private $conn;
    private $table = "feedback";

    public function __construct($db) {
        $this->conn = $db;
    }

    // Can this user give feedback for this donation?
    // Only after a pickup was completed, and only the people involved.
    public function canGiveFeedback($userId, $role, $donationId) {

        if ($role === 'recipient') {

            // The recipient must have a completed request for this food
            $query = "SELECT 1
                      FROM donation_requests
                      WHERE donation_id = :donation_id
                      AND recipient_id = :user_id
                      AND status = 'completed'
                      LIMIT 1";

        } else {

            // The donor must own this food and have a completed request
            $query = "SELECT 1
                      FROM donations d
                      INNER JOIN donation_requests dr
                          ON dr.donation_id = d.id
                      WHERE d.id = :donation_id
                      AND d.user_id = :user_id
                      AND dr.status = 'completed'
                      LIMIT 1";
        }

        $stmt = $this->conn->prepare($query);

        $stmt->execute([
            ':donation_id' => $donationId,
            ':user_id' => $userId
        ]);

        return $stmt->fetch() !== false;
    }

    // Save the feedback
    public function create($userId, $donationId, $rating, $comment) {

        $query = "INSERT INTO " . $this->table . "
                  (user_id, donation_id, rating, comment)
                  VALUES
                  (:user_id, :donation_id, :rating, :comment)";

        $stmt = $this->conn->prepare($query);

        return $stmt->execute([
            ':user_id' => $userId,
            ':donation_id' => $donationId,
            ':rating' => $rating,
            ':comment' => ($comment === '') ? null : $comment
        ]);
    }

}
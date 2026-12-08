<?php

class DonationRequest {

    private $conn;
    private $table = "donation_requests";

    public function __construct($db) {
        $this->conn = $db;
    }

    public function createRequest(
        $donationId,
        $recipientId,
        $quantity,
        $message
    ) {

        if (
            !filter_var($donationId, FILTER_VALIDATE_INT) ||
            !filter_var($recipientId, FILTER_VALIDATE_INT) ||
            !filter_var($quantity, FILTER_VALIDATE_INT) ||
            $donationId <= 0 ||
            $recipientId <= 0 ||
            $quantity <= 0
        ) {
            throw new InvalidArgumentException(
                "Invalid request information."
            );
        }

        try {

            $this->conn->beginTransaction();

            $query = "SELECT id, quantity, status, expiry_time
                      FROM donations
                      WHERE id = :donation_id
                      FOR UPDATE";

            $stmt = $this->conn->prepare($query);

            $stmt->execute([
                ':donation_id' => $donationId
            ]);

            $donation = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$donation) {
                throw new Exception("Donation not found.");
            }

            if (
                $donation['status'] !== 'available' ||
                strtotime($donation['expiry_time']) <= time() ||
                $donation['quantity'] <= 0
            ) {
                throw new Exception(
                    "This food is no longer available."
                );
            }

            if ($quantity > $donation['quantity']) {
                throw new Exception(
                    "Requested quantity exceeds available quantity."
                );
            }

            $checkQuery = "SELECT id
                           FROM " . $this->table . "
                           WHERE donation_id = :donation_id
                           AND recipient_id = :recipient_id
                           AND status = 'pending'";

            $checkStmt = $this->conn->prepare($checkQuery);

            $checkStmt->execute([
                ':donation_id' => $donationId,
                ':recipient_id' => $recipientId
            ]);

            if ($checkStmt->fetch(PDO::FETCH_ASSOC)) {
                throw new Exception(
                    "You already have a pending request for this food."
                );
            }

            $insertQuery = "INSERT INTO " . $this->table . "
                            (donation_id, recipient_id,
                             requested_quantity, message)
                            VALUES
                            (:donation_id, :recipient_id,
                             :quantity, :message)";

            $insertStmt = $this->conn->prepare($insertQuery);

            $insertStmt->execute([
                ':donation_id' => $donationId,
                ':recipient_id' => $recipientId,
                ':quantity' => $quantity,
                ':message' => $message
            ]);

            $this->conn->commit();

            return true;

        } catch (Exception $e) {

            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }

            throw $e;
        }
    }

    public function hasPendingRequest($donationId, $recipientId) {

        $query = "SELECT id FROM " . $this->table . "
                  WHERE donation_id = :donation_id
                  AND recipient_id = :recipient_id
                  AND status = 'pending'";

        $stmt = $this->conn->prepare($query);

        $stmt->execute([
            ':donation_id' => $donationId,
            ':recipient_id' => $recipientId
        ]);

        return $stmt->fetch(PDO::FETCH_ASSOC) !== false;
    }

    public function getRequestsByRecipient($recipientId) {

        $query = "SELECT donation_requests.id,
                         donation_requests.requested_quantity,
                         donation_requests.message,
                         donation_requests.status,
                         donation_requests.created_at,
                         donations.id AS donation_id,
                         donations.food_name,
                         donations.location,
                         donations.pickup_time,
                         users.name AS donor_name,
                         (SELECT COUNT(*)
                          FROM feedback
                          WHERE feedback.user_id = :feedback_user
                          AND feedback.donation_id = donations.id) AS feedback_given
                  FROM donation_requests
                  JOIN donations
                    ON donation_requests.donation_id = donations.id
                  JOIN users
                    ON donations.user_id = users.id
                  WHERE donation_requests.recipient_id = :recipient_id
                  ORDER BY donation_requests.created_at DESC";

        $stmt = $this->conn->prepare($query);

        $stmt->execute([
            ':recipient_id' => $recipientId,
            ':feedback_user' => $recipientId
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function cancelRequest($requestId, $recipientId) {

        $query = "UPDATE " . $this->table . "
                  SET status = 'cancelled'
                  WHERE id = :id
                  AND recipient_id = :recipient_id
                  AND status = 'pending'";

        $stmt = $this->conn->prepare($query);

        $stmt->execute([
            ':id' => $requestId,
            ':recipient_id' => $recipientId
        ]);

        return $stmt->rowCount() > 0;
    }
}


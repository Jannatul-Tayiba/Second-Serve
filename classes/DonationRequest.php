
<?php

class DonationRequest {

    private $conn;
    private $table = "donation_requests";

    public function __construct($db) {
        $this->conn = $db;
    }

    // Create a new food request
    public function createRequest(
        $donationId,
        $recipientId,
        $quantity,
        $message
    ) {

        // Validate input values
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

            // Start database transaction
            $this->conn->beginTransaction();

            // Check whether the food is available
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

            // Check requested quantity
            if ($quantity > $donation['quantity']) {
                throw new Exception(
                    "Requested quantity exceeds available quantity."
                );
            }

            // Prevent duplicate pending requests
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

            // Insert the new request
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

            // Save transaction
            $this->conn->commit();

            return true;

        } catch (Exception $e) {

            // Cancel transaction if something goes wrong
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }

            throw $e;
        }
    }

    // Check pending request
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
}


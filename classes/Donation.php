
<?php
class Donation {
    private $conn;
    private $table = "donations";

    public function __construct($db) {
        $this->conn = $db;
    }

    // Count all donations made by a donor
    public function countDonations($userId) {
        $query = "SELECT COUNT(*) FROM " . $this->table .
                 " WHERE user_id = :user_id";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":user_id", $userId);
        $stmt->execute();

        return $stmt->fetchColumn();
    }

    // Count currently available donations
    public function countAvailable($userId) {
        $query = "SELECT COUNT(*) FROM " . $this->table .
                 " WHERE user_id = :user_id
                 AND status = 'available'
                 AND expiry_time > NOW()";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":user_id", $userId);
        $stmt->execute();

        return $stmt->fetchColumn();
    }

    
    // Get all donations created by a donor
    public function getDonationsByUser($userId) {
        $query = "SELECT donations.*, categories.category_name
                  FROM donations
                  JOIN categories
                  ON donations.category_id = categories.id
                  WHERE donations.user_id = :user_id
                  ORDER BY donations.created_at DESC";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":user_id", $userId);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Delete a donation owned by the donor
    public function deleteDonation($donationId, $userId) {
        $query = "DELETE FROM donations
                  WHERE id = :id AND user_id = :user_id
                  AND NOT EXISTS (
                      SELECT 1 FROM donation_requests
                      WHERE donation_id = donations.id
                  )";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $donationId);
        $stmt->bindParam(":user_id", $userId);

        $stmt->execute();

        return $stmt->rowCount() > 0;
    }

    // Add a new food donation
    public function createDonation($userId, $categoryId, $foodName,
        $quantity, $location, $pickupTime, $expiryTime, $description) {

        $query = "INSERT INTO " . $this->table . "
        (user_id, category_id, food_name, quantity, location,
         pickup_time, expiry_time, description)
        VALUES
        (:user_id, :category_id, :food_name, :quantity, :location,
         :pickup_time, :expiry_time, :description)";

        $stmt = $this->conn->prepare($query);

        $stmt->bindParam(":user_id", $userId);
        $stmt->bindParam(":category_id", $categoryId);
        $stmt->bindParam(":food_name", $foodName);
        $stmt->bindParam(":quantity", $quantity);
        $stmt->bindParam(":location", $location);
        $stmt->bindParam(":pickup_time", $pickupTime);
        $stmt->bindParam(":expiry_time", $expiryTime);
        $stmt->bindParam(":description", $description);

        return $stmt->execute();
    }

    
    // Update an existing donation
    public function updateDonation(
        $donationId,
        $userId,
        $categoryId,
        $foodName,
        $quantity,
        $location,
        $pickupTime,
        $expiryTime,
        $description
    ) {
        $query = "UPDATE donations
                  SET category_id = :category_id,
                      food_name = :food_name,
                      quantity = :quantity,
                      location = :location,
                      pickup_time = :pickup_time,
                      expiry_time = :expiry_time,
                      description = :description
                  WHERE id = :id
                  AND user_id = :user_id
                  AND status = 'available'
                  AND NOT EXISTS (
                      SELECT 1 FROM donation_requests
                      WHERE donation_id = donations.id
                      AND status IN ('approved', 'completed')
                  )";

        $stmt = $this->conn->prepare($query);

        $stmt->bindParam(":category_id", $categoryId);
        $stmt->bindParam(":food_name", $foodName);
        $stmt->bindParam(":quantity", $quantity);
        $stmt->bindParam(":location", $location);
        $stmt->bindParam(":pickup_time", $pickupTime);
        $stmt->bindParam(":expiry_time", $expiryTime);
        $stmt->bindParam(":id", $donationId);
        $stmt->bindParam(":user_id", $userId);
        $stmt->bindParam(":description", $description);

        $stmt->execute();

        return $stmt->rowCount() > 0;
    }

    
    // Get available donations for recipients
    public function getAvailableDonations() {

        $query = "SELECT
                    donations.*,
                    categories.category_name,
                    users.name AS donor_name
                  FROM donations

                  JOIN categories
                  ON donations.category_id = categories.id

                  JOIN users
                  ON donations.user_id = users.id

                  WHERE donations.status = 'available'
                  AND donations.expiry_time > NOW()
                  AND donations.quantity > 0

                  ORDER BY donations.created_at DESC";

        $stmt = $this->conn->prepare($query);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }


}

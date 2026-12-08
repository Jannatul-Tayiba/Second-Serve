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

    // Get all categories (for the filter dropdown)
    public function getCategories() {

        $query = "SELECT id, category_name
                  FROM categories
                  ORDER BY category_name ASC";

        $stmt = $this->conn->prepare($query);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }


    // Build the WHERE part for the search box and category filter
    private function buildAvailableFilter($search, $categoryId, $maxHours = 0) {

        // Food must be available, not expired and still in stock
        $where = "donations.status = 'available'
                  AND donations.expiry_time > NOW()
                  AND donations.quantity > 0";

        $params = [];

        // Search in food name, category name and location
        if ($search !== "") {

            // Escape % and _ so they are searched as normal letters
            $safe = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search);
            $like = "%" . $safe . "%";

            $where .= " AND (donations.food_name LIKE :s1
                        OR categories.category_name LIKE :s2
                        OR donations.location LIKE :s3)";

            $params[":s1"] = $like;
            $params[":s2"] = $like;
            $params[":s3"] = $like;
        }

        // Only food that expires within the next few hours
        // ((int) makes sure that only a whole number goes into the SQL)
        if ($maxHours > 0) {

            $where .= " AND donations.expiry_time <= NOW() + INTERVAL " . (int) $maxHours . " HOUR";
        }

        // Filter by one category
        if ($categoryId > 0) {

            $where .= " AND donations.category_id = :category_id";

            $params[":category_id"] = $categoryId;
        }

        return [$where, $params];
    }


    // Count how many donations match the search and filter
    public function countAvailableDonations($search, $categoryId, $maxHours = 0) {

        list($where, $params) = $this->buildAvailableFilter($search, $categoryId, $maxHours);

        $query = "SELECT COUNT(*)
                  FROM donations
                  JOIN categories
                  ON donations.category_id = categories.id
                  WHERE " . $where;

        $stmt = $this->conn->prepare($query);

        foreach ($params as $key => $value) {
            $stmt->bindValue(
                $key,
                $value,
                is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR
            );
        }

        $stmt->execute();

        return (int) $stmt->fetchColumn();
    }


    // Get one page of available donations (search + filter + pagination)
    public function searchAvailableDonations($search, $categoryId, $limit, $offset, $maxHours = 0, $sort = 'expiry') {

        list($where, $params) = $this->buildAvailableFilter($search, $categoryId, $maxHours);

        // Only these orders are allowed (the text goes into the SQL, so it is never taken from the user)
        $orders = [
            'expiry'   => "donations.expiry_time ASC, donations.created_at DESC",
            'newest'   => "donations.created_at DESC",
            'portions' => "donations.quantity DESC, donations.expiry_time ASC"
        ];

        $orderBy = $orders[$sort] ?? $orders['expiry'];

        $query = "SELECT
                    donations.*,
                    categories.category_name,
                    users.name AS donor_name
                  FROM donations

                  JOIN categories
                  ON donations.category_id = categories.id

                  JOIN users
                  ON donations.user_id = users.id

                  WHERE " . $where . "

                  ORDER BY " . $orderBy . "
                  LIMIT :limit OFFSET :offset";

        $stmt = $this->conn->prepare($query);

        foreach ($params as $key => $value) {
            $stmt->bindValue(
                $key,
                $value,
                is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR
            );
        }

        $stmt->bindValue(":limit", (int) $limit, PDO::PARAM_INT);
        $stmt->bindValue(":offset", (int) $offset, PDO::PARAM_INT);

        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    
        // Freshness Guard: the expiry time must not be later than the safe time
    // $startTime is the time the food was posted (a Unix timestamp)
    // Returns an error message, or "" if everything is fine
    public function checkFreshness($categoryId, $expiryTime, $startTime) {

        $query = "SELECT category_name, max_safe_hours
                  FROM categories
                  WHERE id = :id
                  LIMIT 1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $categoryId, PDO::PARAM_INT);
        $stmt->execute();

        $category = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$category) {
            return "Invalid food category.";
        }

        $maxHours = (int) $category['max_safe_hours'];

        // Latest expiry time that is allowed
        $latestAllowed = $startTime + ($maxHours * 3600);

        if (strtotime($expiryTime) > $latestAllowed) {

            return $category['category_name'] .
                   " can be shared for at most " . $maxHours .
                " hours after you post it. The latest expiry time you can choose is " .
                   date("d M Y, h:i A", $latestAllowed) . ".";
        }

        return "";
    }
        // Save the photo file name for a donation owned by the donor
    public function setImage($donationId, $userId, $fileName) {

        $query = "UPDATE " . $this->table . "
                  SET image = :image
                  WHERE id = :id
                  AND user_id = :user_id";

        $stmt = $this->conn->prepare($query);

        $stmt->execute([
            ':image' => $fileName,
            ':id' => $donationId,
            ':user_id' => $userId
        ]);

        return $stmt->rowCount() > 0;
    }

}

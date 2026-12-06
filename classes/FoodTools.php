<?php

// Read-only tools that an AI app can use through MCP.
// None of them changes the database.

class FoodTools {

    private $conn;
    private $donation;

    public function __construct($conn) {
        $this->conn = $conn;
        $this->donation = new Donation($conn);
    }

    // The list of tools (name, description and the inputs each one accepts)
    public function definitions() {

        return [

            [
                'name' => 'search_donations',
                'title' => 'Search available food',
                'description' => 'Search food that is available for pickup right now. '
                               . 'Words are matched against the food name, category and location. '
                               . 'The food that expires first is listed first.',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => [
                        'query' => [
                            'type' => 'string',
                            'description' => 'Words to look for, for example "biryani" or "Zindabazar". Leave empty to list everything.'
                        ],
                        'category' => [
                            'type' => 'string',
                            'description' => 'Optional category name, for example "Cooked Food" or "Bakery Items".'
                        ],
                        'limit' => [
                            'type' => 'integer',
                            'minimum' => 1,
                            'maximum' => 20,
                            'description' => 'How many results to return (default 10).'
                        ]
                    ]
                ],
                'annotations' => $this->readOnly()
            ],

            [
                'name' => 'get_urgent_donations',
                'title' => 'Food that expires soon',
                'description' => 'List available food that will expire within the given number of hours, '
                               . 'the one that expires first at the top. Use it to decide what should be rescued first.',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => [
                        'hours' => [
                            'type' => 'integer',
                            'minimum' => 1,
                            'maximum' => 72,
                            'description' => 'Look at food that expires within this many hours (default 6).'
                        ],
                        'limit' => [
                            'type' => 'integer',
                            'minimum' => 1,
                            'maximum' => 20,
                            'description' => 'How many results to return (default 10).'
                        ]
                    ]
                ],
                'annotations' => $this->readOnly()
            ],

            [
                'name' => 'check_available_quantity',
                'title' => 'Check food quantity',
                'description' => 'Check how many portions are left for one donation and whether it can still be requested.',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => [
                        'donation_id' => [
                            'type' => 'integer',
                            'description' => 'The id of the donation (it is shown in the search results).'
                        ]
                    ],
                    'required' => ['donation_id']
                ],
                'annotations' => $this->readOnly()
            ]
        ];
    }

    // Does a tool with this name exist?
    public function has($name) {

        foreach ($this->definitions() as $tool) {
            if ($tool['name'] === $name) {
                return true;
            }
        }

        return false;
    }

    // Run one tool. Wrong inputs throw InvalidArgumentException.
    public function run($name, $arguments) {

        switch ($name) {

            case 'search_donations':
                return $this->searchDonations($arguments);

            case 'get_urgent_donations':
                return $this->getUrgentDonations($arguments);

            case 'check_available_quantity':
                return $this->checkAvailableQuantity($arguments);
        }

        throw new InvalidArgumentException("Unknown tool: " . $name);
    }


    // ---------- The three tools ----------

    private function searchDonations($arguments) {

        $query = is_string($arguments['query'] ?? null)
            ? mb_substr(trim($arguments['query']), 0, 100)
            : '';

        $limit = $this->whole($arguments['limit'] ?? 10, 1, 20, 'limit');

        $categoryId = 0;

        if (!empty($arguments['category']) && is_string($arguments['category'])) {
            $categoryId = $this->categoryIdByName($arguments['category']);
        }

        // Same search that the Find Food page uses
        $rows = $this->donation->searchAvailableDonations($query, $categoryId, $limit, 0);

        return [
            'timezone' => 'Asia/Dhaka (UTC+6)',
            'count' => count($rows),
            'donations' => array_map([$this, 'publicDonation'], $rows)
        ];
    }

    private function getUrgentDonations($arguments) {

        $hours = $this->whole($arguments['hours'] ?? 6, 1, 72, 'hours');
        $limit = $this->whole($arguments['limit'] ?? 10, 1, 20, 'limit');

        $stmt = $this->conn->prepare(
            "SELECT donations.id,
                    donations.food_name,
                    donations.quantity,
                    donations.location,
                    donations.pickup_time,
                    donations.expiry_time,
                    donations.description,
                    categories.category_name,
                    users.name AS donor_name
             FROM donations
             JOIN categories
               ON donations.category_id = categories.id
             JOIN users
               ON donations.user_id = users.id
             WHERE donations.status = 'available'
             AND donations.quantity > 0
             AND donations.expiry_time > NOW()
             AND donations.expiry_time <= NOW() + INTERVAL :hours HOUR
             ORDER BY donations.expiry_time ASC
             LIMIT :limit"
        );

        $stmt->bindValue(":hours", $hours, PDO::PARAM_INT);
        $stmt->bindValue(":limit", $limit, PDO::PARAM_INT);
        $stmt->execute();

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return [
            'timezone' => 'Asia/Dhaka (UTC+6)',
            'within_hours' => $hours,
            'count' => count($rows),
            'donations' => array_map([$this, 'publicDonation'], $rows)
        ];
    }

    private function checkAvailableQuantity($arguments) {

        $id = filter_var($arguments['donation_id'] ?? null, FILTER_VALIDATE_INT);

        if (!$id || $id <= 0) {
            throw new InvalidArgumentException("donation_id must be a positive whole number.");
        }

        $stmt = $this->conn->prepare(
            "SELECT donations.id,
                    donations.food_name,
                    donations.quantity,
                    donations.status,
                    donations.expiry_time,
                    (SELECT COUNT(*)
                     FROM donation_requests
                     WHERE donation_requests.donation_id = donations.id
                     AND donation_requests.status = 'pending') AS pending_requests
             FROM donations
             WHERE donations.id = :id"
        );

        $stmt->execute([':id' => $id]);

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return [
                'found' => false,
                'message' => 'There is no donation with id ' . $id . '.'
            ];
        }

        $expired = strtotime($row['expiry_time']) <= time();

        $canRequest = $row['status'] === 'available'
                      && !$expired
                      && (int) $row['quantity'] > 0;

        return [
            'found' => true,
            'donation_id' => (int) $row['id'],
            'food_name' => $row['food_name'],
            'portions_left' => (int) $row['quantity'],
            'status' => $row['status'],
            'expired' => $expired,
            'can_be_requested' => $canRequest,
            'pending_requests' => (int) $row['pending_requests']
        ];
    }


    // One available donation by id (public facts only), or null.
    // The agent assistant uses it to check that the donations the AI picked really exist.
    public function findAvailableById($id) {

        $stmt = $this->conn->prepare(
            "SELECT donations.id,
                    donations.food_name,
                    donations.quantity,
                    donations.location,
                    donations.pickup_time,
                    donations.expiry_time,
                    donations.description,
                    categories.category_name,
                    users.name AS donor_name
             FROM donations
             JOIN categories
               ON donations.category_id = categories.id
             JOIN users
               ON donations.user_id = users.id
             WHERE donations.id = :id
             AND donations.status = 'available'
             AND donations.quantity > 0
             AND donations.expiry_time > NOW()"
        );

        $stmt->execute([':id' => (int) $id]);

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ? $this->publicDonation($row) : null;
    }


    // ---------- Small helpers ----------

    // Hints that tell the AI app these tools only read data
    private function readOnly() {

        return [
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'idempotentHint' => true,
            'openWorldHint' => false
        ];
    }

    // Keep only the public facts about a donation
    // (no email, phone or user id is ever sent)
    private function publicDonation($row) {

        $secondsLeft = max(0, strtotime($row['expiry_time']) - time());

        return [
            'id' => (int) $row['id'],
            'food_name' => $row['food_name'],
            'category' => $row['category_name'],
            'portions_available' => (int) $row['quantity'],
            'location' => $row['location'],
            'pickup_by' => $row['pickup_time'],
            'expires_at' => $row['expiry_time'],
            'minutes_left' => (int) floor($secondsLeft / 60),
            'description' => $row['description'] ?? '',
            'donor_name' => $row['donor_name']
        ];
    }

    // Turn a category name into its id (capital letters do not matter)
    private function categoryIdByName($name) {

        $categories = $this->donation->getCategories();

        $wanted = mb_strtolower(trim($name));

        foreach ($categories as $category) {

            if (mb_strtolower($category['category_name']) === $wanted) {
                return (int) $category['id'];
            }
        }

        throw new InvalidArgumentException(
            'Unknown category "' . $name . '". Valid categories: ' .
            implode(", ", array_column($categories, 'category_name')) . "."
        );
    }

    // A whole number kept between a minimum and a maximum
    private function whole($value, $min, $max, $label) {

        $number = filter_var($value, FILTER_VALIDATE_INT);

        if ($number === false) {
            throw new InvalidArgumentException($label . " must be a whole number.");
        }

        return max($min, min($max, $number));
    }

}

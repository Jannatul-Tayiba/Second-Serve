<?php

// Food Rescue Assistant (rule-based).
// It only reads data and gives suggestions. It never requests, approves
// or deletes anything. The user reads the suggestion and confirms every
// action on the normal pages.

class RescueAssistant {

    private $conn;
    private $donation;

    private $categoryWords = [
        'Cooked Food'   => ['cooked', 'rice', 'curry', 'biryani', 'meal', 'meals', 'lunch', 'dinner',
                            'khichuri', 'polao', 'chicken', 'beef', 'fish', 'dal'],
        'Bakery Items'  => ['bakery', 'bread', 'cake', 'cakes', 'bun', 'buns', 'biscuit', 'biscuits',
                            'pastry', 'toast', 'cookie', 'cookies'],
        'Fruits'        => ['fruit', 'fruits', 'banana', 'apple', 'mango', 'orange', 'guava', 'jackfruit'],
        'Vegetables'    => ['vegetable', 'vegetables', 'veg', 'potato', 'tomato', 'onion', 'carrot',
                            'cabbage', 'pumpkin'],
        'Packaged Food' => ['packaged', 'packet', 'packed', 'canned', 'noodles', 'snack', 'snacks', 'juice']
    ];

    private $ignoreWords = [
        'need', 'want', 'food', 'for', 'near', 'around', 'people', 'person', 'persons', 'family',
        'the', 'and', 'any', 'some', 'looking', 'find', 'get', 'please', 'can', 'you', 'have', 'has',
        'with', 'from', 'who', 'are', 'our', 'about', 'something', 'eat', 'hungry', 'today', 'now',
        'tonight', 'urgent', 'urgently', 'quickly', 'asap', 'available', 'nearby', 'area', 'members',
        'member', 'kids', 'children', 'child', 'guests', 'myself', 'alone', 'one', 'there', 'that',
        'this', 'would', 'like', 'give', 'show', 'suggest', 'help'
    ];

    public function __construct($conn) {
        $this->conn = $conn;
        $this->donation = new Donation($conn);
    }



    public function suggestForRecipient($text, $categoryId = 0) {

        $text = mb_substr(trim($text), 0, 200);
        $lower = mb_strtolower($text);

        $categories = $this->donation->getCategories();

        $people = $this->findPeople($lower);
        $guessed = $this->guessCategory($lower, $categories);
        $keywords = $this->findKeywords($lower);

        $guessedId = $guessed ? $guessed['id'] : 0;

        $rows = $this->donation->searchAvailableDonations('', $categoryId, 100, 0);

        $suggestions = [];
        $anyKeywordMatch = false;

        foreach ($rows as $row) {

            $score = 0;
            $reasons = [];

            $secondsLeft = max(0, strtotime($row['expiry_time']) - time());
            $timeLeft = $this->formatLeft($secondsLeft);
            $priority = $this->priorityFor($secondsLeft);

            if ($priority === 'urgent') {
                $score += 40;
                $reasons[] = "Expires in " . $timeLeft . ". Rescue it first.";
            } elseif ($priority === 'soon') {
                $score += 25;
                $reasons[] = "Expires in " . $timeLeft . ".";
            } else {
                $score += 10;
                $reasons[] = "Fresh. It expires in " . $timeLeft . ".";
            }

            $portions = (int) $row['quantity'];

            if ($people > 0) {

                if ($portions >= $people) {
                    $score += 20;
                    $reasons[] = "Enough for " . $people . " people (" . $portions . " portions).";
                } else {
                    $score += 5;
                    $reasons[] = "Only " . $portions . " portions, you need " . $people . ".";
                }
            }

            $place = mb_strtolower($row['location']);

            $what = mb_strtolower(
                $row['food_name'] . ' ' . $row['category_name'] . ' ' . ($row['description'] ?? '')
            );

            foreach ($keywords as $word) {

                if (mb_strpos($place, $word) !== false) {
                    $score += 25;
                    $reasons[] = 'Location matches "' . $word . '".';
                    $anyKeywordMatch = true;

                } elseif (mb_strpos($what, $word) !== false) {
                    $score += 15;
                    $reasons[] = 'Matches "' . $word . '".';
                    $anyKeywordMatch = true;
                }
            }

            if ($guessedId > 0 && (int) $row['category_id'] === $guessedId) {
                $score += 20;
                $reasons[] = "Category: " . $row['category_name'] . ".";
            }

            $suggestions[] = [
                'id' => (int) $row['id'],
                'food_name' => $row['food_name'],
                'category' => $row['category_name'],
                'portions_available' => $portions,
                'location' => $row['location'],
                'expires_at' => $row['expiry_time'],
                'time_left' => $timeLeft,
                'priority' => $priority,
                'score' => $score,
                'reasons' => $reasons,
                'donor_name' => $row['donor_name'],
                'link' => "find-food.php?search=" . rawurlencode($row['food_name']),
                '_seconds' => $secondsLeft
            ];
        }

        usort($suggestions, function ($a, $b) {

            if ($a['score'] === $b['score']) {
                return $a['_seconds'] <=> $b['_seconds'];
            }

            return $b['score'] <=> $a['score'];
        });

        $suggestions = array_slice($suggestions, 0, 5);

        foreach ($suggestions as &$item) {
            unset($item['_seconds']);
        }
        unset($item);

        $note = "";

        if (count($suggestions) === 0) {
            $note = "No available food matches right now. Please check again later.";
        } elseif (count($keywords) > 0 && !$anyKeywordMatch) {
            $note = "No place or food matched your words, so the food that expires first is shown.";
        }

        $categoryName = null;

        foreach ($categories as $category) {

            if ($categoryId > 0 && (int) $category['id'] === $categoryId) {
                $categoryName = $category['category_name'];
            }
        }

        if ($categoryName === null && $guessed) {
            $categoryName = $guessed['name'];
        }

        return [
            'mode' => 'recipient',
            'engine' => 'rule-based',
            'understood' => [
                'people' => $people,
                'category' => $categoryName,
                'keywords' => $keywords
            ],
            'note' => $note,
            'suggestions' => $suggestions
        ];
    }



    public function priorityForDonor($donorId) {

        $stmt = $this->conn->prepare(
            "SELECT donations.id,
                    donations.food_name,
                    donations.quantity,
                    donations.location,
                    donations.pickup_time,
                    donations.expiry_time,
                    categories.category_name,
                    (SELECT COUNT(*)
                     FROM donation_requests
                     WHERE donation_requests.donation_id = donations.id
                     AND donation_requests.status = 'pending') AS pending_requests
             FROM donations
             JOIN categories
               ON donations.category_id = categories.id
             WHERE donations.user_id = :donor_id
             AND donations.status = 'available'
             AND donations.quantity > 0
             AND donations.expiry_time > NOW()
             ORDER BY donations.expiry_time ASC
             LIMIT 20"
        );

        $stmt->bindValue(":donor_id", $donorId, PDO::PARAM_INT);
        $stmt->execute();

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $items = [];
        $urgent = 0;
        $pendingTotal = 0;

        foreach ($rows as $row) {

            $secondsLeft = max(0, strtotime($row['expiry_time']) - time());
            $priority = $this->priorityFor($secondsLeft);
            $pending = (int) $row['pending_requests'];

            if ($priority === 'urgent') {
                $urgent++;
            }

            $pendingTotal += $pending;

            if ($pending > 0) {
                $advice = "You have " . $pending . " pending request(s). "
                        . "Open Manage Requests and decide before the food expires.";
            } elseif ($priority === 'urgent') {
                $advice = "Nobody has requested it and it expires soon. "
                        . "Tell people nearby about the pickup place and time.";
            } elseif ($priority === 'soon') {
                $advice = "No requests yet. Keep an eye on it.";
            } else {
                $advice = "On track. There is still plenty of time.";
            }

            $items[] = [
                'id' => (int) $row['id'],
                'food_name' => $row['food_name'],
                'category' => $row['category_name'],
                'portions_left' => (int) $row['quantity'],
                'location' => $row['location'],
                'pickup_time' => $row['pickup_time'],
                'time_left' => $this->formatLeft($secondsLeft),
                'priority' => $priority,
                'pending_requests' => $pending,
                'advice' => $advice
            ];
        }

        return [
            'mode' => 'donor',
            'engine' => 'rule-based',
            'summary' => [
                'available' => count($items),
                'urgent' => $urgent,
                'pending_requests' => $pendingTotal
            ],
            'items' => $items
        ];
    }


    public function cardFromPublic($pub, $reason) {

        $seconds = max(0, (int) $pub['minutes_left'] * 60);

        return [
            'id' => (int) $pub['id'],
            'food_name' => $pub['food_name'],
            'category' => $pub['category'],
            'portions_available' => (int) $pub['portions_available'],
            'location' => $pub['location'],
            'expires_at' => $pub['expires_at'],
            'time_left' => $this->formatLeft($seconds),
            'priority' => $this->priorityFor($seconds),
            'score' => 0,
            'reasons' => ($reason !== '' ? [$reason] : []),
            'donor_name' => $pub['donor_name'],
            'link' => "find-food.php?search=" . rawurlencode($pub['food_name'])
        ];
    }



    private function findPeople($lower) {

        if (preg_match('/\b(\d{1,3})\b/', $lower, $match) && (int) $match[1] > 0) {
            return (int) $match[1];
        }

        if (preg_match('/\b(me|myself|alone)\b/', $lower)) {
            return 1;
        }

        return 0;
    }

    private function guessCategory($lower, $categories) {

        $best = null;
        $bestHits = 0;

        foreach ($categories as $category) {

            $hits = 0;

            if (mb_strpos($lower, mb_strtolower($category['category_name'])) !== false) {
                $hits += 2;
            }

            foreach ($this->wordsFor($category['category_name']) as $word) {

                if (preg_match('/\b' . preg_quote($word, '/') . '\b/u', $lower)) {
                    $hits++;
                }
            }

            if ($hits > $bestHits) {
                $bestHits = $hits;
                $best = [
                    'id' => (int) $category['id'],
                    'name' => $category['category_name']
                ];
            }
        }

        return $best;
    }

    private function wordsFor($categoryName) {

        foreach ($this->categoryWords as $name => $words) {

            if (mb_strtolower($name) === mb_strtolower($categoryName)) {
                return $words;
            }
        }

        return [];
    }

    private function findKeywords($lower) {

        $tokens = preg_split('/[^\p{L}\p{N}]+/u', $lower, -1, PREG_SPLIT_NO_EMPTY);

        $known = $this->ignoreWords;

        foreach ($this->categoryWords as $words) {
            $known = array_merge($known, $words);
        }

        $keywords = [];

        foreach ($tokens as $token) {

            if (mb_strlen($token) < 3 || ctype_digit($token) || in_array($token, $known, true)) {
                continue;
            }

            if (!in_array($token, $keywords, true)) {
                $keywords[] = $token;
            }
        }

        return array_slice($keywords, 0, 5);
    }

    private function priorityFor($secondsLeft) {

        if ($secondsLeft < 7200) {
            return 'urgent';
        }

        if ($secondsLeft < 21600) {
            return 'soon';
        }

        return 'normal';
    }

    private function formatLeft($seconds) {

        $days = intdiv($seconds, 86400);
        $hours = intdiv($seconds % 86400, 3600);
        $minutes = intdiv($seconds % 3600, 60);

        if ($days > 0) {
            return $days . "d " . $hours . "h";
        }

        if ($hours > 0) {
            return $hours . "h " . $minutes . "m";
        }

        return $minutes . "m";
    }

}

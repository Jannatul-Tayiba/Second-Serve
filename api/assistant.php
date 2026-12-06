<?php

session_start();

header("Content-Type: application/json");

// Only logged-in donors and recipients can use the assistant
if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['user_role']) ||
    !in_array($_SESSION['user_role'], ['donor', 'recipient'], true)
) {
    http_response_code(401);

    echo json_encode([
        "success" => false,
        "message" => "Please log in first."
    ]);

    exit;
}

// Only POST requests are allowed
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);

    echo json_encode([
        "success" => false,
        "message" => "Invalid request method."
    ]);

    exit;
}

require_once "../config/database.php";
require_once "../classes/Csrf.php";

// Block fake requests from other websites
Csrf::requireValid();

require_once "../classes/Donation.php";
require_once "../classes/FoodTools.php";
require_once "../classes/RescueAssistant.php";
require_once "../classes/AiConfig.php";
require_once "../classes/McpClient.php";
require_once "../classes/AgentAssistant.php";

// What the user wrote (only for recipients)
$message = is_string($_POST['message'] ?? null) ? trim($_POST['message']) : '';

$categoryId = filter_var($_POST['category'] ?? 0, FILTER_VALIDATE_INT);

if ($categoryId === false || $categoryId < 0) {
    $categoryId = 0;
}

if (mb_strlen($message) > 200) {
    http_response_code(400);

    echo json_encode([
        "success" => false,
        "message" => "Please write 200 characters or less."
    ]);

    exit;
}

// The AI costs money, so one person may ask it only 8 times in 10 minutes
function aiCallAllowed() {

    $now = time();

    $calls = array_values(array_filter(
        $_SESSION['ai_calls'] ?? [],
        function ($time) use ($now) {
            return $time > $now - 600;
        }
    ));

    if (count($calls) >= 8) {
        $_SESSION['ai_calls'] = $calls;
        return false;
    }

    $calls[] = $now;
    $_SESSION['ai_calls'] = $calls;

    return true;
}

try {

    $database = new Database();
    $conn = $database->connect();

    $assistant = new RescueAssistant($conn);

    // The role comes from the login session, never from the page
    if ($_SESSION['user_role'] === 'donor') {

        $data = $assistant->priorityForDonor($_SESSION['user_id']);

    } else {

        $data = null;
        $fallbackReason = "";

        $config = AiConfig::load();

        // 1. The agentic AI (only if it is set up and the person wrote something)
        if ($config !== null && $message !== '') {

            if (!aiCallAllowed()) {

                $fallbackReason = "You asked the AI many times, so the rule-based assistant answered. Try the AI again in a few minutes.";

            } else {

                try {

                    $tools = new FoodTools($conn);
                    $agent = new AgentAssistant($tools, $config);

                    // A category chosen in the form is told to the AI in words
                    $question = $message;

                    if ($categoryId > 0) {

                        foreach ((new Donation($conn))->getCategories() as $category) {

                            if ((int) $category['id'] === $categoryId) {
                                $question .= " (Only food of the category: " . $category['category_name'] . ")";
                            }
                        }
                    }

                    $result = $agent->run($question);

                    // The AI may name a donation that does not exist.
                    // We keep only the donations that are really available.
                    $cards = [];

                    foreach ($result['picks'] as $pick) {

                        $found = $tools->findAvailableById($pick['donation_id']);

                        if ($found !== null) {
                            $cards[] = $assistant->cardFromPublic($found, $pick['reason']);
                        }
                    }

                    $data = [
                        'mode' => 'recipient',
                        'engine' => 'agentic-ai',
                        'model' => $result['model'],
                        'answer' => $result['answer'],
                        'trace' => $result['trace'],
                        'tools_via' => $result['tools_via'],
                        'understood' => ['people' => 0, 'category' => null, 'keywords' => []],
                        'note' => '',
                        'suggestions' => $cards
                    ];

                } catch (Throwable $e) {

                    // The real error goes to the log
                    error_log("Agent assistant failed: " . $e->getMessage());

                    $fallbackReason = "The AI service is not available right now, so the rule-based assistant answered.";
                }
            }
        }

        // 2. The rule-based assistant (also used when the AI is off or fails)
        if ($data === null) {

            $data = $assistant->suggestForRecipient($message, $categoryId);
            $data['fallback_reason'] = $fallbackReason;
        }
    }

    echo json_encode([
        "success" => true,
        "data" => $data
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

} catch (PDOException $e) {

    // The real error goes to the log, the user sees a friendly message
    error_log("Assistant error: " . $e->getMessage());

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Something went wrong. Please try again."
    ]);
}

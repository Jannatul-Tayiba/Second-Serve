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
require_once "../classes/RescueAssistant.php";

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

try {

    $database = new Database();
    $conn = $database->connect();

    $assistant = new RescueAssistant($conn);

    // The role comes from the login session, never from the page
    if ($_SESSION['user_role'] === 'donor') {

        $data = $assistant->priorityForDonor($_SESSION['user_id']);

    } else {

        $data = $assistant->suggestForRecipient($message, $categoryId);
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

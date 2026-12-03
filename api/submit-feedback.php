<?php

session_start();

header("Content-Type: application/json");

// Only logged-in donors and recipients can give feedback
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
require_once "../classes/Feedback.php";

// Values sent from the page
$donationId = filter_var($_POST['donation_id'] ?? '', FILTER_VALIDATE_INT);
$rating = filter_var($_POST['rating'] ?? '', FILTER_VALIDATE_INT);
$comment = trim($_POST['comment'] ?? '');

if (!$donationId || $donationId <= 0) {
    http_response_code(400);

    echo json_encode([
        "success" => false,
        "message" => "Invalid food."
    ]);

    exit;
}

if (!$rating || $rating < 1 || $rating > 5) {
    http_response_code(400);

    echo json_encode([
        "success" => false,
        "message" => "Please choose a rating from 1 to 5."
    ]);

    exit;
}

if (mb_strlen($comment) > 500) {
    http_response_code(400);

    echo json_encode([
        "success" => false,
        "message" => "Comment must be 500 characters or less."
    ]);

    exit;
}

// The user id and role come from the login session, never from the page
$userId = $_SESSION['user_id'];
$role = $_SESSION['user_role'];

try {

    $database = new Database();
    $conn = $database->connect();

    $feedback = new Feedback($conn);

    if (!$feedback->canGiveFeedback($userId, $role, $donationId)) {

        http_response_code(403);

        echo json_encode([
            "success" => false,
            "message" => "You can give feedback only after a completed pickup of this food."
        ]);

        exit;
    }

    $feedback->create($userId, $donationId, $rating, $comment);

    echo json_encode([
        "success" => true,
        "message" => "Thank you for your feedback!"
    ]);

} catch (PDOException $e) {

    // 23000 means the unique key (user_id, donation_id) was broken
    if ($e->getCode() === '23000') {

        http_response_code(400);

        echo json_encode([
            "success" => false,
            "message" => "You have already given feedback for this food."
        ]);

        exit;
    }

    error_log("Feedback error: " . $e->getMessage());

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Something went wrong. Please try again."
    ]);
}

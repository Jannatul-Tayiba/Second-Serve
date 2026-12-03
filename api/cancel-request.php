<?php

session_start();

header("Content-Type: application/json");

// Only logged-in recipients can cancel requests
if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['user_role']) ||
    $_SESSION['user_role'] !== 'recipient'
) {
    http_response_code(401);

    echo json_encode([
        "success" => false,
        "message" => "Please log in as a recipient."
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
require_once "../classes/DonationRequest.php";

// The request id sent from the page
$requestId = filter_var($_POST['request_id'] ?? '', FILTER_VALIDATE_INT);

if (!$requestId || $requestId <= 0) {
    http_response_code(400);

    echo json_encode([
        "success" => false,
        "message" => "Invalid request."
    ]);

    exit;
}

try {

    $database = new Database();
    $conn = $database->connect();

    $request = new DonationRequest($conn);

    // The recipient id comes from the login session, never from the page
    $cancelled = $request->cancelRequest($requestId, $_SESSION['user_id']);

    if ($cancelled) {

        echo json_encode([
            "success" => true,
            "message" => "Your request was cancelled."
        ]);

    } else {

        http_response_code(400);

        echo json_encode([
            "success" => false,
            "message" => "This request cannot be cancelled."
        ]);
    }

} catch (PDOException $e) {

    // Real error goes to the log, user sees a friendly message
    error_log("Cancel request error: " . $e->getMessage());

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Something went wrong. Please try again."
    ]);
}
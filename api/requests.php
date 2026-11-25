
<?php

session_start();

header("Content-Type: application/json");

// Only logged-in recipients can submit food requests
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
require_once "../classes/DonationRequest.php";

try {

    // Connect to database
    $database = new Database();
    $conn = $database->connect();

    // Get data sent from the page
    $donationId = $_POST['donation_id'] ?? '';
    $quantity = $_POST['quantity'] ?? '';
    $message = trim($_POST['message'] ?? '');

    // Recipient ID comes from the login session
    $recipientId = $_SESSION['user_id'];

    // Create DonationRequest object
    $request = new DonationRequest($conn);

    // Save the request
    $request->createRequest(
        $donationId,
        $recipientId,
        $quantity,
        $message
    );

    echo json_encode([
        "success" => true,
        "message" => "Your food request has been submitted successfully!"
    ]);

} catch (InvalidArgumentException $e) {

    http_response_code(400);

    echo json_encode([
        "success" => false,
        "message" => $e->getMessage()
    ]);

} catch (Exception $e) {

    http_response_code(400);

    echo json_encode([
        "success" => false,
        "message" => $e->getMessage()
    ]);
}

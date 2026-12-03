<?php

session_start();

header("Content-Type: application/json");

// Only logged-in admins can remove donations
if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['user_role']) ||
    $_SESSION['user_role'] !== 'admin'
) {
    http_response_code(401);

    echo json_encode([
        "success" => false,
        "message" => "Please log in as an admin."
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
require_once "../classes/Admin.php";

// The donation id sent from the page
$donationId = filter_var($_POST['donation_id'] ?? '', FILTER_VALIDATE_INT);

if (!$donationId || $donationId <= 0) {
    http_response_code(400);

    echo json_encode([
        "success" => false,
        "message" => "Invalid donation."
    ]);

    exit;
}

try {

    $database = new Database();
    $conn = $database->connect();

    $admin = new Admin($conn);

    $foodName = $admin->removeDonation($donationId);

    echo json_encode([
        "success" => true,
        "message" => '"' . $foodName . '" was removed.'
    ]);

} catch (PDOException $e) {

    // Real error goes to the log, user sees a friendly message
    error_log("Remove donation error: " . $e->getMessage());

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Something went wrong. Please try again."
    ]);

} catch (Exception $e) {

    // Rule errors, for example "Donation not found."
    http_response_code(400);

    echo json_encode([
        "success" => false,
        "message" => $e->getMessage()
    ]);
}
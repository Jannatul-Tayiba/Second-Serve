<?php

session_start();

header("Content-Type: application/json");

// Only logged-in donors can mark a pickup as done
if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['user_role']) ||
    $_SESSION['user_role'] !== 'donor'
) {
    http_response_code(401);

    echo json_encode([
        "success" => false,
        "message" => "Please log in as a donor."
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
require_once "../classes/Notification.php";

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

$donorId = $_SESSION['user_id'];

try {

    $database = new Database();
    $conn = $database->connect();

    // Start a transaction: all changes below are saved together or not at all
    $conn->beginTransaction();

    // Find and lock the request, but only if it belongs to this donor's food
    $stmt = $conn->prepare(
        "SELECT dr.status, dr.donation_id, dr.recipient_id, d.food_name
         FROM donation_requests dr
         INNER JOIN donations d
             ON dr.donation_id = d.id
         WHERE dr.id = :request_id
         AND d.user_id = :donor_id
         FOR UPDATE"
    );

    $stmt->execute([
        ':request_id' => $requestId,
        ':donor_id' => $donorId
    ]);

    $request = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$request) {
        throw new Exception("Request not found or you do not own this donation.");
    }

    if ($request['status'] !== 'approved') {
        throw new Exception("Only an approved request can be marked as picked up.");
    }

    // Mark the request as completed
    $updateRequest = $conn->prepare(
        "UPDATE donation_requests
         SET status = 'completed'
         WHERE id = :request_id"
    );

    $updateRequest->execute([
        ':request_id' => $requestId
    ]);

    // If all the food is reserved and no approved request is waiting
    // for pickup, the whole donation is completed
    $updateDonation = $conn->prepare(
        "UPDATE donations
         SET status = 'completed'
         WHERE id = :donation_id
         AND status = 'fully_reserved'
         AND NOT EXISTS (
             SELECT 1 FROM donation_requests
             WHERE donation_id = :donation_id_check
             AND status = 'approved'
         )"
    );

    $updateDonation->execute([
        ':donation_id' => $request['donation_id'],
        ':donation_id_check' => $request['donation_id']
    ]);

    // Tell the recipient the pickup is recorded
    $notification = new Notification($conn);

    $notification->create(
        $request['recipient_id'],
        "Your pickup of " . $request['food_name'] . " was marked as completed. Thank you!"
    );

    // Save all changes
    $conn->commit();

    echo json_encode([
        "success" => true,
        "message" => "Marked as picked up. Thank you for sharing food!"
    ]);

} catch (PDOException $e) {

    // Undo changes, log the real error, show a friendly message
    if (isset($conn) && $conn->inTransaction()) {
        $conn->rollBack();
    }

    error_log("Complete request error: " . $e->getMessage());

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Something went wrong. Please try again."
    ]);

} catch (Exception $e) {

    // Rule errors (not found, wrong status)
    if (isset($conn) && $conn->inTransaction()) {
        $conn->rollBack();
    }

    http_response_code(400);

    echo json_encode([
        "success" => false,
        "message" => $e->getMessage()
    ]);
}
<?php

session_start();

header("Content-Type: application/json");

// Only logged-in donors can perform this action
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

try {

    $requestId = filter_var(
        $_POST['request_id'] ?? '',
        FILTER_VALIDATE_INT
    );

    $action = $_POST['action'] ?? '';

    $donorId = $_SESSION['user_id'];

    if (!$requestId || $requestId <= 0) {
        throw new Exception("Invalid request ID.");
    }

    if (!in_array($action, ['approve', 'reject'], true)) {
        throw new Exception("Invalid action.");
    }

    $database = new Database();
    $conn = $database->connect();

    // Start database transaction
    $conn->beginTransaction();

    // Find the donation belonging to this donor
    $query = "SELECT dr.donation_id, dr.recipient_id, d.food_name
              FROM donation_requests dr
              INNER JOIN donations d
                  ON dr.donation_id = d.id
              WHERE dr.id = :request_id
              AND d.user_id = :donor_id";

    $stmt = $conn->prepare($query);

    $stmt->execute([
        ':request_id' => $requestId,
        ':donor_id' => $donorId
    ]);

    $requestInfo = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$requestInfo) {
        throw new Exception(
            "Request not found or you do not own this donation."
        );
    }

    $donationId = $requestInfo['donation_id'];

    // Lock donation row to prevent simultaneous quantity updates
    $donationQuery = "SELECT quantity, status
                      FROM donations
                      WHERE id = :donation_id
                      FOR UPDATE";

    $donationStmt = $conn->prepare($donationQuery);

    $donationStmt->execute([
        ':donation_id' => $donationId
    ]);

    $donation = $donationStmt->fetch(PDO::FETCH_ASSOC);

    if (!$donation) {
        throw new Exception("Donation not found.");
    }

    // Lock and check the request
    $requestQuery = "SELECT requested_quantity, status
                     FROM donation_requests
                     WHERE id = :request_id
                     FOR UPDATE";

    $requestStmt = $conn->prepare($requestQuery);

    $requestStmt->execute([
        ':request_id' => $requestId
    ]);

    $request = $requestStmt->fetch(PDO::FETCH_ASSOC);

    if (!$request || $request['status'] !== 'pending') {
        throw new Exception(
            "This request has already been processed."
        );
    }

    // APPROVE REQUEST
    if ($action === 'approve') {

        $requestedQuantity = (int)$request['requested_quantity'];
        $availableQuantity = (int)$donation['quantity'];

        if ($donation['status'] !== 'available' ||
            $availableQuantity <= 0) {

            throw new Exception(
                "This food is no longer available."
            );
        }

        if ($requestedQuantity > $availableQuantity) {
            throw new Exception(
                "Not enough food quantity is available."
            );
        }

        // Calculate remaining quantity
        $remainingQuantity =
            $availableQuantity - $requestedQuantity;

        // Update donation quantity and status
        $newDonationStatus =
            ($remainingQuantity === 0)
            ? 'fully_reserved'
            : 'available';

        $updateDonation = "UPDATE donations
                           SET quantity = :quantity,
                               status = :status
                           WHERE id = :donation_id";

        $updateStmt = $conn->prepare($updateDonation);

        $updateStmt->execute([
            ':quantity' => $remainingQuantity,
            ':status' => $newDonationStatus,
            ':donation_id' => $donationId
        ]);

        // Update request status
        $updateRequest = "UPDATE donation_requests
                          SET status = 'approved'
                          WHERE id = :request_id";

        $updateRequestStmt = $conn->prepare($updateRequest);

        $updateRequestStmt->execute([
            ':request_id' => $requestId
        ]);

        $message = "Request approved successfully!";

    }

    // REJECT REQUEST
    else {

        $updateRequest = "UPDATE donation_requests
                          SET status = 'rejected'
                          WHERE id = :request_id";

        $updateRequestStmt = $conn->prepare($updateRequest);

        $updateRequestStmt->execute([
            ':request_id' => $requestId
        ]);

        $message = "Request rejected successfully!";

    }

    // Tell the recipient what happened to the request
    $notification = new Notification($conn);

    $notification->create(
        $requestInfo['recipient_id'],
        "Your request for " . $requestInfo['food_name'] . " was " .
        ($action === 'approve' ? "approved." : "rejected.")
    );

    // Save all database changes
    $conn->commit();

    echo json_encode([
        "success" => true,
        "message" => $message
    ]);

} catch (PDOException $e) {

    // Undo database changes if an error occurs
    if (isset($conn) && $conn->inTransaction()) {
        $conn->rollBack();
    }

    // The real error goes to the log, the user sees a friendly message
    error_log("Request action error: " . $e->getMessage());

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Something went wrong. Please try again."
    ]);

} catch (Exception $e) {

    // Undo database changes if an error occurs
    if (isset($conn) && $conn->inTransaction()) {
        $conn->rollBack();
    }

    http_response_code(400);

    echo json_encode([
        "success" => false,
        "message" => $e->getMessage()
    ]);

}

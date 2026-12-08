<?php

session_start();

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../classes/DonationRequest.php';
require_once __DIR__ . '/../classes/Csrf.php';
require_once __DIR__ . '/../classes/Notification.php';

// Only recipients can open this page
if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['user_role']) ||
    $_SESSION['user_role'] !== 'recipient'
) {
    header("Location: login.php");
    exit;
}

$database = new Database();
$conn = $database->connect();

$requestObj = new DonationRequest($conn);
$notificationObj = new Notification($conn);
$notificationObj->createPickupReminders($_SESSION['user_id']);
$unreadCount = $notificationObj->countUnread($_SESSION['user_id']);

$requests = [];
$error = "";

try {

    $requests = $requestObj->getRequestsByRecipient($_SESSION['user_id']);

} catch (PDOException $e) {

    error_log("My requests error: " . $e->getMessage());
    $error = "Something went wrong. Please try again.";
}

// Badge colour for each status
$badgeClasses = [
    "pending"   => "bg-warning text-dark",
    "approved"  => "bg-success",
    "rejected"  => "bg-danger",
    "completed" => "bg-primary",
    "cancelled" => "bg-secondary"
];

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>My Requests | Second Serve</title>
    <?= Csrf::meta() ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">


    <!-- Second Serve design system -->
    <meta name="theme-color" content="#0f7a52">
    <link rel="icon" href="../assets/images/logo.svg" type="image/svg+xml">
    <link rel="stylesheet" href="../assets/css/style.css">

</head>

<body class="bg-light">

    <nav class="navbar navbar-expand-lg navbar-dark"
         style="background:#167d55;">

        <div class="container">

            <a class="navbar-brand fw-bold"
               href="../index.php">
                Second Serve
            </a>

            <div class="ms-auto d-flex gap-2">

                <a href="find-food.php"
                   class="btn btn-outline-light btn-sm">
                    Find Food
                </a>

                <a href="assistant.php"
                   class="btn btn-outline-light btn-sm">
                    AI Assistant
                </a>

                <a href="notifications.php"
                   class="btn btn-outline-light btn-sm">
                    Notifications
                    <?php if ($unreadCount > 0): ?>
                        <span class="badge bg-danger"><?= (int) $unreadCount ?></span>
                    <?php endif; ?>
                </a>

                <a href="profile.php"
                   class="btn btn-outline-light btn-sm">
                    My Profile
                </a>

                <a href="../logout.php"
                   class="btn btn-light btn-sm">
                    Logout
                </a>

            </div>

        </div>

    </nav>


    <div class="container py-5">

        <h2 class="mb-1">My Requests</h2>

        <p class="text-secondary">
            Track the food you have requested.
        </p>

        <?php if ($error): ?>
            <div class="alert alert-danger">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>


        <?php if (empty($requests) && !$error): ?>

            <div class="card shadow-sm border-0 p-4 text-center">

                <p class="mb-3">
                    You have not requested any food yet.
                </p>

                <div>
                    <a href="find-food.php" class="btn btn-success">
                        Find Food
                    </a>
                </div>

            </div>

        <?php else: ?>

            <div class="row g-4">

                <?php foreach ($requests as $item): ?>

                    <?php $status = $item['status'] ?? 'pending'; ?>

                    <div class="col-md-6 col-lg-4">

                        <div class="card shadow-sm border-0 h-100">

                            <div class="card-body">

                                <div class="d-flex justify-content-between align-items-start mb-2">

                                    <h5 class="fw-bold mb-0">
                                        <?= htmlspecialchars($item['food_name']) ?>
                                    </h5>

                                    <span class="badge status-badge <?= $badgeClasses[$status] ?? 'bg-secondary' ?>">
                                        <?= htmlspecialchars(ucfirst($status)) ?>
                                    </span>

                                </div>

                                <p class="mb-1">
                                    <strong>Quantity:</strong>
                                    <?= (int) $item['requested_quantity'] ?>
                                </p>

                                <p class="mb-1">
                                    <strong>Donor:</strong>
                                    <?= htmlspecialchars($item['donor_name']) ?>
                                </p>

                                <p class="mb-1">
                                    <strong>Location:</strong>
                                    <?= htmlspecialchars($item['location']) ?>
                                </p>

                                <p class="mb-1">
                                    <strong>Pickup by:</strong>
                                    <?= date("d M Y, h:i A", strtotime($item['pickup_time'])) ?>
                                </p>

                                <?php if (!empty($item['message'])): ?>
                                    <p class="mb-1 text-muted">
                                        <strong>Your note:</strong>
                                        <?= htmlspecialchars($item['message']) ?>
                                    </p>
                                <?php endif; ?>

                                <p class="small text-muted mb-0">
                                    Requested on
                                    <?= date("d M Y, h:i A", strtotime($item['created_at'])) ?>
                                </p>

                                <?php if ($status === 'completed'): ?>
                                    <?php
                                    $feedbackDonationId = (int) $item['donation_id'];
                                    $feedbackGiven = !empty($item['feedback_given']);
                                    include __DIR__ . '/../includes/feedback-box.php';
                                    ?>
                                <?php endif; ?>

                                <div class="action-message small mt-2"></div>

                            </div>

                            <?php if ($status === 'pending'): ?>
                                <div class="card-footer bg-white border-0 pt-0 pb-3 px-3">

                                    <button type="button"
                                            class="btn btn-outline-danger btn-sm cancel-btn"
                                            data-request-id="<?= (int) $item['id'] ?>">
                                        Cancel Request
                                    </button>

                                </div>
                            <?php endif; ?>

                        </div>

                    </div>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>

    </div>


    <script>
        // Cancel a pending request without reloading the page
        document.querySelectorAll(".cancel-btn").forEach(function (button) {

            button.addEventListener("click", async function () {

                if (!confirm("Do you want to cancel this request?")) {
                    return;
                }

                const card = button.closest(".card");
                const messageBox = card.querySelector(".action-message");
                const badge = card.querySelector(".status-badge");

                const formData = new FormData();
                formData.append("request_id", button.dataset.requestId);
                formData.append("csrf_token", document.querySelector('meta[name="csrf-token"]').content);

                // Loading indicator
                button.disabled = true;
                button.innerHTML =
                    '<span class="spinner-border spinner-border-sm me-1"></span>Cancelling...';

                messageBox.textContent = "";

                try {

                    const response = await fetch("../api/cancel-request.php", {
                        method: "POST",
                        body: formData
                    });

                    const result = await response.json();

                    if (!response.ok || !result.success) {
                        throw new Error(result.message || "Request failed.");
                    }

                    // Update the card on the page
                    badge.textContent = "Cancelled";
                    badge.className = "badge status-badge bg-secondary";

                    messageBox.textContent = result.message;
                    messageBox.className = "action-message small mt-2 text-success";

                    button.remove();

                } catch (error) {

                    messageBox.textContent = error.message;
                    messageBox.className = "action-message small mt-2 text-danger";

                    button.disabled = false;
                    button.textContent = "Cancel Request";
                }
            });
        });
    </script>
    <script src="../assets/js/feedback.js"></script>


    <script src="../assets/js/script.js"></script>

</body>
</html>
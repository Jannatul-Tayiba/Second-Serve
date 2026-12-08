<?php

session_start();

// Only logged-in users can see their notifications
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../classes/Notification.php';

$database = new Database();
$conn = $database->connect();

$notificationObj = new Notification($conn);

$userId = $_SESSION["user_id"];
$role = $_SESSION["user_role"];

// The "Back" button depends on the user's role
if ($role === "donor") {
    $homeLink = "dashboard.php";
    $homeText = "Dashboard";
} elseif ($role === "recipient") {
    $homeLink = "find-food.php";
    $homeText = "Find Food";
} else {
    $homeLink = "../index.php";
    $homeText = "Home";
}

$notifications = [];
$error = "";

try {

    // Create pickup reminders that are due, before loading the list
    $notificationObj->createPickupReminders($userId);

    $notifications = $notificationObj->getForUser($userId);

    // Mark as read AFTER loading the list, so the new ones
    // still show the "New" badge on this visit
    $notificationObj->markAllRead($userId);

} catch (PDOException $e) {

    error_log("Notifications error: " . $e->getMessage());
    $error = "Something went wrong. Please try again.";
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Notifications | Second Serve</title>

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

                <a href="<?= $homeLink ?>"
                   class="btn btn-outline-light btn-sm">
                    Back to <?= $homeText ?>
                </a>

                <a href="../logout.php"
                   class="btn btn-light btn-sm">
                    Logout
                </a>

            </div>

        </div>

    </nav>


    <div class="container py-5">

        <h2 class="mb-1">Notifications</h2>

        <p class="text-secondary">
            Updates about your food requests and donations.
        </p>

        <?php if ($error): ?>
            <div class="alert alert-danger">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <?php if (empty($notifications) && !$error): ?>

            <div class="card shadow-sm border-0 p-4 text-center">
                <p class="mb-0">You have no notifications yet.</p>
            </div>

        <?php else: ?>

            <div class="list-group shadow-sm">

                <?php foreach ($notifications as $item): ?>

                    <div class="list-group-item <?= $item['is_read'] ? '' : 'list-group-item-success' ?>">

                        <div class="d-flex justify-content-between align-items-start gap-3">

                            <div>

                                <?php if (!$item['is_read']): ?>
                                    <span class="badge bg-success me-2">New</span>
                                <?php endif; ?>

                                <?= htmlspecialchars($item['message']) ?>

                            </div>

                            <small class="text-muted text-nowrap">
                                <?= date("d M Y, h:i A", strtotime($item['created_at'])) ?>
                            </small>

                        </div>

                    </div>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>

    </div>


    <script src="../assets/js/script.js"></script>

</body>
</html>
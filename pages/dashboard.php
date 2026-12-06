<?php

session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

// Only donors use this dashboard. Others go to their own page.
if ($_SESSION["user_role"] === "recipient") {
    header("Location: find-food.php");
    exit;
}

if ($_SESSION["user_role"] === "admin") {
    header("Location: admin-dashboard.php");
    exit;
}

if ($_SESSION["user_role"] !== "donor") {
    header("Location: ../index.php");
    exit;
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../classes/Donation.php';
require_once __DIR__ . '/../classes/Notification.php';
require_once __DIR__ . '/../includes/helpers.php';

$database = new Database();
$db = $database->connect();

$donation = new Donation($db);

$userId = $_SESSION["user_id"];

$totalDonations = $donation->countDonations($userId);
$availableFood = $donation->countAvailable($userId);
$unreadCount = (new Notification($db))->countUnread($userId);

// Requests that wait for this donor, and portions already picked up
$stmt = $db->prepare(
    "SELECT COALESCE(SUM(dr.status = 'pending'), 0) AS pending,
            COALESCE(SUM(CASE WHEN dr.status = 'completed' THEN dr.requested_quantity ELSE 0 END), 0) AS rescued
     FROM donation_requests dr
     INNER JOIN donations d
         ON dr.donation_id = d.id
     WHERE d.user_id = :user_id"
);

$stmt->execute([':user_id' => $userId]);

$counts = $stmt->fetch(PDO::FETCH_ASSOC);

$pendingRequests = (int) ($counts['pending'] ?? 0);
$rescuedPortions = (int) ($counts['rescued'] ?? 0);

// The safe sharing time of each category (Freshness Guard)
$safeTimes = $db->query(
    "SELECT category_name, max_safe_hours
     FROM categories
     ORDER BY max_safe_hours ASC, category_name ASC"
)->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Donor Dashboard | Second Serve</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">


    <!-- Second Serve design system -->
    <meta name="theme-color" content="#0f7a52">
    <link rel="icon" href="../assets/images/logo.svg" type="image/svg+xml">
    <link rel="stylesheet" href="../assets/css/style.css">

</head>

<body class="bg-light">

    <nav class="navbar navbar-expand-lg navbar-dark">

        <div class="container">

            <a class="navbar-brand fw-bold"
               href="../index.php">
                Second Serve
            </a>

            <div class="ms-auto d-flex flex-wrap gap-2">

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


    <header class="page-band">

        <div class="container">

            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">

                <div>
                    <h1 class="band-title">Hello, <?= htmlspecialchars($_SESSION["user_name"]) ?></h1>

                    <p class="band-text mb-0">
                        Here is what is happening with your donations today.
                    </p>
                </div>

                <a href="add-donation.php" class="btn btn-white btn-lg">
                    <?= icon('plus', 20) ?> Add new donation
                </a>

            </div>

        </div>

    </header>


    <div class="container py-4">

        <!-- Numbers -->
        <div class="row g-3 mb-4">

            <div class="col-6 col-lg-3">
                <div class="card shadow-sm border-0 stat-card">
                    <span class="stat-icon"><?= icon('package', 26) ?></span>
                    <div>
                        <div class="stat-number"><?= (int) $totalDonations ?></div>
                        <div class="stat-label">Total donations</div>
                    </div>
                </div>
            </div>

            <div class="col-6 col-lg-3">
                <div class="card shadow-sm border-0 stat-card">
                    <span class="stat-icon blue"><?= icon('bowl', 26) ?></span>
                    <div>
                        <div class="stat-number"><?= (int) $availableFood ?></div>
                        <div class="stat-label">Available now</div>
                    </div>
                </div>
            </div>

            <div class="col-6 col-lg-3">
                <div class="card shadow-sm border-0 stat-card">
                    <span class="stat-icon amber"><?= icon('inbox', 26) ?></span>
                    <div>
                        <div class="stat-number"><?= $pendingRequests ?></div>
                        <div class="stat-label">Pending requests</div>
                    </div>
                </div>
            </div>

            <div class="col-6 col-lg-3">
                <div class="card shadow-sm border-0 stat-card">
                    <span class="stat-icon coral"><?= icon('heart', 26) ?></span>
                    <div>
                        <div class="stat-number"><?= $rescuedPortions ?></div>
                        <div class="stat-label">Portions picked up</div>
                    </div>
                </div>
            </div>

        </div>


        <div class="row g-4">

            <!-- Quick actions -->
            <div class="col-lg-8">

                <h5 class="mb-3">Quick actions</h5>

                <div class="row g-3">

                    <div class="col-md-6">
                        <a href="manage-requests.php" class="action-tile">
                            <span class="tile-icon"><?= icon('inbox', 22) ?></span>
                            <span>
                                Manage requests
                                <small>
                                    <?= $pendingRequests > 0
                                        ? $pendingRequests . " waiting for your decision"
                                        : "Approve, reject and mark pickups" ?>
                                </small>
                            </span>
                            <span class="tile-arrow"><?= icon('arrow', 20) ?></span>
                        </a>
                    </div>

                    <div class="col-md-6">
                        <a href="my-donations.php" class="action-tile">
                            <span class="tile-icon"><?= icon('list', 22) ?></span>
                            <span>
                                My donations
                                <small>Edit or delete your food posts</small>
                            </span>
                            <span class="tile-arrow"><?= icon('arrow', 20) ?></span>
                        </a>
                    </div>

                    <div class="col-md-6">
                        <a href="assistant.php" class="action-tile">
                            <span class="tile-icon"><?= icon('sparkle', 22) ?></span>
                            <span>
                                Food Rescue Assistant
                                <small>See which donation needs attention first</small>
                            </span>
                            <span class="tile-arrow"><?= icon('arrow', 20) ?></span>
                        </a>
                    </div>

                    <div class="col-md-6">
                        <a href="notifications.php" class="action-tile">
                            <span class="tile-icon"><?= icon('bell', 22) ?></span>
                            <span>
                                Notifications
                                <small>
                                    <?= $unreadCount > 0
                                        ? $unreadCount . " unread"
                                        : "You are all caught up" ?>
                                </small>
                            </span>
                            <span class="tile-arrow"><?= icon('arrow', 20) ?></span>
                        </a>
                    </div>

                </div>

            </div>

            <!-- Freshness Guard tips -->
            <div class="col-lg-4">

                <h5 class="mb-3">Safe sharing times</h5>

                <div class="card shadow-sm border-0">

                    <div class="card-body">

                        <p class="small text-muted">
                            The Freshness Guard refuses an expiry time that is longer than the safe time
                            of the category.
                        </p>

                        <ul class="list-unstyled mb-0">

                            <?php foreach ($safeTimes as $row): ?>

                                <?php list($iconName, $colour) = categoryLook($row['category_name']); ?>

                                <li class="d-flex align-items-center gap-3 mb-2">
                                    <span class="tile-icon <?= $colour ?>" style="width:38px;height:38px;border-radius:12px;">
                                        <?= icon($iconName, 18) ?>
                                    </span>
                                    <span class="me-auto"><?= htmlspecialchars($row['category_name']) ?></span>
                                    <strong><?= (int) $row['max_safe_hours'] ?>h</strong>
                                </li>

                            <?php endforeach; ?>

                        </ul>

                    </div>

                </div>

            </div>

        </div>

    </div>


    <script src="../assets/js/script.js"></script>

</body>
</html>

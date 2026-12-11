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
require_once __DIR__ . '/../includes/helpers.php';

$database = new Database();
$db = $database->connect();

$donation = new Donation($db);

$userId = $_SESSION["user_id"];

$totalDonations = $donation->countDonations($userId);
$availableFood = $donation->countAvailable($userId);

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

// Unread notifications
$stmt = $db->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = :user_id AND is_read = 0");
$stmt->execute([':user_id' => $userId]);
$unreadCount = (int) $stmt->fetchColumn();

// The three newest donations (shown with their photo)
$stmt = $db->prepare(
    "SELECT d.id, d.food_name, d.quantity, d.image, d.status, categories.category_name
     FROM donations d
     JOIN categories
       ON d.category_id = categories.id
     WHERE d.user_id = :user_id
     ORDER BY d.created_at DESC, d.id DESC
     LIMIT 3"
);

$stmt->execute([':user_id' => $userId]);

$latest = $stmt->fetchAll(PDO::FETCH_ASSOC);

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
    <meta name="theme-color" content="#0f3d2e">
    <link rel="icon" href="../assets/images/logo.svg" type="image/svg+xml">
    <link rel="stylesheet" href="../assets/css/style.css">

</head>

<body>

    <?= appNav('dashboard') ?>

    <?= photoBand(
        'Hello, ' . $_SESSION["user_name"],
        'Here is what is happening with your donations today.',
        'donor',
        '<a href="add-donation.php" class="btn btn-lime btn-lg rounded-pill px-4">' . icon('plus', 20) . ' Add new donation</a>'
    ) ?>


    <div class="container py-4">

        <!-- Numbers -->
        <div class="row g-3 mb-4">

            <div class="col-6 col-lg-3">
                <div class="card shadow-sm border-0 stat-card tone-green">
                    <span class="stat-icon"><?= icon('package', 26) ?></span>
                    <div>
                        <div class="stat-number"><?= (int) $totalDonations ?></div>
                        <div class="stat-label">Total donations</div>
                    </div>
                </div>
            </div>

            <div class="col-6 col-lg-3">
                <div class="card shadow-sm border-0 stat-card tone-blue">
                    <span class="stat-icon blue"><?= icon('bowl', 26) ?></span>
                    <div>
                        <div class="stat-number"><?= (int) $availableFood ?></div>
                        <div class="stat-label">Available now</div>
                    </div>
                </div>
            </div>

            <div class="col-6 col-lg-3">
                <div class="card shadow-sm border-0 stat-card tone-amber">
                    <span class="stat-icon amber"><?= icon('inbox', 26) ?></span>
                    <div>
                        <div class="stat-number"><?= $pendingRequests ?></div>
                        <div class="stat-label">Pending requests</div>
                    </div>
                </div>
            </div>

            <div class="col-6 col-lg-3">
                <div class="card shadow-sm border-0 stat-card tone-coral">
                    <span class="stat-icon coral"><?= icon('heart', 26) ?></span>
                    <div>
                        <div class="stat-number"><?= $rescuedPortions ?></div>
                        <div class="stat-label">Portions picked up</div>
                    </div>
                </div>
            </div>

        </div>


        <div class="row g-4">

            <div class="col-lg-8">

                <!-- Newest donations with their photo -->
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="mb-0">Your latest donations</h5>
                    <a href="my-donations.php" class="small fw-semibold">See all</a>
                </div>

                <?php if (count($latest) > 0): ?>

                    <div class="row g-3 mb-4">

                        <?php foreach ($latest as $item): ?>

                            <div class="col-md-4">

                                <a href="my-donations.php" class="mini-food">

                                    <?= foodVisual($item['image'] ?? '', $item['food_name'], $item['category_name'], 140) ?>

                                    <div class="body">
                                        <strong><?= htmlspecialchars($item['food_name']) ?></strong>
                                        <span>
                                            <?= (int) $item['quantity'] ?> portions |
                                            <?= htmlspecialchars($item['status']) ?>
                                        </span>
                                    </div>

                                </a>

                            </div>

                        <?php endforeach; ?>

                    </div>

                <?php else: ?>

                    <div class="empty-state mb-4">
                        <img src="../assets/images/empty.svg" alt="">
                        <h5>No donations yet</h5>
                        <p class="text-muted mb-3">Your first donation takes a minute.</p>
                        <a href="add-donation.php" class="btn btn-success">Add your first donation</a>
                    </div>

                <?php endif; ?>


                <!-- Quick actions -->
                <h5 class="mb-3">Quick actions</h5>

                <div class="row g-3">

                    <div class="col-md-6">
                        <a href="manage-requests.php" class="action-tile tone-amber">
                            <span class="tile-icon" style="background:#ffe7a6;color:#8a5a00;"><?= icon('inbox', 22) ?></span>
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
                        <a href="my-donations.php" class="action-tile tone-green">
                            <span class="tile-icon"><?= icon('list', 22) ?></span>
                            <span>
                                My donations
                                <small>Edit or delete your food posts</small>
                            </span>
                            <span class="tile-arrow"><?= icon('arrow', 20) ?></span>
                        </a>
                    </div>

                    <div class="col-md-6">
                        <a href="assistant.php" class="action-tile tone-violet">
                            <span class="tile-icon" style="background:#ddd2ff;color:#5b3fb0;"><?= icon('sparkle', 22) ?></span>
                            <span>
                                Food Rescue Assistant
                                <small>See which donation needs attention first</small>
                            </span>
                            <span class="tile-arrow"><?= icon('arrow', 20) ?></span>
                        </a>
                    </div>

                    <div class="col-md-6">
                        <a href="notifications.php" class="action-tile tone-coral">
                            <span class="tile-icon" style="background:#ffd3c6;color:#b8442b;"><?= icon('bell', 22) ?></span>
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

                <div class="card shadow-sm border-0 tone-teal">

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

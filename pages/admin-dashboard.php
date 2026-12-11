<?php

session_start();

// Only admins can open this page
if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['user_role']) ||
    $_SESSION['user_role'] !== 'admin'
) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../classes/Admin.php';
require_once __DIR__ . '/../classes/Csrf.php';

$database = new Database();
$conn = $database->connect();

$admin = new Admin($conn);

$stats = [];
$donations = [];
$feedbackList = [];
$users = [];
$error = "";

try {

    $stats = $admin->getStats();
    $donations = $admin->getRecentDonations(20);
    $feedbackList = $admin->getRecentFeedback(20);
    $users = $admin->getRecentUsers(10);

} catch (PDOException $e) {

    error_log("Admin dashboard error: " . $e->getMessage());
    $error = "Something went wrong. Please try again.";
}

// The cards at the top: title, number, small text
$cards = [
    [
        "Total Users",
        $stats['total_users'] ?? 0,
        "Donors: " . ($stats['donors'] ?? 0) .
        " | Recipients: " . ($stats['recipients'] ?? 0)
    ],
    [
        "Total Donations",
        $stats['total_donations'] ?? 0,
        "All food posts"
    ],
    [
        "Completed Donations",
        $stats['completed_donations'] ?? 0,
        "Fully reserved and picked up"
    ],
    [
        "Pending Requests",
        $stats['pending_requests'] ?? 0,
        "Waiting for a donor"
    ],
    [
        "Food Rescued",
        $stats['food_rescued'] ?? 0,
        "Portions picked up"
    ],
    [
        "Feedback",
        $stats['feedback_count'] ?? 0,
        "Average rating: " . ($stats['feedback_average'] ?? 0) . " / 5"
    ]
];

// Badge colour for each donation status
$statusBadges = [
    "available"      => "bg-success",
    "fully_reserved" => "bg-warning text-dark",
    "completed"      => "bg-primary",
    "expired"        => "bg-secondary"
];

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Admin Dashboard | Second Serve</title>
        <?= Csrf::meta() ?>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">


    <!-- Second Serve design system -->
    <meta name="theme-color" content="#0f7a52">
    <link rel="icon" href="../assets/images/logo.svg" type="image/svg+xml">
    <link rel="stylesheet" href="../assets/css/style.css">

</head>

<body class="bg-light">

    <?= appNav('dashboard') ?>

    <?= photoBand('Admin Dashboard', 'Watch the activity of Second Serve, read the feedback and remove bad posts.', 'admin') ?>


    <div class="container py-4">

        <?php if ($error): ?>
            <div class="alert alert-danger">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <!-- Message area for the Remove button -->
        <div id="adminMessage"></div>


        <!-- Stat cards -->
        <div class="row g-3 mb-4">

            <?php
            // icon and colour of each card, in the same order as $cards
            $cardLook = [
                ['users',   'tone-blue',   ''],
                ['package', 'tone-green',  ''],
                ['check',   'tone-teal',   'teal'],
                ['inbox',   'tone-amber',  'amber'],
                ['heart',   'tone-coral',  'coral'],
                ['star',    'tone-violet', 'violet']
            ];
            ?>

            <?php foreach ($cards as $index => $card): ?>

                <?php $look = $cardLook[$index] ?? ['grid', 'tone-green', '']; ?>

                <div class="col-6 col-lg-4">

                    <div class="card shadow-sm border-0 stat-card <?= $look[1] ?>">

                        <span class="stat-icon <?= $look[2] ?>"><?= icon($look[0], 26) ?></span>

                        <div>

                            <div class="stat-number"><?= (int) $card[1] ?></div>

                            <div class="stat-label fw-semibold">
                                <?= htmlspecialchars($card[0]) ?>
                            </div>

                            <div class="small text-muted">
                                <?= htmlspecialchars($card[2]) ?>
                            </div>

                        </div>

                    </div>

                </div>

            <?php endforeach; ?>

        </div>


        <!-- Donations -->
        <div class="card shadow-sm border-0 mb-4 admin-section tone-green">

            <div class="card-body">

                <h4 class="mb-3">Latest Donations</h4>

                <?php if (empty($donations)): ?>

                    <p class="text-muted mb-0">No donations yet.</p>

                <?php else: ?>

                    <div class="table-responsive">

                        <table class="table align-middle">

                            <thead>
                                <tr>
                                    <th>Food</th>
                                    <th>Category</th>
                                    <th>Donor</th>
                                    <th>Qty</th>
                                    <th>Status</th>
                                    <th>Posted</th>
                                    <th></th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php foreach ($donations as $item): ?>

                                    <tr>

                                        <td><?= htmlspecialchars($item['food_name']) ?></td>

                                        <td><?= htmlspecialchars($item['category_name']) ?></td>

                                        <td><?= htmlspecialchars($item['donor_name']) ?></td>

                                        <td><?= (int) $item['quantity'] ?></td>

                                        <td>
                                            <span class="badge <?= $statusBadges[$item['status']] ?? 'bg-secondary' ?>">
                                                <?= htmlspecialchars($item['status']) ?>
                                            </span>
                                        </td>

                                        <td class="text-nowrap">
                                            <?= date("d M Y, h:i A", strtotime($item['created_at'])) ?>
                                        </td>

                                        <td>
                                            <button type="button"
                                                    class="btn btn-outline-danger btn-sm remove-btn"
                                                    data-donation-id="<?= (int) $item['id'] ?>"
                                                    data-food-name="<?= htmlspecialchars($item['food_name']) ?>">
                                                Remove
                                            </button>
                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            </tbody>

                        </table>

                    </div>

                <?php endif; ?>

            </div>

        </div>


        <!-- Feedback -->
        <div class="card shadow-sm border-0 mb-4 admin-section tone-amber">

            <div class="card-body">

                <h4 class="mb-3">Latest Feedback</h4>

                <?php if (empty($feedbackList)): ?>

                    <p class="text-muted mb-0">No feedback yet.</p>

                <?php else: ?>

                    <div class="table-responsive">

                        <table class="table align-middle">

                            <thead>
                                <tr>
                                    <th>From</th>
                                    <th>Food</th>
                                    <th>Rating</th>
                                    <th>Comment</th>
                                    <th>Date</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php foreach ($feedbackList as $row): ?>

                                    <?php $stars = (int) $row['rating']; ?>

                                    <tr>

                                        <td>
                                            <?= htmlspecialchars($row['author_name']) ?>
                                            <span class="text-muted small">
                                                (<?= htmlspecialchars($row['author_role']) ?>)
                                            </span>
                                        </td>

                                        <td><?= htmlspecialchars($row['food_name']) ?></td>

                                        <td class="text-warning text-nowrap">
                                            <?= str_repeat('★', $stars) . str_repeat('☆', 5 - $stars) ?>
                                        </td>

                                        <td><?= htmlspecialchars($row['comment'] ?? '') ?></td>

                                        <td class="text-nowrap">
                                            <?= date("d M Y", strtotime($row['created_at'])) ?>
                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            </tbody>

                        </table>

                    </div>

                <?php endif; ?>

            </div>

        </div>


        <!-- Users -->
        <div class="card shadow-sm border-0 admin-section tone-blue">

            <div class="card-body">

                <h4 class="mb-3">Newest Users</h4>

                <div class="table-responsive">

                    <table class="table align-middle mb-0">

                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Role</th>
                                <th>Joined</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php foreach ($users as $person): ?>

                                <tr>
                                    <td><?= htmlspecialchars($person['name']) ?></td>
                                    <td><?= htmlspecialchars($person['email']) ?></td>
                                    <td><?= htmlspecialchars($person['role']) ?></td>
                                    <td class="text-nowrap">
                                        <?= date("d M Y", strtotime($person['created_at'])) ?>
                                    </td>
                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

            </div>

        </div>

    </div>


    <script>
        // Show a message at the top of the page
        function showMessage(text, type) {
            const box = document.getElementById("adminMessage");
            box.innerHTML = '<div class="alert alert-' + type + '"></div>';
            box.firstChild.textContent = text;
        }

        // Remove a donation without reloading the page
        document.querySelectorAll(".remove-btn").forEach(function (button) {

            button.addEventListener("click", async function () {

                const foodName = button.dataset.foodName;

                if (!confirm('Remove "' + foodName + '"?\n\nIts requests and feedback will be deleted too. This cannot be undone.')) {
                    return;
                }

                const formData = new FormData();
                formData.append("donation_id", button.dataset.donationId);
                formData.append("csrf_token", document.querySelector('meta[name="csrf-token"]').content);
                // Loading indicator
                button.disabled = true;
                button.innerHTML =
                    '<span class="spinner-border spinner-border-sm me-1"></span>Removing...';

                try {

                    const response = await fetch("../api/remove-donation.php", {
                        method: "POST",
                        body: formData
                    });

                    const result = await response.json();

                    if (!response.ok || !result.success) {
                        throw new Error(result.message || "Request failed.");
                    }

                    // Remove the row from the table
                    button.closest("tr").remove();

                    showMessage(result.message, "success");

                } catch (error) {

                    showMessage(error.message, "danger");

                    button.disabled = false;
                    button.textContent = "Remove";
                }
            });
        });
    </script>


    <script src="../assets/js/script.js"></script>

</body>
</html>
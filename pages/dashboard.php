
<?php

session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

if ($_SESSION["user_role"] !== "donor") {
    header("Location: ../index.php");
    exit;
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../classes/Donation.php';
require_once __DIR__ . '/../classes/Notification.php';

$database = new Database();
$db = $database->connect();

$donation = new Donation($db);

$userId = $_SESSION["user_id"];

$totalDonations = $donation->countDonations($userId);
$availableFood = $donation->countAvailable($userId);
$unreadCount = (new Notification($db))->countUnread($userId);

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

</head>

<body class="bg-light">

    <nav class="navbar navbar-expand-lg navbar-dark"
         style="background:#167d55;">

        <div class="container">

            <a class="navbar-brand fw-bold"
               href="../index.php">
                Second Serve
            </a>

            <div class="ms-auto">

                <span class="text-white me-3">
                    Hello, <?= htmlspecialchars($_SESSION["user_name"]) ?>
                </span>

              <a href="notifications.php"
                   class="btn btn-outline-light btn-sm me-2">
                    Notifications
                    <?php if ($unreadCount > 0): ?>
                        <span class="badge bg-danger"><?= (int) $unreadCount ?></span>
                    <?php endif; ?>
                </a>
                
                <a href="profile.php"
                    class="btn btn-outline-light btn-sm me-2">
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

        <h2 class="mb-2">Donor Dashboard</h2>

        <p class="text-secondary">
            Manage your food donations and requests.
        </p>


        <div class="row g-4 mt-3">

            <div class="col-md-6">

                <div class="card shadow-sm border-0 p-4">

                    <h6>Total Donations</h6>

                    <h2 class="text-success">
                        <?= $totalDonations ?>
                    </h2>

                </div>

            </div>


            <div class="col-md-6">

                <div class="card shadow-sm border-0 p-4">

                    <h6>Available Food</h6>

                    <h2 class="text-success">
                        <?= $availableFood ?>
                    </h2>

                </div>

            </div>

        </div>


        <div class="card shadow-sm border-0 p-4 mt-4">

            <h4>Quick Actions</h4>

            <div class="d-flex flex-wrap gap-3 mt-3">

                <a href="add-donation.php"
                   class="btn btn-success">
                    + Add New Donation
                </a>

                <a href="my-donations.php"
                   class="btn btn-outline-success">
                    My Donations
                </a>

                <a href="manage-requests.php"
                   class="btn btn-outline-success">
                    Manage Requests
                </a>

            </div>

        </div>

    </div>

</body>
</html>

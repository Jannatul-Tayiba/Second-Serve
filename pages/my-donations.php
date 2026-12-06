<?php
session_start();

require_once "../config/database.php";
require_once __DIR__ . '/../includes/helpers.php';
require_once "../classes/Donation.php";
require_once "../classes/Csrf.php";

// Only donors can access this page
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'donor') {
    header("Location: login.php");
    exit;
}

$database = new Database();
$conn = $database->connect();

$donation = new Donation($conn);

$success = "";
$error = "";

// Handle donation deletion
if ($_SERVER["REQUEST_METHOD"] === "POST" &&
    isset($_POST['delete_id'])) {
        
    // Block fake requests from other websites
    Csrf::requireValid();

    $deleteId = filter_var(
        $_POST['delete_id'],
        FILTER_VALIDATE_INT
    );

    if ($deleteId && $deleteId > 0) {
        if ($donation->deleteDonation($deleteId, $_SESSION['user_id'])) {
            $success = "Donation deleted successfully!";
        } else {
            $error = "Unable to delete this donation. It may have existing requests.";
        }
    } else {
        $error = "Invalid donation selected.";
    }
}

// Get donor's donations
$donations = $donation->getDonationsByUser($_SESSION['user_id']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Donations | Second Serve</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <style>
        body {
            background: #f4f7fb;
        }

        .page-container {
            max-width: 1100px;
            margin: 40px auto;
        }

        .page-title {
            color: #173b57;
            font-weight: 700;
        }

        .donation-card {
            border: none;
            border-radius: 12px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.06);
        }

        .status {
            background: #e2f5e9;
            color: #187343;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 13px;
        }
    </style>

    <!-- Second Serve design system -->
    <meta name="theme-color" content="#0f7a52">
    <link rel="icon" href="../assets/images/logo.svg" type="image/svg+xml">
    <link rel="stylesheet" href="../assets/css/style.css">

</head>

<body>

<div class="container page-container">

    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">

        <div>
            <h2 class="page-title">My Donations</h2>
            <p class="text-muted mb-0">
                Manage the food donations you have shared.
            </p>
        </div>

        <a href="add-donation.php" class="btn btn-success">
            + Add New Donation
        </a>

    </div>

    <?php if ($success): ?>
        <div class="alert alert-success">
            <?php echo htmlspecialchars($success); ?>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert alert-danger">
            <?php echo htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>

    <?php if (count($donations) > 0): ?>

        <div class="row g-4">

            <?php foreach ($donations as $item): ?>

                <div class="col-md-6 col-lg-4">

                    <div class="card donation-card h-100">
                        <?= foodVisual($item['image'] ?? '', $item['food_name'], $item['category_name']) ?>

                        <div class="card-body">

                            <h5 class="card-title fw-bold">
                                <?php echo htmlspecialchars($item['food_name']); ?>
                            </h5>

                            <span class="status">
                                <?php echo htmlspecialchars($item['status']); ?>
                            </span>

                            <hr>

                            <p>
                                <strong>Category:</strong>
                                <?php echo htmlspecialchars($item['category_name']); ?>
                            </p>

                            <p>
                                <strong>Quantity:</strong>
                                <?php echo htmlspecialchars($item['quantity']); ?>
                            </p>

                            <p>
                                <strong>Location:</strong>
                                <?php echo htmlspecialchars($item['location']); ?>
                            </p>

                            <p>
                                <strong>Pickup:</strong>
                                <?php echo htmlspecialchars($item['pickup_time']); ?>
                            </p>

                            <p>
                                <strong>Expiry:</strong>
                                <?php echo htmlspecialchars($item['expiry_time']); ?>
                            </p>

                            <p>
                                <?php echo htmlspecialchars($item['description'] ?? 'No description'); ?>
                            </p>


                            <a href="edit-donation.php?id=<?php echo $item['id']; ?>"
                                class="btn btn-outline-primary btn-sm w-100 mb-2">
                                  Edit Donation
                                </a>

                            <form method="POST"
                                  onsubmit="return confirm('Are you sure you want to delete this donation?');">
                                                                  <?= Csrf::field() ?>

                                <input type="hidden"
                                       name="delete_id"
                                       value="<?php echo $item['id']; ?>">

                                <button type="submit"
                                        class="btn btn-outline-danger btn-sm w-100">
                                    Delete Donation
                                </button>

                            </form>

                        </div>

                    </div>

                </div>

            <?php endforeach; ?>

        </div>

    <?php else: ?>

        <div class="empty-state">
            <img src="../assets/images/empty.svg" alt="">
            <h5>No donations yet</h5>
            <p class="text-muted mb-3">You have not shared any food. Your first donation takes a minute.</p>

            <a href="add-donation.php" class="btn btn-success">
                Add Your First Donation
            </a>
        </div>

    <?php endif; ?>

    <a href="dashboard.php" class="btn btn-secondary mt-4">
        Back to Dashboard
    </a>

</div>


    <script src="../assets/js/script.js"></script>

</body>
</html>


<?php
session_start();

require_once "../config/database.php";
require_once "../classes/Donation.php";

// Only logged-in donors can add donations
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'donor') {
    header("Location: login.php");
    exit;
}

// Database connection
$database = new Database();
$conn = $database->connect();

$donation = new Donation($conn);

// Get food categories
$categoryQuery = "SELECT * FROM categories ORDER BY category_name";
$categoryStmt = $conn->prepare($categoryQuery);
$categoryStmt->execute();
$categories = $categoryStmt->fetchAll(PDO::FETCH_ASSOC);

$success = "";
$error = "";

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $foodName = trim($_POST['food_name'] ?? '');
    $categoryId = $_POST['category_id'] ?? '';
    $quantity = $_POST['quantity'] ?? '';
    $location = trim($_POST['location'] ?? '');
    $pickupTime = $_POST['pickup_time'] ?? '';
    $expiryTime = $_POST['expiry_time'] ?? '';
    $description = trim($_POST['description'] ?? '');

    // Validate required fields
    if (
        $foodName === "" ||
        $categoryId === "" ||
        $quantity === "" ||
        $location === "" ||
        $pickupTime === "" ||
        $expiryTime === ""
    ) {
        $error = "Please fill in all required fields.";
    } elseif (!filter_var($categoryId, FILTER_VALIDATE_INT)) {
        $error = "Please select a valid category.";
    } elseif (!filter_var($quantity, FILTER_VALIDATE_INT) || $quantity <= 0) {
        $error = "Quantity must be a positive whole number.";
    } elseif (strtotime($pickupTime) === false ||
              strtotime($expiryTime) === false) {
        $error = "Please enter valid dates and times.";
    } elseif (strtotime($expiryTime) <= time()) {
        $error = "Food expiry time must be in the future.";
    } elseif (strtotime($pickupTime) < time()) {
        $error = "Pickup time cannot be in the past.";
    } elseif (strtotime($pickupTime) >= strtotime($expiryTime)) {
        $error = "Pickup time must be before expiry time.";
    } else {

        // Confirm that the selected category exists
        $checkCategory = $conn->prepare(
            "SELECT id FROM categories WHERE id = :id"
        );
        $checkCategory->execute([':id' => $categoryId]);

        if (!$checkCategory->fetch()) {
            $error = "Invalid food category.";
        } else {

            // Freshness Guard: the expiry must be within the safe time of this category
            $freshnessError = $donation->checkFreshness(
                $categoryId,
                $expiryTime,
                time()
            );

            if ($freshnessError !== "") {

                $error = $freshnessError;

            } else {

                $result = $donation->createDonation(
                    $_SESSION['user_id'],
                    $categoryId,
                    $foodName,
                    $quantity,
                    $location,
                    $pickupTime,
                    $expiryTime,
                    $description
                );

                if ($result) {
                    $success = "Food donation added successfully!";
                } else {
                    $error = "Something went wrong. Please try again.";
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Add Donation | Second Serve</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <style>
        body {
            background: #f4f7fb;
        }

        .donation-container {
            max-width: 750px;
            margin: 40px auto;
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.07);
        }

        .page-title {
            color: #173b57;
            font-weight: 700;
        }

        .btn-share {
            background: #176b55;
            color: white;
        }

        .btn-share:hover {
            background: #10513f;
            color: white;
        }
    </style>
</head>

<body>

<div class="container">

    <div class="donation-container">

        <h2 class="page-title mb-2">Add Food Donation</h2>

        <p class="text-muted mb-4">
            Share your surplus food and help someone in your community.
        </p>

        <?php if ($success): ?>
            <div class="alert alert-success">
                <?php echo htmlspecialchars($success); ?>
                <a href="my-donations.php">View My Donations</a>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-danger">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <form method="POST">

            <div class="mb-3">
                <label class="form-label">Food Name *</label>
                <input type="text"
                       name="food_name"
                       class="form-control"
                       maxlength="150"
                       value="<?php echo htmlspecialchars($_POST['food_name'] ?? ''); ?>"
                       placeholder="Example: Vegetable Rice"
                       required>
            </div>

            <div class="mb-3">
                <label class="form-label">Food Category *</label>

                <select name="category_id" class="form-select" required>
                    <option value="">Select a category</option>

                    <?php foreach ($categories as $category): ?>
                        <option value="<?php echo $category['id']; ?>"
                            <?php echo (($_POST['category_id'] ?? '') == $category['id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($category['category_name']); ?>
                            (max <?php echo (int) $category['max_safe_hours']; ?> hours)
                        </option>
                    <?php endforeach; ?>

                </select>
            </div>

            <div class="mb-3">
                <label class="form-label">Quantity (boxes/packets/items) *</label>

                <input type="number"
                       name="quantity"
                       class="form-control"
                       min="1"
                       value="<?php echo htmlspecialchars($_POST['quantity'] ?? ''); ?>"
                       placeholder="Example: 10"
                       required>
            </div>

            <div class="mb-3">
                <label class="form-label">Pickup Location *</label>

                <input type="text"
                       name="location"
                       class="form-control"
                       maxlength="255"
                       value="<?php echo htmlspecialchars($_POST['location'] ?? ''); ?>"
                       placeholder="Enter the food collection address"
                       required>
            </div>

            <div class="mb-3">
                <label class="form-label">Available Pickup Time *</label>

                <input type="datetime-local"
                       name="pickup_time"
                       class="form-control"
                       value="<?php echo htmlspecialchars($_POST['pickup_time'] ?? ''); ?>"
                       required>
            </div>

            <div class="mb-3">
                <label class="form-label">Food Expiry Time *</label>

                <input type="datetime-local"
                       name="expiry_time"
                       class="form-control"
                       value="<?php echo htmlspecialchars($_POST['expiry_time'] ?? ''); ?>"
                       required>
            </div>

            <div class="mb-4">
                <label class="form-label">Food Description</label>

                <textarea name="description"
                          class="form-control"
                          rows="4"
                          placeholder="Describe the food, condition, ingredients, etc."><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
            </div>

            <button type="submit" class="btn btn-share w-100 py-2">
                Submit Food Donation
            </button>

            <a href="dashboard.php"
               class="btn btn-outline-secondary w-100 mt-2">
                Back to Dashboard
            </a>

        </form>

    </div>

</div>

</body>
</html>

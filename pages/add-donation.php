<?php
session_start();

require_once "../config/database.php";
require_once __DIR__ . '/../includes/helpers.php';
require_once "../classes/Donation.php";
require_once "../classes/ImageUpload.php";
require_once "../classes/Csrf.php";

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
    
    // Block fake requests from other websites
    Csrf::requireValid();

    $foodName = trim($_POST['food_name'] ?? '');
    $categoryId = $_POST['category_id'] ?? '';
    $quantity = $_POST['quantity'] ?? '';
    $location = trim($_POST['location'] ?? '');
    $pickupTime = $_POST['pickup_time'] ?? '';
    $expiryTime = $_POST['expiry_time'] ?? '';
    $description = trim($_POST['description'] ?? '');
    // Check the photo first ("" means the photo is fine or not chosen)
    $imageError = ImageUpload::validate($_FILES['image'] ?? null);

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
    } elseif ($imageError !== "") {
        $error = $imageError;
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
                    $newDonationId = (int) $conn->lastInsertId();

                    $success = "Food donation added successfully!";

                    // Save the photo (if the donor chose one)
                    if (ImageUpload::hasFile($_FILES['image'] ?? null)) {

                        $fileName = ImageUpload::save($_FILES['image']);

                        if ($fileName === false ||
                            !$donation->setImage($newDonationId, $_SESSION['user_id'], $fileName)) {

                            $success .= " But the photo could not be saved.";
                        }
                    }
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

    <!-- Second Serve design system -->
    <meta name="theme-color" content="#0f7a52">
    <link rel="icon" href="../assets/images/logo.svg" type="image/svg+xml">
    <link rel="stylesheet" href="../assets/css/style.css">

</head>

<body>

<?= appNav('donations') ?>

<?= photoBand('Add Food Donation', 'Share your surplus food and help someone in your community.', 'kitchen') ?>

<div class="container">

    <div class="donation-container">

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

         <form method="POST" enctype="multipart/form-data">
                        <?= Csrf::field() ?>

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
            <div class="mb-3">
                <label class="form-label">Food Photo (optional)</label>

                <input type="file"
                       name="image"
                       class="form-control"
                       accept="image/jpeg,image/png,image/webp">

                <div class="form-text">JPG, PNG or WebP, up to 2 MB.</div>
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
<script>
// Check the photo in the browser before the form is sent
const photoInput = document.querySelector("input[name='image']");

photoInput.addEventListener("change", function () {

    const file = photoInput.files[0];

    if (!file) {
        return;
    }

    const allowed = ["image/jpeg", "image/png", "image/webp"];

    if (!allowed.includes(file.type)) {
        alert("Only JPG, PNG or WebP photos are allowed.");
        photoInput.value = "";
        return;
    }

    if (file.size > 2 * 1024 * 1024) {
        alert("The photo is too big. Please choose a photo up to 2 MB.");
        photoInput.value = "";
    }
});
</script>


    <script src="../assets/js/script.js"></script>

</body>
</html>

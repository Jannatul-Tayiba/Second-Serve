<?php
session_start();

require_once "../config/database.php";
require_once __DIR__ . '/../includes/helpers.php';
require_once "../classes/Donation.php";
require_once "../classes/ImageUpload.php";
require_once "../classes/Csrf.php";

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'donor') {
    header("Location: login.php");
    exit;
}

$database = new Database();
$conn = $database->connect();

$donation = new Donation($conn);

$userId = $_SESSION['user_id'];
$donationId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$donationId || $donationId <= 0) {
   showFriendlyError("This donation link is not valid.", 400);
}

// Get the selected donation
$query = "SELECT * FROM donations
          WHERE id = :id AND user_id = :user_id
          AND status = 'available'
          AND NOT EXISTS (
              SELECT 1 FROM donation_requests
              WHERE donation_id = donations.id
              AND status IN ('approved', 'completed')
          )";

$stmt = $conn->prepare($query);
$stmt->execute([
    ':id' => $donationId,
    ':user_id' => $userId
]);

$item = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$item) {
    showFriendlyError("This donation was not found or can no longer be edited.", 404);
}

// Get categories
$categoryStmt = $conn->query(
    "SELECT * FROM categories ORDER BY category_name"
);
$categories = $categoryStmt->fetchAll(PDO::FETCH_ASSOC);

$success = "";
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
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

    if (
        $foodName === "" || $categoryId === "" ||
        $quantity === "" || $location === "" ||
        $pickupTime === "" || $expiryTime === ""
    ) {
        $error = "Please fill in all required fields.";

    } elseif ($imageError !== "") {
        $error = $imageError;

    } elseif (!filter_var($categoryId, FILTER_VALIDATE_INT)) {
        $error = "Invalid category.";

    } elseif (!filter_var($quantity, FILTER_VALIDATE_INT) || $quantity <= 0) {
        $error = "Quantity must be a positive whole number.";

    } elseif (strtotime($pickupTime) === false ||
              strtotime($expiryTime) === false) {
        $error = "Invalid date or time.";

    } elseif (strtotime($expiryTime) <= time() ||
              strtotime($pickupTime) < time() ||
              strtotime($pickupTime) >= strtotime($expiryTime)) {
        $error = "Please enter valid future pickup and expiry times.";

    } else {

        $checkCategory = $conn->prepare(
            "SELECT id FROM categories WHERE id = :id"
        );
        $checkCategory->execute([':id' => $categoryId]);

        if (!$checkCategory->fetch()) {
            $error = "Invalid category.";

        } else {

            // Freshness Guard: counted from the time the food was first posted,
            // so editing cannot be used to make the food last longer
            $freshnessError = $donation->checkFreshness(
                $categoryId,
                $expiryTime,
                strtotime($item['created_at'])
            );

            if ($freshnessError !== "") {

                $error = $freshnessError;

            } else {

                $result = $donation->updateDonation(
                    $donationId,
                    $userId,
                    $categoryId,
                    $foodName,
                    $quantity,
                    $location,
                    $pickupTime,
                    $expiryTime,
                    $description
                );

                // Save a new photo (if chosen) and remove the old one
                $photoChanged = false;

                if (ImageUpload::hasFile($_FILES['image'] ?? null)) {

                    $fileName = ImageUpload::save($_FILES['image']);

                    if ($fileName !== false &&
                        $donation->setImage($donationId, $userId, $fileName)) {

                        ImageUpload::delete($item['image'] ?? '');
                        $photoChanged = true;
                    }
                }

                // Changing only the photo also counts as a saved change
                if ($result || $photoChanged) {
                    header("Location: my-donations.php");
                    exit;
                } else {
                    $error = "No changes were saved, or this donation can no longer be edited.";
                }
            }
        }
    }
}

// Show the existing data in the form
function formValue($field, $item) {
    return htmlspecialchars(
        $_POST[$field] ?? $item[$field] ?? '',
        ENT_QUOTES,
        'UTF-8'
    );
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edit Donation | Second Serve</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <style>
        body {
            background: #f4f7fb;
        }

        .edit-container {
            max-width: 750px;
            margin: 40px auto;
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.07);
        }

        h2 {
            color: #173b57;
            font-weight: 700;
        }
    </style>

    <!-- Second Serve design system -->
    <meta name="theme-color" content="#0f7a52">
    <link rel="icon" href="../assets/images/logo.svg" type="image/svg+xml">
    <link rel="stylesheet" href="../assets/css/style.css">

</head>

<body>

<?= appNav('donations') ?>

<?= photoBand('Edit Food Donation', 'Update the information of your donation.', 'kitchen') ?>

<div class="container">

    <div class="edit-container">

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
                       value="<?php echo formValue('food_name', $item); ?>"
                       required>
            </div>

            <div class="mb-3">
                <label class="form-label">Food Category *</label>

                <select name="category_id" class="form-select" required>

                    <?php foreach ($categories as $category): ?>
                        <option value="<?php echo $category['id']; ?>"
                            <?php echo (($_POST['category_id'] ?? $item['category_id']) == $category['id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($category['category_name']); ?>
                            (max <?php echo (int) $category['max_safe_hours']; ?> hours)
                        </option>
                    <?php endforeach; ?>

                </select>
            </div>

            <div class="mb-3">
                <label class="form-label">Quantity *</label>
                <input type="number"
                       name="quantity"
                       min="1"
                       class="form-control"
                       value="<?php echo formValue('quantity', $item); ?>"
                       required>
            </div>

            <div class="mb-3">
                <label class="form-label">Pickup Location *</label>
                <input type="text"
                       name="location"
                       maxlength="255"
                       class="form-control"
                       value="<?php echo formValue('location', $item); ?>"
                       required>
            </div>

            <div class="mb-3">
                <label class="form-label">Pickup Time *</label>
                <input type="datetime-local"
                       name="pickup_time"
                       class="form-control"
                       value="<?php echo date('Y-m-d\TH:i', strtotime($item['pickup_time'])); ?>"
                       required>
            </div>

            <div class="mb-3">
                <label class="form-label">Expiry Time *</label>
                <input type="datetime-local"
                       name="expiry_time"
                       class="form-control"
                       value="<?php echo date('Y-m-d\TH:i', strtotime($item['expiry_time'])); ?>"
                       required>
            </div>
            <div class="mb-3">
                <label class="form-label">Food Photo (optional)</label>

                <?php if (!empty($item['image'])): ?>
                    <div class="mb-2">
                        <img src="../uploads/donations/<?php echo htmlspecialchars($item['image']); ?>"
                             alt="Current photo"
                             class="rounded"
                             style="max-height: 150px;">
                    </div>
                <?php endif; ?>

                <input type="file"
                       name="image"
                       class="form-control"
                       accept="image/jpeg,image/png,image/webp">

                <div class="form-text">
                    JPG, PNG or WebP, up to 2 MB. Choose a new photo only to replace the current one.
                </div>
            </div>
            <div class="mb-4">
                <label class="form-label">Description</label>
                <textarea name="description"
                          class="form-control"
                          rows="4"><?php echo formValue('description', $item); ?></textarea>
            </div>

            <button type="submit" class="btn btn-primary w-100">
                Save Changes
            </button>

            <a href="my-donations.php"
               class="btn btn-outline-secondary w-100 mt-2">
                Cancel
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


<?php
session_start();

require_once "../config/database.php";
require_once "../classes/Donation.php";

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
    die("Invalid donation ID.");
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
    die("Donation not found or cannot be edited.");
}

// Get categories
$categoryStmt = $conn->query(
    "SELECT * FROM categories ORDER BY category_name"
);
$categories = $categoryStmt->fetchAll(PDO::FETCH_ASSOC);

$success = "";
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $foodName = trim($_POST['food_name'] ?? '');
    $categoryId = $_POST['category_id'] ?? '';
    $quantity = $_POST['quantity'] ?? '';
    $location = trim($_POST['location'] ?? '');
    $pickupTime = $_POST['pickup_time'] ?? '';
    $expiryTime = $_POST['expiry_time'] ?? '';
    $description = trim($_POST['description'] ?? '');

    if (
        $foodName === "" || $categoryId === "" ||
        $quantity === "" || $location === "" ||
        $pickupTime === "" || $expiryTime === ""
    ) {
        $error = "Please fill in all required fields.";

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

                if ($result) {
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
</head>

<body>

<div class="container">

    <div class="edit-container">

        <h2 class="mb-2">Edit Food Donation</h2>

        <p class="text-muted mb-4">
            Update your food donation information.
        </p>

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

</body>
</html>

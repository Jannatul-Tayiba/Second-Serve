<?php

session_start();

require_once "../config/database.php";
require_once __DIR__ . '/../includes/helpers.php';
require_once "../classes/Donation.php";
require_once "../classes/Csrf.php";
require_once "../classes/Notification.php";

// Only recipients can access this page
if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['user_role']) ||
    $_SESSION['user_role'] !== 'recipient'
) {
    header("Location: login.php");
    exit;
}

$database = new Database();
$conn = $database->connect();

$donation = new Donation($conn);
$notificationObj = new Notification($conn);
$notificationObj->createPickupReminders($_SESSION['user_id']);
$unreadCount = $notificationObj->countUnread($_SESSION['user_id']);

// Values from the search form (they travel in the address bar)
$search = mb_substr(trim($_GET['search'] ?? ''), 0, 100);
$categoryId = (int) ($_GET['category'] ?? 0);
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 10;

$donations = [];
$categories = [];
$totalItems = 0;
$totalPages = 1;
$error = "";

try {

    $categories = $donation->getCategories();

    $totalItems = $donation->countAvailableDonations($search, $categoryId);

    $totalPages = max(1, (int) ceil($totalItems / $perPage));

    // If someone types a page number that is too big, show the last page
    if ($page > $totalPages) {
        $page = $totalPages;
    }

    $offset = ($page - 1) * $perPage;

    $donations = $donation->searchAvailableDonations(
        $search,
        $categoryId,
        $perPage,
        $offset
    );

} catch (PDOException $e) {

    error_log("Find food error: " . $e->getMessage());
    $error = "Something went wrong. Please try again.";
}

// Make a page link that keeps the search words and the category
function pageUrl($page, $search, $categoryId) {

    $params = [];

    if ($search !== '') {
        $params['search'] = $search;
    }

    if ($categoryId > 0) {
        $params['category'] = $categoryId;
    }

    $params['page'] = $page;

    return "find-food.php?" . http_build_query($params);
}

// Numbers for the "Showing 1-10 of 23" text
$startItem = $totalItems > 0 ? (($page - 1) * $perPage) + 1 : 0;
$endItem = min($page * $perPage, $totalItems);

$hasFilter = ($search !== '' || $categoryId > 0);

?>

<!DOCTYPE html>
<html lang="en">
<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Find Food | Second Serve</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <style>
        body {
            background: #f4f7fb;
        }

        .page-container {
            max-width: 1150px;
            margin: 40px auto;
        }

        .page-title {
            color: #173b57;
            font-weight: 700;
        }

        .food-card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.06);
            transition: 0.3s;
        }

        .food-card:hover {
            transform: translateY(-5px);
        }

        .food-category {
            background: #e2f5e9;
            color: #187343;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 13px;
        }

        .request-form {
            border-top: 1px solid #eee;
            padding-top: 15px;
        }
    </style>


    <!-- Second Serve design system -->
    <meta name="theme-color" content="#0f7a52">
    <link rel="icon" href="../assets/images/logo.svg" type="image/svg+xml">
    <link rel="stylesheet" href="../assets/css/style.css">

</head>

<body>

<div class="container page-container">

    <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-4">

        <div>
            <h2 class="page-title">Find Available Food</h2>

            <p class="text-muted mb-0">
                Discover food shared by generous people in your community.
            </p>
        </div>

        <div class="d-flex gap-2">
            <a href="notifications.php" class="btn btn-outline-success btn-sm">
                Notifications
                <?php if ($unreadCount > 0): ?>
                    <span class="badge bg-danger"><?= (int) $unreadCount ?></span>
                <?php endif; ?>
            </a>
            
            <a href="assistant.php" class="btn btn-outline-success btn-sm">AI Assistant</a>
            <a href="my-requests.php" class="btn btn-outline-success btn-sm">My Requests</a>
            <a href="profile.php" class="btn btn-outline-success btn-sm">My Profile</a>
            <a href="../logout.php" class="btn btn-outline-secondary btn-sm">Logout</a>
        </div>

    </div>

    <!-- Search and category filter -->
    <form method="GET" action="find-food.php" class="row g-2 mb-4">

        <div class="col-12 col-md-5">
            <input type="text"
                   name="search"
                   class="form-control"
                   maxlength="100"
                   placeholder="Search by food name, category or location..."
                   value="<?= htmlspecialchars($search) ?>">
        </div>

        <div class="col-12 col-md-4">
            <select name="category" class="form-select">

                <option value="0">All categories</option>

                <?php foreach ($categories as $cat): ?>
                    <option value="<?= (int) $cat['id'] ?>"
                        <?= $categoryId === (int) $cat['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($cat['category_name']) ?>
                    </option>
                <?php endforeach; ?>

            </select>
        </div>

        <div class="col-12 col-md-3 d-flex gap-2">

            <button type="submit" class="btn btn-success flex-fill">
                Search
            </button>

            <?php if ($hasFilter): ?>
                <a href="find-food.php" class="btn btn-outline-secondary">
                    Clear
                </a>
            <?php endif; ?>

        </div>

    </form>

    <?php if ($error): ?>
        <div class="alert alert-danger">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <?php if (count($donations) > 0): ?>

        <p class="text-muted">
            Showing <?= $startItem ?>-<?= $endItem ?> of <?= $totalItems ?> foods
        </p>

        <!-- Food Cards -->
        <div class="row g-4" id="foodContainer">

            <?php foreach ($donations as $item): ?>

                <div class="col-md-6 col-lg-4 food-item">

                    <div class="card food-card h-100">
                        <?= foodVisual($item['image'] ?? '', $item['food_name'], $item['category_name']) ?>

                        <div class="card-body">

                            <h5 class="fw-bold food-name">
                                <?php echo htmlspecialchars($item['food_name']); ?>
                            </h5>

                            <span class="food-category category-name">
                                <?php echo htmlspecialchars($item['category_name']); ?>
                            </span>
                                 <span class="badge priority-badge d-none ms-2"></span>

                            <hr>

                            <p>
                                <strong>Donor:</strong>
                                <?php echo htmlspecialchars($item['donor_name']); ?>
                            </p>

                            <p>
                                <strong>Available Quantity:</strong>
                                <?php echo htmlspecialchars($item['quantity']); ?>
                            </p>

                            <p class="location-name">
                                <strong>Location:</strong>
                                <?php echo htmlspecialchars($item['location']); ?>
                            </p>

                            <p>
                                <strong>Pickup Time:</strong>
                                <?php echo htmlspecialchars($item['pickup_time']); ?>
                            </p>

                            <p>
                                <strong>Expiry Time:</strong>
                                <?php echo htmlspecialchars($item['expiry_time']); ?>
                            </p>

                            <p>
                                <strong>Time Left:</strong>
                                <span class="countdown fw-semibold"
                                      data-expiry="<?php echo (int) strtotime($item['expiry_time']); ?>">
                                    Calculating...
                                </span>
                            </p>


                            <p>
                                <?php echo htmlspecialchars($item['description'] ?? 'No description'); ?>
                            </p>

                            <!-- Food Request Form -->
                            <form class="request-form">
                                <?= Csrf::field() ?>
                                <input type="hidden"
                                       name="donation_id"
                                       value="<?php echo (int)$item['id']; ?>">

                                <div class="mb-3">

                                    <label class="form-label">
                                        Request Quantity
                                    </label>

                                    <input type="number"
                                           name="quantity"
                                           class="form-control"
                                           min="1"
                                           max="<?php echo (int)$item['quantity']; ?>"
                                           value="1"
                                           required>

                                    <small class="text-muted">
                                        Maximum available:
                                        <?php echo (int)$item['quantity']; ?>
                                    </small>

                                </div>

                                <div class="mb-3">

                                    <label class="form-label">
                                        Message (Optional)
                                    </label>

                                    <textarea name="message"
                                              class="form-control"
                                              rows="2"
                                              placeholder="Write a message to the donor..."></textarea>

                                </div>

                                <button type="submit"
                                        class="btn btn-success w-100">
                                    Request Food
                                </button>

                                <div class="request-message mt-2"
                                     role="status"
                                     aria-live="polite">
                                </div>

                            </form>

                        </div>

                    </div>

                </div>

            <?php endforeach; ?>

        </div>

        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>

            <nav aria-label="Food pages" class="mt-4">

                <ul class="pagination justify-content-center flex-wrap">

                    <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                        <a class="page-link"
                           href="<?= htmlspecialchars(pageUrl(max(1, $page - 1), $search, $categoryId)) ?>">
                            Previous
                        </a>
                    </li>

                    <?php for ($p = max(1, $page - 2); $p <= min($totalPages, $page + 2); $p++): ?>
                        <li class="page-item <?= $p === $page ? 'active' : '' ?>">
                            <a class="page-link"
                               href="<?= htmlspecialchars(pageUrl($p, $search, $categoryId)) ?>">
                                <?= $p ?>
                            </a>
                        </li>
                    <?php endfor; ?>

                    <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                        <a class="page-link"
                           href="<?= htmlspecialchars(pageUrl(min($totalPages, $page + 1), $search, $categoryId)) ?>">
                            Next
                        </a>
                    </li>

                </ul>

            </nav>

        <?php endif; ?>

    <?php elseif ($hasFilter): ?>

        <div class="empty-state">
            <img src="../assets/images/empty.svg" alt="">
            <h5>No matching food found</h5>
            <p class="text-muted mb-3">Try different words or another category.</p>
            <a href="find-food.php" class="btn btn-outline-success btn-sm">
                Clear search
            </a>
        </div>

    <?php elseif (!$error): ?>

        <div class="empty-state">
            <img src="../assets/images/empty.svg" alt="">
            <h5>No available food yet</h5>
            <p class="text-muted mb-3">New donations appear here as soon as someone shares them. Please check again later.</p>
            <a href="assistant.php" class="btn btn-outline-success btn-sm">Ask the assistant</a>
        </div>

    <?php endif; ?>

    <a href="../index.php" class="btn btn-secondary mt-4">
        Back to Home
    </a>

</div>


<!-- JavaScript: Food Request -->

<script>

// Freshness Guard + Smart Rescue Priority:
// live countdown and a priority badge on every food card
function updateCountdowns() {

    const now = Math.floor(Date.now() / 1000);

    document.querySelectorAll(".countdown").forEach(function(element) {

        const secondsLeft = parseInt(element.dataset.expiry, 10) - now;
        const item = element.closest(".food-item");

        // Expired food is hidden automatically
        if (secondsLeft <= 0) {
            item.style.display = "none";
            return;
        }

        const hours = Math.floor(secondsLeft / 3600);
        const minutes = Math.floor((secondsLeft % 3600) / 60);
        const seconds = secondsLeft % 60;

        element.textContent = hours + "h " + minutes + "m " + seconds + "s";

        const badge = item.querySelector(".priority-badge");
        const card = item.querySelector(".food-card");

        if (secondsLeft < 7200) {

            // Less than 2 hours left
            element.className = "countdown fw-semibold text-danger";

            badge.textContent = "Urgent";
            badge.className = "badge priority-badge bg-danger ms-2";

            card.style.boxShadow = "0 0 0 2px #dc3545";

        } else if (secondsLeft < 21600) {

            // Less than 6 hours left
            element.className = "countdown fw-semibold text-warning-emphasis";

            badge.textContent = "Expiring soon";
            badge.className = "badge priority-badge bg-warning text-dark ms-2";

            card.style.boxShadow = "0 0 0 2px #ffc107";

        } else {

            // Plenty of time
            element.className = "countdown fw-semibold text-success";

            badge.className = "badge priority-badge d-none ms-2";

            card.style.boxShadow = "";
        }
    });
}

updateCountdowns();
setInterval(updateCountdowns, 1000);

// Submit food request using Fetch API
const requestForms = document.querySelectorAll(".request-form");

requestForms.forEach(function(form) {

    form.addEventListener("submit", async function(event) {

        event.preventDefault();

        const button = form.querySelector("button[type='submit']");
        const messageBox = form.querySelector(".request-message");

        // Get form data
        const formData = new FormData(form);

        button.disabled = true;
        button.textContent = "Submitting...";

        messageBox.textContent = "";

        try {

            // Send request to PHP API
            const response = await fetch("../api/requests.php", {
                method: "POST",
                body: formData
            });

            const result = await response.json();

            if (!response.ok || !result.success) {
                throw new Error(result.message || "Request failed.");
            }

            messageBox.textContent = result.message;
            messageBox.className = "request-message mt-2 text-success";

            form.reset();

        } catch (error) {

            messageBox.textContent = error.message;
            messageBox.className = "request-message mt-2 text-danger";

        } finally {

            button.disabled = false;
            button.textContent = "Request Food";

        }

    });

});

</script>


    <script src="../assets/js/script.js"></script>

</body>
</html>
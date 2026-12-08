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

// Values from the search and filter forms (they travel in the address bar)
$search = mb_substr(trim($_GET['search'] ?? ''), 0, 100);
$categoryId = (int) ($_GET['category'] ?? 0);
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 10;

// "Expires within": only these choices are allowed
$within = (int) ($_GET['within'] ?? 0);

if (!in_array($within, [0, 2, 6, 24], true)) {
    $within = 0;
}

// Sorting: only these choices are allowed
$sort = $_GET['sort'] ?? 'expiry';

if (!in_array($sort, ['expiry', 'newest', 'portions'], true)) {
    $sort = 'expiry';
}

$donations = [];
$categories = [];
$totalItems = 0;
$totalPages = 1;
$error = "";

try {

    $categories = $donation->getCategories();

    $totalItems = $donation->countAvailableDonations($search, $categoryId, $within);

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
        $offset,
        $within,
        $sort
    );

} catch (PDOException $e) {

    error_log("Find food error: " . $e->getMessage());
    $error = "Something went wrong. Please try again.";
}

// A link that keeps the search words, the category, the time filter and the sorting
function pageUrl($page, $search, $categoryId, $within, $sort) {

    $params = [];

    if ($search !== '') {
        $params['search'] = $search;
    }

    if ($categoryId > 0) {
        $params['category'] = $categoryId;
    }

    if ($within > 0) {
        $params['within'] = $within;
    }

    if ($sort !== 'expiry') {
        $params['sort'] = $sort;
    }

    if ($page > 1) {
        $params['page'] = $page;
    }

    $query = http_build_query($params);

    return "find-food.php" . ($query !== '' ? "?" . $query : "");
}

// Numbers for the "Showing 1-10 of 23" text
$startItem = $totalItems > 0 ? (($page - 1) * $perPage) + 1 : 0;
$endItem = min($page * $perPage, $totalItems);

$hasFilter = ($search !== '' || $categoryId > 0 || $within > 0);

?>
<!DOCTYPE html>
<html lang="en">
<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Find Food | Second Serve</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">


    <!-- Second Serve design system -->
    <meta name="theme-color" content="#0f3d2e">
    <link rel="icon" href="../assets/images/logo.svg" type="image/svg+xml">
    <link rel="stylesheet" href="../assets/css/style.css">

</head>

<body>

    <nav class="navbar navbar-dark">

        <div class="container">

            <a class="navbar-brand" href="../index.php">Second Serve</a>

            <div class="ms-auto d-flex flex-wrap gap-2">

                <a href="notifications.php" class="btn btn-outline-light btn-sm">
                    Notifications
                    <?php if ($unreadCount > 0): ?>
                        <span class="badge bg-danger"><?= (int) $unreadCount ?></span>
                    <?php endif; ?>
                </a>

                <a href="my-requests.php" class="btn btn-outline-light btn-sm">My Requests</a>

                <a href="assistant.php" class="btn btn-outline-light btn-sm">AI Assistant</a>

                <a href="profile.php" class="btn btn-outline-light btn-sm">My Profile</a>

                <a href="../logout.php" class="btn btn-light btn-sm">Logout</a>

            </div>

        </div>

    </nav>


    <!-- Dark band with the search and the category chips -->
    <header class="market-hero">

        <div class="container">

            <span class="kicker-light">Find food</span>

            <h1>Food shared <em>near you</em></h1>

            <p>Fresh donations from your community. The food that expires first is shown first.</p>

            <form method="GET" action="find-food.php" class="hero-search" role="search">

                <?= icon('search', 20) ?>

                <input type="text"
                       name="search"
                       maxlength="100"
                       placeholder="Search food, category or place..."
                       aria-label="Search food"
                       value="<?= htmlspecialchars($search) ?>">

                <?php if ($categoryId > 0): ?>
                    <input type="hidden" name="category" value="<?= (int) $categoryId ?>">
                <?php endif; ?>

                <?php if ($within > 0): ?>
                    <input type="hidden" name="within" value="<?= (int) $within ?>">
                <?php endif; ?>

                <?php if ($sort !== 'expiry'): ?>
                    <input type="hidden" name="sort" value="<?= htmlspecialchars($sort) ?>">
                <?php endif; ?>

                <button type="submit" class="btn btn-lime" data-no-loading>Search</button>

            </form>

            <div class="chip-row">

                <a class="chip <?= $categoryId === 0 ? 'active' : '' ?>"
                   href="<?= htmlspecialchars(pageUrl(1, $search, 0, $within, $sort)) ?>">
                    All food
                </a>

                <?php foreach ($categories as $cat): ?>

                    <a class="chip <?= $categoryId === (int) $cat['id'] ? 'active' : '' ?>"
                       href="<?= htmlspecialchars(pageUrl(1, $search, (int) $cat['id'], $within, $sort)) ?>">
                        <?= htmlspecialchars($cat['category_name']) ?>
                    </a>

                <?php endforeach; ?>

            </div>

        </div>

    </header>


    <div class="container py-4">

        <div class="row g-4">

            <!-- Filters -->
            <aside class="col-lg-3">

                <form method="GET" action="find-food.php" class="filter-card" id="filterForm">

                    <?php if ($search !== ''): ?>
                        <input type="hidden" name="search" value="<?= htmlspecialchars($search) ?>">
                    <?php endif; ?>

                    <?php if ($categoryId > 0): ?>
                        <input type="hidden" name="category" value="<?= (int) $categoryId ?>">
                    <?php endif; ?>

                    <h6>Expires within</h6>

                    <?php
                    $withinChoices = [0 => 'Any time', 2 => '2 hours', 6 => '6 hours', 24 => '24 hours'];
                    foreach ($withinChoices as $value => $label):
                    ?>
                        <label class="filter-option">
                            <input type="radio" name="within" value="<?= $value ?>"
                                   <?= $within === $value ? 'checked' : '' ?>>
                            <?= $label ?>
                        </label>
                    <?php endforeach; ?>

                    <h6>Sort by</h6>

                    <?php
                    $sortChoices = ['expiry' => 'Expires first', 'newest' => 'Newest', 'portions' => 'Most portions'];
                    foreach ($sortChoices as $value => $label):
                    ?>
                        <label class="filter-option">
                            <input type="radio" name="sort" value="<?= $value ?>"
                                   <?= $sort === $value ? 'checked' : '' ?>>
                            <?= $label ?>
                        </label>
                    <?php endforeach; ?>

                    <button type="submit" class="btn btn-success w-100 mt-3" data-no-loading>
                        Apply filters
                    </button>

                    <?php if ($hasFilter || $sort !== 'expiry'): ?>
                        <a href="find-food.php" class="btn btn-outline-secondary w-100 mt-2">Clear all</a>
                    <?php endif; ?>

                </form>

            </aside>


            <!-- Results -->
            <main class="col-lg-9">

                <?php if ($error): ?>
                    <div class="alert alert-danger">
                        <?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>

                <?php if (count($donations) > 0): ?>

                    <p class="text-muted">
                        Showing <?= $startItem ?>-<?= $endItem ?> of <?= $totalItems ?> foods
                    </p>

                    <div class="row g-4" id="foodContainer">

                        <?php foreach ($donations as $item): ?>

                            <div class="col-md-6 col-xl-4 food-item">

                                <article class="food-card mk-card">

                                    <div class="mk-photo">

                                        <?= foodVisual($item['image'] ?? '', $item['food_name'], $item['category_name'], 200) ?>

                                        <span class="mk-pill-left"><?= htmlspecialchars($item['category_name']) ?></span>

                                        <span class="mk-pill-right">
                                            <span class="badge priority-badge d-none"></span>
                                        </span>

                                    </div>

                                    <div class="mk-body">

                                        <h5 class="food-name"><?= htmlspecialchars($item['food_name']) ?></h5>

                                        <div class="mk-sub">
                                            <strong><?= (int) $item['quantity'] ?> portions</strong>
                                            <span class="text-muted">Posted <?= date("j M", strtotime($item['created_at'])) ?></span>
                                        </div>

                                        <ul class="mk-meta">

                                            <li>
                                                <?= icon('pin', 16) ?>
                                                <span class="location-name"><?= htmlspecialchars($item['location']) ?></span>
                                            </li>

                                            <li>
                                                <?= icon('clock', 16) ?>
                                                <span>
                                                    Time left:
                                                    <span class="countdown fw-semibold"
                                                          data-expiry="<?= (int) strtotime($item['expiry_time']) ?>">
                                                        Calculating...
                                                    </span>
                                                </span>
                                            </li>

                                            <li>
                                                <?= icon('package', 16) ?>
                                                <span>Pickup by <?= date("j M, h:i A", strtotime($item['pickup_time'])) ?></span>
                                            </li>

                                            <li>
                                                <?= icon('user', 16) ?>
                                                <span>Shared by <?= htmlspecialchars($item['donor_name']) ?></span>
                                            </li>

                                        </ul>

                                        <?php if (!empty($item['description'])): ?>
                                            <p class="mk-desc"><?= htmlspecialchars($item['description']) ?></p>
                                        <?php endif; ?>

                                        <!-- Food request form (sent with Fetch) -->
                                        <form class="request-form mk-request">

                                            <?= Csrf::field() ?>

                                            <input type="hidden"
                                                   name="donation_id"
                                                   value="<?= (int) $item['id'] ?>">

                                            <div class="req-row">

                                                <input type="number"
                                                       name="quantity"
                                                       class="form-control qty-input"
                                                       min="1"
                                                       max="<?= (int) $item['quantity'] ?>"
                                                       value="1"
                                                       aria-label="Portions you want"
                                                       required>

                                                <button type="submit" class="btn btn-success flex-fill">
                                                    <?= icon('heart', 17) ?> Request food
                                                </button>

                                            </div>

                                            <details class="req-note">
                                                <summary>Add a message for the donor</summary>
                                                <textarea name="message"
                                                          class="form-control"
                                                          rows="2"
                                                          placeholder="Write a short message..."></textarea>
                                            </details>

                                            <div class="request-message small mt-2"
                                                 role="status"
                                                 aria-live="polite">
                                            </div>

                                        </form>

                                    </div>

                                </article>

                            </div>

                        <?php endforeach; ?>

                    </div>

                    <!-- Pagination -->
                    <?php if ($totalPages > 1): ?>

                        <nav aria-label="Food pages" class="mt-4">

                            <ul class="pagination justify-content-center flex-wrap">

                                <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                                    <a class="page-link"
                                       href="<?= htmlspecialchars(pageUrl(max(1, $page - 1), $search, $categoryId, $within, $sort)) ?>">
                                        Previous
                                    </a>
                                </li>

                                <?php for ($p = max(1, $page - 2); $p <= min($totalPages, $page + 2); $p++): ?>
                                    <li class="page-item <?= $p === $page ? 'active' : '' ?>">
                                        <a class="page-link"
                                           href="<?= htmlspecialchars(pageUrl($p, $search, $categoryId, $within, $sort)) ?>">
                                            <?= $p ?>
                                        </a>
                                    </li>
                                <?php endfor; ?>

                                <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                                    <a class="page-link"
                                       href="<?= htmlspecialchars(pageUrl(min($totalPages, $page + 1), $search, $categoryId, $within, $sort)) ?>">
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
                        <p class="text-muted mb-3">Try different words, another category or a longer time.</p>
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

            </main>

        </div>

    </div>


    <script>

        // The filter form is sent when a choice is changed
        document.querySelectorAll("#filterForm input[type='radio']").forEach(function (radio) {
            radio.addEventListener("change", function () {
                document.getElementById("filterForm").submit();
            });
        });

        // Freshness Guard + Smart Rescue Priority:
        // live countdown and a priority badge on every food card
        function updateCountdowns() {

            const now = Math.floor(Date.now() / 1000);

            document.querySelectorAll(".countdown").forEach(function (element) {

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
                    badge.className = "badge priority-badge bg-danger";

                    card.style.boxShadow = "0 0 0 2px #dc3545";

                } else if (secondsLeft < 21600) {

                    // Less than 6 hours left
                    element.className = "countdown fw-semibold text-warning-emphasis";

                    badge.textContent = "Expiring soon";
                    badge.className = "badge priority-badge bg-warning text-dark";

                    card.style.boxShadow = "0 0 0 2px #f0a62c";

                } else {

                    // Plenty of time
                    element.className = "countdown fw-semibold text-success";

                    badge.className = "badge priority-badge d-none";

                    card.style.boxShadow = "";
                }
            });
        }

        updateCountdowns();
        setInterval(updateCountdowns, 1000);


        // Submit food request using Fetch API
        const requestForms = document.querySelectorAll(".request-form");

        requestForms.forEach(function (form) {

            form.addEventListener("submit", async function (event) {

                event.preventDefault();

                const button = form.querySelector("button[type='submit']");
                const messageBox = form.querySelector(".request-message");

                // Get form data (it also holds the CSRF token)
                const formData = new FormData(form);

                const oldHtml = button.innerHTML;

                // Loading indicator
                button.disabled = true;
                button.innerHTML =
                    '<span class="spinner-border spinner-border-sm me-1"></span>Sending...';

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
                    messageBox.className = "request-message small mt-2 text-success";

                    form.querySelector("textarea").value = "";

                } catch (error) {

                    messageBox.textContent = error.message;
                    messageBox.className = "request-message small mt-2 text-danger";

                } finally {

                    button.disabled = false;
                    button.innerHTML = oldHtml;
                }
            });
        });

    </script>

    <script src="../assets/js/script.js"></script>

</body>
</html>

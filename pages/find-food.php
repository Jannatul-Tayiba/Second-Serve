
<?php
session_start();

require_once "../config/database.php";
require_once "../classes/Donation.php";

// Only recipients can access this page
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'recipient') {
    header("Location: login.php");
    exit;
}

$database = new Database();
$conn = $database->connect();

$donation = new Donation($conn);

// Get available donations
$donations = $donation->getAvailableDonations();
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

        .search-box {
            max-width: 450px;
        }

        .request-form {
            border-top: 1px solid #eee;
            padding-top: 15px;
        }
    </style>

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
            <a href="profile.php" class="btn btn-outline-success btn-sm">My Profile</a>
            <a href="../logout.php" class="btn btn-outline-secondary btn-sm">Logout</a>
        </div>

    </div>

    <!-- Search Box -->
    <div class="mb-4 search-box">
        <input type="text"
               id="searchInput"
               class="form-control"
               placeholder="Search food by name, category or location...">
    </div>

    <!-- Food Cards -->
    <?php if (count($donations) > 0): ?>

        <div class="row g-4" id="foodContainer">

            <?php foreach ($donations as $item): ?>

                <div class="col-md-6 col-lg-4 food-item">

                    <div class="card food-card h-100">

                        <div class="card-body">

                            <h5 class="fw-bold food-name">
                                <?php echo htmlspecialchars($item['food_name']); ?>
                            </h5>

                            <span class="food-category category-name">
                                <?php echo htmlspecialchars($item['category_name']); ?>
                            </span>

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
                                <?php echo htmlspecialchars($item['description'] ?? 'No description'); ?>
                            </p>

                            <!-- Food Request Form -->
                            <form class="request-form">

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

        <p id="noResults"
           class="alert alert-warning text-center mt-4"
           style="display:none;">
            No matching food found.
        </p>

    <?php else: ?>

        <div class="alert alert-info text-center p-5">
            <h5>No Available Food Yet!</h5>
            <p>Please check again later.</p>
        </div>

    <?php endif; ?>

    <a href="../index.php" class="btn btn-secondary mt-4">
        Back to Home
    </a>

</div>


<!-- JavaScript: Search and Food Request -->

<script>

// Search food
const searchInput = document.getElementById("searchInput");

if (searchInput) {

    searchInput.addEventListener("input", function() {

        const searchValue = this.value.toLowerCase();
        const foodItems = document.querySelectorAll(".food-item");

        let visibleCount = 0;

        foodItems.forEach(function(item) {

            const foodText = item.textContent.toLowerCase();

            if (foodText.includes(searchValue)) {
                item.style.display = "";
                visibleCount++;
            } else {
                item.style.display = "none";
            }

        });

        const noResults = document.getElementById("noResults");

        if (noResults) {
            noResults.style.display =
                visibleCount === 0 ? "block" : "none";
        }

    });

}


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

</body>
</html>

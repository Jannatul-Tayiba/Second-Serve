<?php

session_start();

require_once "../config/database.php";
require_once __DIR__ . '/../includes/helpers.php';
require_once "../classes/Csrf.php";

// Only donors can access this page
if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['user_role']) ||
    $_SESSION['user_role'] !== 'donor'
) {
    header("Location: login.php");
    exit;
}

// Connect to database
$database = new Database();
$conn = $database->connect();

$donorId = $_SESSION['user_id'];

// Get requests for this donor's food donations
$query = "SELECT
            dr.id AS request_id,
            dr.requested_quantity,
            dr.message,
            dr.status,
            dr.created_at,
            d.id AS donation_id,
            d.food_name,
            d.quantity AS available_quantity,
            (SELECT COUNT(*)
             FROM feedback f
             WHERE f.user_id = :feedback_user
             AND f.donation_id = d.id) AS feedback_given,
            u.name AS recipient_name,
            u.email AS recipient_email
          FROM donation_requests dr
          INNER JOIN donations d
              ON dr.donation_id = d.id
          INNER JOIN users u
              ON dr.recipient_id = u.id
          WHERE d.user_id = :donor_id
          ORDER BY dr.created_at DESC";

$stmt = $conn->prepare($query);

$stmt->execute([
    ':donor_id' => $donorId,
    ':feedback_user' => $donorId
]);

$requests = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Manage Requests | Second Serve</title>
        <?= Csrf::meta() ?>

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

        .request-card {
            border: none;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.06);
        }

    </style>


    <!-- Second Serve design system -->
    <meta name="theme-color" content="#0f7a52">
    <link rel="icon" href="../assets/images/logo.svg" type="image/svg+xml">
    <link rel="stylesheet" href="../assets/css/style.css">

</head>

<body>

<?= appNav('requests') ?>

<?= photoBand('Manage Requests', 'Approve or reject requests for your food and mark the pickups.', 'donor') ?>

<div class="container page-container">

    <?php if (count($requests) > 0): ?>

        <div class="row g-4">

            <?php foreach ($requests as $request): ?>

                <div class="col-md-6">

                    <div class="card request-card h-100 s-<?= htmlspecialchars($request['status'] ?? 'pending') ?>">

                        <div class="card-body">

                            <h5 class="fw-bold">
                                <?php echo htmlspecialchars($request['food_name']); ?>
                            </h5>

                            <p>
                                <strong>Recipient:</strong>
                                <?php echo htmlspecialchars($request['recipient_name']); ?>
                            </p>

                            <p>
                                <strong>Email:</strong>
                                <?php echo htmlspecialchars($request['recipient_email']); ?>
                            </p>

                            <p>
                                <strong>Requested Quantity:</strong>
                                <?php echo (int)$request['requested_quantity']; ?>
                            </p>

                            <p>
                                <strong>Available Quantity:</strong>
                                <?php echo (int)$request['available_quantity']; ?>
                            </p>

                            <p>
                                <strong>Message:</strong>
                                <?php echo htmlspecialchars($request['message'] ?? 'No message'); ?>
                            </p>

                            <p>
                                <strong>Request Date:</strong>
                                <?php echo htmlspecialchars($request['created_at']); ?>
                            </p>


                            <p>
                                <strong>Status:</strong>
                            <?php
                            $status = $request['status'];

                            $badgeClass = 'bg-warning text-dark';

                            if ($status === 'approved') {
                                $badgeClass = 'bg-success';
                            } elseif ($status === 'rejected') {
                                $badgeClass = 'bg-danger';
                            } elseif ($status === 'completed') {
                                $badgeClass = 'bg-primary';
                            }
                            ?>
                                <span class="badge status-badge <?php echo $badgeClass; ?>">
                                <?php echo htmlspecialchars(ucfirst($status)); ?>
                            </span>
                            </p>

                            <?php if ($status === 'pending'): ?>
                            <div class="d-flex gap-2 mt-3">
                                <button
                                    type="button"
                                    class="btn btn-success btn-sm request-action"
                                    data-request-id="<?php echo (int)$request['request_id']; ?>"
                                    data-action="approve">
                                    Approve
                                </button>

                                <button
                                    type="button"
                                    class="btn btn-danger btn-sm request-action"
                                    data-request-id="<?php echo (int)$request['request_id']; ?>"
                                    data-action="reject">
                                    Reject
                                </button>
                            </div>
                            <?php endif; ?>

                            <?php if ($status === 'approved'): ?>
                            <div class="complete-box mt-3">
                                <button
                                    type="button"
                                    class="btn btn-primary btn-sm complete-btn"
                                    data-request-id="<?php echo (int)$request['request_id']; ?>">
                                    Mark as Picked Up
                                </button>
                                <div class="complete-message small mt-2"></div>
                            </div>
                            <?php endif; ?>


                            <?php if ($status === 'completed'): ?>
                                <?php
                                $feedbackDonationId = (int) $request['donation_id'];
                                $feedbackGiven = !empty($request['feedback_given']);
                                include __DIR__ . '/../includes/feedback-box.php';
                                ?>
                            <?php endif; ?>


                        </div>

                    </div>

                </div>

            <?php endforeach; ?>

        </div>

    <?php else: ?>

        <div class="alert alert-info text-center p-4">

            <h5>No Food Requests Yet!</h5>

            <p class="mb-0">
                When someone requests your donated food,
                the request will appear here.
            </p>

        </div>

    <?php endif; ?>

    <a href="dashboard.php" class="btn btn-secondary mt-4">
        Back to Dashboard
    </a>

</div>



<script>
document.querySelectorAll('.request-action').forEach(button => {

    button.addEventListener('click', async function () {

        const requestId = this.dataset.requestId;
        const action = this.dataset.action;

        const actionName = action === 'approve' ? 'approve' : 'reject';

        if (!confirm(`Are you sure you want to ${actionName} this request?`)) {
            return;
        }

        const formData = new FormData();
        formData.append('request_id', requestId);
        formData.append('csrf_token', document.querySelector('meta[name="csrf-token"]').content);
        formData.append('action', action);

        try {
            const response = await fetch('../api/request-action.php', {
                method: 'POST',
                body: formData
            });

            const result = await response.json();

            if (result.success) {
                alert(result.message);
                window.location.reload();
            } else {
                alert(result.message || 'Something went wrong.');
            }

        } catch (error) {
            alert('Unable to process the request. Please try again.');
            console.error(error);
        }

    });

});
</script>
<script>
// Mark an approved request as picked up (Fetch with a loading indicator)
document.querySelectorAll('.complete-btn').forEach(function (button) {

    button.addEventListener('click', async function () {

        if (!confirm('Did the recipient pick up this food?')) {
            return;
        }

        const box = button.closest('.complete-box');
        const messageBox = box.querySelector('.complete-message');
        const badge = box.parentElement.querySelector('.status-badge');

        const formData = new FormData();
        formData.append('request_id', button.dataset.requestId);
        formData.append('csrf_token', document.querySelector('meta[name="csrf-token"]').content);
        // Loading indicator
        button.disabled = true;
        button.innerHTML =
            '<span class="spinner-border spinner-border-sm me-1"></span>Saving...';

        messageBox.textContent = '';

        try {

            const response = await fetch('../api/complete-request.php', {
                method: 'POST',
                body: formData
            });

            const result = await response.json();

            if (!response.ok || !result.success) {
                throw new Error(result.message || 'Request failed.');
            }

            // Update the card on the page
            badge.textContent = 'Completed';
            badge.className = 'badge status-badge bg-primary';

            messageBox.textContent = result.message;
            messageBox.className = 'complete-message small mt-2 text-success';

            button.remove();

        } catch (error) {

            messageBox.textContent = error.message;
            messageBox.className = 'complete-message small mt-2 text-danger';

            button.disabled = false;
            button.textContent = 'Mark as Picked Up';
        }
    });
});
</script>

<script src="../assets/js/feedback.js"></script>

    <script src="../assets/js/script.js"></script>

</body>
</html>


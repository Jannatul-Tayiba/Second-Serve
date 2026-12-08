<?php

session_start();

// Only logged-in users can see this page
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../classes/User.php';
require_once __DIR__ . '/../classes/Csrf.php';

$database = new Database();
$db = $database->connect();

$user = new User($db);

$userId = $_SESSION["user_id"];
$role = $_SESSION["user_role"];

// Where the "Back" button goes depends on the user's role
if ($role === "donor") {
    $homeLink = "dashboard.php";
    $homeText = "Dashboard";
} elseif ($role === "recipient") {
    $homeLink = "find-food.php";
    $homeText = "Find Food";
} else {
    $homeLink = "admin-dashboard.php";
    $homeText = "Dashboard";
}

// Messages shown on the page
$profileErrors = [];
$profileSuccess = "";
$passwordErrors = [];
$passwordSuccess = "";
$generalError = "";

// Default values (used if the database fails)
$currentUser = [
    "email" => $_SESSION["user_email"] ?? "",
    "role" => $role,
    "password" => ""
];
$formName = $_SESSION["user_name"] ?? "";
$formPhone = "";
$formAddress = "";

try {

    // Load the logged-in user's data
    $found = $user->findById($userId);

    // If the account no longer exists, log out
    if (!$found) {
        header("Location: ../logout.php");
        exit;
    }

    $currentUser = $found;
    $formName = $currentUser["name"];
    $formPhone = $currentUser["phone"] ?? "";
    $formAddress = $currentUser["address"] ?? "";

    if ($_SERVER["REQUEST_METHOD"] === "POST") {
        
        // Block fake requests from other websites
        Csrf::requireValid();

        $action = $_POST["action"] ?? "";

        // ---------- Update name, phone, address ----------
        if ($action === "update_profile") {

            $formName = trim($_POST["name"] ?? "");
            $formPhone = trim($_POST["phone"] ?? "");
            $formAddress = trim($_POST["address"] ?? "");

            if ($formName === "") {
                $profileErrors[] = "Name cannot be empty.";
            } elseif (mb_strlen($formName) > 100) {
                $profileErrors[] = "Name must be 100 characters or less.";
            }

            if ($formPhone !== "" && !preg_match('/^[0-9+\-\s]{6,20}$/', $formPhone)) {
                $profileErrors[] = "Phone number can only have digits, +, - and spaces (6 to 20 characters).";
            }

            if (mb_strlen($formAddress) > 255) {
                $profileErrors[] = "Address must be 255 characters or less.";
            }

            if (empty($profileErrors)) {

                if ($user->updateProfile($userId, $formName, $formPhone, $formAddress)) {

                    // Keep the greeting in the navbar up to date
                    $_SESSION["user_name"] = $formName;
                    $profileSuccess = "Your profile was updated.";

                } else {
                    $profileErrors[] = "Could not update your profile. Please try again.";
                }
            }
        }

        // ---------- Change password ----------
        if ($action === "change_password") {

            $currentPassword = $_POST["current_password"] ?? "";
            $newPassword = $_POST["new_password"] ?? "";
            $confirmPassword = $_POST["confirm_password"] ?? "";

            if ($currentPassword === "") {
                $passwordErrors[] = "Please enter your current password.";
            } elseif (!password_verify($currentPassword, $currentUser["password"])) {
                $passwordErrors[] = "Your current password is not correct.";
            }

            if (strlen($newPassword) < 8) {
                $passwordErrors[] = "New password must be at least 8 characters.";
            }

            if ($newPassword !== $confirmPassword) {
                $passwordErrors[] = "New passwords do not match.";
            }

            if ($newPassword !== "" && $newPassword === $currentPassword) {
                $passwordErrors[] = "New password must be different from the current one.";
            }

            if (empty($passwordErrors)) {

                if ($user->updatePassword($userId, $newPassword)) {

                    // New session id after a security change
                    session_regenerate_id(true);
                    $passwordSuccess = "Your password was changed.";

                } else {
                    $passwordErrors[] = "Could not change your password. Please try again.";
                }
            }
        }
    }

} catch (PDOException $e) {

    // The real error goes to the server log, the user sees a friendly message
    error_log("Profile page error: " . $e->getMessage());
    $generalError = "Something went wrong. Please try again.";
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>My Profile | Second Serve</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">


    <!-- Second Serve design system -->
    <meta name="theme-color" content="#0f7a52">
    <link rel="icon" href="../assets/images/logo.svg" type="image/svg+xml">
    <link rel="stylesheet" href="../assets/css/style.css">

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

                <a href="<?= $homeLink ?>"
                   class="btn btn-outline-light btn-sm me-2">
                    Back to <?= $homeText ?>
                </a>

                <a href="../logout.php"
                   class="btn btn-light btn-sm">
                    Logout
                </a>

            </div>

        </div>

    </nav>


    <div class="container py-5">

        <h2 class="mb-1">My Profile</h2>

        <p class="text-secondary">
            Update your information or change your password.
        </p>

        <?php if ($generalError): ?>
            <div class="alert alert-danger">
                <?= htmlspecialchars($generalError) ?>
            </div>
        <?php endif; ?>


        <div class="row g-4">

            <!-- ========== Account information ========== -->
            <div class="col-lg-6">

                <div class="card shadow-sm border-0 p-4 h-100">

                    <h4 class="mb-3">Account Information</h4>

                    <?php if ($profileSuccess): ?>
                        <div class="alert alert-success">
                            <?= htmlspecialchars($profileSuccess) ?>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($profileErrors)): ?>
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                <?php foreach ($profileErrors as $err): ?>
                                    <li><?= htmlspecialchars($err) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <form method="POST"
                          class="needs-validation"
                          novalidate>

                        <input type="hidden" name="action" value="update_profile">
                                                <?= Csrf::field() ?>

                        <div class="mb-3">
                            <label class="form-label" for="name">Name</label>
                            <input type="text"
                                   class="form-control"
                                   id="name"
                                   name="name"
                                   maxlength="100"
                                   required
                                   value="<?= htmlspecialchars($formName) ?>">
                            <div class="invalid-feedback">
                                Name cannot be empty.
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="email">Email</label>
                            <input type="email"
                                   class="form-control"
                                   id="email"
                                   value="<?= htmlspecialchars($currentUser["email"]) ?>"
                                   disabled>
                            <div class="form-text">
                                Email cannot be changed because you use it to log in.
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="role">Account type</label>
                            <input type="text"
                                   class="form-control"
                                   id="role"
                                   value="<?= htmlspecialchars(ucfirst($currentUser["role"])) ?>"
                                   disabled>
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="phone">Phone</label>
                            <input type="text"
                                   class="form-control"
                                   id="phone"
                                   name="phone"
                                   maxlength="20"
                                   pattern="[0-9+ \-]{6,20}"
                                   value="<?= htmlspecialchars($formPhone) ?>">
                            <div class="invalid-feedback">
                                Use digits, +, - and spaces only (6 to 20 characters).
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="address">Address</label>
                            <input type="text"
                                   class="form-control"
                                   id="address"
                                   name="address"
                                   maxlength="255"
                                   value="<?= htmlspecialchars($formAddress) ?>">
                        </div>

                        <button type="submit" class="btn btn-success">
                            Save Changes
                        </button>

                    </form>

                </div>

            </div>


            <!-- ========== Change password ========== -->
            <div class="col-lg-6">

                <div class="card shadow-sm border-0 p-4 h-100">

                    <h4 class="mb-3">Change Password</h4>

                    <?php if ($passwordSuccess): ?>
                        <div class="alert alert-success">
                            <?= htmlspecialchars($passwordSuccess) ?>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($passwordErrors)): ?>
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                <?php foreach ($passwordErrors as $err): ?>
                                    <li><?= htmlspecialchars($err) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <form method="POST"
                          class="needs-validation"
                          novalidate>

                        <input type="hidden" name="action" value="change_password">
                                                <?= Csrf::field() ?>

                        <div class="mb-3">
                            <label class="form-label" for="current_password">
                                Current password
                            </label>
                            <input type="password"
                                   class="form-control"
                                   id="current_password"
                                   name="current_password"
                                   required>
                            <div class="invalid-feedback">
                                Please enter your current password.
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="new_password">
                                New password
                            </label>
                            <input type="password"
                                   class="form-control"
                                   id="new_password"
                                   name="new_password"
                                   minlength="8"
                                   required>
                            <div class="invalid-feedback">
                                New password must be at least 8 characters.
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="confirm_password">
                                Confirm new password
                            </label>
                            <input type="password"
                                   class="form-control"
                                   id="confirm_password"
                                   name="confirm_password"
                                   required>
                            <div class="invalid-feedback">
                                The two new passwords must match.
                            </div>
                        </div>

                        <button type="submit" class="btn btn-success">
                            Change Password
                        </button>

                    </form>

                </div>

            </div>

        </div>

    </div>


    <script>
        // Check the forms in the browser before they are sent to the server
        const forms = document.querySelectorAll(".needs-validation");

        forms.forEach(function (form) {

            form.addEventListener("submit", function (event) {

                const newPass = form.querySelector("#new_password");
                const confirmPass = form.querySelector("#confirm_password");

                // Make the "confirm" field invalid if the passwords differ
                if (newPass && confirmPass) {
                    if (newPass.value !== confirmPass.value) {
                        confirmPass.setCustomValidity("Passwords do not match.");
                    } else {
                        confirmPass.setCustomValidity("");
                    }
                }

                if (!form.checkValidity()) {
                    event.preventDefault();
                    event.stopPropagation();
                }

                form.classList.add("was-validated");
            });
        });
    </script>


    <script src="../assets/js/script.js"></script>

</body>
</html>
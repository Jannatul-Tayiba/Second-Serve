<?php

session_start();

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../classes/User.php';

// Database connection
$database = new Database();
$db = $database->connect();

// Create User object
$user = new User($db);

$errors = [];
$success = "";

// Check form submission
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Get form data
    $name = trim($_POST["name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";
    $confirmPassword = $_POST["confirm_password"] ?? "";
    $phone = trim($_POST["phone"] ?? "");
    $address = trim($_POST["address"] ?? "");
    $role = $_POST["role"] ?? "";

    // Validate name
    if (empty($name)) {
        $errors[] = "Name is required.";
    }

    // Validate email
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Please enter a valid email address.";
    }

    // Validate password
    if (strlen($password) < 8) {
        $errors[] = "Password must be at least 8 characters.";
    }

    // Check password confirmation
    if ($password !== $confirmPassword) {
        $errors[] = "Passwords do not match.";
    }

    // Validate role
    if (!in_array($role, ["donor", "recipient"], true)) {
        $errors[] = "Please select a valid account type.";
    }

    // Check duplicate email
    if (empty($errors) && $user->emailExists($email)) {
        $errors[] = "This email is already registered.";
    }

    // Register user
    if (empty($errors)) {

        $result = $user->register(
            $name,
            $email,
            $password,
            $phone,
            $address,
            $role
        );

        if ($result) {
            $success = "Account created successfully! You can now log in.";
        } else {
            $errors[] = "Registration failed. Please try again.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Sign Up | Second Serve</title>

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <style>
        body {
            background: #f3f6fa;
            font-family: Arial, sans-serif;
        }

        .signup-box {
            max-width: 550px;
            margin: 50px auto;
            padding: 30px;
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
        }

        .brand {
            color: #167d55;
            font-weight: bold;
        }
    </style>

    <!-- Second Serve design system -->
    <meta name="theme-color" content="#0f7a52">
    <link rel="icon" href="../assets/images/logo.svg" type="image/svg+xml">
    <link rel="stylesheet" href="../assets/css/style.css">

</head>

<body>

    <div class="auth-shell">

        <aside class="auth-side" style="background-image: linear-gradient(160deg, rgba(8,42,30,0.82) 0%, rgba(10,50,36,0.9) 100%), url('../assets/images/auth-signup.jpg');">

            <div>

                <a class="auth-logo" href="../index.php">
                    <img src="../assets/images/logo-white.svg" alt="">
                    Second Serve
                </a>

                <h2>Good food deserves a second serve.</h2>

                <p>Join a community that turns surplus food into shared meals, with live expiry countdowns and an AI rescue assistant.</p>

                <ul class="auth-points">
                    <li>&#10003; Food safety rules built in</li>
                    <li>&#10003; You confirm every request</li>
                    <li>&#10003; Free for donors and recipients</li>
                </ul>

            </div>

            <div class="auth-bottom">
                <div class="auth-chip"><strong>Live countdown</strong>on every food card</div>
                <div class="auth-chip"><strong>AI assistant</strong>checks the real food</div>
                <div class="auth-chip"><strong>Freshness Guard</strong>keeps food safe</div>
            </div>

        </aside>

        <main class="auth-main">

        <div class="signup-box">

            <h2 class="text-center brand">Second Serve</h2>

            <h4 class="text-center mb-4">Create Your Account</h4>

            <!-- Success Message -->
            <?php if (!empty($success)): ?>
                <div class="alert alert-success">
                    <?= htmlspecialchars($success) ?>
                    <a href="login.php">Login here</a>
                </div>
            <?php endif; ?>

            <!-- Error Messages -->
            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        <?php foreach ($errors as $error): ?>
                            <li><?= htmlspecialchars($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <!-- Signup Form -->
            <form method="POST" action="">

                <div class="mb-3">
                    <label class="form-label">Full Name</label>
                    <input type="text" name="name"
                           class="form-control" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Email Address</label>
                    <input type="email" name="email"
                           class="form-control" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Password</label>
                    <input type="password" name="password"
                           class="form-control" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Confirm Password</label>
                    <input type="password" name="confirm_password"
                           class="form-control" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Phone Number</label>
                    <input type="text" name="phone"
                           class="form-control">
                </div>

                <div class="mb-3">
                    <label class="form-label">Address</label>
                    <textarea name="address"
                              class="form-control"></textarea>
                </div>

                <div class="mb-3">
                    <label class="form-label">Account Type</label>

                    <select name="role" class="form-select" required>
                        <option value="">Select Account Type</option>
                        <option value="donor">Food Donor</option>
                        <option value="recipient">Food Recipient</option>
                    </select>
                </div>

                <button type="submit"
                        class="btn btn-success w-100">
                    Create Account
                </button>

            </form>

            <p class="text-center mt-3">
                Already have an account?
                <a href="login.php">Login</a>
            </p>

        </div>

        </main>

    </div>


    <script src="../assets/js/script.js"></script>

</body>
</html>

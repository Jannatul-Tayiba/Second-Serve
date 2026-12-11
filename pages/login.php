<?php

session_start();

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../classes/User.php';

$database = new Database();
$db = $database->connect();

$user = new User($db);

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    if (empty($email) || empty($password)) {

        $error = "Please enter your email and password.";

    } else {

        // Find user using email
        $userData = $user->findByEmail($email);

        // Verify password
        if ($userData && password_verify($password, $userData["password"])) {

            // Regenerate session ID for security
            session_regenerate_id(true);

            // Store user information in session
            $_SESSION["user_id"] = $userData["id"];
            $_SESSION["user_name"] = $userData["name"];
            $_SESSION["user_email"] = $userData["email"];
            $_SESSION["user_role"] = $userData["role"];

            // Redirect to dashboard
            // Admins go to the admin dashboard, everyone else to the normal one
            if ($userData["role"] === "admin") {
                header("Location: admin-dashboard.php");
            } else {
                header("Location: dashboard.php");
            }
            exit;

        } else {

            $error = "Invalid email or password.";

        }
    }
}
?>



<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login | Second Serve</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <style>
        body {
            background: #f3f6fa;
            font-family: Arial, sans-serif;
        }

        .login-box {
            max-width: 450px;
            margin: 80px auto;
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

        <aside class="auth-side" style="background-image: linear-gradient(160deg, rgba(8,42,30,0.82) 0%, rgba(10,50,36,0.9) 100%), url('../assets/images/auth-login.jpg');">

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

        <div class="login-box">

            <h2 class="text-center brand">Second Serve</h2>

            <h4 class="text-center mb-4">Welcome Back!</h4>

            <?php if (!empty($error)): ?>
                <div class="alert alert-danger">
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="">

                <div class="mb-3">
                    <label class="form-label">Email Address</label>

                    <input type="email"
                           name="email"
                           class="form-control"
                           required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Password</label>

                    <input type="password"
                           name="password"
                           class="form-control"
                           required>
                </div>

                <button type="submit"
                        class="btn btn-success w-100">
                    Login
                </button>

            </form>

            <p class="text-center mt-3">
                Don't have an account?
                <a href="signup.php">Sign Up</a>
            </p>

        </div>

        </main>

    </div>


    <script src="../assets/js/script.js"></script>

</body>
</html>

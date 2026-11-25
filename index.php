
<?php
session_start();

$isLoggedIn = isset($_SESSION["user_id"]);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Second Serve - Save Food, Share Hope</title>

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <style>

        body {
            font-family: Arial, sans-serif;
            background-color: #f8faf9;
            color: #24332d;
        }

        .navbar {
            background-color: white;
        }

        .brand {
            color: #167d55 !important;
            font-size: 25px;
            font-weight: bold;
        }

        .hero {
            background: linear-gradient(120deg, #e5f5ed, #f5faf7);
            padding: 100px 20px;
            text-align: center;
        }

        .hero h1 {
            font-size: 48px;
            font-weight: bold;
            color: #145c40;
        }

        .hero p {
            font-size: 18px;
            color: #52645a;
            max-width: 650px;
            margin: 20px auto;
        }

        .main-btn {
            background-color: #167d55;
            color: white;
            padding: 12px 28px;
            border-radius: 8px;
            text-decoration: none;
            display: inline-block;
        }

        .main-btn:hover {
            background-color: #105c3e;
            color: white;
        }

        .section-title {
            color: #145c40;
            font-weight: bold;
        }

        .feature-card {
            background: white;
            padding: 30px;
            border-radius: 12px;
            height: 100%;
            box-shadow: 0 3px 12px rgba(0,0,0,0.05);
        }

        .feature-card h4 {
            color: #167d55;
        }

        footer {
            background-color: #123d2d;
            color: white;
            padding: 25px;
            text-align: center;
        }

    </style>

</head>

<body>

<!-- Navigation Bar -->

<nav class="navbar navbar-expand-lg shadow-sm">

    <div class="container">

        <a class="navbar-brand brand" href="index.php">
            Second Serve
        </a>

        <button class="navbar-toggler"
                type="button"
                data-bs-toggle="collapse"
                data-bs-target="#navbarMenu">

            <span class="navbar-toggler-icon"></span>

        </button>

        <div class="collapse navbar-collapse" id="navbarMenu">

            <ul class="navbar-nav ms-auto align-items-lg-center">

                <li class="nav-item">
                    <a class="nav-link" href="index.php">Home</a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="#about">About</a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="#how-it-works">
                        How It Works
                    </a>
                </li>

                <?php if ($isLoggedIn): ?>

                    <li class="nav-item">
                        <a class="nav-link"
                           href="pages/dashboard.php">
                            Dashboard
                        </a>
                    </li>

                    <li class="nav-item ms-lg-2">
                        <a class="btn btn-danger"
                           href="logout.php">
                            Logout
                        </a>
                    </li>

                <?php else: ?>

                    <li class="nav-item">
                        <a class="nav-link"
                           href="pages/login.php">
                            Login
                        </a>
                    </li>

                    <li class="nav-item ms-lg-2">
                        <a class="btn btn-success"
                           href="pages/signup.php">
                            Sign Up
                        </a>
                    </li>

                <?php endif; ?>

            </ul>

        </div>

    </div>

</nav>


<!-- Hero Section -->

<section class="hero">

    <div class="container">

        <h1>Save Food, Share Hope.</h1>

        <p>
            Second Serve connects people who have surplus food
            with those who need it. Together, we can reduce
            food waste and build a caring community.
        </p>

        <?php if ($isLoggedIn): ?>

            <a href="pages/dashboard.php" class="main-btn">
                Go to Dashboard
            </a>

        <?php else: ?>

            <a href="pages/signup.php" class="main-btn">
                Get Started
            </a>

            <a href="pages/login.php"
               class="btn btn-outline-success ms-2">
                Login
            </a>

        <?php endif; ?>

    </div>

</section>


<!-- About Section -->

<section class="container py-5" id="about">

    <div class="text-center mb-4">

        <h2 class="section-title">About Second Serve</h2>

        <p class="text-secondary">
            Turning surplus food into shared opportunities.
        </p>

    </div>

    <div class="row justify-content-center">

        <div class="col-md-9 text-center">

            <p>
                Second Serve is a community-based food donation
                platform. It helps restaurants, households and
                other food donors share their surplus food with
                people and organizations who need it.
            </p>

        </div>

    </div>

</section>


<!-- How It Works Section -->

<section class="container py-5" id="how-it-works">

    <div class="text-center mb-5">

        <h2 class="section-title">How It Works</h2>

        <p class="text-secondary">
            Three simple steps to share food.
        </p>

    </div>

    <div class="row g-4">

        <div class="col-md-4">

            <div class="feature-card text-center">

                <h4>01. Donate Food</h4>

                <p>
                    Food donors can post surplus food with
                    quantity, location and expiry information.
                </p>

            </div>

        </div>

        <div class="col-md-4">

            <div class="feature-card text-center">

                <h4>02. Request Food</h4>

                <p>
                    Recipients can browse available donations
                    and request the food they need.
                </p>

            </div>

        </div>

        <div class="col-md-4">

            <div class="feature-card text-center">

                <h4>03. Share Hope</h4>

                <p>
                    Donors approve requests and arrange food
                    pickup directly with recipients.
                </p>

            </div>

        </div>

    </div>

</section>


<!-- Footer -->

<footer>

    <h5>Second Serve</h5>

    <p class="mb-1">Save Food, Share Hope.</p>

    <small>
        &copy; <?php echo date("Y"); ?> Second Serve.
        All Rights Reserved.
    </small>

</footer>


<!-- Bootstrap JavaScript -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js">
</script>

</body>
</html>

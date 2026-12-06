<?php

// Tell the browser this is a "page not found" response (status code 404)
http_response_code(404);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Page Not Found | Second Serve</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">


    <!-- Second Serve design system -->
    <meta name="theme-color" content="#0f7a52">
    <link rel="icon" href="/shareplate/assets/images/logo.svg" type="image/svg+xml">
    <link rel="stylesheet" href="/shareplate/assets/css/style.css">

</head>

<body class="bg-light">

    <div class="container min-vh-100 d-flex flex-column justify-content-center align-items-center text-center">

        <h1 class="display-1 fw-bold text-success">404</h1>

        <h2 class="mb-3">Page not found</h2>

        <p class="text-muted mb-4">
            The page you are looking for does not exist or was moved.
        </p>

        <div class="d-flex gap-2 flex-wrap justify-content-center">

            <a href="/shareplate/index.php"
               class="btn btn-success">
                Back to Home
            </a>

            <a href="/shareplate/pages/login.php"
               class="btn btn-outline-success">
                Login
            </a>

        </div>

    </div>


    <script src="/shareplate/assets/js/script.js"></script>

</body>
</html>

    
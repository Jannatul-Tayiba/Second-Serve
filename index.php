<?php

session_start();

require_once __DIR__ . '/includes/helpers.php';

$isLoggedIn = isset($_SESSION["user_id"]);
$userRole = $_SESSION["user_role"] ?? "";

// Each role has its own main page
$dashboardLink = "pages/dashboard.php";

if ($userRole === "recipient") {
    $dashboardLink = "pages/find-food.php";
} elseif ($userRole === "admin") {
    $dashboardLink = "pages/admin-dashboard.php";
}

// Put a real photo named hero.jpg in assets/images and it replaces the drawing
$heroPhoto = is_file(__DIR__ . '/assets/images/hero.jpg');

// The feature cards: icon, colour, title, text
$features = [
    ['shield',  '',      'Freshness Guard',        'Every food category has a maximum safe time. The server refuses a post that lasts longer, so unsafe food is never shared.'],
    ['clock',   'coral', 'Live expiry countdown',  'Every card counts down to expiry in real time. Expired food disappears by itself, with no page reload.'],
    ['zap',     'amber', 'Smart Rescue Priority',  'The food closest to expiry is shown first and marked Urgent, so it gets rescued before it is wasted.'],
    ['search',  'blue',  'Search and filters',     'Search by food, category or place. Results come 10 per page, with the filters kept when you change page.'],
    ['camera',  '',      'Food photos',            'Donors add a photo. Files are checked by their real content, type and size, then saved with a safe name.'],
    ['bell',    'amber', 'Notifications',          'Get a message for new requests, approvals, rejections and pickups, plus a reminder before the pickup time.'],
    ['star',    'coral', 'Ratings and feedback',   'After a completed pickup, donors and recipients can rate the experience and leave a comment.'],
    ['chart',   'blue',  'Admin dashboard',        'Admins see live statistics, review feedback and remove fake or unsafe posts.'],
    ['lock',    '',      'Secure by design',       'Hashed passwords, prepared SQL statements, CSRF tokens, database transactions and friendly error pages.']
];

?>
<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Second Serve | Community food rescue</title>

    <meta name="description"
          content="Second Serve connects people with surplus food to neighbours who need a meal. Live expiry countdowns, an agentic AI rescue assistant and a food safety rule built in.">

    <meta property="og:type" content="website">
    <meta property="og:title" content="Second Serve | Community food rescue">
    <meta property="og:description" content="Good food deserves a second serve. Donate surplus food, find a meal, and let the AI assistant suggest what to rescue first.">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <meta name="theme-color" content="#0f7a52">
    <link rel="icon" href="assets/images/logo.svg" type="image/svg+xml">
    <link rel="stylesheet" href="assets/css/style.css">

</head>

<body>

<!-- ============ Navigation ============ -->
<nav class="navbar navbar-expand-lg">

    <div class="container">

        <a class="navbar-brand" href="index.php">Second Serve</a>

        <button class="navbar-toggler"
                type="button"
                data-bs-toggle="collapse"
                data-bs-target="#mainMenu"
                aria-controls="mainMenu"
                aria-expanded="false"
                aria-label="Open the menu">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="mainMenu">

            <ul class="navbar-nav mx-lg-auto mb-2 mb-lg-0">

                <li class="nav-item"><a class="nav-link" href="#how-it-works">How it works</a></li>
                <li class="nav-item"><a class="nav-link" href="#features">Features</a></li>
                <li class="nav-item"><a class="nav-link" href="#assistant">AI Assistant</a></li>
                <li class="nav-item"><a class="nav-link" href="#faq">FAQ</a></li>

            </ul>

            <div class="d-flex flex-wrap gap-2">

                <?php if ($isLoggedIn): ?>

                    <a class="btn btn-success btn-sm" href="<?= $dashboardLink ?>">Dashboard</a>

                    <?php if ($userRole === "donor" || $userRole === "recipient"): ?>
                        <a class="btn btn-outline-success btn-sm" href="pages/assistant.php">AI Assistant</a>
                    <?php endif; ?>

                    <a class="btn btn-outline-secondary btn-sm" href="logout.php">Logout</a>

                <?php else: ?>

                    <a class="btn btn-outline-success btn-sm" href="pages/login.php">Login</a>
                    <a class="btn btn-success btn-sm" href="pages/signup.php">Get started</a>

                <?php endif; ?>

            </div>

        </div>

    </div>

</nav>


<!-- ============ Hero ============ -->
<header class="hero-wrap">

    <div class="container">

        <div class="row align-items-center g-5">

            <div class="col-lg-6">

                <span class="eyebrow"><?= icon('heart', 16) ?> Community food rescue</span>

                <h1 class="hero-title">
                    Good food deserves a
                    <span class="text-gradient">second serve.</span>
                </h1>

                <p class="hero-lead">
                    Second Serve connects people who have surplus food with neighbours who need a meal.
                    Live expiry countdowns, an agentic AI assistant and a food safety rule
                    make sure nothing good goes to waste.
                </p>

                <div class="hero-actions">

                    <?php if ($isLoggedIn): ?>

                        <a href="<?= $dashboardLink ?>" class="btn btn-success btn-lg">
                            Go to my dashboard <?= icon('arrow', 18) ?>
                        </a>

                    <?php else: ?>

                        <a href="pages/signup.php" class="btn btn-success btn-lg">
                            Join as donor or recipient <?= icon('arrow', 18) ?>
                        </a>

                        <a href="pages/login.php" class="btn btn-outline-success btn-lg">Login</a>

                    <?php endif; ?>

                </div>

                <ul class="hero-points">
                    <li><?= icon('check', 18) ?> Free to use</li>
                    <li><?= icon('check', 18) ?> Food safety built in</li>
                    <li><?= icon('check', 18) ?> You confirm every request</li>
                </ul>

            </div>

            <div class="col-lg-6">

                <div class="hero-visual">

                    <?php if ($heroPhoto): ?>
                        <img class="hero-photo" src="assets/images/hero.jpg" alt="Neighbours sharing food">
                    <?php else: ?>
                        <img src="assets/images/hero.svg" alt="A basket full of fresh food">
                    <?php endif; ?>

                    <div class="float-card float-a">
                        <div class="d-flex align-items-center gap-3">
                            <span class="tile-icon cat-cooked"><?= icon('bowl', 22) ?></span>
                            <div>
                                <strong>Chicken Biryani</strong>
                                8 portions | Zindabazar
                            </div>
                        </div>
                        <div class="small mt-2 text-danger fw-semibold">Expires in 2h 10m</div>
                        <div class="expiry-bar"><span></span></div>
                    </div>

                    <div class="float-card float-b">
                        <div class="d-flex align-items-center gap-2">
                            <span class="text-success"><?= icon('check', 22) ?></span>
                            <div>
                                <strong>Request approved</strong>
                                Pick up before 6:30 PM
                            </div>
                        </div>
                    </div>

                    <div class="float-card float-c">
                        <div class="d-flex align-items-center gap-2">
                            <span style="color:#a86a00"><?= icon('sparkle', 20) ?></span>
                            <strong>Rescue this first</strong>
                        </div>
                    </div>

                </div>

                <p class="text-center small text-muted mt-3 mb-0">Illustration with sample data</p>

            </div>

        </div>

    </div>

</header>


<!-- ============ How it works ============ -->
<section class="section" id="how-it-works">

    <div class="container">

        <div class="section-head">
            <span class="kicker">How it works</span>
            <h2>From surplus to a shared meal in three steps</h2>
            <p>No more buried social media posts and phone calls. One organised place for everyone.</p>
        </div>

        <div class="row g-4">

            <div class="col-md-4">
                <div class="step-card">
                    <span class="step-num">1</span>
                    <span class="icon-badge"><?= icon('package', 26) ?></span>
                    <h4>Donors post food</h4>
                    <p>Add the food, quantity, pickup place and expiry time, with an optional photo.
                       The Freshness Guard checks that the time is safe.</p>
                </div>
            </div>

            <div class="col-md-4">
                <div class="step-card">
                    <span class="step-num">2</span>
                    <span class="icon-badge amber"><?= icon('search', 26) ?></span>
                    <h4>Neighbours request it</h4>
                    <p>Search and filter what is available, or ask the AI assistant.
                       Request the portions you need, with a live countdown on every card.</p>
                </div>
            </div>

            <div class="col-md-4">
                <div class="step-card">
                    <span class="step-num">3</span>
                    <span class="icon-badge coral"><?= icon('check', 26) ?></span>
                    <h4>Approve, collect, rate</h4>
                    <p>Donors approve each request, mark the pickup as done, and both sides can leave a
                       rating. The quantity can never go below zero.</p>
                </div>
            </div>

        </div>

    </div>

</section>


<!-- ============ Features ============ -->
<section class="section section-alt" id="features">

    <div class="container">

        <div class="section-head">
            <span class="kicker">Features</span>
            <h2>Built to keep food safe, fresh and fairly shared</h2>
            <p>Every feature solves a real problem of community food sharing.</p>
        </div>

        <div class="row g-4">

            <?php foreach ($features as $feature): ?>

                <div class="col-md-6 col-lg-4">
                    <div class="feature-tile">
                        <span class="icon-badge <?= $feature[1] ?>"><?= icon($feature[0], 24) ?></span>
                        <h5><?= htmlspecialchars($feature[2]) ?></h5>
                        <p><?= htmlspecialchars($feature[3]) ?></p>
                    </div>
                </div>

            <?php endforeach; ?>

        </div>

    </div>

</section>


<!-- ============ Agentic AI assistant and MCP ============ -->
<section class="section" id="assistant">

    <div class="container">

        <div class="assistant-demo">

            <div class="row align-items-center g-5">

                <div class="col-lg-6" style="position:relative; z-index:1;">

                    <span class="kicker">Agentic AI assistant</span>

                    <h2 class="mb-3">An assistant that checks the real food before it answers</h2>

                    <p>
                        Tell it what you need in English or Bangla. The assistant decides which tools to use,
                        looks at the real donations, and suggests what to rescue first.
                        It can only look things up. <strong>You confirm every request yourself.</strong>
                    </p>

                    <ul class="check-list mt-4">
                        <li><?= icon('check', 20) ?> Uses read-only tools: search, urgent food, quantity check</li>
                        <li><?= icon('check', 20) ?> Cannot approve, reserve or delete anything</li>
                        <li><?= icon('check', 20) ?> A rule-based version answers if the AI is offline</li>
                        <li><?= icon('plug', 20) ?> Speaks MCP, so other AI apps can use the same tools</li>
                    </ul>

                    <div class="d-flex flex-wrap gap-2 mt-4">

                        <?php if ($userRole === "donor" || $userRole === "recipient"): ?>
                            <a href="pages/assistant.php" class="btn btn-white">Open the assistant</a>
                        <?php else: ?>
                            <a href="pages/signup.php" class="btn btn-white">Try it free</a>
                        <?php endif; ?>

                        <a href="pages/mcp-demo.php" class="btn btn-ghost">See the MCP demo</a>

                    </div>

                </div>

                <div class="col-lg-6">

                    <div class="chat">

                        <div class="chat-label">Example conversation</div>

                        <div class="bubble bubble-user">I need food for 4 people near Zindabazar tonight.</div>

                        <div class="d-flex flex-wrap gap-2 mb-3">
                            <span class="trace-chip">get_urgent_donations {"hours":6}</span>
                            <span class="trace-chip">search_donations {"query":"Zindabazar"}</span>
                        </div>

                        <div class="bubble bubble-ai">
                            Chicken Biryani in Zindabazar has 8 portions, enough for your family,
                            and it expires in 2 hours, so it is the best one to rescue first.
                        </div>

                        <div class="mini-card">
                            <span class="tile-icon cat-cooked"><?= icon('bowl', 22) ?></span>
                            <div class="me-auto">
                                <strong class="d-block">Chicken Biryani</strong>
                                <span class="small text-muted">8 portions | expires in 2h 10m</span>
                            </div>
                            <span class="btn btn-success btn-sm disabled">Confirm request</span>
                        </div>

                    </div>

                </div>

            </div>

        </div>

    </div>

</section>


<!-- ============ For donors and recipients ============ -->
<section class="section section-alt">

    <div class="container">

        <div class="section-head">
            <span class="kicker">For everyone</span>
            <h2>One platform, three kinds of people</h2>
        </div>

        <div class="row g-4">

            <div class="col-lg-6">
                <div class="audience-card donor">
                    <span class="icon-badge"><?= icon('package', 26) ?></span>
                    <h3 class="h4 mb-3">For donors</h3>
                    <p class="text-muted">Households, restaurants, bakeries and event organisers with extra food.</p>
                    <ul class="check-list light-list mb-4">
                        <li><?= icon('check', 20) ?> Post food in a minute, with a photo</li>
                        <li><?= icon('check', 20) ?> Approve or reject every request</li>
                        <li><?= icon('check', 20) ?> See which donation needs attention first</li>
                        <li><?= icon('check', 20) ?> Get a message for every new request</li>
                    </ul>
                    <a href="pages/signup.php" class="btn btn-success">Start donating</a>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="audience-card recipient">
                    <span class="icon-badge amber"><?= icon('users', 26) ?></span>
                    <h3 class="h4 mb-3">For people who need food</h3>
                    <p class="text-muted">Individuals and families in the community looking for a meal.</p>
                    <ul class="check-list light-list mb-4">
                        <li><?= icon('check', 20) ?> Search by food, category and place</li>
                        <li><?= icon('check', 20) ?> See exactly how much time is left</li>
                        <li><?= icon('check', 20) ?> Ask the AI assistant what to pick</li>
                        <li><?= icon('check', 20) ?> Track every request and get pickup reminders</li>
                    </ul>
                    <a href="pages/signup.php" class="btn btn-success">Find food</a>
                </div>
            </div>

        </div>

        <p class="text-center text-muted mt-4 mb-0">
            <?= icon('shield', 18) ?>
            A moderator watches the platform, removes fake or unsafe posts and reads every rating.
        </p>

    </div>

</section>


<!--
    Community Impact Tracking goes here.
    Add your own section (the numbers of meals rescued) between this comment and the next section.
-->


<!-- ============ Built with ============ -->
<section class="section">

    <div class="container">

        <div class="section-head">
            <span class="kicker">Under the hood</span>
            <h2>Built with care, from the database to the AI</h2>
            <p>A full stack web application, written in PHP (OOP) with a MySQL database.</p>
        </div>

        <div class="tech-strip">
            <span class="tech-pill"><?= icon('grid', 18) ?> PHP 8 (OOP)</span>
            <span class="tech-pill"><?= icon('list', 18) ?> MySQL, 6 tables</span>
            <span class="tech-pill"><?= icon('zap', 18) ?> JavaScript Fetch API</span>
            <span class="tech-pill"><?= icon('grid', 18) ?> Bootstrap 5</span>
            <span class="tech-pill"><?= icon('sparkle', 18) ?> OpenRouter AI agent</span>
            <span class="tech-pill"><?= icon('plug', 18) ?> MCP server</span>
            <span class="tech-pill"><?= icon('lock', 18) ?> CSRF and prepared statements</span>
        </div>

    </div>

</section>


<!-- ============ FAQ ============ -->
<section class="section section-alt" id="faq">

    <div class="container" style="max-width: 820px;">

        <div class="section-head">
            <span class="kicker">FAQ</span>
            <h2>Questions people ask</h2>
        </div>

        <div class="accordion" id="faqList">

            <div class="accordion-item">
                <h3 class="accordion-header">
                    <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#faq1">
                        How does Second Serve keep the food safe?
                    </button>
                </h3>
                <div id="faq1" class="accordion-collapse collapse show" data-bs-parent="#faqList">
                    <div class="accordion-body">
                        Every category has a maximum safe time, for example 4 hours for cooked meals and 24 hours
                        for bakery items. The server refuses a donation that lasts longer, and every card shows a live
                        countdown. Expired food is hidden automatically.
                    </div>
                </div>
            </div>

            <div class="accordion-item">
                <h3 class="accordion-header">
                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq2">
                        Can two people take the same food?
                    </button>
                </h3>
                <div id="faq2" class="accordion-collapse collapse" data-bs-parent="#faqList">
                    <div class="accordion-body">
                        No. Approvals run inside a database transaction that locks the donation, so the donor can
                        never approve more portions than are left, even if two approvals happen at the same moment.
                    </div>
                </div>
            </div>

            <div class="accordion-item">
                <h3 class="accordion-header">
                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq3">
                        Can the AI assistant request food for me?
                    </button>
                </h3>
                <div id="faq3" class="accordion-collapse collapse" data-bs-parent="#faqList">
                    <div class="accordion-body">
                        No. The assistant can only look things up and suggest. It has no tool to request, approve or
                        delete. You read the suggestion and press the confirm button yourself.
                    </div>
                </div>
            </div>

            <div class="accordion-item">
                <h3 class="accordion-header">
                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq4">
                        What if the AI service is not available?
                    </button>
                </h3>
                <div id="faq4" class="accordion-collapse collapse" data-bs-parent="#faqList">
                    <div class="accordion-body">
                        A rule-based assistant answers instead. It scores food by time left, enough portions,
                        matching place and matching category, so you always get a suggestion.
                    </div>
                </div>
            </div>

            <div class="accordion-item">
                <h3 class="accordion-header">
                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq5">
                        What is MCP?
                    </button>
                </h3>
                <div id="faq5" class="accordion-collapse collapse" data-bs-parent="#faqList">
                    <div class="accordion-body">
                        The Model Context Protocol is a standard that lets AI apps use the tools of another app.
                        Second Serve has an MCP server with three read-only tools, so any MCP-ready AI app can
                        search food, find urgent donations and check quantities. You can try it on the
                        <a href="pages/mcp-demo.php">MCP demo page</a>.
                    </div>
                </div>
            </div>

        </div>

    </div>

</section>


<!-- ============ Final call to action ============ -->
<section class="section" style="padding-bottom: 0;">

    <div class="container">

        <div class="cta-band">

            <h2>Give good food a second serve</h2>

            <p>Join the community today. Whether you have food to share or need a meal, it takes a minute to start.</p>

            <?php if ($isLoggedIn): ?>
                <a href="<?= $dashboardLink ?>" class="btn btn-white btn-lg">Go to my dashboard</a>
            <?php else: ?>
                <a href="pages/signup.php" class="btn btn-white btn-lg">Create a free account</a>
                <a href="pages/login.php" class="btn btn-ghost btn-lg ms-2">Login</a>
            <?php endif; ?>

        </div>

    </div>

</section>


<!-- ============ Footer ============ -->
<footer class="site-footer">

    <div class="container">

        <div class="row g-5">

            <div class="col-lg-5">
                <a class="footer-brand" href="index.php">
                    <img src="assets/images/logo.svg" alt="">
                    Second Serve
                </a>
                <p>An AI-assisted community food rescue and donation platform.
                   Built as a Web Programming Practice Lab project at Metropolitan University, Sylhet.</p>
            </div>

            <div class="col-6 col-lg-3">
                <h6>Explore</h6>
                <ul class="footer-list">
                    <li><a href="#how-it-works">How it works</a></li>
                    <li><a href="#features">Features</a></li>
                    <li><a href="#assistant">AI Assistant</a></li>
                    <li><a href="#faq">FAQ</a></li>
                </ul>
            </div>

            <div class="col-6 col-lg-4">
                <h6>Project</h6>
                <ul class="footer-list">
                    <?php if (!$isLoggedIn): ?>
                        <li><a href="pages/login.php">Login</a></li>
                        <li><a href="pages/signup.php">Sign up</a></li>
                    <?php else: ?>
                        <li><a href="<?= $dashboardLink ?>">Dashboard</a></li>
                    <?php endif; ?>
                    <li><a href="pages/mcp-demo.php">MCP server demo</a></li>
                    <li><a href="https://github.com/Jannatul-Tayiba/Second-Serve" target="_blank" rel="noopener">Source code on GitHub</a></li>
                </ul>
            </div>

        </div>

        <div class="footer-bottom d-flex flex-wrap justify-content-between gap-2">
            <span>&copy; <?= date("Y") ?> Second Serve. Designed and built by Jannatul Ferdous Tayiba.</span>
            <span>PHP | MySQL | JavaScript | AI</span>
        </div>

    </div>

</footer>


<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script src="assets/js/script.js"></script>

</body>
</html>

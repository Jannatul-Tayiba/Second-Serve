<?php

// The top bar of the signed-in pages (inside the pages folder).
// Before you include it you may set:
//   $activeNav    the file name of the current page, for example 'find-food.php'
//   $unreadCount  the number of unread notifications

$navRole = $_SESSION['user_role'] ?? '';
$navActive = $activeNav ?? basename($_SERVER['SCRIPT_NAME'] ?? '');
$navUnread = isset($unreadCount) ? (int) $unreadCount : 0;

$navLinks = [];

if ($navRole === 'recipient') {

    $navLinks = [
        ['find-food.php', 'Find food'],
        ['my-requests.php', 'My requests'],
        ['assistant.php', 'AI assistant']
    ];

} elseif ($navRole === 'donor') {

    $navLinks = [
        ['dashboard.php', 'Dashboard'],
        ['my-donations.php', 'My donations'],
        ['manage-requests.php', 'Requests'],
        ['assistant.php', 'AI assistant']
    ];

} elseif ($navRole === 'admin') {

    $navLinks = [
        ['admin-dashboard.php', 'Admin dashboard']
    ];
}

$navLinks[] = ['notifications.php', 'Notifications'];
$navLinks[] = ['profile.php', 'Profile'];

?>
<nav class="app-nav" aria-label="Main">
    <div class="container">

        <a class="brand" href="../index.php">
            <img src="../assets/images/logo-white.svg" alt="">
            Second Serve
        </a>

        <div class="app-links">
            <?php foreach ($navLinks as $link): ?>
                <a href="<?= htmlspecialchars($link[0]) ?>"
                   class="<?= $navActive === $link[0] ? 'active' : '' ?>">
                    <?= htmlspecialchars($link[1]) ?>
                    <?php if ($link[0] === 'notifications.php' && $navUnread > 0): ?>
                        <span class="count"><?= $navUnread ?></span>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
        </div>

        <a class="logout" href="../logout.php">Logout</a>

    </div>
</nav>

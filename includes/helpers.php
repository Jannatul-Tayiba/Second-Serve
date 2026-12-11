<?php

// Small helpers used by many pages: inline icons and food pictures

// An inline SVG icon. It takes the colour of the text around it.
function icon($name, $size = 24, $class = '') {

    $paths = [
        'clock'   => '<circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>',
        'search'  => '<circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>',
        'bell'    => '<path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/>',
        'star'    => '<polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>',
        'shield'  => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><polyline points="9 12 11 14 15 10"/>',
        'lock'    => '<rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
        'camera'  => '<path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/>',
        'chart'   => '<line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/>',
        'users'   => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
        'pin'     => '<path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/>',
        'heart'   => '<path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/>',
        'check'   => '<path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/>',
        'package' => '<path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><polyline points="3.27 6.96 12 12.01 20.73 6.96"/><line x1="12" y1="22.08" x2="12" y2="12"/>',
        'zap'     => '<polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/>',
        'sparkle' => '<path d="M12 3l1.9 5.1L19 10l-5.1 1.9L12 17l-1.9-5.1L5 10l5.1-1.9z"/><path d="M19 15l.8 2.2L22 18l-2.2.8L19 21l-.8-2.2L16 18l2.2-.8z"/>',
        'plug'    => '<path d="M9 2v6"/><path d="M15 2v6"/><path d="M6 8h12v4a6 6 0 0 1-12 0z"/><path d="M12 18v4"/>',
        'arrow'   => '<line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/>',
        'plus'    => '<line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>',
        'user'    => '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
        'list'    => '<line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/>',
        'inbox'   => '<polyline points="22 12 16 12 14 15 10 15 8 12 2 12"/><path d="M5.45 5.11L2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"/>',
        'bowl'    => '<path d="M3 12h18a9 9 0 0 1-18 0z"/><path d="M8 8c0-1.5 1-1.5 1-3"/><path d="M12 8c0-1.5 1-1.5 1-3"/><path d="M16 8c0-1.5 1-1.5 1-3"/>',
        'bread'   => '<path d="M5 11a4 4 0 0 1 0-7h14a4 4 0 0 1 0 7v8a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2z"/>',
        'apple'   => '<path d="M12 7c-2-2-7-1-7 5 0 4 3 9 5 9 1 0 1.5-.5 2-.5s1 .5 2 .5c2 0 5-5 5-9 0-6-5-7-7-5z"/><path d="M12 7c0-2 1-4 3-5"/>',
        'carrot'  => '<path d="M5 19c-1-3 1-9 6-12l3 3c-3 5-9 7-9 9z"/><path d="M14 4c.5 1.5 1.5 2.5 3 3"/><path d="M17 2c0 1.5.5 3 2 4"/>',
        'grid'    => '<rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/>'
    ];

    if (!isset($paths[$name])) {
        return '';
    }

    return '<svg class="icon ' . htmlspecialchars($class) . '" width="' . (int) $size . '" height="' . (int) $size .
           '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" ' .
           'stroke-linejoin="round" aria-hidden="true">' . $paths[$name] . '</svg>';
}

// The icon and the colour class of a food category
function categoryLook($categoryName) {

    $name = mb_strtolower($categoryName);

    if (strpos($name, 'cooked') !== false) {
        return ['bowl', 'cat-cooked'];
    }

    if (strpos($name, 'bakery') !== false) {
        return ['bread', 'cat-bakery'];
    }

    if (strpos($name, 'fruit') !== false) {
        return ['apple', 'cat-fruit'];
    }

    if (strpos($name, 'vegetable') !== false) {
        return ['carrot', 'cat-veg'];
    }

    if (strpos($name, 'packaged') !== false) {
        return ['package', 'cat-packaged'];
    }

    return ['grid', 'cat-other'];
}

// The picture on top of a food card:
// the real photo, or a coloured tile with the category icon.
// Use it only in files inside the pages folder.
function foodVisual($image, $foodName, $categoryName, $height = 190) {

    if (!empty($image)) {

        return '<img class="food-photo" src="../uploads/donations/' . htmlspecialchars($image) .
               '" alt="' . htmlspecialchars($foodName) . '" style="height:' . (int) $height . 'px">';
    }

    list($iconName, $class) = categoryLook($categoryName);

    return '<div class="food-photo food-tile ' . $class . '" style="height:' . (int) $height .
           'px" role="img" aria-label="' . htmlspecialchars($categoryName) . '">' .
           icon($iconName, 54) . '<span>' . htmlspecialchars($categoryName) . '</span></div>';
}


// The short name of a category (it is also the file name of its photo)
function categorySlug($categoryName) {

    $name = mb_strtolower($categoryName);

    if (strpos($name, 'cooked') !== false)    { return 'cooked'; }
    if (strpos($name, 'bakery') !== false)    { return 'bakery'; }
    if (strpos($name, 'fruit') !== false)     { return 'fruits'; }
    if (strpos($name, 'vegetable') !== false) { return 'vegetables'; }
    if (strpos($name, 'packaged') !== false)  { return 'packaged'; }

    return 'other';
}

// The link of a category photo (assets/images/categories/cooked.jpg and so on),
// or "" if the file is not there. $prefix is "" in the main folder and "../" in pages.
function categoryPhoto($categoryName, $prefix = '') {

    $slug = categorySlug($categoryName);

    foreach (['jpg', 'jpeg', 'png', 'webp'] as $extension) {

        $file = __DIR__ . '/../assets/images/categories/' . $slug . '.' . $extension;

        if (is_file($file)) {
            return $prefix . 'assets/images/categories/' . $slug . '.' . $extension . '?v=' . filemtime($file);
        }
    }

    return '';
}


// The navigation bar of the pages inside the app.
// It knows the role of the person. $active is the key of the page you are on.
// The page needs a database connection in $conn or $db to show the unread number.
function appNav($active = '') {

    $role = $_SESSION['user_role'] ?? '';

    $links = [];

    if ($role === 'donor') {

        $links = [
            ['dashboard.php',       'Dashboard',     'dashboard'],
            ['my-donations.php',    'My Donations',  'donations'],
            ['manage-requests.php', 'Requests',      'requests'],
            ['assistant.php',       'AI Assistant',  'assistant'],
            ['notifications.php',   'Notifications', 'notifications'],
            ['profile.php',         'My Profile',    'profile']
        ];

    } elseif ($role === 'recipient') {

        $links = [
            ['find-food.php',     'Find Food',     'find'],
            ['my-requests.php',   'My Requests',   'myrequests'],
            ['assistant.php',     'AI Assistant',  'assistant'],
            ['notifications.php', 'Notifications', 'notifications'],
            ['profile.php',       'My Profile',    'profile']
        ];

    } elseif ($role === 'admin') {

        $links = [
            ['admin-dashboard.php', 'Dashboard',  'dashboard'],
            ['profile.php',         'My Profile', 'profile']
        ];
    }

    // How many notifications are not read yet
    $unread = 0;
    $pdo = $GLOBALS['conn'] ?? ($GLOBALS['db'] ?? null);

    if ($pdo instanceof PDO && isset($_SESSION['user_id']) && $role !== 'admin') {

        try {

            $stmt = $pdo->prepare(
                "SELECT COUNT(*) FROM notifications WHERE user_id = :id AND is_read = 0"
            );

            $stmt->execute([':id' => $_SESSION['user_id']]);

            $unread = (int) $stmt->fetchColumn();

        } catch (PDOException $e) {

            $unread = 0;
        }
    }

    $html = '<nav class="navbar navbar-dark"><div class="container">' .
            '<a class="navbar-brand" href="../index.php">Second Serve</a>' .
            '<div class="ms-auto d-flex flex-wrap gap-2">';

    foreach ($links as $link) {

        $class = 'btn btn-outline-light btn-sm' . ($active === $link[2] ? ' active' : '');

        $html .= '<a class="' . $class . '" href="' . $link[0] . '">' . htmlspecialchars($link[1]);

        if ($link[2] === 'notifications' && $unread > 0) {
            $html .= ' <span class="badge bg-danger">' . $unread . '</span>';
        }

        $html .= '</a>';
    }

    $html .= '<a class="btn btn-light btn-sm" href="../logout.php">Logout</a>' .
             '</div></div></nav>';

    return $html;
}

// A big banner with a photo (assets/images/banners/NAME.jpg) and a dark green layer on top.
// $actionHtml is an optional button on the right. Use it only in files inside the pages folder.
function photoBand($title, $text = '', $image = '', $actionHtml = '') {

    $style = '';

    if ($image !== '') {

        $file = __DIR__ . '/../assets/images/banners/' . $image . '.jpg';

        if (is_file($file)) {

            $style = ' style="background-image: linear-gradient(105deg, rgba(8,42,30,0.93) 0%, ' .
                     'rgba(10,50,36,0.8) 45%, rgba(12,58,42,0.5) 100%), ' .
                     "url('../assets/images/banners/" . $image . ".jpg?v=" . filemtime($file) . "')" . '"';
        }
    }

    return '<header class="photo-band"' . $style . '><div class="container">' .
           '<div class="d-flex flex-wrap align-items-center justify-content-between gap-3"><div>' .
           '<h1 class="band-title">' . htmlspecialchars($title) . '</h1>' .
           ($text !== '' ? '<p class="band-text mb-0">' . htmlspecialchars($text) . '</p>' : '') .
           '</div>' . $actionHtml . '</div></div></header>';
}

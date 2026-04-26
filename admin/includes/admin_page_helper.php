<?php
// admin_page_helper.php — shared layout function for admin CRUD pages
function adminPageHeader($title, $activeLink, $theme) {
    $dark = $theme === 'dark' ? 'dark-mode' : '';
    echo <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>{$title} — Admin</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.2/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-icons/1.11.3/font/bootstrap-icons.min.css">
<link rel="stylesheet" href="../css/style.css">
</head>
<body class="{$dark}">
<div class="bg-bubbles">
HTML;
    for ($i = 0; $i < 8; $i++) echo '<span></span>';
    echo '</div>';
    $navItems = [
        ['dashboard.php', 'bi-speedometer2', 'Dashboard'],
        ['orders.php',    'bi-bag-check',    'Orders'],
        ['products.php',  'bi-grid-3x3-gap', 'Products'],
        ['flavors.php',   'bi-palette',      'Flavors'],
        ['toppings.php',  'bi-stars',        'Toppings'],
        ['sizes.php',     'bi-cup-straw',    'Sizes'],
        ['offers.php',    'bi-tag-heart',    'Offers'],
        ['customers.php', 'bi-people',       'Customers'],
    ];
    // Add Users link for administrators only
    if (isAdmin()) {
        $navItems[] = ['users.php', 'bi-person-gear', 'Users'];
    }
    echo '<aside class="admin-sidebar"><div class="brand"><div class="d-flex align-items-center gap-2"><span style="font-size:1.8rem;">🔔</span><span>ChimeWorks</span></div><div style="font-size:0.72rem;opacity:0.7;">Admin Panel</div></div><nav>';
    foreach ($navItems as [$href, $icon, $label]) {
        $active = ($href === $activeLink) ? 'active' : '';
        echo "<a href=\"{$href}\" class=\"nav-link {$active}\"><i class=\"bi {$icon}\"></i> {$label}</a>";
    }
    echo '<hr style="border-color:rgba(255,255,255,0.2);margin:0.5rem 1rem;">';
    echo '<a href="../logout.php" class="nav-link text-warning"><i class="bi bi-box-arrow-right"></i> Logout</a>';
    echo '</nav></aside>';
    echo '<main class="admin-main">';
}

function adminPageFooter() {
    echo '</main><script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.2/js/bootstrap.bundle.min.js"></script></body></html>';
}
?>

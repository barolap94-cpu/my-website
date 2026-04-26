<?php
// admin/includes/admin_layout.php
// Call open_admin_layout() at top, close_admin_layout() at bottom of every admin page

function open_admin_layout(string $activeLink = '', string $title = 'Admin — ChimeWorks'): void {
    global $pdo;
    $theme = getTheme();
    $dark  = $theme === 'dark' ? 'dark-mode' : '';
    $pending = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE status='pending'")->fetchColumn();
    $links = [
        ['dashboard.php', 'bi-speedometer2',   'Dashboard'],
        ['orders.php',    'bi-bag-check',       'Orders'],
        ['products.php',  'bi-grid-3x3-gap',    'Products'],
        ['flavors.php',   'bi-palette',         'Flavors'],
        ['toppings.php',  'bi-stars',           'Toppings'],
        ['sizes.php',     'bi-cup-straw',       'Sizes'],
        ['offers.php',    'bi-tag-heart',       'Special Offers'],
        ['customers.php', 'bi-people',          'Customers'],
    ];
    // Add Users link for administrators only
    if (isAdmin()) {
        $links[] = ['users.php', 'bi-person-gear', 'Users'];
    }
    echo <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>{$title}</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.2/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-icons/1.11.3/font/bootstrap-icons.min.css">
<link rel="stylesheet" href="../css/style.css">
</head>
<body class="{$dark}">
<div class="bg-bubbles" aria-hidden="true">
HTML;
    for ($i = 0; $i < 8; $i++) echo '<span></span>';
    echo '</div>';

    // Sidebar
    echo '<aside class="admin-sidebar"><div class="brand"><div class="d-flex align-items-center gap-2"><span style="font-size:1.8rem;display:inline-block;animation:bellRing 3s ease-in-out infinite;transform-origin:50% 0">🔔</span><span>ChimeWorks</span></div><div style="font-size:.72rem;opacity:.7;margin-top:2px">Admin Panel</div></div><nav>';
    foreach ($links as [$href, $icon, $label]) {
        $active = ($href === $activeLink) ? 'active' : '';
        $badge  = ($href === 'orders.php' && $pending > 0) ? " <span class='badge bg-warning text-dark ms-auto' style='font-size:.65rem'>$pending</span>" : '';
        echo "<a href='{$href}' class='nav-link {$active}'><i class='bi {$icon}'></i> {$label}{$badge}</a>";
    }
    $viewShopActive = $activeLink === 'view_shop.php' ? 'active' : '';
    echo "<a href='view_shop.php' class='nav-link {$viewShopActive}'><i class='bi bi-eye'></i> View Shop</a>";
    echo "<hr style='border-color:rgba(255,255,255,.2);margin:.5rem 1rem'>";
    $tUrl = '../toggle_theme.php?redirect=' . urlencode('admin/' . $activeLink);
    $tLabel = $theme === 'dark' ? '<i class="bi bi-sun-fill"></i> Light Mode' : '<i class="bi bi-moon-fill"></i> Dark Mode';
    echo "<a href='{$tUrl}' class='nav-link'>{$tLabel}</a>";
    echo "<div style='margin-top:auto;padding:1rem;border-top:1px solid rgba(255,255,255,.2)'>";
    echo "<a href='../logout.php' class='nav-link' style='color:#fff!important;background:#dc3545;border-radius:8px;text-align:center;display:block;padding:.75rem!important'><i class='bi bi-box-arrow-right'></i> Logout</a>";
    echo "</div>";
    echo '</nav></aside>';
    echo '<main class="admin-main">';
}

function close_admin_layout(): void {
    echo '</main>';
    echo '<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.2/js/bootstrap.bundle.min.js"></script>';
    // Chart.js only loaded when needed
    echo '</body></html>';
}

// Generic CRUD flash
function admin_flash(): void {
    if (!isset($_SESSION['flash'])) return;
    $f = $_SESSION['flash']; unset($_SESSION['flash']);
    $icon = str_starts_with($f['type'],'success') ? 'bi-check-circle-fill' : 'bi-x-circle-fill';
    echo "<div class='alert alert-{$f['type']} cw-alert d-flex align-items-center gap-2 mb-3'>
            <i class='bi {$icon}'></i><span>" . htmlspecialchars($f['msg'], ENT_QUOTES) . "</span></div>";
}

// Reusable simple CRUD table for items with name + optional price
function simple_crud_table(array $rows, string $entity, array $cols = ['name'], bool $has_price = false, bool $has_status = true): void {
    echo "<div class='table-responsive cw-table rounded'><table class='table mb-0'><thead><tr>";
    foreach ($cols as $c) echo "<th>" . ucfirst($c) . "</th>";
    if ($has_price) echo "<th>Price (&#8369;)</th>";
    if ($has_status) echo "<th>Status</th>";
    echo "<th>Actions</th></tr></thead><tbody>";

    foreach ($rows as $row) {
        echo "<form method='POST' class='d-contents'><input type='hidden' name='action' value='update'><input type='hidden' name='id' value='{$row['id']}'><tr>";
        foreach ($cols as $c) {
            echo "<td><input type='text' name='{$c}' value='" . htmlspecialchars($row[$c] ?? '', ENT_QUOTES) . "' class='form-control form-control-sm' required></td>";
        }
        if ($has_price) echo "<td><input type='number' name='price' value='{$row['price']}' step='0.01' min='0' class='form-control form-control-sm' style='width:100px' required></td>";
        if ($has_status) {
            $sel = $row['is_active'] ? "selected" : "";
            $nsel= !$row['is_active'] ? "selected" : "";
            echo "<td><select name='is_active' class='form-select form-select-sm' style='width:95px'><option value='1' $sel>Active</option><option value='0' $nsel>Hidden</option></select></td>";
        }
        echo "<td class='d-flex gap-1'><button type='submit' class='btn btn-sm btn-cw'><i class='bi bi-save'></i></button></form>";
        echo "<form method='POST' onsubmit=\"return confirm('Delete?')\"><input type='hidden' name='action' value='delete'><input type='hidden' name='id' value='{$row['id']}'><button type='submit' class='btn btn-sm btn-outline-danger'><i class='bi bi-trash3'></i></button></form>";
        echo "</td></tr>";
    }
    echo "</tbody></table></div>";
}

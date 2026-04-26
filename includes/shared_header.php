<?php
// shared_header.php
$theme      = getTheme();
$themeClass = $theme === 'dark' ? 'dark-mode' : '';
$toggleUrl  = 'toggle_theme.php?redirect=' . urlencode($_SERVER['REQUEST_URI']);

$cartCount = 0;
if (isset($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $ci) $cartCount += max(1, intval($ci['quantity'] ?? 1));
}

$currentPage = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= clean($pageTitle ?? 'ChimeWorks Creamery') ?></title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.2/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-icons/1.11.3/font/bootstrap-icons.min.css">
<link rel="stylesheet" href="css/style.css">
</head>
<body class="<?= $themeClass ?>">

<!-- Animated background bubbles -->
<div class="bg-bubbles" aria-hidden="true">
  <?php for ($i = 0; $i < 12; $i++) echo '<span></span>'; ?>
</div>

<!-- ═══ TOP NAVBAR ═══════════════════════════════════════════════════════ -->
<nav class="navbar navbar-expand-lg cw-navbar sticky-top">
  <div class="container-fluid px-3">

    <a class="navbar-brand d-flex align-items-center gap-2" href="index.php">
      <span class="bell-logo" role="img" aria-label="ChimeWorks Bell">🔔</span>
      <span class="brand-text">ChimeWorks<span class="brand-accent"> Creamery</span></span>
    </a>

    <!-- Right side of navbar: theme + cart + toggler -->
    <div class="d-flex align-items-center gap-2 ms-auto order-lg-last">
      <a href="<?= $toggleUrl ?>" class="btn btn-sm theme-toggle-btn" title="Switch theme">
        <?php if ($theme === 'dark'): ?>
          <i class="bi bi-sun-fill"></i>
          <span class="d-none d-sm-inline">Vanilla Mode</span>
        <?php else: ?>
          <i class="bi bi-moon-fill"></i>
          <span class="d-none d-sm-inline">Chocolate Mode</span>
        <?php endif; ?>
      </a>

      <?php if (isLoggedIn() && isCustomer()): ?>
        <a href="cart.php" class="btn btn-sm btn-cw position-relative" title="Your cart">
          <i class="bi bi-basket3-fill"></i>
          <?php if ($cartCount > 0): ?>
            <span class="cart-badge"><?= $cartCount ?></span>
          <?php endif; ?>
        </a>
      <?php endif; ?>

      <button class="navbar-toggler border-0" type="button"
              data-bs-toggle="collapse" data-bs-target="#mainNav"
              aria-controls="mainNav" aria-expanded="false" aria-label="Toggle navigation">
        <span class="navbar-toggler-icon"></span>
      </button>
    </div>

    <div class="collapse navbar-collapse" id="mainNav">
      <ul class="navbar-nav me-auto align-items-lg-center gap-1 mt-2 mt-lg-0">
        <li class="nav-item">
          <a class="nav-link <?= $currentPage === 'index.php' ? 'active' : '' ?>" href="index.php">
            <i class="bi bi-house-heart-fill"></i> Home
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link <?= $currentPage === 'menu.php' ? 'active' : '' ?>" href="menu.php">
            <i class="bi bi-grid-3x3-gap-fill"></i> Menu
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link <?= $currentPage === 'offers.php' ? 'active' : '' ?>" href="offers.php">
            <i class="bi bi-tag-heart-fill"></i> Special Offers
          </a>
        </li>
        <?php if (isLoggedIn() && isCustomer()): ?>
          <li class="nav-item">
            <a class="nav-link <?= $currentPage === 'orders.php' ? 'active' : '' ?>" href="orders.php">
              <i class="bi bi-clock-history"></i> My Orders
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link <?= $currentPage === 'profile.php' ? 'active' : '' ?>" href="profile.php">
              <i class="bi bi-person-circle"></i>
              <?= clean($_SESSION['full_name'] ?? 'Account') ?>
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link text-danger" href="logout.php">
              <i class="bi bi-box-arrow-right"></i> Sign Out
            </a>
          </li>
        <?php elseif (!isLoggedIn()): ?>
          <li class="nav-item">
            <a class="nav-link" href="login.php">
              <i class="bi bi-box-arrow-in-right"></i> Sign In
            </a>
          </li>
          <li class="nav-item">
            <a class="btn btn-cw btn-sm ms-1" href="register.php">
              <i class="bi bi-person-plus-fill"></i> Register
            </a>
          </li>
        <?php endif; ?>
      </ul>
    </div>

  </div>
</nav>

<?php if (isLoggedIn() && isCustomer()): ?>
<!-- ═══ CUSTOMER LAYOUT: Sidebar + Content ═══════════════════════════════ -->
<div class="d-flex" style="min-height:calc(100vh - 62px);">

  <!-- Customer Sidebar -->
  <aside class="customer-sidebar d-none d-lg-flex flex-column">
    <div class="cs-profile">
      <div class="cs-avatar">
        <i class="bi bi-person-circle"></i>
      </div>
      <div class="cs-name"><?= clean($_SESSION['full_name'] ?? '') ?></div>
      <div class="cs-role">
        <i class="bi bi-patch-check-fill" style="color:#FFD700;"></i> Verified Customer
      </div>
    </div>

    <nav class="cs-nav flex-grow-1">
      <a href="menu.php" class="cs-link <?= $currentPage === 'menu.php' ? 'active' : '' ?>">
        <i class="bi bi-grid-3x3-gap-fill"></i> Browse Menu
      </a>
      <a href="offers.php" class="cs-link <?= $currentPage === 'offers.php' ? 'active' : '' ?>">
        <i class="bi bi-tag-heart-fill"></i> Special Offers
      </a>
      <a href="cart.php" class="cs-link <?= $currentPage === 'cart.php' ? 'active' : '' ?>">
        <i class="bi bi-basket3-fill"></i>
        <span class="flex-grow-1">My Cart</span>
        <?php if ($cartCount > 0): ?>
          <span class="badge rounded-pill" style="background:var(--primary);color:#fff;font-size:0.7rem;">
            <?= $cartCount ?>
          </span>
        <?php endif; ?>
      </a>
      <a href="orders.php" class="cs-link <?= $currentPage === 'orders.php' ? 'active' : '' ?>">
        <i class="bi bi-clock-history"></i> Order History
      </a>
      <a href="profile.php" class="cs-link <?= $currentPage === 'profile.php' ? 'active' : '' ?>">
        <i class="bi bi-person-gear"></i> My Profile
      </a>
    </nav>

    <div class="cs-footer">
      <a href="logout.php" class="cs-link"
         style="color:#e74c3c;"
         onclick="return confirm('Are you sure you want to sign out?')">
        <i class="bi bi-box-arrow-right"></i> Sign Out
      </a>
    </div>
  </aside>

  <!-- Page Content -->
  <div class="cs-content flex-grow-1">
    <div class="container-lg py-4 px-3 px-lg-4">
      <?php showFlash(); ?>

<?php else: ?>
<!-- ═══ PUBLIC LAYOUT: Full-width container ══════════════════════════════ -->
<div class="container py-4">
  <?php showFlash(); ?>
<?php endif; ?>

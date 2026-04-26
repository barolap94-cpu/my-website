<?php
// includes/navbar.php
$theme      = getTheme();
$isCustomer = isLoggedIn() && isCustomer();
$cc         = cartCount();
$cur        = basename($_SERVER['PHP_SELF']);
$toggle     = 'toggle_theme.php?redirect=' . urlencode($_SERVER['REQUEST_URI']);
?>
<nav class="navbar navbar-expand-lg cw-navbar sticky-top">
  <div class="container-fluid px-3">
    <a class="navbar-brand d-flex align-items-center gap-2" href="index.php">
      <span class="bell-logo">🔔</span>
      <span class="brand-text">ChimeWorks<span class="brand-accent"> Creamery</span></span>
    </a>
    <div class="d-flex align-items-center gap-2 ms-auto order-lg-last">
      <a href="<?= $toggle ?>" class="btn btn-sm theme-toggle-btn" title="Switch theme">
        <?= $theme==='dark' ? '<i class="bi bi-sun-fill"></i> <span class="d-none d-sm-inline">Vanilla</span>' : '<i class="bi bi-moon-fill"></i> <span class="d-none d-sm-inline">Chocolate</span>' ?>
      </a>
      <?php if ($isCustomer): ?>
        <a href="cart.php" class="btn btn-sm btn-cw position-relative" title="Cart">
          <i class="bi bi-basket3-fill"></i>
          <?php if ($cc > 0): ?><span class="cart-badge"><?= $cc ?></span><?php endif; ?>
        </a>
      <?php endif; ?>
      <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav">
        <span class="navbar-toggler-icon"></span>
      </button>
    </div>
    <div class="collapse navbar-collapse" id="mainNav">
      <ul class="navbar-nav me-auto align-items-lg-center gap-1 mt-2 mt-lg-0">
        <li class="nav-item"><a class="nav-link <?= $cur==='index.php'?'active':'' ?>" href="index.php"><i class="bi bi-house-heart-fill"></i> Home</a></li>
        <li class="nav-item"><a class="nav-link <?= $cur==='menu.php'?'active':'' ?>" href="menu.php"><i class="bi bi-grid-3x3-gap-fill"></i> Menu</a></li>
        <li class="nav-item"><a class="nav-link <?= $cur==='offers.php'?'active':'' ?>" href="offers.php"><i class="bi bi-tag-heart-fill"></i> Special Offers</a></li>
        <?php if (isLoggedIn() && isAdmin()): ?>
          <li class="nav-item"><a class="nav-link bg-warning text-dark rounded px-2" href="admin/dashboard.php"><i class="bi bi-speedometer2"></i> Admin Dashboard</a></li>
        <?php endif; ?>
        <?php if (isLoggedIn() && isStaff()): ?>
          <li class="nav-item"><a class="nav-link bg-info text-white rounded px-2" href="admin/staff_dashboard.php"><i class="bi bi-speedometer2"></i> Staff Dashboard</a></li>
        <?php endif; ?>
        <?php if (isLoggedIn() && isCustomer()): ?>
          <li class="nav-item"><a class="nav-link <?= $cur==='orders.php'?'active':'' ?>" href="orders.php"><i class="bi bi-clock-history"></i> My Orders</a></li>
          <li class="nav-item"><a class="nav-link <?= $cur==='profile.php'?'active':'' ?>" href="profile.php"><i class="bi bi-person-circle"></i> <?= clean($_SESSION['full_name']??'Account') ?></a></li>
          <li class="nav-item"><a class="nav-link text-danger" href="logout.php"><i class="bi bi-box-arrow-right"></i> Sign Out</a></li>
        <?php elseif (!isLoggedIn()): ?>
          <li class="nav-item"><a class="nav-link" href="login.php"><i class="bi bi-box-arrow-in-right"></i> Sign In</a></li>
          <li class="nav-item"><a class="btn btn-cw btn-sm ms-1" href="register.php"><i class="bi bi-person-plus-fill"></i> Register</a></li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</nav>

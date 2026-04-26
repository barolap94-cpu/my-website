<?php
$currentPage = basename($_SERVER['PHP_SELF'], '.php');
$base = '/chimeworks_creamery/';
// Detect depth
$depth = (strpos($_SERVER['PHP_SELF'], '/pages/') !== false) ? '../' : '';
?>
<nav class="sidebar" id="sidebar">
  <div class="sidebar-logo">
    <div class="logo-icon">🍦</div>
    <div>
      <div class="logo-name">ScoopDelight</div>
      <div class="logo-sub">POS System</div>
    </div>
  </div>

  <div class="sidebar-user">
    <div class="user-avatar"><?= strtoupper(substr($_SESSION['username'], 0, 1)) ?></div>
    <div style="min-width:0">
      <div class="user-name"><?= htmlspecialchars($_SESSION['full_name']) ?></div>
      <div class="user-role <?= $_SESSION['role'] ?>"><?= ucfirst($_SESSION['role']) ?></div>
    </div>
  </div>

  <ul class="nav-links">
    <?php if ($_SESSION['role'] === 'admin'): ?>
    <li>
      <a href="<?= $depth ?>dashboard.php" class="nav-link <?= $currentPage === 'dashboard' ? 'active' : '' ?>">
        <span class="nav-icon">📊</span> Dashboard
      </a>
    </li>
    <?php endif; ?>
    <li>
      <a href="<?= $depth ?>pos.php" class="nav-link <?= $currentPage === 'pos' ? 'active' : '' ?>">
        <span class="nav-icon">🛒</span> Point of Sale
      </a>
    </li>
    <?php if ($_SESSION['role'] === 'admin'): ?>
    <li>
      <a href="<?= $depth ?>products.php" class="nav-link <?= $currentPage === 'products' ? 'active' : '' ?>">
        <span class="nav-icon">🍨</span> Products
      </a>
    </li>
    <li>
      <a href="<?= $depth ?>reports.php" class="nav-link <?= $currentPage === 'reports' ? 'active' : '' ?>">
        <span class="nav-icon">📈</span> Reports
      </a>
    </li>
    <?php endif; ?>
  </ul>

  <div class="sidebar-footer">
    <a href="<?= $depth ?>../logout.php" class="logout-btn">
      <span class="nav-icon">🚪</span> Sign Out
    </a>
  </div>
</nav>
<div class="sidebar-overlay" id="sidebarOverlay" onclick="closeSidebar()"></div>
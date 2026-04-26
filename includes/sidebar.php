<?php
// includes/sidebar.php — customer left sidebar, excluded from index.php
$cc  = cartCount();
$cur = basename($_SERVER['PHP_SELF']);
?>
<aside class="customer-sidebar d-none d-lg-flex flex-column">
  <div class="cs-profile">
    <div class="cs-avatar"><i class="bi bi-person-circle"></i></div>
    <div class="cs-name"><?= clean($_SESSION['full_name']??'') ?></div>
    <div class="cs-role"><i class="bi bi-patch-check-fill" style="color:#FFD700"></i> Verified Customer</div>
  </div>
  <nav class="cs-nav flex-grow-1">
    <a href="menu.php"   class="cs-link <?= $cur==='menu.php'?'active':'' ?>"><i class="bi bi-grid-3x3-gap-fill"></i> Browse Menu</a>
    <a href="offers.php" class="cs-link <?= $cur==='offers.php'?'active':'' ?>"><i class="bi bi-tag-heart-fill"></i> Special Offers</a>
    <a href="cart.php"   class="cs-link <?= $cur==='cart.php'?'active':'' ?>">
      <i class="bi bi-basket3-fill"></i> <span class="flex-grow-1">My Cart</span>
      <?php if ($cc > 0): ?><span class="badge rounded-pill" style="background:var(--primary);color:#fff;font-size:.7rem"><?= $cc ?></span><?php endif; ?>
    </a>
    <a href="orders.php"  class="cs-link <?= $cur==='orders.php'?'active':'' ?>"><i class="bi bi-clock-history"></i> Order History</a>
    <a href="profile.php" class="cs-link <?= $cur==='profile.php'?'active':'' ?>"><i class="bi bi-person-gear"></i> My Profile</a>
  </nav>
  <div class="cs-footer">
    <a href="logout.php" class="cs-link" style="color:#e74c3c" onclick="return confirm('Sign out?')">
      <i class="bi bi-box-arrow-right"></i> Sign Out
    </a>
  </div>
</aside>

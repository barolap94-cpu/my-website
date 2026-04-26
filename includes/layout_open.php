<?php
// includes/layout_open.php — opens sidebar layout for customer pages (NOT index)
// Usage: include after config + head + navbar, inside a page-wrapper
?>
<div class="page-wrapper">
  <div class="sidebar-layout flex-grow-1">
    <?php if (isLoggedIn() && isCustomer()) include 'sidebar.php'; ?>
    <div class="main-content">
      <?php showFlash(); ?>

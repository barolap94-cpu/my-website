<?php // shared_footer.php — closes layout opened by shared_header.php ?>

    </div><!-- /cs-content or /container -->
  <?php if (isLoggedIn() && isCustomer()): ?>
  </div><!-- /d-flex sidebar+content wrapper -->
  <?php else: ?>
  </div><!-- /container -->
  <?php endif; ?>

<footer class="cw-footer mt-5 py-4">
  <div class="container">
    <div class="row g-4">
      <div class="col-md-4">
        <div class="d-flex align-items-center gap-2 mb-2">
          <span style="font-size:1.8rem;">🔔</span>
          <span class="fw-bold fs-5">ChimeWorks Creamery</span>
        </div>
        <p class="small opacity-75 mb-0">
          Every scoop rings with joy. Premium artisan ice cream crafted with care
          in the heart of Metro Manila, Philippines.
        </p>
      </div>
      <div class="col-md-3">
        <h6 class="fw-bold mb-3">
          <i class="bi bi-link-45deg"></i> Quick Links
        </h6>
        <ul class="list-unstyled small mb-0">
          <li><a href="index.php"  class="footer-link"><i class="bi bi-chevron-right"></i> Home</a></li>
          <li><a href="menu.php"   class="footer-link"><i class="bi bi-chevron-right"></i> Full Menu</a></li>
          <li><a href="offers.php" class="footer-link"><i class="bi bi-chevron-right"></i> Special Offers</a></li>
          <?php if (isLoggedIn() && isCustomer()): ?>
            <li><a href="orders.php"  class="footer-link"><i class="bi bi-chevron-right"></i> My Orders</a></li>
            <li><a href="profile.php" class="footer-link"><i class="bi bi-chevron-right"></i> My Profile</a></li>
          <?php else: ?>
            <li><a href="login.php"    class="footer-link"><i class="bi bi-chevron-right"></i> Sign In</a></li>
            <li><a href="register.php" class="footer-link"><i class="bi bi-chevron-right"></i> Register</a></li>
          <?php endif; ?>
        </ul>
      </div>
      <div class="col-md-5">
        <h6 class="fw-bold mb-3">
          <i class="bi bi-envelope-heart-fill"></i> Contact &amp; Hours
        </h6>
        <p class="small opacity-75 mb-1">
          <i class="bi bi-geo-alt-fill"></i> 123 Sundae Street, Quezon City, Metro Manila
        </p>
        <p class="small opacity-75 mb-1">
          <i class="bi bi-telephone-fill"></i> +63 917 123 4567
        </p>
        <p class="small opacity-75 mb-1">
          <i class="bi bi-envelope-fill"></i> hello@chimeworks.ph
        </p>
        <p class="small opacity-75 mb-2">
          <i class="bi bi-clock-fill"></i> Monday – Sunday &nbsp;|&nbsp; 10:00 AM – 10:00 PM
        </p>
        <div class="d-flex gap-3 mt-1">
          <a href="#" class="footer-social" title="Facebook">
            <i class="bi bi-facebook fs-5"></i>
          </a>
          <a href="#" class="footer-social" title="Instagram">
            <i class="bi bi-instagram fs-5"></i>
          </a>
          <a href="#" class="footer-social" title="TikTok">
            <i class="bi bi-tiktok fs-5"></i>
          </a>
        </div>
      </div>
    </div>

    <hr class="opacity-25 mt-4">
    <p class="text-center small opacity-50 mb-0">
      &copy; <?= date('Y') ?> ChimeWorks Creamery. All rights reserved.
      Made with <i class="bi bi-heart-fill" style="color:#F06292;"></i> in the Philippines.
    </p>
  </div>
</footer>

<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.2/js/bootstrap.bundle.min.js"></script>
</body>
</html>

<?php // includes/footer.php ?>
<footer class="cw-footer mt-auto py-4">
  <div class="container">
    <div class="row g-4">
      <div class="col-md-4">
        <div class="d-flex align-items-center gap-2 mb-2">
          <span style="font-size:1.8rem">🔔</span>
          <span class="fw-bold fs-5">ChimeWorks Creamery</span>
        </div>
        <p class="small opacity-75 mb-0">Every scoop rings with joy. Premium artisan ice cream crafted with care in Metro Manila, Philippines.</p>
      </div>
      <div class="col-md-3">
        <h6 class="fw-bold mb-3"><i class="bi bi-link-45deg"></i> Quick Links</h6>
        <ul class="list-unstyled small mb-0">
          <?php $links=[['index.php','bi-house-heart-fill','Home'],['menu.php','bi-grid-3x3-gap-fill','Full Menu'],['offers.php','bi-tag-heart-fill','Special Offers']];
          if (isLoggedIn()&&isCustomer()) { $links[]=array('orders.php','bi-clock-history','My Orders'); $links[]=array('profile.php','bi-person-gear','My Profile'); }
          else { $links[]=array('login.php','bi-box-arrow-in-right','Sign In'); $links[]=array('register.php','bi-person-plus-fill','Register'); }
          foreach($links as [$h,$i,$l]): ?>
            <li><a href="<?= $h ?>" class="footer-link"><i class="bi <?= $i ?>"></i> <?= $l ?></a></li>
          <?php endforeach; ?>
        </ul>
      </div>
      <div class="col-md-5">
        <h6 class="fw-bold mb-3"><i class="bi bi-envelope-heart-fill"></i> Contact &amp; Hours</h6>
        <p class="small opacity-75 mb-1"><i class="bi bi-geo-alt-fill"></i> 123 Sundae Street, Quezon City, Metro Manila</p>
        <p class="small opacity-75 mb-1"><i class="bi bi-telephone-fill"></i> +63 917 123 4567</p>
        <p class="small opacity-75 mb-1"><i class="bi bi-envelope-fill"></i> hello@chimeworks.ph</p>
        <p class="small opacity-75 mb-2"><i class="bi bi-clock-fill"></i> Monday – Sunday &nbsp;|&nbsp; 10:00 AM – 10:00 PM</p>
        <div class="d-flex gap-3">
          <a href="#" class="footer-social" title="Facebook"><i class="bi bi-facebook fs-5"></i></a>
          <a href="#" class="footer-social" title="Instagram"><i class="bi bi-instagram fs-5"></i></a>
          <a href="#" class="footer-social" title="TikTok"><i class="bi bi-tiktok fs-5"></i></a>
        </div>
      </div>
    </div>
    <hr class="opacity-25 mt-4">
    <p class="text-center small opacity-50 mb-0">&copy; <?= date('Y') ?> ChimeWorks Creamery. All rights reserved. Made with <i class="bi bi-heart-fill" style="color:#F06292"></i> in the Philippines.</p>
  </div>
</footer>
<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.2/js/bootstrap.bundle.min.js"></script>
</body></html>

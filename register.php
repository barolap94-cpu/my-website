<?php
require_once 'config.php';
if (isLoggedIn()) { header('Location: index.php'); exit; }
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $u  = trim($_POST['username']  ?? '');
    $fn = trim($_POST['full_name'] ?? '');
    $em = trim($_POST['email']     ?? '');
    $ph = trim($_POST['phone']     ?? '');
    $ad = trim($_POST['address']   ?? '');
    $p  = $_POST['password']  ?? '';
    $p2 = $_POST['password2'] ?? '';

    if (strlen($u) < 4)                      $errors[] = 'Username must be at least 4 characters long.';
    elseif (!preg_match('/^[a-zA-Z0-9_]+$/',$u)) $errors[] = 'Username may only contain letters, numbers, and underscores.';
    if (!$fn)                                $errors[] = 'Full name is required.';
    if ($em && !filter_var($em,FILTER_VALIDATE_EMAIL)) $errors[] = 'Please enter a valid email address.';
    if (strlen($p) < 8)                      $errors[] = 'Password must be at least 8 characters long.';
    if ($p !== $p2)                          $errors[] = 'The passwords you entered do not match.';

    if (!$errors) {
        if ($pdo->prepare("SELECT id FROM users WHERE username=?")->execute([$u]) && $pdo->query("SELECT id FROM users WHERE username='".addslashes($u)."'")->fetch()) {
            $errors[] = 'That username is already taken. Please choose a different one.';
        }
        // cleaner check:
        $chk = $pdo->prepare("SELECT id FROM users WHERE username=?"); $chk->execute([$u]);
        if ($chk->fetch()) $errors[] = 'That username is already taken.';
        if ($em) { $chk2 = $pdo->prepare("SELECT id FROM users WHERE email=?"); $chk2->execute([$em]); if ($chk2->fetch()) $errors[] = 'An account with that email address already exists.'; }
    }
    if (!$errors) {
        $pdo->prepare("INSERT INTO users (username,password,full_name,email,phone,address,role) VALUES (?,?,?,?,?,?,'customer')")
            ->execute([$u, $p, $fn, $em?:null, $ph, $ad]);
        setFlash('success','Your account has been created successfully. You may now sign in.');
        header('Location: login.php'); exit;
    }
}
$pageTitle = 'Create Account — ChimeWorks Creamery';
$theme     = getTheme();
include 'includes/head.php';
?>
<!-- Video Background -->
<div class="video-background">
  <video autoplay muted loop playsinline>
    <source src="video/background.mp4" type="video/mp4">
  </video>
  <div class="video-overlay"></div>
</div>

<style>
.video-background{position:fixed;top:0;left:0;width:100%;height:100%;z-index:0;overflow:hidden}
.video-background video{position:absolute;top:50%;left:50%;min-width:100%;min-height:100%;width:auto;height:auto;transform:translate(-50%,-50%);object-fit:cover;z-index:0}
.video-overlay{position:absolute;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,.3);z-index:1}
.login-page{position:relative;z-index:2}
.login-left{background:transparent!important;position:relative;z-index:2}
.login-right{position:relative;z-index:2}
</style>

<div class="login-page">
  <!-- Left Side - Branding -->
  <div class="login-left">
    <div class="login-branding">
      <h1 class="brand-title">CHIMEWORKS CREAMERY</h1>
      <p class="brand-tagline">Handcrafted premium ice cream made with the finest natural ingredients.<br>Customise your perfect scoop and have it delivered fresh to your door.</p>
    </div>
  </div>

  <!-- Right Side - Register Form -->
  <div class="login-right" style="width:100%;max-width:480px;position:relative">
    <!-- Dark Mode Toggle - Top Right -->
    <div style="position:absolute;top:1rem;right:1rem;z-index:10">
      <a href="toggle_theme.php?redirect=register.php" class="btn btn-sm" style="background:rgba(240,98,146,.15);border:1px solid rgba(240,98,146,.3);color:var(--primary);border-radius:20px;padding:.4rem .8rem;font-size:.8rem;font-weight:600">
        <?= $theme==='dark' ? '<i class="bi bi-sun-fill"></i> Light' : '<i class="bi bi-moon-fill"></i> Dark' ?>
      </a>
    </div>

    <div class="login-card" style="margin-top:2rem">
      <div class="login-header">
        <h1>Create Your Account</h1>
        <p>Join ChimeWorks Creamery and enjoy exclusive perks and easy ordering.</p>
      </div>
      <div class="login-body">
        <?php if ($errors): ?>
          <div class="alert alert-danger cw-alert">
            <div class="d-flex align-items-center gap-2 mb-1"><i class="bi bi-exclamation-triangle-fill"></i><strong>Please correct the following:</strong></div>
            <ul class="mb-0 ps-3"><?php foreach($errors as $e): ?><li><?= clean($e) ?></li><?php endforeach; ?></ul>
          </div>
        <?php endif; ?>

        <form method="POST" novalidate>
          <div class="row g-3">
            <div class="col-12">
              <label class="form-label"><i class="bi bi-person-badge-fill"></i> Full Name <span class="text-danger">*</span></label>
              <div class="input-group"><span class="input-group-text"><i class="bi bi-person"></i></span>
                <input type="text" name="full_name" class="form-control" placeholder="Your complete legal name" value="<?= clean($_POST['full_name']??'') ?>" required></div>
            </div>
            <div class="col-md-6">
              <label class="form-label"><i class="bi bi-at"></i> Username <span class="text-danger">*</span></label>
              <div class="input-group"><span class="input-group-text"><i class="bi bi-at"></i></span>
                <input type="text" name="username" class="form-control" placeholder="Letters, numbers, underscores" value="<?= clean($_POST['username']??'') ?>" required></div>
              <div class="form-text">Minimum 4 characters. This will be your login ID.</div>
            </div>
            <div class="col-md-6">
              <label class="form-label"><i class="bi bi-envelope-fill"></i> Email Address</label>
              <div class="input-group"><span class="input-group-text"><i class="bi bi-envelope"></i></span>
                <input type="email" name="email" class="form-control" placeholder="your@email.com" value="<?= clean($_POST['email']??'') ?>"></div>
            </div>
            <div class="col-md-6">
              <label class="form-label"><i class="bi bi-lock-fill"></i> Password <span class="text-danger">*</span></label>
              <div class="input-group">
                <span class="input-group-text"><i class="bi bi-lock"></i></span>
                <input type="password" id="rpass" name="password" class="form-control" placeholder="Minimum 8 characters" required>
                <button class="btn btn-outline-secondary" type="button" onclick="togglePw('rpass','rpass_icon')" tabindex="-1">
                  <i class="bi bi-eye" id="rpass_icon"></i>
                </button>
              </div>
            </div>
            <div class="col-md-6">
              <label class="form-label"><i class="bi bi-lock-fill"></i> Confirm Password <span class="text-danger">*</span></label>
              <div class="input-group">
                <span class="input-group-text"><i class="bi bi-shield-lock"></i></span>
                <input type="password" id="rpass2" name="password2" class="form-control" placeholder="Re-enter your password" required>
                <button class="btn btn-outline-secondary" type="button" onclick="togglePw('rpass2','rpass2_icon')" tabindex="-1">
                  <i class="bi bi-eye" id="rpass2_icon"></i>
                </button>
              </div>
            </div>
            <div class="col-md-6">
              <label class="form-label"><i class="bi bi-telephone-fill"></i> Mobile Number</label>
              <div class="input-group"><span class="input-group-text"><i class="bi bi-telephone"></i></span>
                <input type="tel" name="phone" class="form-control" placeholder="09XX-XXX-XXXX" value="<?= clean($_POST['phone']??'') ?>"></div>
            </div>
            <div class="col-12">
              <label class="form-label"><i class="bi bi-geo-alt-fill"></i> Default Delivery Address</label>
              <div class="input-group"><span class="input-group-text"><i class="bi bi-house"></i></span>
                <textarea name="address" class="form-control" rows="2" placeholder="Street, Barangay, City, Province"><?= clean($_POST['address']??'') ?></textarea></div>
            </div>
            <div class="col-12">
              <button type="submit" class="btn btn-cw w-100 py-2 d-flex align-items-center justify-content-center gap-2">
                <i class="bi bi-person-check-fill"></i> Create My Account
              </button>
            </div>
          </div>
        </form>
        <hr class="divider-dots mt-4">
        <p class="text-center" style="color:var(--text-muted);font-size:.9rem">
          Already have an account? <a href="login.php" class="fw-bold"><i class="bi bi-box-arrow-in-right"></i> Sign in here</a>
        </p>
      </div>
    </div>
  </div>
</div>
<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.2/js/bootstrap.bundle.min.js"></script>
<script>
function togglePw(id, iconId) {
  var inp = document.getElementById(id), icon = document.getElementById(iconId);
  inp.type = inp.type === 'password' ? 'text' : 'password';
  icon.classList.toggle('bi-eye'); icon.classList.toggle('bi-eye-slash');
}
</script>
</body></html>

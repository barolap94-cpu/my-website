<?php
require_once 'config.php'; requireLogin(); requireCustomer();
$pageTitle='My Profile — ChimeWorks Creamery';
$errors=[]; $u=$pdo->prepare("SELECT * FROM users WHERE id=?"); $u->execute([$_SESSION['user_id']]); $u=$u->fetch();
if($_SERVER['REQUEST_METHOD']==='POST'){
    $fn=trim($_POST['full_name']??''); $em=trim($_POST['email']??''); $ph=trim($_POST['phone']??''); $ad=trim($_POST['address']??'');
    $np=$_POST['new_password']??''; $np2=$_POST['new_password2']??'';
    if(!$fn) $errors[]='Full name cannot be left blank.';
    if($em&&!filter_var($em,FILTER_VALIDATE_EMAIL)) $errors[]='Please enter a valid email address.';
    if($np&&strlen($np)<8) $errors[]='New password must be at least 8 characters.';
    if($np&&$np!==$np2) $errors[]='New passwords do not match.';
    if($em&&!$errors){$ck=$pdo->prepare("SELECT id FROM users WHERE email=? AND id!=?");$ck->execute([$em,$_SESSION['user_id']]);if($ck->fetch())$errors[]='That email is already used by another account.';}
    if(!$errors){
        $pdo->prepare("UPDATE users SET full_name=?,email=?,phone=?,address=? WHERE id=?")->execute([$fn,$em?:null,$ph,$ad,$_SESSION['user_id']]);
        if($np) $pdo->prepare("UPDATE users SET password=? WHERE id=?")->execute([$np,$_SESSION['user_id']]);
        $_SESSION['full_name']=$fn; setFlash('success','Your profile has been updated successfully.'); header('Location: profile.php'); exit;
    }
    $u['full_name']=$fn;$u['email']=$em;$u['phone']=$ph;$u['address']=$ad;
}
$st=$pdo->prepare("SELECT COUNT(*) AS total, COALESCE(SUM(total_amount),0) AS spent FROM orders WHERE user_id=?"); $st->execute([$_SESSION['user_id']]); $st=$st->fetch();
include 'includes/head.php'; include 'includes/navbar.php'; include 'includes/layout_open.php';
?>
<h1 class="section-title mb-1"><i class="bi bi-person-circle" style="color:var(--primary)"></i> My Profile</h1>
<p class="section-subtitle">Manage your account information and delivery preferences</p>
<?php if($errors): ?><div class="alert alert-danger cw-alert"><div class="d-flex align-items-center gap-2 mb-1"><i class="bi bi-exclamation-triangle-fill"></i><strong>Please correct the following:</strong></div><ul class="mb-0 ps-3"><?php foreach($errors as $e): ?><li><?= clean($e) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<div class="row g-3 mb-4">
  <?php foreach([['bi-bag-check-fill',$st['total'],'Total Orders'],['bi-currency-exchange',peso($st['spent']),'Total Spent'],['bi-person-check-fill',ucfirst($u['role']),'Account Type'],['bi-calendar-check-fill',date('M Y',strtotime($u['created_at'])),'Member Since']] as [$ico,$val,$lbl]): ?>
    <div class="col-6 col-md-3"><div class="admin-stat-card text-center"><i class="bi <?=$ico?>" style="font-size:2rem;color:var(--primary)"></i><div class="stat-value mt-1"><?=$val?></div><div class="stat-label"><?=$lbl?></div></div></div>
  <?php endforeach; ?>
</div>
<div class="row g-4">
  <div class="col-lg-8">
    <div class="customizer-box">
      <h5 class="fw-800 mb-4 d-flex align-items-center gap-2"><i class="bi bi-pencil-square" style="color:var(--primary)"></i> Edit Profile</h5>
      <form method="POST" novalidate>
        <div class="row g-3">
          <div class="col-12"><label class="form-label"><i class="bi bi-person-badge-fill"></i> Full Name <span class="text-danger">*</span></label><div class="input-group"><span class="input-group-text"><i class="bi bi-person"></i></span><input type="text" name="full_name" class="form-control" value="<?= clean($u['full_name']) ?>" required></div></div>
          <div class="col-md-6"><label class="form-label">Username <span class="text-muted small">(cannot change)</span></label><div class="input-group"><span class="input-group-text"><i class="bi bi-at"></i></span><input type="text" class="form-control" value="<?= clean($u['username']) ?>" disabled></div></div>
          <div class="col-md-6"><label class="form-label"><i class="bi bi-envelope-fill"></i> Email</label><div class="input-group"><span class="input-group-text"><i class="bi bi-envelope"></i></span><input type="email" name="email" class="form-control" value="<?= clean($u['email']??'') ?>"></div></div>
          <div class="col-md-6"><label class="form-label"><i class="bi bi-telephone-fill"></i> Mobile</label><div class="input-group"><span class="input-group-text"><i class="bi bi-telephone"></i></span><input type="tel" name="phone" class="form-control" value="<?= clean($u['phone']??'') ?>"></div></div>
          <div class="col-12"><label class="form-label"><i class="bi bi-geo-alt-fill"></i> Delivery Address</label><div class="input-group"><span class="input-group-text"><i class="bi bi-house"></i></span><textarea name="address" class="form-control" rows="2"><?= clean($u['address']??'') ?></textarea></div></div>
          <div class="col-md-6">
            <label class="form-label"><i class="bi bi-lock-fill"></i> New Password <span class="text-muted small">(leave blank to keep)</span></label>
            <div class="input-group"><span class="input-group-text"><i class="bi bi-lock"></i></span><input type="password" id="pp1" name="new_password" class="form-control" placeholder="Min 8 characters"><button class="btn btn-outline-secondary" type="button" onclick="togglePw('pp1','pp1i')" tabindex="-1"><i class="bi bi-eye" id="pp1i"></i></button></div>
          </div>
          <div class="col-md-6">
            <label class="form-label"><i class="bi bi-shield-lock-fill"></i> Confirm New Password</label>
            <div class="input-group"><span class="input-group-text"><i class="bi bi-shield-lock"></i></span><input type="password" id="pp2" name="new_password2" class="form-control" placeholder="Re-enter new password"><button class="btn btn-outline-secondary" type="button" onclick="togglePw('pp2','pp2i')" tabindex="-1"><i class="bi bi-eye" id="pp2i"></i></button></div>
          </div>
          <div class="col-12"><button type="submit" class="btn btn-cw px-5 d-flex align-items-center gap-2"><i class="bi bi-save-fill"></i> Save Changes</button></div>
        </div>
      </form>
    </div>
  </div>
  <div class="col-lg-4">
    <div class="cw-card p-3">
      <h6 class="fw-800 mb-3"><i class="bi bi-lightning-charge-fill" style="color:var(--primary)"></i> Quick Actions</h6>
      <div class="d-flex flex-column gap-2">
        <a href="orders.php" class="btn btn-cw-outline d-flex align-items-center gap-2"><i class="bi bi-clock-history"></i> Order History</a>
        <a href="menu.php"   class="btn btn-cw-outline d-flex align-items-center gap-2"><i class="bi bi-grid-3x3-gap-fill"></i> Browse Menu</a>
        <a href="offers.php" class="btn btn-cw-outline d-flex align-items-center gap-2"><i class="bi bi-tag-heart-fill"></i> Special Offers</a>
        <a href="logout.php" class="btn btn-outline-danger d-flex align-items-center gap-2" onclick="return confirm('Sign out?')"><i class="bi bi-box-arrow-right"></i> Sign Out</a>
      </div>
    </div>
  </div>
</div>
<script>function togglePw(id,iconId){var i=document.getElementById(id),ic=document.getElementById(iconId);i.type=i.type==='password'?'text':'password';ic.classList.toggle('bi-eye');ic.classList.toggle('bi-eye-slash');}</script>
<?php include 'includes/layout_close.php'; ?>

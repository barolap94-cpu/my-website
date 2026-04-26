<?php
require_once '../config.php'; requireAdmin(); require_once 'includes/admin_layout.php';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    $a=$_POST['action']??''; $id=intval($_POST['id']??0);
    if($a==='create'){$l=trim($_POST['label']??'');$p=floatval($_POST['price']??0);if($l){$pdo->prepare("INSERT INTO sizes (label,extra_price) VALUES (?,?)")->execute([$l,$p]);setFlash('success','Size added.');}else setFlash('danger','Label required.');}
    elseif($a==='update'){$pdo->prepare("UPDATE sizes SET label=?,extra_price=?,is_active=? WHERE id=?")->execute([trim($_POST['label']??''),floatval($_POST['price']??0),intval($_POST['is_active']??1),$id]);setFlash('success','Updated.');}
    elseif($a==='delete'){$pdo->prepare("DELETE FROM sizes WHERE id=?")->execute([$id]);setFlash('success','Deleted.');}
    header('Location: sizes.php'); exit;
}
$rows=$pdo->query("SELECT id,label,extra_price AS price,is_active FROM sizes ORDER BY extra_price")->fetchAll();
open_admin_layout('sizes.php','Sizes — ChimeWorks Admin'); admin_flash();
?>
<h1 style="font-family:'Poppins',sans-serif;font-weight:800;font-size:1.8rem;color:var(--text)"><i class="bi bi-cup-straw" style="color:var(--primary)"></i> Cup / Cone Sizes</h1>
<p style="color:var(--text-muted)"><?=count($rows)?> size(s)</p>
<div class="admin-chart-card mb-4">
  <h6 class="fw-800 mb-3"><i class="bi bi-plus-circle-fill" style="color:var(--primary)"></i> Add Size</h6>
  <form method="POST" class="row g-3">
    <input type="hidden" name="action" value="create">
    <div class="col-md-5"><label class="form-label">Size Label <span class="text-danger">*</span></label><input type="text" name="label" class="form-control" placeholder='e.g. "Extra Large — 5 Scoops"' required></div>
    <div class="col-md-2"><label class="form-label">Extra Price (&#8369;)</label><input type="number" name="price" class="form-control" step="0.01" min="0" value="0"></div>
    <div class="col-auto align-self-end"><button type="submit" class="btn btn-cw"><i class="bi bi-plus-lg"></i> Add</button></div>
  </form>
</div>
<div class="admin-chart-card"><?php simple_crud_table($rows,'sizes',['label'],true); ?></div>
<?php close_admin_layout(); ?>

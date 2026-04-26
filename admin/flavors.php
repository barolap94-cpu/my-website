<?php
require_once '../config.php'; requireAdmin(); require_once 'includes/admin_layout.php';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    $a=$_POST['action']??''; $id=intval($_POST['id']??0);
    if($a==='create'){$n=trim($_POST['name']??'');if($n){$pdo->prepare("INSERT INTO flavors (name) VALUES (?)")->execute([$n]);setFlash('success',"Flavor '$n' added.");}else setFlash('danger','Name required.');}
    elseif($a==='update'){$pdo->prepare("UPDATE flavors SET name=?,is_active=? WHERE id=?")->execute([trim($_POST['name']??''),intval($_POST['is_active']??1),$id]);setFlash('success','Flavor updated.');}
    elseif($a==='delete'){$pdo->prepare("DELETE FROM flavors WHERE id=?")->execute([$id]);setFlash('success','Deleted.');}
    header('Location: flavors.php'); exit;
}
$rows=$pdo->query("SELECT * FROM flavors ORDER BY name")->fetchAll();
open_admin_layout('flavors.php','Flavors — ChimeWorks Admin'); admin_flash();
?>
<h1 style="font-family:'Poppins',sans-serif;font-weight:800;font-size:1.8rem;color:var(--text)"><i class="bi bi-palette-fill" style="color:var(--primary)"></i> Flavors</h1>
<p style="color:var(--text-muted)"><?=count($rows)?> flavor(s)</p>
<div class="admin-chart-card mb-4">
  <h6 class="fw-800 mb-3"><i class="bi bi-plus-circle-fill" style="color:var(--primary)"></i> Add Flavor</h6>
  <form method="POST" class="row g-3">
    <input type="hidden" name="action" value="create">
    <div class="col-md-5"><label class="form-label">Flavor Name <span class="text-danger">*</span></label><input type="text" name="name" class="form-control" placeholder="e.g. Pandan Swirl" required></div>
    <div class="col-auto align-self-end"><button type="submit" class="btn btn-cw"><i class="bi bi-plus-lg"></i> Add</button></div>
  </form>
</div>
<div class="admin-chart-card"><?php simple_crud_table($rows,'flavors'); ?></div>
<?php close_admin_layout(); ?>

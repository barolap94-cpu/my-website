<?php
require_once '../config.php'; requireAdmin(); require_once 'includes/admin_layout.php';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    $a=$_POST['action']??''; $id=intval($_POST['id']??0);
    if($a==='create'){$n=trim($_POST['name']??'');$p=floatval($_POST['price']??0);if($n){$pdo->prepare("INSERT INTO toppings (name,price) VALUES (?,?)")->execute([$n,$p]);setFlash('success',"Topping '$n' added.");}else setFlash('danger','Name required.');}
    elseif($a==='update'){$pdo->prepare("UPDATE toppings SET name=?,price=?,is_active=? WHERE id=?")->execute([trim($_POST['name']??''),floatval($_POST['price']??0),intval($_POST['is_active']??1),$id]);setFlash('success','Updated.');}
    elseif($a==='delete'){$pdo->prepare("DELETE FROM toppings WHERE id=?")->execute([$id]);setFlash('success','Deleted.');}
    header('Location: toppings.php'); exit;
}
$rows=$pdo->query("SELECT * FROM toppings ORDER BY name")->fetchAll();
open_admin_layout('toppings.php','Toppings — ChimeWorks Admin'); admin_flash();
?>
<h1 style="font-family:'Poppins',sans-serif;font-weight:800;font-size:1.8rem;color:var(--text)"><i class="bi bi-stars" style="color:var(--primary)"></i> Toppings</h1>
<p style="color:var(--text-muted)"><?=count($rows)?> topping(s)</p>
<div class="admin-chart-card mb-4">
  <h6 class="fw-800 mb-3"><i class="bi bi-plus-circle-fill" style="color:var(--primary)"></i> Add Topping</h6>
  <form method="POST" class="row g-3">
    <input type="hidden" name="action" value="create">
    <div class="col-md-4"><label class="form-label">Topping Name <span class="text-danger">*</span></label><input type="text" name="name" class="form-control" placeholder="e.g. Mochi Balls" required></div>
    <div class="col-md-2"><label class="form-label">Price (&#8369;)</label><input type="number" name="price" class="form-control" step="0.01" min="0" value="15" required></div>
    <div class="col-auto align-self-end"><button type="submit" class="btn btn-cw"><i class="bi bi-plus-lg"></i> Add</button></div>
  </form>
</div>
<div class="admin-chart-card"><?php simple_crud_table($rows,'toppings',['name'],true); ?></div>
<?php close_admin_layout(); ?>

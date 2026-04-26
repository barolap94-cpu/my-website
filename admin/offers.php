<?php
require_once '../config.php'; requireAdmin(); require_once 'includes/admin_layout.php';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    $a=$_POST['action']??''; $id=intval($_POST['id']??0);
    if($a==='create'){
        $t=trim($_POST['title']??'');$d=trim($_POST['description']??'');$p=intval($_POST['discount_pct']??0);$v=$_POST['valid_until']??date('Y-12-31');
        if($t&&$p>0){$pdo->prepare("INSERT INTO special_offers (title,description,discount_pct,valid_until) VALUES (?,?,?,?)")->execute([$t,$d,$p,$v]);setFlash('success','Offer added.');}else setFlash('danger','Title and discount % required.');
    }elseif($a==='update'){
        $pdo->prepare("UPDATE special_offers SET title=?,description=?,discount_pct=?,valid_until=?,is_active=? WHERE id=?")
            ->execute([trim($_POST['title']??''),trim($_POST['description']??''),intval($_POST['discount_pct']??0),$_POST['valid_until']??date('Y-12-31'),intval($_POST['is_active']??1),$id]);setFlash('success','Offer updated.');
    }elseif($a==='delete'){$pdo->prepare("DELETE FROM special_offers WHERE id=?")->execute([$id]);setFlash('success','Deleted.');}
    header('Location: offers.php'); exit;
}
$rows=$pdo->query("SELECT * FROM special_offers ORDER BY created_at DESC")->fetchAll();
open_admin_layout('offers.php','Offers — ChimeWorks Admin'); admin_flash();
?>
<h1 style="font-family:'Poppins',sans-serif;font-weight:800;font-size:1.8rem;color:var(--text)"><i class="bi bi-tag-heart-fill" style="color:var(--primary)"></i> Special Offers</h1>
<p style="color:var(--text-muted)"><?=count($rows)?> offer(s)</p>
<div class="admin-chart-card mb-4">
  <h6 class="fw-800 mb-3"><i class="bi bi-plus-circle-fill" style="color:var(--primary)"></i> Add Offer</h6>
  <form method="POST" class="row g-3">
    <input type="hidden" name="action" value="create">
    <div class="col-md-4"><label class="form-label">Title <span class="text-danger">*</span></label><input type="text" name="title" class="form-control" placeholder="e.g. Weekday Special" required></div>
    <div class="col-md-4"><label class="form-label">Description</label><input type="text" name="description" class="form-control" placeholder="Short, clear description"></div>
    <div class="col-md-1"><label class="form-label">Discount %</label><input type="number" name="discount_pct" class="form-control" min="1" max="100" value="10" required></div>
    <div class="col-md-2"><label class="form-label">Valid Until</label><input type="date" name="valid_until" class="form-control" value="<?=date('Y-12-31')?>"></div>
    <div class="col-auto align-self-end"><button type="submit" class="btn btn-cw"><i class="bi bi-plus-lg"></i> Add</button></div>
  </form>
</div>
<div class="admin-chart-card">
  <?php foreach($rows as $r): ?>
    <div class="cw-card p-3 mb-3">
      <form method="POST" class="row g-2 align-items-end">
        <input type="hidden" name="action" value="update"><input type="hidden" name="id" value="<?=$r['id']?>">
        <div class="col-md-3"><label class="form-label fw-700">Title</label><input type="text" name="title" value="<?=clean($r['title'])?>" class="form-control form-control-sm" required></div>
        <div class="col-md-4"><label class="form-label fw-700">Description</label><input type="text" name="description" value="<?=clean($r['description']??'')?>" class="form-control form-control-sm"></div>
        <div class="col-md-1"><label class="form-label fw-700">%</label><input type="number" name="discount_pct" value="<?=$r['discount_pct']?>" min="1" max="100" class="form-control form-control-sm" required></div>
        <div class="col-md-2"><label class="form-label fw-700">Valid Until</label><input type="date" name="valid_until" value="<?=$r['valid_until']?>" class="form-control form-control-sm"></div>
        <div class="col-md-1"><label class="form-label fw-700">Status</label><select name="is_active" class="form-select form-select-sm"><option value="1" <?=$r['is_active']?'selected':''?>>On</option><option value="0" <?=!$r['is_active']?'selected':''?>>Off</option></select></div>
        <div class="col-auto d-flex gap-1 align-self-end">
          <button type="submit" class="btn btn-sm btn-cw"><i class="bi bi-save"></i></button>
        </form>
        <form method="POST" onsubmit="return confirm('Delete?')"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?=$r['id']?>"><button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash3"></i></button></form>
        </div>
    </div>
  <?php endforeach; ?>
  <?php if(!$rows): ?><p style="color:var(--text-muted)">No offers yet. Add one above.</p><?php endif; ?>
</div>
<?php close_admin_layout(); ?>

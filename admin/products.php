<?php
require_once '../config.php';
requireAdmin();
require_once 'includes/admin_layout.php';

function handle_upload(string $field): ?string {
    if (empty($_FILES[$field]['name'])) return null;
    $f = $_FILES[$field];
    $allowed = ['image/jpeg','image/png','image/gif','image/webp'];
    if (!in_array($f['type'], $allowed) || $f['size'] > 3 * 1024 * 1024) return null;
    $ext  = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
    $name = 'product_' . uniqid() . '.' . $ext;
    $dest = dirname(__DIR__) . '/uploads/products/' . $name;
    return move_uploaded_file($f['tmp_name'], $dest) ? 'uploads/products/' . $name : null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $name  = trim($_POST['name']        ?? '');
        $desc  = trim($_POST['description'] ?? '');
        $price = floatval($_POST['base_price'] ?? 0);
        $cat   = $_POST['category'] ?? 'classic';
        if ($name && $price > 0) {
            $img = handle_upload('image');
            $pdo->prepare("INSERT INTO products (name,description,base_price,category,image_path) VALUES (?,?,?,?,?)")
                ->execute([$name,$desc,$price,$cat,$img]);
            setFlash('success', "Product '$name' added.");
        } else { setFlash('danger', 'Name and a valid price are required.'); }

    } elseif ($action === 'update') {
        $id     = intval($_POST['id']);
        $name   = trim($_POST['name']        ?? '');
        $desc   = trim($_POST['description'] ?? '');
        $price  = floatval($_POST['base_price'] ?? 0);
        $cat    = $_POST['category']  ?? 'classic';
        $active = intval($_POST['is_active'] ?? 1);
        $row    = $pdo->prepare("SELECT image_path FROM products WHERE id=?"); $row->execute([$id]); $old = $row->fetchColumn();
        $img    = handle_upload('image_'.$id) ?: $old;
        $pdo->prepare("UPDATE products SET name=?,description=?,base_price=?,category=?,is_active=?,image_path=? WHERE id=?")
            ->execute([$name,$desc,$price,$cat,$active,$img,$id]);
        setFlash('success', "Product updated.");

    } elseif ($action === 'delete') {
        $id  = intval($_POST['id']);
        $row = $pdo->prepare("SELECT image_path FROM products WHERE id=?"); $row->execute([$id]); $img = $row->fetchColumn();
        if ($img && file_exists(dirname(__DIR__).'/'.$img)) unlink(dirname(__DIR__).'/'.$img);
        $pdo->prepare("DELETE FROM products WHERE id=?")->execute([$id]);
        setFlash('success', 'Product removed.');
    }
    header('Location: products.php'); exit;
}

$products = $pdo->query("SELECT * FROM products ORDER BY category,name")->fetchAll();
open_admin_layout('products.php', 'Products — ChimeWorks Admin');
admin_flash();
?>
<h1 style="font-family:'Poppins',sans-serif;font-weight:800;font-size:1.8rem;color:var(--text)">
  <i class="bi bi-grid-3x3-gap-fill" style="color:var(--primary)"></i> Products
</h1>
<p style="color:var(--text-muted)"><?= count($products) ?> product(s)</p>

<!-- Add Product -->
<div class="admin-chart-card mb-4">
  <h6 class="fw-800 mb-3"><i class="bi bi-plus-circle-fill" style="color:var(--primary)"></i> Add New Product</h6>
  <form method="POST" enctype="multipart/form-data" class="row g-3">
    <input type="hidden" name="action" value="create">
    <div class="col-md-4"><label class="form-label">Name <span class="text-danger">*</span></label>
      <input type="text" name="name" class="form-control" placeholder="e.g. Pistachio Royale" required></div>
    <div class="col-md-2"><label class="form-label">Base Price (&#8369;) <span class="text-danger">*</span></label>
      <input type="number" name="base_price" class="form-control" step="0.01" min="1" placeholder="149.00" required></div>
    <div class="col-md-2"><label class="form-label">Category</label>
      <select name="category" class="form-select">
        <option value="classic">Classic</option>
        <option value="seasonal">Seasonal</option>
        <option value="premium">Premium</option>
      </select></div>
    <div class="col-md-4"><label class="form-label">Description</label>
      <input type="text" name="description" class="form-control" placeholder="Short, appealing description"></div>
    <div class="col-md-5"><label class="form-label"><i class="bi bi-image-fill"></i> Product Image <small class="text-muted">(JPG/PNG/WebP, max 3 MB)</small></label>
      <input type="file" name="image" class="form-control" accept="image/*"></div>
    <div class="col-auto align-self-end">
      <button type="submit" class="btn btn-cw"><i class="bi bi-plus-lg"></i> Add Product</button></div>
  </form>
</div>

<!-- Product Cards -->
<div class="row g-4">
  <?php foreach ($products as $p): ?>
    <div class="col-md-6 col-xl-4">
      <div class="cw-card h-100">
        <!-- Image -->
        <div style="height:160px;overflow:hidden;border-radius:var(--radius) var(--radius) 0 0;background:var(--bg2);display:flex;align-items:center;justify-content:center;font-size:3rem">
          <?php if (!empty($p['image_path']) && file_exists(dirname(__DIR__).'/'.$p['image_path'])): ?>
            <img src="../<?= clean($p['image_path']) ?>" alt="" style="width:100%;height:100%;object-fit:cover">
          <?php else: ?>🍦<?php endif; ?>
        </div>
        <div class="p-3">
          <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="id" value="<?= $p['id'] ?>">
            <div class="mb-2"><label class="form-label">Name</label>
              <input type="text" name="name" value="<?= clean($p['name']) ?>" class="form-control form-control-sm" required></div>
            <div class="mb-2"><label class="form-label">Description</label>
              <input type="text" name="description" value="<?= clean($p['description']??'') ?>" class="form-control form-control-sm"></div>
            <div class="row g-2 mb-2">
              <div class="col"><label class="form-label">Price (&#8369;)</label>
                <input type="number" name="base_price" value="<?= $p['base_price'] ?>" step="0.01" min="1" class="form-control form-control-sm" required></div>
              <div class="col"><label class="form-label">Category</label>
                <select name="category" class="form-select form-select-sm">
                  <?php foreach (['classic','seasonal','premium'] as $c): ?>
                    <option value="<?=$c?>" <?=$p['category']===$c?'selected':''?>><?=ucfirst($c)?></option>
                  <?php endforeach; ?>
                </select></div>
              <div class="col"><label class="form-label">Status</label>
                <select name="is_active" class="form-select form-select-sm">
                  <option value="1" <?=$p['is_active']?'selected':''?>>Active</option>
                  <option value="0" <?=!$p['is_active']?'selected':''?>>Hidden</option>
                </select></div>
            </div>
            <div class="mb-3"><label class="form-label"><i class="bi bi-image"></i> Replace Image <small class="text-muted">(leave blank to keep)</small></label>
              <input type="file" name="image_<?= $p['id'] ?>" class="form-control form-control-sm" accept="image/*"></div>
            <button type="submit" class="btn btn-sm btn-cw w-100 mb-2"><i class="bi bi-save-fill"></i> Save Changes</button>
          </form>
          <form method="POST" onsubmit="return confirm('Delete this product?')">
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="id" value="<?= $p['id'] ?>">
            <button type="submit" class="btn btn-sm btn-outline-danger w-100"><i class="bi bi-trash3-fill"></i> Delete</button>
          </form>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
</div>
<?php close_admin_layout(); ?>

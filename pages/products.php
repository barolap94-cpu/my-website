<?php
require_once '../includes/auth.php';
requireAdmin();
require_once '../config/database.php';

$msg = ''; $msgType = '';

// ── HANDLE POST ─────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // ── ADD ────────────────────────────────────────────
    if ($action === 'add') {
        $name   = trim($_POST['name'] ?? '');
        $cat    = (int)($_POST['category_id'] ?? 0);
        $price  = (float)($_POST['price'] ?? 0);
        $stock  = max(0, (int)($_POST['stock'] ?? 0));
        $status = ($_POST['status'] ?? '') === 'available' ? 'available' : 'unavailable';
        $desc   = trim($_POST['description'] ?? '');

        if ($name === '' || $cat === 0 || $price <= 0) {
            $msg = 'Name, category, and a valid price are required.';
            $msgType = 'error';
        } else {
            $imgName = 'default.png';
            if (!empty($_FILES['image']['name']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
                if (in_array($ext, ['jpg','jpeg','png','gif','webp'])) {
                    $newName = 'prod_' . uniqid() . '.' . $ext;
                    $dest    = '../assets/images/products/' . $newName;
                    if (move_uploaded_file($_FILES['image']['tmp_name'], $dest)) {
                        $imgName = $newName;
                    }
                }
            }
            $n = mysqli_real_escape_string($conn, $name);
            $d = mysqli_real_escape_string($conn, $desc);
            $ok = mysqli_query($conn,
                "INSERT INTO products (name,category_id,price,image,status,stock,description)
                 VALUES ('$n',$cat,$price,'$imgName','$status',$stock,'$d')");
            if ($ok) { $msg = 'Product added successfully!'; $msgType = 'success'; }
            else      { $msg = 'Database error: ' . mysqli_error($conn); $msgType = 'error'; }
        }
    }

    // ── EDIT ───────────────────────────────────────────
    if ($action === 'edit') {
        $id     = (int)($_POST['product_id'] ?? 0);
        $name   = trim($_POST['name'] ?? '');
        $cat    = (int)($_POST['category_id'] ?? 0);
        $price  = (float)($_POST['price'] ?? 0);
        $stock  = max(0, (int)($_POST['stock'] ?? 0));
        $status = ($_POST['status'] ?? '') === 'available' ? 'available' : 'unavailable';
        $desc   = trim($_POST['description'] ?? '');

        if ($id <= 0 || $name === '' || $cat === 0 || $price <= 0) {
            $msg = 'All required fields must be filled correctly.';
            $msgType = 'error';
        } else {
            $n = mysqli_real_escape_string($conn, $name);
            $d = mysqli_real_escape_string($conn, $desc);
            $imgSet = '';

            if (!empty($_FILES['image']['name']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
                if (in_array($ext, ['jpg','jpeg','png','gif','webp'])) {
                    $newName = 'prod_' . uniqid() . '.' . $ext;
                    if (move_uploaded_file($_FILES['image']['tmp_name'], '../assets/images/products/' . $newName)) {
                        // Delete old image if not default
                        $old = mysqli_fetch_assoc(mysqli_query($conn, "SELECT image FROM products WHERE id=$id"));
                        if ($old && $old['image'] !== 'default.png') {
                            @unlink('../assets/images/products/' . $old['image']);
                        }
                        $imgSet = ", image='$newName'";
                    }
                }
            }

            $ok = mysqli_query($conn,
                "UPDATE products SET name='$n',category_id=$cat,price=$price,status='$status',stock=$stock,description='$d'$imgSet
                 WHERE id=$id");
            if ($ok) { $msg = 'Product updated!'; $msgType = 'success'; }
            else      { $msg = 'Database error: ' . mysqli_error($conn); $msgType = 'error'; }
        }
    }

    // ── DELETE ─────────────────────────────────────────
    if ($action === 'delete') {
        $id = (int)($_POST['product_id'] ?? 0);
        if ($id > 0) {
            $old = mysqli_fetch_assoc(mysqli_query($conn, "SELECT image FROM products WHERE id=$id"));
            $ok  = mysqli_query($conn, "DELETE FROM products WHERE id=$id");
            if ($ok) {
                if ($old && $old['image'] !== 'default.png') {
                    @unlink('../assets/images/products/' . $old['image']);
                }
                $msg = 'Product deleted.'; $msgType = 'success';
            } else {
                $msg = 'Could not delete: ' . mysqli_error($conn); $msgType = 'error';
            }
        }
    }

    // ── TOGGLE STATUS ───────────────────────────────────
    if ($action === 'toggle') {
        $id  = (int)($_POST['product_id'] ?? 0);
        $cur = $_POST['current_status'] ?? 'available';
        $new = ($cur === 'available') ? 'unavailable' : 'available';
        if ($id > 0) {
            mysqli_query($conn, "UPDATE products SET status='$new' WHERE id=$id");
            $msg = "Status changed to $new."; $msgType = 'success';
        }
    }
}

// ── FETCH ───────────────────────────────────────────────
$catRows = mysqli_query($conn, "SELECT * FROM categories ORDER BY name");
$cats = [];
while ($c = mysqli_fetch_assoc($catRows)) $cats[$c['id']] = $c;

$filterCat = isset($_GET['cat']) ? (int)$_GET['cat'] : 0;
$search    = trim($_GET['q'] ?? '');
$filterSt  = $_GET['st'] ?? '';  // available / unavailable / ''

$where = "WHERE 1=1";
if ($filterCat)    $where .= " AND p.category_id=$filterCat";
if ($search !== '') $where .= " AND p.name LIKE '%" . mysqli_real_escape_string($conn,$search) . "%'";
if ($filterSt !== '') $where .= " AND p.status='" . mysqli_real_escape_string($conn,$filterSt) . "'";

$products = mysqli_query($conn,
    "SELECT p.*, c.name AS cat_name, c.icon AS cat_icon
     FROM products p JOIN categories c ON c.id=p.category_id
     $where ORDER BY p.created_at DESC");

$totalCount     = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) AS n FROM products"))['n'];
$availableCount = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) AS n FROM products WHERE status='available'"))['n'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Products — ScoopDelight</title>
  <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div class="app-layout">
  <?php require_once '../includes/nav.php'; ?>

  <main class="main-content fade-in">

    <div class="page-header">
      <div class="page-header-left">
        <button class="hamburger" onclick="openSidebar()">☰</button>
        <div>
          <h1 class="page-title">Products</h1>
          <p class="page-subtitle"><?= $totalCount ?> total · <?= $availableCount ?> available</p>
        </div>
      </div>
      <button class="btn btn-primary" onclick="openAddModal()">+ Add Product</button>
    </div>

    <?php if ($msg): ?>
    <div class="alert alert-<?= $msgType ?>"><?= htmlspecialchars($msg) ?></div>
    <?php endif; ?>

    <!-- FILTER BAR -->
    <div class="filter-bar">
      <input type="text" id="searchInput" class="form-control"
             placeholder="Search products…" value="<?= htmlspecialchars($search) ?>"
             oninput="liveFilter()">
      <button class="chip <?= !$filterCat && !$filterSt ? 'active':'' ?>"
              onclick="setFilter(0,'')">All</button>
      <?php foreach ($cats as $c): ?>
      <button class="chip <?= $filterCat==$c['id'] ? 'active':'' ?>"
              onclick="setFilter(<?= $c['id'] ?>,'')">
        <?= $c['icon'] ?> <?= htmlspecialchars($c['name']) ?>
      </button>
      <?php endforeach; ?>
      <button class="chip <?= $filterSt==='available' ? 'active':'' ?>"
              onclick="setFilter(0,'available')" style="margin-left:auto">✓ Available</button>
      <button class="chip <?= $filterSt==='unavailable' ? 'active':'' ?>"
              onclick="setFilter(0,'unavailable')">✕ Unavailable</button>
    </div>

    <!-- PRODUCT GRID -->
    <div class="product-grid" id="prodGrid" style="grid-template-columns:repeat(auto-fill,minmax(210px,1fr))">
      <?php
      $count = 0;
      while ($p = mysqli_fetch_assoc($products)):
        $count++;
        $hasImg = $p['image'] !== 'default.png' && file_exists('../assets/images/products/' . $p['image']);
        $imgSrc = $hasImg ? '../assets/images/products/' . $p['image'] : null;
        $emoji  = $cats[$p['category_id']]['icon'] ?? '🍦';
      ?>
      <div class="prod-card" data-name="<?= htmlspecialchars(strtolower($p['name'])) ?>">
        <div class="prod-card-img">
          <?php if ($imgSrc): ?>
            <img src="<?= htmlspecialchars($imgSrc) ?>" alt="<?= htmlspecialchars($p['name']) ?>">
          <?php else: ?>
            <span class="p-emoji"><?= $emoji ?></span>
          <?php endif; ?>
          <span class="status-pill <?= $p['status'] ?>">
            <?= $p['status'] === 'available' ? '✓ Available' : '✕ Off' ?>
          </span>
        </div>

        <div class="prod-card-body">
          <div class="prod-card-name"><?= htmlspecialchars($p['name']) ?></div>
          <div class="prod-card-row">
            <span class="prod-card-cat"><?= $emoji ?> <?= htmlspecialchars($p['cat_name']) ?></span>
            <span class="prod-card-price">₱<?= number_format($p['price'],2) ?></span>
          </div>
          <div class="prod-card-stock">📦 Stock: <?= $p['stock'] ?> units</div>

          <div class="prod-card-actions">
            <!-- TOGGLE STATUS -->
            <form method="POST" style="display:contents">
              <input type="hidden" name="action" value="toggle">
              <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
              <input type="hidden" name="current_status" value="<?= $p['status'] ?>">
              <button type="submit" class="btn <?= $p['status']==='available'?'btn-success':'btn-secondary' ?>"
                      style="flex:0;padding:8px 11px;font-size:.72rem;border-radius:8px"
                      title="Toggle availability">
                <?= $p['status']==='available' ? '🟢' : '🔴' ?>
              </button>
            </form>

            <!-- EDIT -->
            <button class="btn btn-secondary"
                    onclick='openEditModal(<?= htmlspecialchars(json_encode([
                      "id"          => $p["id"],
                      "name"        => $p["name"],
                      "category_id" => $p["category_id"],
                      "price"       => $p["price"],
                      "stock"       => $p["stock"],
                      "status"      => $p["status"],
                      "description" => $p["description"] ?? "",
                      "image"       => $p["image"],
                    ]),ENT_QUOTES) ?>)'>
              ✏️ Edit
            </button>

            <!-- DELETE -->
            <button class="btn btn-danger"
                    onclick="confirmAction('Delete &quot;<?= addslashes(htmlspecialchars($p['name'])) ?>&quot;? This cannot be undone.',()=>deleteProduct(<?= $p['id'] ?>))">
              🗑️
            </button>
          </div>
        </div>
      </div>
      <?php endwhile; ?>
    </div>

    <div id="emptyState" style="display:none;text-align:center;padding:60px;color:var(--text-3)">
      <div style="font-size:4rem;margin-bottom:12px;opacity:.3">🍦</div>
      <h3 style="font-size:1.1rem">No products found</h3>
      <p style="margin-top:6px;font-size:.875rem">Try a different search or add a new product.</p>
    </div>
    <?php if ($count === 0 && !$search && !$filterCat && !$filterSt): ?>
    <div style="text-align:center;padding:60px;color:var(--text-3)">
      <div style="font-size:4rem;margin-bottom:12px;opacity:.3">🍦</div>
      <h3>No products yet</h3>
      <p style="margin-top:8px">Click <strong>+ Add Product</strong> to get started.</p>
    </div>
    <?php endif; ?>

  </main>
</div>

<!-- ══ ADD MODAL ══════════════════════════════════ -->
<div class="modal-backdrop" id="addModal">
  <div class="modal">
    <div class="modal-header">
      <h2 class="modal-title">Add New Product</h2>
      <button class="modal-close" onclick="closeModal('addModal')">✕</button>
    </div>
    <form method="POST" enctype="multipart/form-data" id="addForm" onsubmit="return validateForm(this)">
      <input type="hidden" name="action" value="add">

      <div class="grid-2">
        <div class="form-group">
          <label class="form-label">Product Name *</label>
          <input type="text" name="name" class="form-control" required
                 placeholder="e.g. Choco Sundae" maxlength="100">
        </div>
        <div class="form-group">
          <label class="form-label">Category *</label>
          <select name="category_id" class="form-control" required>
            <option value="">— Select —</option>
            <?php foreach ($cats as $c): ?>
            <option value="<?= $c['id'] ?>"><?= $c['icon'] ?> <?= htmlspecialchars($c['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div class="grid-2">
        <div class="form-group">
          <label class="form-label">Price (₱) *</label>
          <input type="number" name="price" class="form-control" step="0.01" min="0.01" required placeholder="0.00">
        </div>
        <div class="form-group">
          <label class="form-label">Stock Qty</label>
          <input type="number" name="stock" class="form-control" min="0" value="100">
        </div>
      </div>

      <div class="form-group">
        <label class="form-label">Description</label>
        <input type="text" name="description" class="form-control" placeholder="Short description…" maxlength="255">
      </div>

      <div class="form-group">
        <label class="form-label">Status</label>
        <select name="status" class="form-control">
          <option value="available">✓ Available</option>
          <option value="unavailable">✕ Unavailable</option>
        </select>
      </div>

      <div class="form-group">
        <label class="form-label">Product Image</label>
        <label class="upload-zone" for="addImg" id="addZone">
          <img id="addPreview" class="upload-preview" alt="">
          <span style="font-size:1.8rem">📷</span>
          <span style="font-weight:700;color:var(--text-2);font-size:.875rem">Click to upload image</span>
          <span style="font-size:.76rem;color:var(--text-3)">JPG · PNG · GIF · WebP</span>
        </label>
        <input type="file" name="image" id="addImg" accept="image/*" style="display:none"
               onchange="previewImage(this,'addPreview','addZone')">
      </div>

      <div style="display:flex;gap:10px;justify-content:flex-end;margin-top:4px">
        <button type="button" class="btn btn-secondary" onclick="closeModal('addModal')">Cancel</button>
        <button type="submit" class="btn btn-primary">💾 Save Product</button>
      </div>
    </form>
  </div>
</div>

<!-- ══ EDIT MODAL ═════════════════════════════════ -->
<div class="modal-backdrop" id="editModal">
  <div class="modal">
    <div class="modal-header">
      <h2 class="modal-title">Edit Product</h2>
      <button class="modal-close" onclick="closeModal('editModal')">✕</button>
    </div>
    <form method="POST" enctype="multipart/form-data" onsubmit="return validateForm(this)">
      <input type="hidden" name="action" value="edit">
      <input type="hidden" name="product_id" id="eId">

      <div class="grid-2">
        <div class="form-group">
          <label class="form-label">Product Name *</label>
          <input type="text" name="name" id="eName" class="form-control" required maxlength="100">
        </div>
        <div class="form-group">
          <label class="form-label">Category *</label>
          <select name="category_id" id="eCat" class="form-control" required>
            <?php foreach ($cats as $c): ?>
            <option value="<?= $c['id'] ?>"><?= $c['icon'] ?> <?= htmlspecialchars($c['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div class="grid-2">
        <div class="form-group">
          <label class="form-label">Price (₱) *</label>
          <input type="number" name="price" id="ePrice" class="form-control" step="0.01" min="0.01" required>
        </div>
        <div class="form-group">
          <label class="form-label">Stock Qty</label>
          <input type="number" name="stock" id="eStock" class="form-control" min="0">
        </div>
      </div>

      <div class="form-group">
        <label class="form-label">Description</label>
        <input type="text" name="description" id="eDesc" class="form-control" maxlength="255">
      </div>

      <div class="form-group">
        <label class="form-label">Status</label>
        <select name="status" id="eStatus" class="form-control">
          <option value="available">✓ Available</option>
          <option value="unavailable">✕ Unavailable</option>
        </select>
      </div>

      <div class="form-group">
        <label class="form-label">Replace Image <span style="font-weight:400;color:var(--text-3)">(leave blank to keep current)</span></label>
        <div style="display:flex;gap:12px;align-items:flex-start">
          <img id="eCurrentImg" style="width:72px;height:72px;object-fit:cover;border-radius:var(--r-sm);border:1.5px solid var(--border-2);flex-shrink:0" alt="">
          <label class="upload-zone" for="eImg" id="eZone" style="flex:1;min-height:72px;padding:14px">
            <img id="ePreview" class="upload-preview" alt="">
            <span style="font-size:1.3rem">📷</span>
            <span style="font-weight:700;color:var(--text-2);font-size:.8rem">Upload new image</span>
          </label>
          <input type="file" name="image" id="eImg" accept="image/*" style="display:none"
                 onchange="previewImage(this,'ePreview','eZone')">
        </div>
      </div>

      <div style="display:flex;gap:10px;justify-content:flex-end;margin-top:4px">
        <button type="button" class="btn btn-secondary" onclick="closeModal('editModal')">Cancel</button>
        <button type="submit" class="btn btn-primary">💾 Update</button>
      </div>
    </form>
  </div>
</div>

<!-- ══ DELETE FORM (hidden) ═══════════════════════ -->
<form method="POST" id="deleteForm" style="display:none">
  <input type="hidden" name="action" value="delete">
  <input type="hidden" name="product_id" id="deleteId">
</form>

<!-- ══ CONFIRM MODAL ══════════════════════════════ -->
<div class="modal-backdrop" id="confirmModal">
  <div class="modal" style="max-width:380px">
    <div style="text-align:center;padding:8px 0">
      <div style="font-size:2.8rem;margin-bottom:12px">⚠️</div>
      <h3 style="margin-bottom:10px">Are you sure?</h3>
      <p id="confirmMsg" style="color:var(--text-2);margin-bottom:24px;font-size:.9rem;line-height:1.5"></p>
      <div style="display:flex;gap:10px;justify-content:center">
        <button class="btn btn-secondary" onclick="closeModal('confirmModal')">Cancel</button>
        <button id="confirmOkBtn" class="btn btn-danger">Yes, Delete</button>
      </div>
    </div>
  </div>
</div>

<script src="../assets/js/main.js"></script>
<script>
// ── Hidden filter state ─────────────────────────
let _cat = <?= $filterCat ?>;
let _st  = '<?= $filterSt ?>';

function setFilter(cat, st) {
  _cat = cat; _st = st;
  const q = document.getElementById('searchInput').value;
  let url = 'products.php?';
  if (cat) url += 'cat=' + cat + '&';
  if (st)  url += 'st=' + st + '&';
  if (q)   url += 'q=' + encodeURIComponent(q);
  window.location.href = url;
}

// ── Live client-side name filter ────────────────
function liveFilter() {
  const q = document.getElementById('searchInput').value.toLowerCase();
  let vis = 0;
  document.querySelectorAll('#prodGrid .prod-card').forEach(card => {
    const match = card.dataset.name.includes(q);
    card.style.display = match ? '' : 'none';
    if (match) vis++;
  });
  document.getElementById('emptyState').style.display = vis === 0 ? 'block' : 'none';
}

// ── Open modals ─────────────────────────────────
function openAddModal() {
  document.getElementById('addForm').reset();
  document.getElementById('addPreview').style.display = 'none';
  document.getElementById('addZone').classList.remove('has-preview');
  openModal('addModal');
}

function openEditModal(p) {
  document.getElementById('eId').value     = p.id;
  document.getElementById('eName').value   = p.name;
  document.getElementById('eCat').value    = p.category_id;
  document.getElementById('ePrice').value  = p.price;
  document.getElementById('eStock').value  = p.stock;
  document.getElementById('eDesc').value   = p.description;
  document.getElementById('eStatus').value = p.status;

  // Show current image
  const curImg = document.getElementById('eCurrentImg');
  if (p.image && p.image !== 'default.png') {
    curImg.src = '../assets/images/products/' + p.image;
    curImg.style.display = 'block';
  } else {
    curImg.style.display = 'none';
  }
  document.getElementById('ePreview').style.display = 'none';
  document.getElementById('eZone').classList.remove('has-preview');
  openModal('editModal');
}

function deleteProduct(id) {
  document.getElementById('deleteId').value = id;
  document.getElementById('deleteForm').submit();
}

// ── Form validation ─────────────────────────────
function validateForm(form) {
  const name  = form.querySelector('[name="name"]');
  const cat   = form.querySelector('[name="category_id"]');
  const price = form.querySelector('[name="price"]');

  if (!name.value.trim()) {
    toast('Product name is required.', 'error');
    name.focus(); return false;
  }
  if (cat && !cat.value) {
    toast('Please select a category.', 'error');
    cat.focus(); return false;
  }
  if (!price.value || parseFloat(price.value) <= 0) {
    toast('Price must be greater than 0.', 'error');
    price.focus(); return false;
  }
  return true;
}

<?php if ($msg && $msgType === 'success'): ?>
window.addEventListener('DOMContentLoaded', () => toast(<?= json_encode($msg) ?>, 'success'));
<?php endif; ?>
</script>
</body>
</html>
<?php
require_once '../config.php';
requireLogin();
if ($_SESSION['role'] !== 'staff') {
    header('Location: ../index.php');
    exit;
}

// Status update via POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['order_id'], $_POST['status'])) {
    $valid = ['pending','processing','completed','cancelled'];
    $st  = $_POST['status'];
    $oid = intval($_POST['order_id']);
    if (in_array($st, $valid) && $oid) {
        $pdo->prepare("UPDATE orders SET status=? WHERE id=?")->execute([$st, $oid]);
        setFlash('success', "Order #".str_pad($oid,6,'0',STR_PAD_LEFT)." updated to ".ucfirst($st).".");
    }
    header('Location: staff_orders.php');
    exit;
}

$theme = getTheme();
$dark = $theme === 'dark' ? 'dark-mode' : '';

// Get orders
$orders = $pdo->query("SELECT o.*, u.full_name FROM orders o JOIN users u ON u.id=o.user_id ORDER BY o.created_at DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Orders — Staff Panel</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.2/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-icons/1.11.3/font/bootstrap-icons.min.css">
<link rel="stylesheet" href="../css/style.css">
</head>
<body class="<?= $dark ?>">
<div class="bg-bubbles" aria-hidden="true">
<?php for($i=0;$i<8;$i++) echo '<span></span>'; ?>
</div>

<!-- Staff Sidebar -->
<aside class="admin-sidebar" style="position:fixed;top:0;left:0;width:250px;height:100vh;background:var(--bg);border-right:2px solid var(--border);padding:1.5rem 1rem;display:flex;flex-direction:column;z-index:1000">
<div class="brand" style="margin-bottom:2rem">
<div class="d-flex align-items-center gap-2">
<span style="font-size:1.8rem">🔔</span>
<span style="font-family:'Poppins',sans-serif;font-weight:800;font-size:1.2rem;color:var(--text)">ChimeWorks</span>
</div>
<div style="font-size:.72rem;opacity:.7;margin-top:2px;color:var(--text-muted)">Staff Panel</div>
</div>
<nav style="flex:1;display:flex;flex-direction:column;gap:.5rem">
<a href="staff_dashboard.php" class="nav-link" style="color:var(--text)!important;padding:.6rem .8rem;border-radius:8px;text-decoration:none;font-weight:600;display:flex;align-items:center;gap:.5rem"><i class="bi bi-speedometer2"></i> Dashboard</a>
<a href="staff_orders.php" class="nav-link active" style="color:var(--text)!important;padding:.6rem .8rem;border-radius:8px;text-decoration:none;font-weight:600;display:flex;align-items-center;gap:.5rem;background:var(--border)"><i class="bi bi-bag-check"></i> Orders</a>
<a href="../menu.php" class="nav-link" style="color:var(--text)!important;padding:.6rem .8rem;border-radius:8px;text-decoration:none;font-weight:600;display:flex;align-items-center;gap:.5rem"><i class="bi bi-grid-3x3-gap"></i> View Menu</a>
<hr style="border-color:rgba(255,255,255,.2);margin:.5rem 1rem">
<a href="../toggle_theme.php?redirect=admin/staff_orders.php" class="nav-link" style="color:var(--text)!important;padding:.6rem .8rem;border-radius:8px;text-decoration:none;font-weight:600;display:flex;align-items-center;gap:.5rem">
<?= $theme==='dark'?'<i class="bi bi-sun-fill"></i> Light Mode':'<i class="bi bi-moon-fill"></i> Dark Mode' ?>
</a>
<div style="margin-top:auto;padding:1rem;border-top:1px solid rgba(255,255,255,.2)">
<a href="../logout.php" class="nav-link" style="color:#fff!important;background:#dc3545;border-radius:8px;text-align:center;display:block;padding:.75rem!important;text-decoration:none;font-weight:600">
<i class="bi bi-box-arrow-right"></i> Logout
</a>
</div>
</nav>
</aside>

<main class="admin-main" style="margin-left:250px;padding:2rem;min-height:100vh">
<div class="container-fluid py-4">
<h1 style="font-family:'Poppins',sans-serif;font-weight:800;font-size:1.8rem;color:var(--text)">
<i class="bi bi-bag-check" style="color:var(--primary)"></i> Orders
</h1>
<p style="color:var(--text-muted)"><?= count($orders) ?> order(s)</p>

<?php if (isset($_SESSION['flash'])): ?>
<div class="alert alert-success cw-alert d-flex align-items-center gap-2">
<i class="bi bi-check-circle-fill"></i>
<span><?= clean($_SESSION['flash']) ?></span>
</div>
<?php unset($_SESSION['flash']); endif; ?>

<div class="admin-chart-card">
<div class="table-responsive cw-table rounded">
<table class="table mb-0">
<thead><tr><th>Order #</th><th>Customer</th><th>Total</th><th>Payment</th><th>Status</th><th>Date</th><th>Action</th></tr></thead>
<tbody>
<?php
$pm_labels = ['gcash'=>'📱 GCash','credit_card'=>'💳 Card','cash'=>'💵 COD','maya'=>'🟣 Maya','grabpay'=>'🟢 GrabPay'];
foreach ($orders as $o):
?>
<tr>
<td class="fw-800">#<?= str_pad($o['id'],6,'0',STR_PAD_LEFT) ?></td>
<td><?= clean($o['full_name']) ?></td>
<td class="fw-800" style="color:var(--primary)"><?= peso($o['total_amount']) ?></td>
<td><?= $pm_labels[$o['payment_method']] ?? ucfirst($o['payment_method']) ?></td>
<td>
<span class="badge bg-<?= match($o['status']){'pending'=>'warning','processing'=>'info','completed'=>'success','cancelled'=>'danger'}?>">
<?= ucfirst($o['status']) ?>
</span>
</td>
<td><?= date('M d, Y', strtotime($o['created_at'])) ?></td>
<td>
<form method="POST" action="staff_orders.php" class="d-flex gap-1">
<input type="hidden" name="order_id" value="<?= $o['id'] ?>">
<select name="status" class="form-select form-select-sm" style="width:130px" onchange="this.form.submit()">
<?php foreach (['pending','processing','completed','cancelled'] as $s): ?>
<option value="<?= $s ?>" <?= $o['status']===$s?'selected':'' ?>><?= ucfirst($s) ?></option>
<?php endforeach; ?>
</select>
</form>
</td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div>
</div>
</div>
</main>

<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.2/js/bootstrap.bundle.min.js"></script>
</body></html>

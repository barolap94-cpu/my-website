<?php
require_once '../config.php';
requireAdmin();
require_once 'includes/admin_layout.php';

// Status update via POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['order_id'], $_POST['status'])) {
    $valid = ['pending','processing','completed','cancelled'];
    $st  = $_POST['status'];
    $oid = intval($_POST['order_id']);
    if (in_array($st, $valid) && $oid) {
        $pdo->prepare("UPDATE orders SET status=? WHERE id=?")->execute([$st, $oid]);
        setFlash('success', "Order #".str_pad($oid,6,'0',STR_PAD_LEFT)." updated to ".ucfirst($st).".");
    }
    header('Location: orders.php' . (isset($_GET['status'])?"?status={$_GET['status']}":''));
    exit;
}

$filter = $_GET['status'] ?? 'all';
$search = trim($_GET['q'] ?? '');
$sql    = "SELECT o.*,u.full_name,u.email FROM orders o JOIN users u ON u.id=o.user_id WHERE 1=1";
$params = [];
if ($filter !== 'all')  { $sql .= " AND o.status=?";         $params[] = $filter; }
if ($search !== '')     { $sql .= " AND (o.id LIKE ? OR u.full_name LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; }
$sql .= " ORDER BY o.created_at DESC";
$stmt = $pdo->prepare($sql); $stmt->execute($params);
$orders = $stmt->fetchAll();
$pm_labels = ['gcash'=>'📱 GCash','credit_card'=>'💳 Card','cash'=>'💵 COD'];

open_admin_layout('orders.php', 'Orders — ChimeWorks Admin');
admin_flash();
?>
<h1 style="font-family:'Poppins',sans-serif;font-weight:800;font-size:1.8rem;color:var(--text)">
  <i class="bi bi-bag-check" style="color:var(--primary)"></i> Orders
</h1>
<p style="color:var(--text-muted)"><?= count($orders) ?> order(s) found</p>

<!-- Filter & Search -->
<form method="GET" class="row g-2 mb-4">
  <div class="col-md-5">
    <div class="input-group">
      <span class="input-group-text"><i class="bi bi-search"></i></span>
      <input type="text" name="q" class="form-control" placeholder="Search by order # or customer name…" value="<?= clean($search) ?>">
    </div>
  </div>
  <div class="col-auto d-flex gap-2 flex-wrap">
    <?php foreach (['all','pending','processing','completed','cancelled'] as $s): ?>
      <a href="orders.php?status=<?= $s ?><?= $search?"&q=".urlencode($search):'' ?>"
         class="btn <?= $filter===$s?'btn-cw':'btn-cw-outline' ?> btn-sm">
        <?= ucfirst($s) ?>
      </a>
    <?php endforeach; ?>
  </div>
</form>

<div class="table-responsive cw-table rounded">
  <table class="table mb-0">
    <thead>
      <tr><th>#</th><th>Customer</th><th>Amount</th><th>Payment</th><th>Pay Status</th><th>Order Status</th><th>Date</th><th>Update Status</th><th>Receipt</th></tr>
    </thead>
    <tbody>
      <?php if (!$orders): ?>
        <tr><td colspan="9" class="text-center py-4" style="color:var(--text-muted)">No orders found.</td></tr>
      <?php endif; ?>
      <?php foreach ($orders as $o): ?>
        <tr>
          <td class="fw-800">#<?= str_pad($o['id'],6,'0',STR_PAD_LEFT) ?></td>
          <td><?= clean($o['full_name']) ?><br><small style="color:var(--text-muted)"><?= clean($o['email']??'') ?></small></td>
          <td class="fw-800" style="color:var(--primary)"><?= peso($o['total_amount']) ?></td>
          <td><?= $pm_labels[$o['payment_method']] ?? ucfirst($o['payment_method']) ?></td>
          <td>
            <span class="status-badge <?= ($o['payment_status']??'pending')==='paid'?'status-completed':'status-pending' ?>">
              <?= ucfirst($o['payment_status'] ?? 'pending') ?>
            </span>
          </td>
          <td><span class="status-badge status-<?= $o['status'] ?>"><?= ucfirst($o['status']) ?></span></td>
          <td><?= date('M d, Y', strtotime($o['created_at'])) ?></td>
          <td>
            <form method="POST" class="d-flex gap-1">
              <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
              <select name="status" class="form-select form-select-sm" style="width:130px" onchange="this.form.submit()">
                <?php foreach (['pending','processing','completed','cancelled'] as $s): ?>
                  <option value="<?= $s ?>" <?= $o['status']===$s?'selected':'' ?>><?= ucfirst($s) ?></option>
                <?php endforeach; ?>
              </select>
            </form>
          </td>
          <td>
            <a href="../receipt.php?order_id=<?= $o['id'] ?>" class="btn btn-sm btn-cw" target="_blank">
              <i class="bi bi-receipt-cutoff"></i>
            </a>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php close_admin_layout(); ?>

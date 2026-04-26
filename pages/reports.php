<?php
require_once '../includes/auth.php';
requireAdmin();
require_once '../config/database.php';

$dateFrom = $_GET['from'] ?? date('Y-m-01');
$dateTo   = $_GET['to']   ?? date('Y-m-d');
$search   = trim($_GET['q'] ?? '');
$page     = max(1, (int)($_GET['p'] ?? 1));
$perPage  = 15;
$offset   = ($page - 1) * $perPage;

$sf  = mysqli_real_escape_string($conn, $dateFrom);
$st  = mysqli_real_escape_string($conn, $dateTo);
$sq  = mysqli_real_escape_string($conn, $search);

$where = "WHERE DATE(o.created_at) BETWEEN '$sf' AND '$st' AND o.status='completed'";
if ($search) $where .= " AND (u.full_name LIKE '%$sq%' OR o.id LIKE '%$sq%')";

$summary = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT COUNT(*) AS cnt, COALESCE(SUM(total_amount),0) AS total
     FROM orders o JOIN users u ON u.id=o.user_id $where"));

$totalPages = ceil($summary['cnt'] / $perPage);
$avgOrder   = $summary['cnt'] > 0 ? $summary['total'] / $summary['cnt'] : 0;

$orders = mysqli_query($conn,
    "SELECT o.*, u.full_name, u.role FROM orders o JOIN users u ON u.id=o.user_id
     $where ORDER BY o.created_at DESC LIMIT $perPage OFFSET $offset");

// Detail view
$detailId = (int)($_GET['detail'] ?? 0);
$detail = null; $detailItems = [];
if ($detailId) {
    $detail = mysqli_fetch_assoc(mysqli_query($conn,
        "SELECT o.*, u.full_name FROM orders o JOIN users u ON u.id=o.user_id WHERE o.id=$detailId LIMIT 1"));
    if ($detail) {
        $ri = mysqli_query($conn, "SELECT * FROM order_items WHERE order_id=$detailId ORDER BY id");
        while ($r = mysqli_fetch_assoc($ri)) $detailItems[] = $r;
    }
}

function pageUrl($p, $from, $to, $q, $detail = 0) {
    $u = "reports.php?from=$from&to=$to&p=$p";
    if ($q)      $u .= '&q=' . urlencode($q);
    if ($detail) $u .= '&detail=' . $detail;
    return $u;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Reports — ScoopDelight</title>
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
          <h1 class="page-title">Reports</h1>
          <p class="page-subtitle">Sales history &amp; transaction records</p>
        </div>
      </div>
      <button class="btn btn-secondary btn-sm" onclick="window.print()">🖨️ Print</button>
    </div>

    <!-- FILTER CARD -->
    <div class="card mb-6" style="padding:18px 22px">
      <form method="GET" style="display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end">
        <div class="form-group" style="margin:0;flex:1;min-width:130px">
          <label class="form-label">From</label>
          <input type="date" name="from" class="form-control" value="<?= htmlspecialchars($dateFrom) ?>">
        </div>
        <div class="form-group" style="margin:0;flex:1;min-width:130px">
          <label class="form-label">To</label>
          <input type="date" name="to" class="form-control" value="<?= htmlspecialchars($dateTo) ?>">
        </div>
        <div class="form-group" style="margin:0;flex:2;min-width:180px">
          <label class="form-label">Search</label>
          <input type="text" name="q" class="form-control" placeholder="Cashier name or order #…" value="<?= htmlspecialchars($search) ?>">
        </div>
        <div style="display:flex;gap:8px;padding-bottom:0">
          <button type="submit" class="btn btn-primary">Filter</button>
          <a href="reports.php" class="btn btn-secondary">Reset</a>
        </div>
      </form>
    </div>

    <!-- STAT CARDS -->
    <div class="grid-3 mb-6">
      <div class="stat-card stat-rose">
        <div class="stat-card-top"><div class="stat-icon">💰</div></div>
        <div>
          <div class="stat-value">₱<?= number_format($summary['total'],0) ?></div>
          <div class="stat-label">Total Revenue</div>
        </div>
      </div>
      <div class="stat-card stat-peach">
        <div class="stat-card-top"><div class="stat-icon">🧾</div></div>
        <div>
          <div class="stat-value"><?= (int)$summary['cnt'] ?></div>
          <div class="stat-label">Total Orders</div>
        </div>
      </div>
      <div class="stat-card stat-teal">
        <div class="stat-card-top"><div class="stat-icon">📊</div></div>
        <div>
          <div class="stat-value">₱<?= number_format($avgOrder,0) ?></div>
          <div class="stat-label">Avg. Order</div>
        </div>
      </div>
    </div>

    <!-- TRANSACTIONS TABLE -->
    <div class="card">
      <div class="flex-between mb-5">
        <h3 style="font-size:1.05rem">Transactions</h3>
        <span style="font-size:.78rem;color:var(--text-3);font-weight:600">
          <?= (int)$summary['cnt'] ?> record<?= $summary['cnt']!=1?'s':'' ?>
          · <?= date('M j',strtotime($dateFrom)) ?> – <?= date('M j, Y',strtotime($dateTo)) ?>
        </span>
      </div>

      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Order #</th>
              <th>Date</th>
              <th>Time</th>
              <th>Cashier</th>
              <th>Role</th>
              <th>Total</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            <?php $rowCount = 0; while ($o = mysqli_fetch_assoc($orders)): $rowCount++; ?>
            <tr>
              <td><strong style="font-family:'Syne',sans-serif">#<?= str_pad($o['id'],4,'0',STR_PAD_LEFT) ?></strong></td>
              <td style="font-size:.85rem"><?= date('M j, Y', strtotime($o['created_at'])) ?></td>
              <td style="font-size:.82rem;color:var(--text-3)"><?= date('g:i A', strtotime($o['created_at'])) ?></td>
              <td><?= htmlspecialchars($o['full_name']) ?></td>
              <td><span class="badge <?= $o['role']==='admin'?'badge-pink':'badge-blue' ?>"><?= ucfirst($o['role']) ?></span></td>
              <td><strong style="color:var(--rose);font-family:'Syne',sans-serif">₱<?= number_format($o['total_amount'],2) ?></strong></td>
              <td>
                <a href="<?= pageUrl($page,$dateFrom,$dateTo,$search,$o['id']) ?>"
                   class="btn btn-secondary btn-sm">View</a>
              </td>
            </tr>
            <?php endwhile; ?>
            <?php if ($rowCount === 0): ?>
            <tr>
              <td colspan="7" style="text-align:center;padding:40px;color:var(--text-3)">
                <div style="font-size:2.5rem;opacity:.3;margin-bottom:10px">📊</div>
                No transactions found for this period.
              </td>
            </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>

      <!-- PAGINATION -->
      <?php if ($totalPages > 1): ?>
      <div style="display:flex;justify-content:center;gap:8px;margin-top:20px;flex-wrap:wrap">
        <?php if ($page > 1): ?>
        <a href="<?= pageUrl($page-1,$dateFrom,$dateTo,$search) ?>" class="btn btn-secondary btn-sm">← Prev</a>
        <?php endif; ?>

        <?php for ($i = max(1,$page-2); $i <= min($totalPages,$page+2); $i++): ?>
        <a href="<?= pageUrl($i,$dateFrom,$dateTo,$search) ?>"
           class="btn <?= $i===$page?'btn-primary':'btn-secondary' ?> btn-sm"><?= $i ?></a>
        <?php endfor; ?>

        <?php if ($page < $totalPages): ?>
        <a href="<?= pageUrl($page+1,$dateFrom,$dateTo,$search) ?>" class="btn btn-secondary btn-sm">Next →</a>
        <?php endif; ?>
      </div>
      <?php endif; ?>
    </div>

  </main>
</div>

<?php if ($detail): ?>
<!-- ══ ORDER DETAIL MODAL ═══════════════════════════ -->
<div class="modal-backdrop show" id="detailModal">
  <div class="modal" style="max-width:460px">
    <div class="modal-header">
      <h2 class="modal-title">Order #<?= str_pad($detail['id'],4,'0',STR_PAD_LEFT) ?></h2>
      <a href="<?= pageUrl($page,$dateFrom,$dateTo,$search) ?>"
         class="modal-close" style="text-decoration:none;display:flex;align-items:center;justify-content:center">✕</a>
    </div>
    <div class="receipt">
      <div class="receipt-logo">
        <span class="r-emoji">🍦</span>
        <div class="r-name">ScoopDelight</div>
      </div>
      <hr class="receipt-hr">
      <div class="receipt-meta">
        Order #<strong><?= str_pad($detail['id'],4,'0',STR_PAD_LEFT) ?></strong><br>
        <?= date('F j, Y · g:i A', strtotime($detail['created_at'])) ?><br>
        Cashier: <?= htmlspecialchars($detail['full_name']) ?>
      </div>
      <hr class="receipt-hr">
      <?php foreach ($detailItems as $it): ?>
      <div class="receipt-row">
        <span><?= htmlspecialchars($it['product_name']) ?> × <?= $it['quantity'] ?></span>
        <span>₱<?= number_format($it['subtotal'],2) ?></span>
      </div>
      <div style="font-size:.7rem;color:#aaa;padding:0 0 5px;font-family:'Courier New',monospace">
        @ ₱<?= number_format($it['unit_price'],2) ?> each
      </div>
      <?php endforeach; ?>
      <div class="receipt-row total">
        <span>TOTAL</span>
        <span>₱<?= number_format($detail['total_amount'],2) ?></span>
      </div>
      <div class="receipt-foot">Thank you for visiting ScoopDelight! 🍦</div>
    </div>
    <div style="display:flex;gap:10px;margin-top:20px">
      <a href="<?= pageUrl($page,$dateFrom,$dateTo,$search) ?>" class="btn btn-secondary w-full">← Back</a>
      <button class="btn btn-primary w-full" onclick="window.print()">🖨️ Print</button>
    </div>
  </div>
</div>
<?php endif; ?>

<script src="../assets/js/main.js"></script>
</body>
</html>
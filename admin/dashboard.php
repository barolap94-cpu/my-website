<?php
require_once '../config.php';
requireAdmin();
require_once 'includes/admin_layout.php';

// Stats
$total_orders   = (int)$pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();
$total_revenue  = (float)$pdo->query("SELECT COALESCE(SUM(total_amount),0) FROM orders WHERE status!='cancelled'")->fetchColumn();
$total_customers= (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='customer'")->fetchColumn();
$pending_orders = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE status='pending'")->fetchColumn();

// Monthly sales — last 6 months
$months = []; $sales = [];
for ($m = 5; $m >= 0; $m--) {
    $ym  = date('Y-m', strtotime("-$m months"));
    $lbl = date('M Y', strtotime("-$m months"));
    $val = $pdo->prepare("SELECT COALESCE(SUM(total_amount),0) FROM orders WHERE DATE_FORMAT(created_at,'%Y-%m')=? AND status!='cancelled'");
    $val->execute([$ym]);
    $months[] = $lbl;
    $sales[]  = round((float)$val->fetchColumn(), 2);
}

// Order status pie
$statuses = ['pending','processing','completed','cancelled'];
$status_counts = [];
foreach ($statuses as $s) {
    $q = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE status=?"); $q->execute([$s]);
    $status_counts[] = (int)$q->fetchColumn();
}

// Payment method doughnut - now includes all 5 methods
$pay_methods = ['gcash','credit_card','cash','maya','grabpay'];
$pay_labels  = ['GCash','Credit Card','Cash on Delivery','Maya','GrabPay'];
$pay_counts  = [];
foreach ($pay_methods as $pm) {
    $q = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE payment_method=?"); $q->execute([$pm]);
    $pay_counts[] = (int)$q->fetchColumn();
}

// Today's stats
$today_revenue = (float)$pdo->query("SELECT COALESCE(SUM(total_amount),0) FROM orders WHERE DATE(created_at)=CURDATE() AND status!='cancelled'")->fetchColumn();
$today_orders  = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE DATE(created_at)=CURDATE()")->fetchColumn();

// Weekly comparison
$week_revenue  = (float)$pdo->query("SELECT COALESCE(SUM(total_amount),0) FROM orders WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) AND status!='cancelled'")->fetchColumn();
$last_week_rev = (float)$pdo->query("SELECT COALESCE(SUM(total_amount),0) FROM orders WHERE created_at BETWEEN DATE_SUB(NOW(), INTERVAL 14 DAY) AND DATE_SUB(NOW(), INTERVAL 7 DAY) AND status!='cancelled'")->fetchColumn();
$revenue_change = $last_week_rev > 0 ? round((($week_revenue - $last_week_rev) / $last_week_rev) * 100, 1) : 0;

// Low stock products
$low_stock = $pdo->query("SELECT p.name, p.stock_quantity, p.min_stock FROM products p WHERE p.stock_quantity <= COALESCE(p.min_stock, 10) AND p.is_active=1 ORDER BY p.stock_quantity ASC LIMIT 5")->fetchAll();

// Active offers count
$active_offers = (int)$pdo->query("SELECT COUNT(*) FROM special_offers WHERE is_active=1 AND (end_date IS NULL OR end_date >= CURDATE())")->fetchColumn();

// Top products
$top = $pdo->query("SELECT p.name, COUNT(oi.id) AS sold, SUM(oi.subtotal) AS revenue FROM order_items oi JOIN products p ON p.id=oi.product_id GROUP BY oi.product_id ORDER BY sold DESC LIMIT 5")->fetchAll();

// Recent orders
$recent = $pdo->query("SELECT o.*,u.full_name FROM orders o JOIN users u ON u.id=o.user_id ORDER BY o.created_at DESC LIMIT 10")->fetchAll();

$pm_labels = ['gcash'=>'📱 GCash','credit_card'=>'💳 Card','cash'=>'💵 COD'];
open_admin_layout('dashboard.php', 'Dashboard — ChimeWorks Admin');
?>

<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
  <div>
    <h1 style="font-family:'Poppins',sans-serif;font-weight:800;font-size:1.8rem;color:var(--text)">
      Welcome back, <?= clean($_SESSION['full_name']) ?>! 👋
    </h1>
    <p style="color:var(--text-muted)"><?= date('l, F d, Y') ?></p>
  </div>
  <!-- Quick Actions -->
  <div class="d-flex gap-2">
    <a href="products.php?action=add" class="btn btn-cw"><i class="bi bi-plus-lg"></i> Add Product</a>
    <a href="offers.php?action=add" class="btn btn-cw-outline"><i class="bi bi-tag-fill"></i> New Offer</a>
    <a href="orders.php" class="btn btn-warning"><i class="bi bi-bag-check"></i> View Orders</a>
  </div>
</div>

<?php admin_flash(); ?>

<?php if ($pending_orders > 0): ?>
  <div class="alert alert-warning cw-alert d-flex align-items-center gap-2 mb-4">
    <i class="bi bi-exclamation-triangle-fill flex-shrink-0"></i>
    <span>You have <strong><?= $pending_orders ?></strong> pending order(s) awaiting processing.</span>
    <a href="orders.php?filter=pending" class="btn btn-sm btn-warning ms-auto fw-bold">View Orders</a>
  </div>
<?php endif; ?>

<?php if (!empty($low_stock)): ?>
  <div class="alert alert-danger cw-alert d-flex align-items-center gap-2 mb-4">
    <i class="bi bi-box-seam flex-shrink-0"></i>
    <span><strong>Low Stock Alert:</strong> <?= count($low_stock) ?> product(s) running low.</span>
    <a href="products.php?filter=low_stock" class="btn btn-sm btn-danger ms-auto fw-bold">View Products</a>
  </div>
<?php endif; ?>

<!-- Today's Summary -->
<div class="row g-3 mb-4">
  <div class="col-12">
    <div class="admin-chart-card" style="background:linear-gradient(135deg,#F06292 0%,#E91E8C 100%);color:#fff">
      <div class="row align-items-center">
        <div class="col-md-6">
          <h5 class="fw-800 mb-2"><i class="bi bi-calendar-check"></i> Today's Performance</h5>
          <div class="d-flex gap-4">
            <div>
              <div style="font-size:2rem;font-weight:800"><?= peso($today_revenue) ?></div>
              <div style="opacity:.9;font-size:.9rem">Revenue Today</div>
            </div>
            <div>
              <div style="font-size:2rem;font-weight:800"><?= $today_orders ?></div>
              <div style="opacity:.9;font-size:.9rem">Orders Today</div>
            </div>
          </div>
        </div>
        <div class="col-md-6 text-md-end mt-3 mt-md-0">
          <div class="d-inline-block text-center" style="background:rgba(255,255,255,.2);border-radius:12px;padding:1rem 1.5rem">
            <div style="font-size:.85rem;opacity:.9">Weekly Revenue</div>
            <div style="font-size:1.5rem;font-weight:800"><?= peso($week_revenue) ?></div>
            <div style="font-size:.8rem;opacity:.9">
              <?php if ($revenue_change > 0): ?>
                <i class="bi bi-arrow-up-circle-fill"></i> +<?= $revenue_change ?>% vs last week
              <?php elseif ($revenue_change < 0): ?>
                <i class="bi bi-arrow-down-circle-fill"></i> <?= $revenue_change ?>% vs last week
              <?php else: ?>
                <i class="bi bi-dash-circle"></i> Same as last week
              <?php endif; ?>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Stat Cards -->
<div class="row g-3 mb-4">
  <?php foreach ([
    ['💰','Total Revenue',        peso($total_revenue),   'linear-gradient(135deg,#F06292,#E91E8C)', '+12%'],
    ['📦','Total Orders',         number_format($total_orders), 'linear-gradient(135deg,#29B6F6,#0288D1)', '+8%'],
    ['👥','Customers',            number_format($total_customers),'linear-gradient(135deg,#66BB6A,#388E3C)', '+15%'],
    ['🎁','Active Offers',        number_format($active_offers),'linear-gradient(135deg,#AB47BC,#7B1FA2)', null],
  ] as [$ico,$lbl,$val,$grad,$trend]): ?>
    <div class="col-6 col-lg-3">
      <div class="admin-stat-card" style="position:relative;overflow:hidden">
        <div class="d-flex align-items-center gap-3">
          <div class="stat-icon" style="background:<?= $grad ?>"><?= $ico ?></div>
          <div>
            <div class="stat-value"><?= $val ?></div>
            <div class="stat-label"><?= $lbl ?></div>
            <?php if ($trend): ?>
              <div style="font-size:.75rem;color:#4CAF50;font-weight:700"><i class="bi bi-trending-up"></i> <?= $trend ?></div>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<!-- Charts Row -->
<div class="row g-4 mb-4">
  <div class="col-lg-7">
    <div class="admin-chart-card">
      <h6 class="fw-800 mb-3"><i class="bi bi-bar-chart-fill" style="color:var(--primary)"></i> Monthly Sales Revenue (&#8369;)</h6>
      <canvas id="salesBar" height="210"></canvas>
    </div>
  </div>
  <div class="col-lg-5">
    <div class="admin-chart-card">
      <h6 class="fw-800 mb-3"><i class="bi bi-pie-chart-fill" style="color:var(--primary)"></i> Orders by Status</h6>
      <canvas id="statusPie" height="210"></canvas>
    </div>
  </div>
  <div class="col-lg-4">
    <div class="admin-chart-card">
      <h6 class="fw-800 mb-3"><i class="bi bi-record-circle" style="color:var(--primary)"></i> Payment Methods</h6>
      <canvas id="payDonut" height="200"></canvas>
    </div>
  </div>
  <div class="col-lg-4">
    <div class="admin-chart-card">
      <h6 class="fw-800 mb-3"><i class="bi bi-exclamation-triangle" style="color:var(--primary)"></i> Low Stock Alert</h6>
      <?php if ($low_stock): ?>
        <div class="list-group list-group-flush">
          <?php foreach ($low_stock as $product): ?>
            <div class="list-group-item d-flex justify-content-between align-items-center px-0" style="background:transparent;border-color:var(--border)">
              <div>
                <div class="fw-700" style="font-size:.9rem"><?= clean($product['name']) ?></div>
                <div style="font-size:.75rem;color:var(--text-muted)">Min: <?= $product['min_stock'] ?: 10 ?></div>
              </div>
              <span class="badge bg-danger rounded-pill"><?= $product['stock_quantity'] ?> left</span>
            </div>
          <?php endforeach; ?>
        </div>
        <a href="products.php" class="btn btn-sm btn-outline-danger w-100 mt-2">Restock Products</a>
      <?php else: ?>
        <div class="text-center py-4">
          <i class="bi bi-check-circle-fill" style="font-size:3rem;color:#4CAF50"></i>
          <p class="mt-2 mb-0" style="color:var(--text-muted)">All products well stocked!</p>
        </div>
      <?php endif; ?>
    </div>
  </div>
  <div class="col-lg-7">
    <div class="admin-chart-card">
      <h6 class="fw-800 mb-3"><i class="bi bi-trophy-fill" style="color:var(--primary)"></i> Top Products</h6>
      <?php if ($top): ?>
        <div class="table-responsive cw-table rounded">
          <table class="table mb-0 table-sm">
            <thead><tr><th>Product</th><th>Orders</th><th>Revenue</th></tr></thead>
            <tbody>
              <?php foreach ($top as $i => $t): ?>
                <tr>
                  <td><?= ['🥇','🥈','🥉','4️⃣','5️⃣'][$i] ?> <?= clean($t['name']) ?></td>
                  <td><?= $t['sold'] ?></td>
                  <td class="fw-800" style="color:var(--primary)"><?= peso($t['revenue']) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php else: ?>
        <p style="color:var(--text-muted)">No order data yet.</p>
      <?php endif; ?>
    </div>
  </div>
</div>

<!-- Recent Orders -->
<div class="admin-chart-card">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h6 class="fw-800 mb-0"><i class="bi bi-clock-history" style="color:var(--primary)"></i> Recent Orders</h6>
    <a href="orders.php" class="btn btn-sm btn-cw-outline">View All</a>
  </div>
  <div class="table-responsive cw-table rounded">
    <table class="table mb-0">
      <thead><tr><th>#</th><th>Customer</th><th>Amount</th><th>Payment</th><th>Status</th><th>Date</th><th>Update</th></tr></thead>
      <tbody>
        <?php foreach ($recent as $o): ?>
          <tr>
            <td class="fw-800">#<?= str_pad($o['id'],6,'0',STR_PAD_LEFT) ?></td>
            <td><?= clean($o['full_name']) ?></td>
            <td class="fw-800" style="color:var(--primary)"><?= peso($o['total_amount']) ?></td>
            <td><?= $pm_labels[$o['payment_method']] ?? ucfirst($o['payment_method']) ?></td>
            <td><span class="status-badge status-<?= $o['status'] ?>"><?= ucfirst($o['status']) ?></span></td>
            <td><?= date('M d, Y', strtotime($o['created_at'])) ?></td>
            <td>
              <form method="POST" action="update_status.php" class="d-flex gap-1">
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

<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.2/js/bootstrap.bundle.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
<script>
const dark   = <?= json_encode(getTheme() === 'dark') ?>;
const grid   = dark ? 'rgba(255,255,255,.1)' : 'rgba(0,0,0,.08)';
const txt    = dark ? '#FFF8E7' : '#2D1B00';

new Chart(document.getElementById('salesBar'), {
  type:'bar',
  data:{ labels:<?= json_encode($months) ?>, datasets:[{
    label:'Revenue (&#8369;)', data:<?= json_encode($sales) ?>,
    backgroundColor:['#F06292','#F48FB1','#E91E8C','#EC407A','#FF80AB','#F06292'],
    borderRadius:8, borderSkipped:false
  }]},
  options:{responsive:true,plugins:{legend:{display:false},tooltip:{callbacks:{label:c=>'&#8369;'+c.raw.toLocaleString()}}},
    scales:{x:{grid:{color:grid},ticks:{color:txt}},y:{grid:{color:grid},ticks:{color:txt,callback:v=>'&#8369;'+v.toLocaleString()}}}}
});

new Chart(document.getElementById('statusPie'), {
  type:'pie',
  data:{ labels:['Pending','Processing','Completed','Cancelled'],
    datasets:[{data:<?= json_encode($status_counts) ?>, backgroundColor:['#FFA726','#29B6F6','#66BB6A','#EF5350'], borderWidth:2, borderColor:dark?'#1A0F00':'#fff'}]},
  options:{responsive:true,plugins:{legend:{position:'bottom',labels:{color:txt,padding:12}}}}
});

new Chart(document.getElementById('payDonut'), {
  type:'doughnut',
  data:{ labels:['GCash','Credit Card','COD','Maya','GrabPay'],
    datasets:[{data:<?= json_encode($pay_counts) ?>, backgroundColor:['#00BCD4','#7B1FA2','#FF8F00','#9C27B0','#4CAF50'], borderWidth:2, borderColor:dark?'#1A0F00':'#fff'}]},
  options:{responsive:true,cutout:'65%',plugins:{legend:{position:'bottom',labels:{color:txt,padding:12,boxWidth:12,font:{size:11}}}}}
});
</script>
<?php close_admin_layout(); ?>

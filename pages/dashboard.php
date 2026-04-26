<?php
require_once '../includes/auth.php';
requireAdmin();
require_once '../config/database.php';

$today = date('Y-m-d');

$salesToday = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT COALESCE(SUM(total_amount),0) AS total, COUNT(*) AS cnt
     FROM orders WHERE DATE(created_at)='$today' AND status='completed'"));

$totalProducts = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS cnt FROM products"))['cnt'];
$totalRevenue  = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COALESCE(SUM(total_amount),0) AS total FROM orders WHERE status='completed'"))['total'];
$totalOrders   = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS cnt FROM orders WHERE status='completed'"))['cnt'];

$topProducts = mysqli_query($conn,
    "SELECT p.name, SUM(oi.quantity) AS qty
     FROM order_items oi JOIN products p ON p.id=oi.product_id
     JOIN orders o ON o.id=oi.order_id WHERE o.status='completed'
     GROUP BY oi.product_id ORDER BY qty DESC LIMIT 5");

$recentOrders = mysqli_query($conn,
    "SELECT o.*, u.full_name FROM orders o JOIN users u ON u.id=o.user_id
     ORDER BY o.created_at DESC LIMIT 10");

$bestToday = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT p.name, SUM(oi.quantity) AS qty
     FROM order_items oi JOIN products p ON p.id=oi.product_id
     JOIN orders o ON o.id=oi.order_id
     WHERE DATE(o.created_at)='$today' AND o.status='completed'
     GROUP BY oi.product_id ORDER BY qty DESC LIMIT 1"));

$chartData = [];
for ($i = 6; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-$i days"));
    $r = mysqli_fetch_assoc(mysqli_query($conn,
        "SELECT COALESCE(SUM(total_amount),0) AS t FROM orders WHERE DATE(created_at)='$d' AND status='completed'"));
    $chartData[] = ['date' => date('D', strtotime($d)), 'total' => (float)$r['t']];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Dashboard — ScoopDelight</title>
  <link rel="stylesheet" href="../assets/css/style.css">
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
</head>
<body>
<div class="app-layout">
  <?php require_once '../includes/nav.php'; ?>
  <main class="main-content fade-in">

    <div class="page-header">
      <div class="page-header-left">
        <button class="hamburger" onclick="openSidebar()">☰</button>
        <div>
          <h1 class="page-title">Dashboard</h1>
          <p class="page-subtitle">Welcome back, <?= htmlspecialchars($_SESSION['user_name']) ?> · <?= date('l, F j') ?></p>
        </div>
      </div>
      <a href="pos.php" class="btn btn-primary">🛒 New Order</a>
    </div>

    <!-- STAT CARDS -->
    <div class="grid-4 mb-6">
      <div class="stat-card stat-rose">
        <div class="stat-card-top">
          <div class="stat-icon">💰</div>
        </div>
        <div>
          <div class="stat-value"><?= '₱' . number_format($salesToday['total'], 0) ?></div>
          <div class="stat-label">Sales Today</div>
        </div>
      </div>
      <div class="stat-card stat-peach">
        <div class="stat-card-top">
          <div class="stat-icon">🧾</div>
        </div>
        <div>
          <div class="stat-value"><?= (int)$salesToday['cnt'] ?></div>
          <div class="stat-label">Orders Today</div>
        </div>
      </div>
      <div class="stat-card stat-teal">
        <div class="stat-card-top">
          <div class="stat-icon">🍨</div>
        </div>
        <div>
          <div class="stat-value"><?= $totalProducts ?></div>
          <div class="stat-label">Products</div>
        </div>
      </div>
      <div class="stat-card stat-violet">
        <div class="stat-card-top">
          <div class="stat-icon">📈</div>
        </div>
        <div>
          <div class="stat-value"><?= '₱' . number_format($totalRevenue, 0) ?></div>
          <div class="stat-label">All-Time Revenue</div>
        </div>
      </div>
    </div>

    <?php if ($bestToday): ?>
    <div class="hero-stat mb-6">
      <div style="font-size:2.4rem">🏆</div>
      <div>
        <div class="hero-stat-label">Today's Best Seller</div>
        <div class="hero-stat-name"><?= htmlspecialchars($bestToday['name']) ?></div>
        <div class="hero-stat-sub"><?= $bestToday['qty'] ?> units sold today</div>
      </div>
    </div>
    <?php endif; ?>

    <div style="display:grid;grid-template-columns:1.7fr 1fr;gap:20px;margin-bottom:24px" class="chart-grid">

      <div class="card">
        <div class="flex-between mb-5">
          <h3 style="font-size:1.05rem;letter-spacing:-.01em">Sales — Last 7 Days</h3>
          <span style="font-size:.75rem;color:var(--text-3);font-weight:600"><?= date('M j',strtotime('-6 days')) ?> – <?= date('M j') ?></span>
        </div>
        <div class="chart-container">
          <canvas id="salesChart"></canvas>
        </div>
      </div>

      <div class="card">
        <h3 style="font-size:1.05rem;letter-spacing:-.01em;margin-bottom:16px">Top Products</h3>
        <?php
        $rank = 1;
        while ($p = mysqli_fetch_assoc($topProducts)):
          $cls = $rank <= 3 ? "rank-$rank" : 'rank-rest';
        ?>
        <div class="top-item">
          <div class="top-rank <?= $cls ?>"><?= $rank ?></div>
          <div class="top-name"><?= htmlspecialchars($p['name']) ?></div>
          <div class="top-qty"><?= $p['qty'] ?></div>
        </div>
        <?php $rank++; endwhile; ?>
        <?php if ($rank === 1): ?>
        <p style="color:var(--text-3);text-align:center;padding:24px 0;font-size:.875rem">No sales data yet</p>
        <?php endif; ?>
      </div>
    </div>

    <!-- RECENT ORDERS -->
    <div class="card">
      <div class="flex-between mb-5">
        <h3 style="font-size:1.05rem;letter-spacing:-.01em">Recent Orders</h3>
        <a href="reports.php" class="btn btn-secondary btn-sm">View All →</a>
      </div>
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Order #</th>
              <th>Cashier</th>
              <th>Total</th>
              <th>Status</th>
              <th>Time</th>
            </tr>
          </thead>
          <tbody>
            <?php while ($o = mysqli_fetch_assoc($recentOrders)): ?>
            <tr>
              <td><strong style="font-family:'Syne',sans-serif">#<?= str_pad($o['id'],4,'0',STR_PAD_LEFT) ?></strong></td>
              <td><?= htmlspecialchars($o['full_name']) ?></td>
              <td><strong style="color:var(--rose);font-family:'Syne',sans-serif">₱<?= number_format($o['total_amount'],2) ?></strong></td>
              <td><span class="badge badge-green">Completed</span></td>
              <td style="color:var(--text-3);font-size:.82rem"><?= date('g:i A', strtotime($o['created_at'])) ?></td>
            </tr>
            <?php endwhile; ?>
            <?php if (!$totalOrders): ?>
            <tr><td colspan="5" style="text-align:center;color:var(--text-3);padding:36px">No orders yet — start selling! 🍦</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

  </main>
</div>

<script src="../assets/js/main.js"></script>
<script>
const cd = <?= json_encode($chartData) ?>;
new Chart(document.getElementById('salesChart'), {
  type: 'bar',
  data: {
    labels: cd.map(d => d.date),
    datasets: [{
      data: cd.map(d => d.total),
      backgroundColor: cd.map((_,i) => i === cd.length-1 ? 'rgba(244,63,114,.85)' : 'rgba(255,140,85,.6)'),
      borderRadius: 10, borderSkipped: false,
    }]
  },
  options: {
    responsive:true, maintainAspectRatio:false,
    plugins:{ legend:{display:false}, tooltip:{ callbacks:{ label: c => '₱'+c.parsed.y.toFixed(2) } } },
    scales:{
      y:{ beginAtZero:true, grid:{color:'rgba(0,0,0,.04)'}, ticks:{callback:v=>'₱'+v, font:{family:'Plus Jakarta Sans'}} },
      x:{ grid:{display:false}, ticks:{font:{family:'Plus Jakarta Sans',weight:'600'}} }
    }
  }
});
</script>
<style>
@media(max-width:900px){ .chart-grid{grid-template-columns:1fr !important} }
</style>
</body>
</html>
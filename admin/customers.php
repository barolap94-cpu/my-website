<?php
require_once '../config.php'; requireAdmin(); require_once 'includes/admin_layout.php';
if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action']??'')==='delete') {
    $id=intval($_POST['id']??0);
    if($id && $id !== intval($_SESSION['user_id'])){
        $pdo->prepare("DELETE FROM orders WHERE user_id=?")->execute([$id]);
        $pdo->prepare("DELETE FROM users WHERE id=? AND role='customer'")->execute([$id]);
        setFlash('success','Customer removed.');
    }
    header('Location: customers.php'); exit;
}
$customers=$pdo->query("SELECT u.*,COUNT(o.id) AS orders,COALESCE(SUM(o.total_amount),0) AS spent FROM users u LEFT JOIN orders o ON o.user_id=u.id WHERE u.role='customer' GROUP BY u.id ORDER BY u.created_at DESC")->fetchAll();
open_admin_layout('customers.php','Customers — ChimeWorks Admin'); admin_flash();
?>
<h1 style="font-family:'Poppins',sans-serif;font-weight:800;font-size:1.8rem;color:var(--text)"><i class="bi bi-people" style="color:var(--primary)"></i> Customers</h1>
<p style="color:var(--text-muted)"><?=count($customers)?> registered customer(s)</p>
<div class="table-responsive cw-table rounded">
  <table class="table mb-0">
    <thead><tr><th>#</th><th>Name</th><th>Username</th><th>Email</th><th>Phone</th><th>Orders</th><th>Total Spent</th><th>Joined</th><th></th></tr></thead>
    <tbody>
      <?php foreach($customers as $c): ?>
        <tr>
          <td><?=$c['id']?></td>
          <td class="fw-800"><?=clean($c['full_name'])?></td>
          <td><code><?=clean($c['username'])?></code></td>
          <td><?=clean($c['email']??'—')?></td>
          <td><?=clean($c['phone']??'—')?></td>
          <td><?=$c['orders']?></td>
          <td class="fw-800" style="color:var(--primary)"><?=peso($c['spent'])?></td>
          <td><?=date('M d, Y',strtotime($c['created_at']))?></td>
          <td>
            <form method="POST" onsubmit="return confirm('Remove this customer and all their orders permanently?')">
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="id" value="<?=$c['id']?>">
              <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash3"></i></button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php close_admin_layout(); ?>

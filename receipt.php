<?php
require_once 'config.php'; requireLogin();
$oid=intval($_GET['order_id']??0);
if(isAdmin()){$s=$pdo->prepare("SELECT o.*,u.full_name,u.email,u.phone FROM orders o JOIN users u ON u.id=o.user_id WHERE o.id=?");$s->execute([$oid]);}
else{$s=$pdo->prepare("SELECT o.*,u.full_name,u.email,u.phone FROM orders o JOIN users u ON u.id=o.user_id WHERE o.id=? AND o.user_id=?");$s->execute([$oid,$_SESSION['user_id']]);}
$order=$s->fetch(); if(!$order){header('Location: orders.php');exit;}
$items=$pdo->prepare("SELECT oi.*,p.name AS pname,sz.label AS slabel FROM order_items oi JOIN products p ON p.id=oi.product_id LEFT JOIN sizes sz ON sz.id=oi.size_id WHERE oi.order_id=? ORDER BY oi.id");
$items->execute([$oid]); $items=$items->fetchAll();
$pl=['gcash'=>'📱 GCash (Mobile Wallet)','credit_card'=>'💳 Credit / Debit Card','cash'=>'💵 Cash on Delivery'];
$pageTitle='Receipt #'.str_pad($oid,6,'0',STR_PAD_LEFT);
include 'includes/head.php'; include 'includes/navbar.php'; include 'includes/layout_open.php';
?>
<div class="no-print d-flex gap-2 mb-4 flex-wrap">
  <a href="orders.php" class="btn btn-cw-outline"><i class="bi bi-arrow-left-circle-fill"></i> Back to Orders</a>
  <button onclick="window.print()" class="btn btn-cw"><i class="bi bi-printer-fill"></i> Print Receipt</button>
  <a href="menu.php" class="btn btn-cw-outline"><i class="bi bi-basket3-fill"></i> Order Again</a>
</div>
<div class="receipt-wrapper">
  <div class="receipt-logo-area">
    <span class="receipt-logo-bell">🔔</span>
    <div class="receipt-shop-name">ChimeWorks Creamery</div>
    <div class="receipt-tagline">Premium Artisan Ice Cream &bull; Every Scoop Rings with Joy</div>
    <div class="receipt-contact"><i class="bi bi-geo-alt-fill"></i> 123 Sundae Street, Quezon City, Metro Manila 1100</div>
    <div class="receipt-contact"><i class="bi bi-telephone-fill"></i> +63 917 123 4567 &bull; <i class="bi bi-envelope-fill"></i> hello@chimeworks.ph</div>
    <div class="receipt-contact"><i class="bi bi-clock-fill"></i> Monday – Sunday | 10:00 AM – 10:00 PM</div>
  </div>
  <div class="text-center my-3">
    <span style="font-size:.8rem;font-weight:800;color:#F06292;text-transform:uppercase;letter-spacing:3px;border:2px solid #F06292;padding:4px 18px;border-radius:20px">Official Receipt</span>
  </div>
  <div class="receipt-section-title">Order Information</div>
  <div class="receipt-row"><span>Receipt Number</span><span><strong>#<?= str_pad($oid,6,'0',STR_PAD_LEFT) ?></strong></span></div>
  <div class="receipt-row"><span>Date &amp; Time</span><span><?= date('F d, Y \a\t h:i A',strtotime($order['created_at'])) ?></span></div>
  <div class="receipt-row"><span>Order Status</span><span style="font-weight:800;text-transform:capitalize;color:<?= match($order['status']){'completed'=>'#155724','cancelled'=>'#721c24','processing'=>'#004085',default=>'#856404'} ?>"><?= ucfirst($order['status']) ?></span></div>
  <div class="receipt-row"><span>Payment Status</span><span style="font-weight:800;color:<?= ($order['payment_status']??'pending')==='paid'?'#155724':'#856404' ?>"><?= ucfirst($order['payment_status']??'Pending') ?></span></div>
  <div class="receipt-section-title" style="margin-top:1.2rem">Customer Details</div>
  <div class="receipt-row"><span>Full Name</span><span><?= clean($order['full_name']) ?></span></div>
  <?php if($order['email']): ?><div class="receipt-row"><span>Email</span><span><?= clean($order['email']) ?></span></div><?php endif; ?>
  <?php if($order['phone']): ?><div class="receipt-row"><span>Phone</span><span><?= clean($order['phone']) ?></span></div><?php endif; ?>
  <div class="receipt-row" style="align-items:flex-start"><span>Delivery Address</span><span style="text-align:right;max-width:58%"><?= nl2br(clean($order['delivery_address'])) ?></span></div>
  <?php if($order['notes']): ?><div class="receipt-row" style="align-items:flex-start"><span>Instructions</span><span style="text-align:right;max-width:58%;font-style:italic"><?= clean($order['notes']) ?></span></div><?php endif; ?>
  <div class="receipt-section-title" style="margin-top:1.2rem">Payment Method</div>
  <div class="receipt-row"><span>Method</span><span><?= $pl[$order['payment_method']]??ucfirst($order['payment_method']) ?></span></div>
  <div class="receipt-section-title" style="margin-top:1.2rem">Items Ordered</div>
  <?php $sub=0; foreach($items as $item): $d=json_decode($item['toppings_json']??'{}',true); $fn=$d['flavor_names']??[]; $tn=$d['topping_names']??[]; $sub+=floatval($item['subtotal']); ?>
    <div style="padding:8px 0;border-bottom:1px dotted #ddd">
      <div class="receipt-row" style="border:none;padding:0;margin-bottom:3px"><span style="font-weight:800"><?= clean($item['pname']) ?> &times;<?= $item['quantity'] ?></span><span style="font-weight:800"><?= peso($item['subtotal']) ?></span></div>
      <div class="receipt-item-desc"><?= $item['scoops'] ?> scoop<?=$item['scoops']>1?'s':''?><?php if($item['slabel']): ?> &bull; <?= clean($item['slabel']) ?><?php endif; ?> &bull; Unit: <?= peso($item['unit_price']) ?></div>
      <?php if($fn): ?><div class="receipt-item-desc">Flavours: <?= implode(', ',array_map('htmlspecialchars',$fn)) ?></div><?php endif; ?>
      <?php if($tn): ?><div class="receipt-item-desc">Toppings: <?= implode(', ',array_map('htmlspecialchars',$tn)) ?></div><?php endif; ?>
    </div>
  <?php endforeach; ?>
  <div style="margin-top:.8rem">
    <div class="receipt-row"><span>Items Subtotal</span><span><?= peso($sub) ?></span></div>
    <?php if(floatval($order['discount_applied'])>0): ?><div class="receipt-row" style="color:#155724;font-weight:700"><span>Promotional Discount</span><span>&minus;<?= peso($order['discount_applied']) ?></span></div><?php endif; ?>
    <div class="receipt-row"><span>Delivery Fee</span><span style="color:#155724;font-weight:700">FREE</span></div>
    <div class="receipt-row total"><span>TOTAL AMOUNT DUE</span><span><?= peso($order['total_amount']) ?></span></div>
  </div>
  <div class="receipt-footer">
    <div class="receipt-thankyou"><i class="bi bi-heart-fill" style="color:#F06292"></i> Thank you for choosing ChimeWorks Creamery!</div>
    <p>We hope every scoop brings a smile to your face.</p>
    <p>For concerns: <strong>hello@chimeworks.ph</strong> or <strong>+63 917 123 4567</strong></p>
    <p>Follow us @ChimeWorksCreamery on Facebook &amp; Instagram</p>
    <div style="margin:1rem 0;border-top:1px dashed #ddd"></div>
    <p style="font-size:.72rem;color:#aaa">Official receipt &bull; ChimeWorks Creamery &bull; BRN: 2024-QC-001234 &bull; TIN: 123-456-789-000</p>
    <p style="font-size:.72rem;color:#ccc;margin-top:4px">Printed on <?= date('F d, Y \a\t h:i A') ?></p>
  </div>
</div>
<?php include 'includes/layout_close.php'; ?>

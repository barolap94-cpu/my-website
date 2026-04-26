<?php
require_once '../config.php';
requireAdmin();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = intval($_POST['order_id'] ?? 0);
    $st = $_POST['status'] ?? '';
    if ($id && in_array($st, ['pending','processing','completed','cancelled'])) {
        $pdo->prepare("UPDATE orders SET status=? WHERE id=?")->execute([$st, $id]);
        setFlash('success', "Order #".str_pad($id,6,'0',STR_PAD_LEFT)." updated to ".ucfirst($st).".");
    }
}
$ref = $_SERVER['HTTP_REFERER'] ?? 'orders.php';
if (!str_contains($ref, $_SERVER['HTTP_HOST'])) $ref = 'orders.php';
header("Location: $ref"); exit;

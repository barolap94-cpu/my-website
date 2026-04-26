<?php
require_once '../config.php';

if (!function_exists('require_login')) {
    function require_login()
    {
        if (!isset($_SESSION['user'])) {
            header("Location: login.php");
            exit();
        }
    }
}

require_login();

if (!function_exists('is_admin')) {
    function is_admin()
    {
        return isset($_SESSION['user']['role']) && $_SESSION['user']['role'] === 'admin';
    }
}

// Only admins can update order status
if (!is_admin()) {
    header("Location: orders.php");
    exit();
}

$order_id = $_POST['order_id'] ?? '';
$new_status = $_POST['status'] ?? '';

if (empty($order_id) || empty($new_status)) {
    $_SESSION['error'] = "Invalid request";
    header("Location: orders.php");
    exit();
}

// Validate status
$valid_statuses = ['pending', 'processing', 'completed', 'cancelled'];
if (!in_array($new_status, $valid_statuses)) {
    $_SESSION['error'] = "Invalid status";
    header("Location: orders.php");
    exit();
}

try {
    // Update order status
    $stmt = $db->prepare("UPDATE orders SET status = ? WHERE id = ?");
    $stmt->execute([$new_status, $order_id]);
    
    $_SESSION['success'] = "Order #".str_pad($order_id, 6, '0', STR_PAD_LEFT)." status updated to ".ucfirst($new_status);
    
} catch(PDOException $e) {
    $_SESSION['error'] = "Error updating order status";
}

header("Location: orders.php");
exit();
?>

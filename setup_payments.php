<?php
// Run this file once to create payment_logs table
require_once 'config.php';

try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS payment_logs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        order_id INT NOT NULL,
        method VARCHAR(50) NOT NULL,
        status VARCHAR(50) NOT NULL,
        transaction_id VARCHAR(255) NULL,
        request_data TEXT NULL,
        response_data TEXT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_order (order_id),
        INDEX idx_status (status)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    
    echo "✅ Payment logs table created successfully!<br>";
    echo "✅ Ready for real payment integration.<br><br>";
    
    echo "<h3>To enable REAL payments, you need:</h3>";
    echo "<ul>";
    echo "<li><strong>GCash:</strong> Apply for GCash for Business API at <a href='https://gcash.com/business' target='_blank'>gcash.com/business</a></li>";
    echo "<li><strong>Credit Cards:</strong> Sign up for Stripe (stripe.com) or PayMongo (paymongo.com)</li>";
    echo "<li><strong>Maya:</strong> Apply for Maya Business at <a href='https://maya.ph/business' target='_blank'>maya.ph/business</a></li>";
    echo "<li><strong>GrabPay:</strong> Apply for GrabPay Merchant at <a href='https://grab.com/ph/merchant' target='_blank'>grab.com/ph/merchant</a></li>";
    echo "</ul>";
    
    echo "<p>After getting API credentials, update them in <code>payment_process.php</code></p>";
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage();
}

<?php
require_once '../config.php';

echo "<h2>Update User Roles System</h2>";
echo "<style>body { font-family: Arial; margin: 20px; } .success { color: green; } .error { color: red; } .info { color: blue; }</style>";

try {
    // Add role column to users table
    $stmt = $db->query("DESCRIBE users");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    if (!in_array('role', $columns)) {
        $db->query("ALTER TABLE users ADD COLUMN role ENUM('admin', 'customer') DEFAULT 'customer' AFTER email");
        echo "<p class='success'>Added 'role' column to users table</p>";
    } else {
        echo "<p class='info'>Role column already exists</p>";
    }
    
    // Update existing admin user to have admin role
    $stmt = $db->prepare("UPDATE users SET role = 'admin' WHERE username = 'admin'");
    $stmt->execute();
    echo "<p class='success'>Updated admin user role</p>";
    
    // Create a sample customer user
    $stmt = $db->prepare("SELECT COUNT(*) as count FROM users WHERE username = 'customer'");
    $stmt->execute();
    $customer_exists = $stmt->fetch()['count'] > 0;
    
    if (!$customer_exists) {
        $password = 'customer123';
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        $stmt = $db->prepare("
            INSERT INTO users (username, password, email, role, full_name, phone, address) 
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            'customer',
            $hashed_password,
            'customer@icecream.com',
            'customer',
            'John Customer',
            '09123456788',
            '456 Customer St, City'
        ]);
        echo "<p class='success'>Created sample customer user</p>";
    }
    
    // Show all users
    echo "<h3>Current Users:</h3>";
    $stmt = $db->query("SELECT id, username, email, role, full_name FROM users ORDER BY role, username");
    $users = $stmt->fetchAll();
    
    echo "<table border='1' style='border-collapse: collapse; margin: 20px 0;'>";
    echo "<tr><th>ID</th><th>Username</th><th>Email</th><th>Role</th><th>Full Name</th></tr>";
    
    foreach ($users as $user) {
        echo "<tr>";
        echo "<td>" . $user['id'] . "</td>";
        echo "<td>" . htmlspecialchars($user['username']) . "</td>";
        echo "<td>" . htmlspecialchars($user['email']) . "</td>";
        echo "<td><strong>" . htmlspecialchars($user['role']) . "</strong></td>";
        echo "<td>" . htmlspecialchars($user['full_name']) . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    echo "<div style='background: #e8f5e8; padding: 15px; border-radius: 10px; margin: 20px 0;'>";
    echo "<h4>Login Credentials:</h4>";
    echo "<p><strong>Admin:</strong> admin / admin123</p>";
    echo "<p><strong>Customer:</strong> customer / customer123</p>";
    echo "</div>";
    
    echo "<p class='success'>User roles system updated successfully!</p>";
    
} catch(PDOException $e) {
    echo "<p class='error'>Error: " . $e->getMessage() . "</p>";
}

echo "<hr>";
echo "<p><a href='login.php'>Go to Login</a> | <a href='index.php'>Go to Home</a></p>";
?>

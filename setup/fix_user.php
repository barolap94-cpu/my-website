<?php
require_once '../config.php';

echo "<h2>Fix Admin User Account</h2>";

try {
    // Delete existing admin user
    $stmt = $db->prepare("DELETE FROM users WHERE username = 'admin'");
    $stmt->execute();
    echo "<p>✅ Removed existing admin user</p>";
    
    // Create new admin user with fresh password hash
    $password = 'admin123';
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    
    $stmt = $db->prepare("
        INSERT INTO users (username, password, email, phone, address) 
        VALUES (?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        'admin',
        $hashed_password,
        'admin@icecream.com',
        '09123456789',
        '123 Main St, City'
    ]);
    
    echo "<p>✅ Created new admin user</p>";
    echo "<p><strong>Username:</strong> admin</p>";
    echo "<p><strong>Password:</strong> admin123</p>";
    echo "<p><strong>New Hash:</strong> " . $hashed_password . "</p>";
    
    // Test the new user
    echo "<h3>Testing Login:</h3>";
    $stmt = $db->prepare("SELECT id, username, password FROM users WHERE username = ?");
    $stmt->execute(['admin']);
    $user = $stmt->fetch();
    
    if ($user && password_verify('admin123', $user['password'])) {
        echo "<p style='color: green;'>✅ Login test successful!</p>";
        echo "<p><a href='login.php'>Go to Login Page</a></p>";
    } else {
        echo "<p style='color: red;'>❌ Login test failed!</p>";
    }
    
} catch(PDOException $e) {
    echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
}

echo "<hr>";
echo "<p><a href='test_db.php'>Test Database</a> | <a href='login.php'>Login Page</a></p>";
?>

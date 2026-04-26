<?php
require_once '../config.php';

echo "<h2>Create Admin User</h2>";

try {
    // Check if admin user already exists
    $stmt = $db->prepare("SELECT COUNT(*) as count FROM users WHERE username = 'admin'");
    $stmt->execute();
    $result = $stmt->fetch();
    
    if ($result['count'] > 0) {
        echo "<p>ℹ️ Admin user already exists. Deleting and recreating...</p>";
        $stmt = $db->prepare("DELETE FROM users WHERE username = 'admin'");
        $stmt->execute();
    }
    
    // Create admin user
    $password = 'admin123';
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    
    $stmt = $db->prepare("
        INSERT INTO users (username, password, email, phone, address) 
        VALUES (?, ?, ?, ?, ?)
    ");
    
    $result = $stmt->execute([
        'admin',
        $hashed_password,
        'admin@icecream.com',
        '09123456789',
        '123 Main St, City'
    ]);
    
    if ($result) {
        echo "<p style='color: green; font-size: 18px;'>✅ Admin user created successfully!</p>";
        echo "<div style='background: #f0f8ff; padding: 15px; border-radius: 10px; margin: 20px 0;'>";
        echo "<h3>Login Credentials:</h3>";
        echo "<p><strong>Username:</strong> admin</p>";
        echo "<p><strong>Password:</strong> admin123</p>";
        echo "</div>";
        
        // Test the user
        echo "<h3>Testing Login:</h3>";
        $stmt = $db->prepare("SELECT id, username, password FROM users WHERE username = ?");
        $stmt->execute(['admin']);
        $user = $stmt->fetch();
        
        if ($user && password_verify('admin123', $user['password'])) {
            echo "<p style='color: green;'>✅ Login test successful!</p>";
        } else {
            echo "<p style='color: red;'>❌ Login test failed!</p>";
        }
        
        echo "<p><a href='login.php' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Go to Login Page</a></p>";
        
    } else {
        echo "<p style='color: red;'>❌ Failed to create admin user</p>";
    }
    
} catch(PDOException $e) {
    echo "<p style='color: red;'>❌ Database Error: " . $e->getMessage() . "</p>";
}

echo "<hr>";
echo "<p><a href='test_db.php'>Test Database</a> | <a href='login.php'>Login Page</a></p>";
?>

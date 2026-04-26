<?php
// Test database connection and user account
require_once '../config.php';

echo "<h2>Database Connection Test</h2>";

if ($db) {
    echo "<p style='color: green;'>✅ Database connection successful!</p>";
    
    // Test if users table exists and has data
    try {
        $stmt = $db->query("SELECT COUNT(*) as count FROM users");
        $result = $stmt->fetch();
        echo "<p>Number of users in database: " . $result['count'] . "</p>";
        
        // Show all users
        $stmt = $db->query("SELECT id, username, email FROM users");
        $users = $stmt->fetchAll();
        
        echo "<h3>Users in database:</h3>";
        echo "<table border='1' style='border-collapse: collapse; margin: 20px 0;'>";
        echo "<tr><th>ID</th><th>Username</th><th>Email</th></tr>";
        
        foreach ($users as $user) {
            echo "<tr>";
            echo "<td>" . $user['id'] . "</td>";
            echo "<td>" . htmlspecialchars($user['username']) . "</td>";
            echo "<td>" . htmlspecialchars($user['email']) . "</td>";
            echo "</tr>";
        }
        echo "</table>";
        
        // Test password verification
        echo "<h3>Password Verification Test:</h3>";
        $test_password = 'admin123';
        $stmt = $db->prepare("SELECT password FROM users WHERE username = ?");
        $stmt->execute(['admin']);
        $user = $stmt->fetch();
        
        if ($user) {
            echo "<p>Found user 'admin' in database</p>";
            echo "<p>Stored hash: " . $user['password'] . "</p>";
            
            if (password_verify($test_password, $user['password'])) {
                echo "<p style='color: green;'>✅ Password verification successful!</p>";
            } else {
                echo "<p style='color: red;'>❌ Password verification failed!</p>";
            }
        } else {
            echo "<p style='color: red;'>❌ User 'admin' not found!</p>";
        }
        
    } catch(PDOException $e) {
        echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
    }
    
} else {
    echo "<p style='color: red;'>❌ Database connection failed!</p>";
}

echo "<hr>";
echo "<p><a href='login.php'>Back to Login</a></p>";
?>

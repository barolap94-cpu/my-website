<?php
require_once '../config.php';

echo "<h2>Update Database Structure</h2>";

try {
    // Add full_name column if it doesn't exist
    $stmt = $db->query("DESCRIBE users");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    if (!in_array('full_name', $columns)) {
        $db->query("ALTER TABLE users ADD COLUMN full_name VARCHAR(100) NOT NULL AFTER email");
        echo "<p>✅ Added 'full_name' column to users table</p>";
    } else {
        echo "<p>ℹ️ 'full_name' column already exists</p>";
    }
    
    // Update existing user with full_name
    $stmt = $db->prepare("UPDATE users SET full_name = 'Administrator' WHERE username = 'admin'");
    $stmt->execute();
    echo "<p>✅ Updated admin user with full name</p>";
    
    // Show updated table structure
    echo "<h3>Updated Users Table Structure:</h3>";
    $stmt = $db->query("DESCRIBE users");
    $columns = $stmt->fetchAll();
    
    echo "<table border='1' style='border-collapse: collapse; margin: 20px 0;'>";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th></tr>";
    
    foreach ($columns as $column) {
        echo "<tr>";
        echo "<td>" . $column['Field'] . "</td>";
        echo "<td>" . $column['Type'] . "</td>";
        echo "<td>" . $column['Null'] . "</td>";
        echo "<td>" . $column['Key'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // Show all users
    echo "<h3>Users in Database:</h3>";
    $stmt = $db->query("SELECT id, username, email, full_name FROM users");
    $users = $stmt->fetchAll();
    
    echo "<table border='1' style='border-collapse: collapse; margin: 20px 0;'>";
    echo "<tr><th>ID</th><th>Username</th><th>Email</th><th>Full Name</th></tr>";
    
    foreach ($users as $user) {
        echo "<tr>";
        echo "<td>" . $user['id'] . "</td>";
        echo "<td>" . htmlspecialchars($user['username']) . "</td>";
        echo "<td>" . htmlspecialchars($user['email']) . "</td>";
        echo "<td>" . htmlspecialchars($user['full_name']) . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    echo "<p style='color: green;'><strong>✅ Database structure updated successfully!</strong></p>";
    echo "<p><a href='login.php'>Go to Login Page</a></p>";
    
} catch(PDOException $e) {
    echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
}

echo "<hr>";
echo "<p><a href='test_db.php'>Test Database</a> | <a href='login.php'>Login Page</a></p>";
?>

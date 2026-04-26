<?php
require_once 'config.php';

echo "<h2>Test Adding Staff User</h2>";

// Test 1: Check current users
echo "<h3>Current Users:</h3>";
$users = $pdo->query("SELECT id, username, role FROM users ORDER BY id DESC LIMIT 5")->fetchAll();
echo "<table border='1' cellpadding='5'>";
echo "<tr><th>ID</th><th>Username</th><th>Role</th></tr>";
foreach ($users as $u) {
    echo "<tr><td>{$u['id']}</td><td>{$u['username']}</td><td><strong>{$u['role']}</strong></td></tr>";
}
echo "</table>";

// Test 2: Try to add a staff user
$testUsername = 'teststaff' . time() . rand(1000, 9999);
$testPassword = 'test123';

echo "<h3>Adding Test Staff User:</h3>";
echo "Username: {$testUsername}<br>";
echo "Role: staff<br>";

try {
    // Check if username exists first
    $check = $pdo->prepare("SELECT id FROM users WHERE username=?");
    $check->execute([$testUsername]);
    if ($check->fetch()) {
        echo "<p style='color:orange'>⚠️ Username already exists, skipping...</p>";
    } else {
        $pdo->prepare("INSERT INTO users (username, password, full_name, email, role, created_at) VALUES (?, ?, ?, ?, ?, NOW())")
            ->execute([$testUsername, $testPassword, 'Test Staff', 'test@example.com', 'staff']);
        echo "<p style='color:green'>✅ Staff user added successfully!</p>";
    }
} catch (Exception $e) {
    echo "<p style='color:red'>❌ Error: " . $e->getMessage() . "</p>";
}

// Test 3: Verify the user was added
echo "<h3>Verify Staff User Was Added:</h3>";
$newUser = $pdo->prepare("SELECT * FROM users WHERE username=?");
$newUser->execute([$testUsername]);
$user = $newUser->fetch();

if ($user) {
    echo "<p style='color:green'>✅ Found user!</p>";
    echo "<pre>";
    print_r($user);
    echo "</pre>";
} else {
    echo "<p style='color:red'>❌ User not found!</p>";
}

// Test 4: Count all staff users
echo "<h3>Total Staff Users:</h3>";
$staffCount = $pdo->query("SELECT COUNT(*) FROM users WHERE role='staff'")->fetchColumn();
echo "<p>{$staffCount} staff user(s) in database</p>";

echo "<br><a href='admin/users.php'>Back to Users</a>";

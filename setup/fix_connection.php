<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Database Connection Fix</h2>";
echo "<style>body { font-family: Arial; margin: 20px; } .success { color: green; } .error { color: red; } .info { color: blue; }</style>";

// Step 1: Test basic connection
echo "<h3>Step 1: Testing Database Connection</h3>";

$host = 'localhost';
$dbname = 'ice_cream_shop';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "<p class='success'>Connected to MySQL server successfully!</p>";
    
    // Check if database exists
    $stmt = $pdo->query("SHOW DATABASES LIKE '$dbname'");
    $db_exists = $stmt->rowCount() > 0;
    
    if ($db_exists) {
        echo "<p class='success'>Database '$dbname' exists!</p>";
    } else {
        echo "<p class='error'>Database '$dbname' does not exist. Creating it...</p>";
        $pdo->exec("CREATE DATABASE IF NOT EXISTS $dbname");
        echo "<p class='success'>Database '$dbname' created!</p>";
    }
    
    // Connect to the specific database
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "<p class='success'>Connected to database '$dbname'!</p>";
    
    // Step 2: Check/Create users table
    echo "<h3>Step 2: Checking Users Table</h3>";
    
    $stmt = $pdo->query("SHOW TABLES LIKE 'users'");
    $table_exists = $stmt->rowCount() > 0;
    
    if (!$table_exists) {
        echo "<p class='info'>Creating users table...</p>";
        $pdo->exec("
            CREATE TABLE users (
                id INT AUTO_INCREMENT PRIMARY KEY,
                username VARCHAR(50) UNIQUE NOT NULL,
                password VARCHAR(255) NOT NULL,
                email VARCHAR(100) UNIQUE NOT NULL,
                full_name VARCHAR(100) NOT NULL,
                phone VARCHAR(20),
                address TEXT,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )
        ");
        echo "<p class='success'>Users table created!</p>";
    } else {
        echo "<p class='success'>Users table exists!</p>";
    }
    
    // Step 3: Check/Create admin user
    echo "<h3>Step 3: Creating Admin User</h3>";
    
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM users WHERE username = ?");
    $stmt->execute(['admin']);
    $user_exists = $stmt->fetch()['count'] > 0;
    
    if ($user_exists) {
        echo "<p class='info'>Admin user exists. Updating password...</p>";
        $new_password = 'admin123';
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        
        $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE username = ?");
        $stmt->execute([$hashed_password, 'admin']);
        echo "<p class='success'>Admin password updated!</p>";
    } else {
        echo "<p class='info'>Creating admin user...</p>";
        $password = 'admin123';
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        $stmt = $pdo->prepare("
            INSERT INTO users (username, password, email, full_name, phone, address) 
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            'admin',
            $hashed_password,
            'admin@icecream.com',
            'Administrator',
            '09123456789',
            '123 Main St, City'
        ]);
        echo "<p class='success'>Admin user created!</p>";
    }
    
    // Step 4: Test login credentials
    echo "<h3>Step 4: Testing Login Credentials</h3>";
    
    $stmt = $pdo->prepare("SELECT id, username, password FROM users WHERE username = ?");
    $stmt->execute(['admin']);
    $user = $stmt->fetch();
    
    if ($user && password_verify('admin123', $user['password'])) {
        echo "<p class='success'>Login test successful! Credentials work correctly.</p>";
    } else {
        echo "<p class='error'>Login test failed!</p>";
    }
    
    // Step 5: Update config.php if needed
    echo "<h3>Step 5: Configuration Check</h3>";
    
    $config_content = "<?php\n";
    $config_content .= "// Database Configuration\n";
    $config_content .= "define('DB_HOST', '$host');\n";
    $config_content .= "define('DB_NAME', '$dbname');\n";
    $config_content .= "define('DB_USER', '$username');\n";
    $config_content .= "define('DB_PASS', '$password');\n";
    $config_content .= "\n";
    $config_content .= "// Session Configuration\n";
    $config_content .= "session_start();\n";
    $config_content .= "\n";
    $config_content .= "// Database Connection\n";
    $config_content .= "class Database {\n";
    $config_content .= "    private \$host = DB_HOST;\n";
    $config_content .= "    private \$db_name = DB_NAME;\n";
    $config_content .= "    private \$username = DB_USER;\n";
    $config_content .= "    private \$password = DB_PASS;\n";
    $config_content .= "    public \$conn;\n\n";
    $config_content .= "    public function getConnection() {\n";
    $config_content .= "        \$this->conn = null;\n        \n";
    $config_content .= "        try {\n";
    $config_content .= "            \$this->conn = new PDO(\"mysql:host=\" . \$this->host . \";dbname=\" . \$this->db_name, \$this->username, \$this->password);\n";
    $config_content .= "            \$this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);\n";
    $config_content .= "            \$this->conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);\n";
    $config_content .= "        } catch(PDOException \$exception) {\n";
    $config_content .= "            echo \"Connection error: \" . \$exception->getMessage();\n";
    $config_content .= "        }\n        \n";
    $config_content .= "        return \$this->conn;\n";
    $config_content .= "    }\n";
    $config_content .= "}\n\n";
    $config_content .= "// Security Functions\n";
    $config_content .= "function sanitize_input(\$data) {\n";
    $config_content .= "    \$data = trim(\$data);\n";
    $config_content .= "    \$data = stripslashes(\$data);\n";
    $config_content .= "    \$data = htmlspecialchars(\$data);\n";
    $config_content .= "    return \$data;\n";
    $config_content .= "}\n\n";
    $config_content .= "function is_logged_in() {\n";
    $config_content .= "    return isset(\$_SESSION['user_id']);\n";
    $config_content .= "}\n\n";
    $config_content .= "function require_login() {\n";
    $config_content .= "    if (!is_logged_in()) {\n";
    $config_content .= "        header(\"Location: login.php\");\n";
    $config_content .= "        exit();\n";
    $config_content .= "    }\n";
    $config_content .= "}\n\n";
    $config_content .= "function get_user_id() {\n";
    $config_content .= "    return \$_SESSION['user_id'] ?? null;\n";
    $config_content .= "}\n\n";
    $config_content .= "function get_username() {\n";
    $config_content .= "    return \$_SESSION['username'] ?? null;\n";
    $config_content .= "}\n\n";
    $config_content .= "// Initialize database connection\n";
    $config_content .= "\$database = new Database();\n";
    $config_content .= "\$db = \$database->getConnection();\n";
    $config_content .= "?>";
    
    file_put_contents('config.php', $config_content);
    echo "<p class='success'>Configuration file updated!</p>";
    
    echo "<h3>Fix Complete!</h3>";
    echo "<div style='background: #e8f5e8; padding: 15px; border-radius: 10px; margin: 20px 0;'>";
    echo "<h4>Login Credentials:</h4>";
    echo "<p><strong>Username:</strong> admin</p>";
    echo "<p><strong>Password:</strong> admin123</p>";
    echo "<p><a href='login.php' style='background: #4CAF50; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Go to Login</a></p>";
    echo "</div>";
    
} catch(PDOException $e) {
    echo "<p class='error'>Database Error: " . $e->getMessage() . "</p>";
    echo "<p class='error'>Please check if XAMPP MySQL service is running!</p>";
}

echo "<hr>";
echo "<p><a href='test_db.php'>Test Database</a> | <a href='login.php'>Login Page</a></p>";
?>

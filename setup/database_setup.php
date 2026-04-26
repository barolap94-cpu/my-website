<?php
require_once '../config.php';
global $db;

echo "<h2>ChimeWorks Creamery Database Setup</h2>";

// Create all tables
$tables = [
    // Users table
    "CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(80) UNIQUE NOT NULL,
        password VARCHAR(255) NOT NULL,
        full_name VARCHAR(120) NOT NULL,
        email VARCHAR(120) UNIQUE NOT NULL,
        phone VARCHAR(30),
        address TEXT,
        role ENUM('admin','customer') DEFAULT 'customer',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )",
    
    // Products table
    "CREATE TABLE IF NOT EXISTS products (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(120) NOT NULL,
        description TEXT,
        base_price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
        category ENUM('classic','seasonal','premium') DEFAULT 'classic',
        image VARCHAR(255),
        is_active BOOLEAN DEFAULT TRUE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )",
    
    // Sizes table
    "CREATE TABLE IF NOT EXISTS sizes (
        id INT AUTO_INCREMENT PRIMARY KEY,
        label VARCHAR(50) NOT NULL,
        extra_price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
        is_active BOOLEAN DEFAULT TRUE
    )",
    
    // Flavors table
    "CREATE TABLE IF NOT EXISTS flavors (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(80) NOT NULL UNIQUE,
        color VARCHAR(20) DEFAULT '#FFB6C1',
        is_active BOOLEAN DEFAULT TRUE
    )",
    
    // Toppings table
    "CREATE TABLE IF NOT EXISTS toppings (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(80) NOT NULL,
        price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
        is_active BOOLEAN DEFAULT TRUE
    )",
    
    // Special Offers table
    "CREATE TABLE IF NOT EXISTS special_offers (
        id INT AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(200) NOT NULL,
        description TEXT,
        discount_pct DECIMAL(5,2) NOT NULL DEFAULT 0.00,
        valid_until DATE,
        is_active BOOLEAN DEFAULT TRUE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )",
    
    // Cart table
    "CREATE TABLE IF NOT EXISTS cart (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        product_id INT NOT NULL,
        size_id INT NOT NULL,
        scoops INT NOT NULL DEFAULT 1,
        flavor_ids JSON,
        topping_ids JSON,
        offer_id INT NULL,
        discount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
        unit_price DECIMAL(10,2) NOT NULL,
        quantity INT NOT NULL DEFAULT 1,
        subtotal DECIMAL(10,2) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id),
        FOREIGN KEY (product_id) REFERENCES products(id),
        FOREIGN KEY (size_id) REFERENCES sizes(id),
        FOREIGN KEY (offer_id) REFERENCES special_offers(id)
    )",
    
    // Orders table
    "CREATE TABLE IF NOT EXISTS orders (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        total_amount DECIMAL(10,2) NOT NULL,
        status ENUM('pending','processing','completed','cancelled') DEFAULT 'pending',
        payment_method ENUM('cash','credit_card','gcash','paypal') DEFAULT 'cash',
        shipping_address TEXT NOT NULL,
        phone VARCHAR(30),
        notes TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id)
    )",
    
    // Order Items table
    "CREATE TABLE IF NOT EXISTS order_items (
        id INT AUTO_INCREMENT PRIMARY KEY,
        order_id INT NOT NULL,
        product_id INT NOT NULL,
        size_id INT NOT NULL,
        scoops INT NOT NULL DEFAULT 1,
        flavor_ids JSON,
        topping_ids JSON,
        offer_id INT NULL,
        discount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
        unit_price DECIMAL(10,2) NOT NULL,
        quantity INT NOT NULL DEFAULT 1,
        subtotal DECIMAL(10,2) NOT NULL,
        FOREIGN KEY (order_id) REFERENCES orders(id),
        FOREIGN KEY (product_id) REFERENCES products(id),
        FOREIGN KEY (size_id) REFERENCES sizes(id),
        FOREIGN KEY (offer_id) REFERENCES special_offers(id)
    )"
];

// Create tables
foreach ($tables as $sql) {
    try {
        $db->exec($sql);
        echo "<p style='color: green;'>? Table created successfully</p>";
    } catch (PDOException $e) {
        echo "<p style='color: red;'>? Error creating table: " . $e->getMessage() . "</p>";
    }
}

// Seed data
echo "<h3>Seeding Initial Data</h3>";

// Seed users
$check = $db->query("SELECT COUNT(*) FROM users")->fetchColumn();
if ($check == 0) {
    $db->prepare("INSERT INTO users (username,password,full_name,email,role) VALUES (?,?,?,?,?)")
        ->execute(['admin', password_hash('admin123', PASSWORD_DEFAULT), 'Administrator', 'admin@chimeworks.com', 'admin']);
    $db->prepare("INSERT INTO users (username,password,full_name,email,role) VALUES (?,?,?,?,?)")
        ->execute(['customer', password_hash('customer123', PASSWORD_DEFAULT), 'Demo Customer', 'customer@chimeworks.com', 'customer']);
    echo "<p style='color: green;'>? Users seeded</p>";
}

// Seed products
if ($db->query("SELECT COUNT(*) FROM products")->fetchColumn() == 0) {
    $products = [
        ['Vanilla Bliss', 'Classic creamy vanilla ice cream with smooth texture', 149.00, 'classic'],
        ['Chocolate Dream', 'Rich dark chocolate with premium cocoa', 159.00, 'classic'],
        ['Strawberry Fields', 'Fresh strawberry swirl with real fruit pieces', 155.00, 'classic'],
        ['Mango Fiesta', 'Tropical mango burst with sweet and tangy flavor', 160.00, 'seasonal'],
        ['Ube Delight', 'Filipino purple yam with authentic taste', 165.00, 'seasonal'],
        ['Matcha Zen', 'Japanese green tea with earthy notes', 170.00, 'premium'],
        ['Salted Caramel', 'Buttery caramel with sea salt crystals', 175.00, 'premium'],
        ['Cookies & Cream', 'Oreo cookie crumble with vanilla base', 169.00, 'classic']
    ];
    
    $stmt = $db->prepare("INSERT INTO products (name,description,base_price,category) VALUES (?,?,?,?)");
    foreach ($products as $product) {
        $stmt->execute($product);
    }
    echo "<p style='color: green;'>? Products seeded</p>";
}

// Seed sizes
if ($db->query("SELECT COUNT(*) FROM sizes")->fetchColumn() == 0) {
    $sizes = [
        ['Small (1 scoop)', 0],
        ['Regular (2 scoops)', 30],
        ['Large (3 scoops)', 55],
        ['Party (4 scoops)', 80]
    ];
    
    $stmt = $db->prepare("INSERT INTO sizes (label,extra_price) VALUES (?,?)");
    foreach ($sizes as $size) {
        $stmt->execute($size);
    }
    echo "<p style='color: green;'>? Sizes seeded</p>";
}

// Seed flavors
if ($db->query("SELECT COUNT(*) FROM flavors")->fetchColumn() == 0) {
    $flavors = [
        ['Vanilla', '#F3E5AB'],
        ['Chocolate', '#3D2817'],
        ['Strawberry', '#FFB6C1'],
        ['Mango', '#FFD700'],
        ['Ube', '#8B4789'],
        ['Matcha', '#90EE90'],
        ['Caramel', '#D2691E'],
        ['Cookies & Cream', '#F5F5DC'],
        ['Pistachio', '#93C572'],
        ['Rocky Road', '#8B4513']
    ];
    
    $stmt = $db->prepare("INSERT INTO flavors (name,color) VALUES (?,?)");
    foreach ($flavors as $flavor) {
        $stmt->execute($flavor);
    }
    echo "<p style='color: green;'>? Flavors seeded</p>";
}

// Seed toppings
if ($db->query("SELECT COUNT(*) FROM toppings")->fetchColumn() == 0) {
    $toppings = [
        ['Rainbow Sprinkles', 15],
        ['Chocolate Chips', 20],
        ['Crushed Oreos', 25],
        ['Caramel Drizzle', 20],
        ['Whipped Cream', 15],
        ['Cherry on Top', 10],
        ['Crushed Nuts', 25],
        ['Waffle Cone Pieces', 20],
        ['Gummy Bears', 18],
        ['Mini Marshmallows', 12]
    ];
    
    $stmt = $db->prepare("INSERT INTO toppings (name,price) VALUES (?,?)");
    foreach ($toppings as $topping) {
        $stmt->execute($topping);
    }
    echo "<p style='color: green;'>? Toppings seeded</p>";
}

// Seed special offers
if ($db->query("SELECT COUNT(*) FROM special_offers")->fetchColumn() == 0) {
    $offers = [
        ['?? Buy 2 Get 1 Free', 'Purchase any 2 scoops and get the 3rd scoop absolutely free!', 33, '2025-12-31'],
        ['?? Weekend Special', 'Enjoy 20% off all premium flavors every Saturday and Sunday!', 20, '2025-12-31'],
        ['?? Birthday Treat', 'Show your ID on your birthday month and get 15% off!', 15, '2025-12-31'],
        ['?? Happy Hour', '4PM-6PM daily: Get 10% off all orders!', 10, '2025-12-31']
    ];
    
    $stmt = $db->prepare("INSERT INTO special_offers (title,description,discount_pct,valid_until) VALUES (?,?,?,?)");
    foreach ($offers as $offer) {
        $stmt->execute($offer);
    }
    echo "<p style='color: green;'>? Special offers seeded</p>";
}

echo "<h3 style='color: green;'>?? Database setup complete!</h3>";
echo "<p><a href='login.php'>Go to Login</a> | <a href='index.php'>Go to Home</a></p>";
?>

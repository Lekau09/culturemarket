
<?php
/**
 * CultureMarket LS — Quick Database Fix
 * Creates missing tables: product_likes, wishlist, review_votes, notifications, vendor_info
 * Run once: http://localhost/culturemarket/fix_db.php
 */

$host = '127.0.0.1';
$dbname = 'culturemarket_db';
$username = 'root';
$password = '';

echo "<pre style='font-family:monospace; background:#0d0d1a; color:#2ecc71; padding:30px; border-radius:12px; max-width:900px; margin:40px auto; line-height:1.8;'>";
echo "╔═══════════════════════════════════════════════════╗\n";
echo "║   CultureMarket LS — Database Table Fix          ║\n";
echo "╚═══════════════════════════════════════════════════╝\n\n";

try {
    $pdo = new PDO("mysql:host={$host};dbname={$dbname}", $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);
    echo "✓ Connected to database: {$dbname}\n\n";

    // Define missing tables
    $tables = [
        'product_likes' => "
            CREATE TABLE IF NOT EXISTS product_likes (
                id INT AUTO_INCREMENT PRIMARY KEY,
                user_id INT NOT NULL,
                product_id INT NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
                UNIQUE KEY unique_like (user_id, product_id)
            ) ENGINE=InnoDB;
        ",
        'wishlist' => "
            CREATE TABLE IF NOT EXISTS wishlist (
                id INT AUTO_INCREMENT PRIMARY KEY,
                user_id INT NOT NULL,
                product_id INT NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
                UNIQUE KEY unique_wishlist (user_id, product_id)
            ) ENGINE=InnoDB;
        ",
        'review_votes' => "
            CREATE TABLE IF NOT EXISTS review_votes (
                id INT AUTO_INCREMENT PRIMARY KEY,
                user_id INT NOT NULL,
                review_id INT NOT NULL,
                vote_type ENUM('helpful', 'unhelpful') NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                FOREIGN KEY (review_id) REFERENCES reviews(id) ON DELETE CASCADE,
                UNIQUE KEY unique_vote (user_id, review_id)
            ) ENGINE=InnoDB;
        ",
        'notifications' => "
            CREATE TABLE IF NOT EXISTS notifications (
                id INT AUTO_INCREMENT PRIMARY KEY,
                user_id INT NOT NULL,
                type ENUM('order_status', 'product_alert', 'promotion', 'review', 'message') NOT NULL,
                title VARCHAR(150) NOT NULL,
                message TEXT NOT NULL,
                related_id INT DEFAULT NULL,
                is_read TINYINT(1) DEFAULT 0,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                INDEX idx_user_read (user_id, is_read)
            ) ENGINE=InnoDB;
        ",
        'vendor_info' => "
            CREATE TABLE IF NOT EXISTS vendor_info (
                id INT AUTO_INCREMENT PRIMARY KEY,
                brand_id INT NOT NULL UNIQUE,
                vendor_user_id INT DEFAULT NULL,
                commission_rate DECIMAL(5,2) DEFAULT 15.00,
                shop_description TEXT DEFAULT NULL,
                shop_banner VARCHAR(255) DEFAULT NULL,
                total_sales DECIMAL(12,2) DEFAULT 0.00,
                total_earnings DECIMAL(12,2) DEFAULT 0.00,
                is_verified TINYINT(1) DEFAULT 0,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (brand_id) REFERENCES brands(id) ON DELETE CASCADE,
                FOREIGN KEY (vendor_user_id) REFERENCES users(id) ON DELETE SET NULL
            ) ENGINE=InnoDB;
        "
    ];

    echo "Creating missing tables...\n";
    echo "─────────────────────────────────────────────────\n";

    foreach ($tables as $tableName => $sql) {
        try {
            $pdo->exec($sql);
            echo "✓ Created table: {$tableName}\n";
        } catch (PDOException $e) {
            if (strpos($e->getMessage(), 'already exists') !== false) {
                echo "⊘ Already exists: {$tableName}\n";
            } else {
                echo "✕ Error creating {$tableName}: " . $e->getMessage() . "\n";
            }
        }
    }

    echo "\n─────────────────────────────────────────────────\n";
    echo "✓ Database tables are ready!\n\n";
    echo "You can now:\n";
    echo "  1. Go to your vendor dashboard:\n";
    echo "     http://localhost/culturemarket/dashboard/vendor.php\n";
    echo "  2. Or access the admin dashboard:\n";
    echo "     http://localhost/culturemarket/dashboard/\n\n";
    echo "✓ The product likes and wishlist features are now active!\n";

} catch (PDOException $e) {
    echo "✕ Database Connection Error:\n";
    echo "  " . $e->getMessage() . "\n";
    echo "\n💡 Make sure:\n";
    echo "  • MySQL is running in XAMPP\n";
    echo "  • Database 'culturemarket_db' exists\n";
    echo "  • You've run setup.php at least once\n";
}

echo "</pre>";
?>

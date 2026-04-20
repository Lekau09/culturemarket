<?php
/**
 * CultureMarket LS — Migration to Multi-Vendor System
 * Converts admin-only system to multi-vendor marketplace
 * Run once: http://localhost/culturemarket/migrate_to_multivendor.php
 */

$host = '127.0.0.1';
$dbname = 'culturemarket_db';
$username = 'root';
$password = '';

echo "<pre style='font-family:monospace; background:#0d0d1a; color:#2ecc71; padding:30px; border-radius:12px; max-width:1000px; margin:40px auto; line-height:1.8;'>";
echo "╔═════════════════════════════════════════════════════╗\n";
echo "║   CultureMarket LS — Multi-Vendor Migration        ║\n";
echo "╚═════════════════════════════════════════════════════╝\n\n";

try {
    $pdo = new PDO("mysql:host={$host};dbname={$dbname}", $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);
    echo "✓ Connected to database: {$dbname}\n\n";
    echo "Starting migration...\n";
    echo "─────────────────────────────────────────────────────\n\n";

    // 1. Update users table to add vendor role
    echo "1️⃣  Updating users table...\n";
    try {
        $pdo->exec("ALTER TABLE users MODIFY role ENUM('customer', 'vendor', 'admin') NOT NULL DEFAULT 'customer'");
        echo "   ✓ Added 'vendor' role to users table\n";
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), 'Duplicate') !== false || strpos($e->getMessage(), 'already exists') !== false) {
            echo "   ⊘ Role already updated\n";
        } else {
            echo "   ✕ Error: " . $e->getMessage() . "\n";
        }
    }

    // 2. Update brands table to add vendor_id
    echo "\n2️⃣  Updating brands table...\n";
    try {
        $pdo->exec("ALTER TABLE brands ADD COLUMN vendor_id INT DEFAULT NULL AFTER id");
        $pdo->exec("ALTER TABLE brands ADD FOREIGN KEY (vendor_id) REFERENCES users(id) ON DELETE SET NULL");
        echo "   ✓ Added vendor_id column to brands table\n";
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), 'Duplicate') !== false || strpos($e->getMessage(), 'already exists') !== false) {
            echo "   ⊘ vendor_id already exists in brands\n";
        } else {
            echo "   ✕ Error: " . $e->getMessage() . "\n";
        }
    }

    // 3. Update products table to add vendor_id
    echo "\n3️⃣  Updating products table...\n";
    try {
        $pdo->exec("ALTER TABLE products ADD COLUMN vendor_id INT NOT NULL DEFAULT 1 AFTER id");
        $pdo->exec("ALTER TABLE products ADD FOREIGN KEY (vendor_id) REFERENCES users(id) ON DELETE CASCADE");
        echo "   ✓ Added vendor_id column to products table\n";
        echo "   ℹ️  Default vendor_id set to 1 (admin) for existing products\n";
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), 'Duplicate') !== false) {
            echo "   ⊘ vendor_id already exists in products\n";
        } else {
            echo "   ✕ Error: " . $e->getMessage() . "\n";
        }
    }

    // 4. Update promotions table to add vendor_id
    echo "\n4️⃣  Updating promotions table...\n";
    try {
        $pdo->exec("ALTER TABLE promotions ADD COLUMN vendor_id INT NOT NULL DEFAULT 1 AFTER id");
        $pdo->exec("ALTER TABLE promotions ADD FOREIGN KEY (vendor_id) REFERENCES users(id) ON DELETE CASCADE");
        echo "   ✓ Added vendor_id column to promotions table\n";
        echo "   ℹ️  Default vendor_id set to 1 (admin) for existing promotions\n";
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), 'Duplicate') !== false) {
            echo "   ⊘ vendor_id already exists in promotions\n";
        } else {
            echo "   ✕ Error: " . $e->getMessage() . "\n";
        }
    }

    // 5. Add demo vendors
    echo "\n5️⃣  Adding demo vendor accounts...\n";
    try {
        $hash = password_hash('vendor123', PASSWORD_DEFAULT);
        $pdo->exec("INSERT IGNORE INTO users (name, email, password, phone, role) VALUES
            ('Sthembile Vendor', 'sthembile@vendor.co.ls', '{$hash}', '+26652225566', 'vendor'),
            ('Kabelo Streetwear', 'kabelo@vendor.co.ls', '{$hash}', '+26654447788', 'vendor'),
            ('Palesa Crafts', 'palesa@vendor.co.ls', '{$hash}', '+26656669900', 'vendor')");
        echo "   ✓ Added 3 demo vendor accounts:\n";
        echo "      • sthembile@vendor.co.ls / vendor123 (Sthembile Vendor)\n";
        echo "      • kabelo@vendor.co.ls / vendor123 (Kabelo Streetwear)\n";
        echo "      • palesa@vendor.co.ls / vendor123 (Palesa Crafts)\n";
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), 'Duplicate') !== false) {
            echo "   ⊘ Vendor accounts already exist\n";
        } else {
            echo "   ✕ Error: " . $e->getMessage() . "\n";
        }
    }

    // 6. Update brands to link to vendors (if not already done)
    echo "\n6️⃣  Linking brands to vendors...\n";
    try {
        $pdo->exec("UPDATE brands SET vendor_id = 2 WHERE slug = 'seanamarena-heritage' LIMIT 1");
        $pdo->exec("UPDATE brands SET vendor_id = 3 WHERE slug = 'thaba-bosiu-streetwear' LIMIT 1");
        $pdo->exec("UPDATE brands SET vendor_id = 4 WHERE slug = 'mokorotlo-accessories' LIMIT 1");
        echo "   ✓ Linked brands to their respective vendors\n";
    } catch (PDOException $e) {
        echo "   ⊘ Could not update brand-vendor links (may already be done)\n";
    }

    // 7. Update products to link to vendors (if not already done)
    echo "\n7️⃣  Linking products to vendors...\n";
    try {
        $brandMap = [
            1 => 2,  // Seanamarena -> Sthembile
            2 => 3,  // Thaba-Bosiu -> Kabelo
            3 => 4   // Mokorotlo -> Palesa
        ];
        foreach ($brandMap as $brandId => $vendorId) {
            $pdo->exec("UPDATE products SET vendor_id = {$vendorId} WHERE brand_id = {$brandId}");
        }
        echo "   ✓ Linked products to their respective vendors by brand\n";
    } catch (PDOException $e) {
        echo "   ⊘ Could not update product-vendor links (may already be done)\n";
    }

    // 8. Update promotions to link to vendors (if not already done)
    echo "\n8️⃣  Linking promotions to vendors...\n";
    try {
        $pdo->exec("UPDATE promotions SET vendor_id = 2 WHERE code = 'HERITAGE20' LIMIT 1");
        $pdo->exec("UPDATE promotions SET vendor_id = 3 WHERE code = 'STREET15' LIMIT 1");
        $pdo->exec("UPDATE promotions SET vendor_id = 4 WHERE code = 'CRAFT10' LIMIT 1");
        echo "   ✓ Linked promotions to their respective vendors\n";
    } catch (PDOException $e) {
        echo "   ⊘ Could not update promotion-vendor links (may already be done)\n";
    }

    echo "\n─────────────────────────────────────────────────────\n";
    echo "✓ Migration complete!\n\n";
    echo "🎯 System is now a Multi-Vendor Marketplace!\n\n";
    echo "Demo Accounts:\n";
    echo "  🔐 Admin:\n";
    echo "     Email: admin@culturemarket.co.ls\n";
    echo "     Password: admin123\n";
    echo "     Access: /dashboard/ (see all vendors, manage all products)\n\n";
    echo "  🏪 Vendor 1 - Sthembile (Heritage Textiles):\n";
    echo "     Email: sthembile@vendor.co.ls\n";
    echo "     Password: vendor123\n";
    echo "     Access: /dashboard/vendor.php (manage own products/orders)\n\n";
    echo "  🏪 Vendor 2 - Kabelo (Streetwear):\n";
    echo "     Email: kabelo@vendor.co.ls\n";
    echo "     Password: vendor123\n\n";
    echo "  🏪 Vendor 3 - Palesa (Accessories & Crafts):\n";
    echo "     Email: palesa@vendor.co.ls\n";
    echo "     Password: vendor123\n\n";
    echo "  👤 Customer:\n";
    echo "     Email: lineo@gmail.com\n";
    echo "     Password: customer123\n\n";
    echo "Next Steps:\n";
    echo "  1. Go to http://localhost/culturemarket/setup.php (optional full reset)\n";
    echo "  2. Or login directly as a vendor:\n";
    echo "     http://localhost/culturemarket/auth/login.php\n";
    echo "  3. Access vendor dashboard: /dashboard/vendor.php\n";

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

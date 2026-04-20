<?php
/**
 * Migration: Fix Promotions Table UNIQUE Constraint
 * Changes from: code UNIQUE
 * Changes to: UNIQUE KEY unique_code_vendor (code, vendor_id)
 * This allows different vendors to have the same promo code
 * 
 * Access via: http://localhost/culturemarket/migration_fix_promotions.php
 */

require_once __DIR__ . '/config/database.php';

?>
<!DOCTYPE html>
<html>
<head>
    <title>Promotions Table Migration</title>
    <style>
        body { font-family: monospace; background: #0d0d1a; color: #2ecc71; padding: 30px; }
        pre { background: #1a1a2e; padding: 20px; border-radius: 8px; overflow-x: auto; }
        .error { color: #ff6b6b; }
        .success { color: #51cf66; }
    </style>
</head>
<body>
<pre>
<?php

try {
    $db = Database::getInstance()->getConnection();
    
    echo "╔═══════════════════════════════════════════════════╗\n";
    echo "║  Fixing Promotions Table UNIQUE Constraint        ║\n";
    echo "╚═══════════════════════════════════════════════════╝\n\n";
    
    echo "Checking current table structure...\n";
    $check = $db->query("SHOW INDEX FROM promotions WHERE Column_name='code'")->fetchAll();
    echo "Current indexes on 'code': " . count($check) . "\n\n";
    
    // Drop the old UNIQUE constraint if it exists
    try {
        $db->exec("ALTER TABLE promotions DROP INDEX `code`");
        echo "<span class='success'>✓ Dropped old UNIQUE constraint on 'code'</span>\n";
    } catch (Exception $e) {
        // Index might not exist, that's ok
        echo "⚠ Old constraint may not exist\n";
    }
    
    // Change vendor_id to nullable if needed
    try {
        $db->exec("ALTER TABLE promotions MODIFY COLUMN vendor_id INT DEFAULT NULL");
        echo "<span class='success'>✓ Changed vendor_id to nullable</span>\n";
    } catch (Exception $e) {
        echo "⚠ vendor_id modification skipped\n";
    }
    
    // Remove old unique constraint if exists with different name
    try {
        $db->exec("ALTER TABLE promotions DROP INDEX `unique_code_vendor`");
        echo "⚠ Removed existing unique_code_vendor constraint\n";
    } catch (Exception $e) {
        // Might not exist yet
    }
    
    // Add new UNIQUE constraint (code, vendor_id)
    $db->exec("ALTER TABLE promotions ADD UNIQUE KEY unique_code_vendor (code, vendor_id)");
    echo "<span class='success'>✓ Added new UNIQUE constraint on (code, vendor_id)</span>\n";
    
    echo "\n<span class='success'>✅ Migration completed successfully!</span>\n";
    echo "───────────────────────────────────────────────────\n";
    echo "Now vendors can use the same promo code independently.\n";
    echo "But each vendor can only have one code per name.\n";
    
} catch (PDOException $e) {
    echo "<span class='error'>❌ Migration failed:</span>\n";
    echo "<span class='error'>" . htmlspecialchars($e->getMessage()) . "</span>\n";
}
?>
</pre>
</body>
</html>

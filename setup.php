<?php
/**
 * CultureMarket LS — Database Setup & Seed Script
 * Run this once: http://localhost/culturemarket/setup.php
 */

$host = '127.0.0.1';
$username = 'root';
$password = '';
$charset = 'utf8mb4';

echo "<pre style='font-family:monospace; background:#0d0d1a; color:#2ecc71; padding:30px; border-radius:12px; max-width:800px; margin:40px auto; line-height:1.8;'>";
echo "╔══════════════════════════════════════════════╗\n";
echo "║   CultureMarket LS — Database Setup          ║\n";
echo "╚══════════════════════════════════════════════╝\n\n";

try {
    // Connect without database first
    $pdo = new PDO(
        "mysql:host={$host};charset={$charset}",
        $username,
        $password,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    echo "✓ Connected to MySQL server\n";

    // Read and execute schema
    $schemaFile = __DIR__ . '/sql/schema.sql';
    if (!file_exists($schemaFile)) {
        throw new Exception("Schema file not found: {$schemaFile}");
    }

    $sql = file_get_contents($schemaFile);
    echo "✓ Schema file loaded (" . strlen($sql) . " bytes)\n";

    // Strip full-line comments, then split into individual statements
    $sqlClean = preg_replace('/^\s*--.*$/m', '', $sql);
    $statements = array_filter(
        array_map('trim', explode(';', $sqlClean)),
        fn($s) => !empty($s)
    );

    $executed = 0;
    $errors = 0;
    foreach ($statements as $statement) {
        try {
            $pdo->exec($statement);
            $executed++;

            // Log table/insert operations
            if (preg_match('/CREATE\s+TABLE\s+(?:IF\s+NOT\s+EXISTS\s+)?(\w+)/i', $statement, $m)) {
                echo "  ✓ Created table: {$m[1]}\n";
            } elseif (preg_match('/CREATE\s+DATABASE/i', $statement)) {
                echo "  ✓ Created database: culturemarket_db\n";
            } elseif (preg_match('/USE\s+(\w+)/i', $statement, $m)) {
                echo "  ✓ Using database: {$m[1]}\n";
            } elseif (preg_match('/INSERT\s+INTO\s+(\w+)/i', $statement, $m)) {
                echo "  ✓ Seeded: {$m[1]}\n";
            }
        } catch (PDOException $e) {
            // Skip duplicate key errors (data already seeded)
            if ($e->getCode() == 23000) {
                echo "  ⊘ Skipped (already exists): " . substr($statement, 0, 60) . "...\n";
            } else {
                echo "  ✕ Error: " . $e->getMessage() . "\n";
                $errors++;
            }
        }
    }

    echo "\n────────────────────────────────────────────\n";
    echo "✓ Setup complete! {$executed} statements executed";
    if ($errors > 0) echo ", {$errors} errors";
    echo "\n\n";

    // Generate proper password hashes
    $pdo->exec("USE culturemarket_db");

    $adminHash = password_hash('admin123', PASSWORD_DEFAULT);
    $customerHash = password_hash('customer123', PASSWORD_DEFAULT);

    $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE email = ?");
    $stmt->execute([$adminHash, 'admin@culturemarket.co.ls']);
    echo "✓ Updated admin password hash\n";

    $stmt->execute([$customerHash, 'lineo@gmail.com']);
    $stmt->execute([$customerHash, 'thabo.m@gmail.com']);
    echo "✓ Updated customer password hashes\n";

    echo "\n╔══════════════════════════════════════════════╗\n";
    echo "║   Demo Credentials:                          ║\n";
    echo "║   Admin:    admin@culturemarket.co.ls         ║\n";
    echo "║             password: admin123                ║\n";
    echo "║   Customer: lineo@gmail.com                   ║\n";
    echo "║             password: customer123              ║\n";
    echo "╚══════════════════════════════════════════════╝\n\n";
    echo "→ Visit: <a href='/culturemarket/' style='color:#d4a843'>http://localhost/culturemarket/</a>\n";

} catch (Exception $e) {
    echo "✕ FATAL ERROR: " . $e->getMessage() . "\n";
    echo "\nMake sure:\n";
    echo "  1. XAMPP MySQL is running\n";
    echo "  2. MySQL credentials are correct (default: root / no password)\n";
}

echo "</pre>";

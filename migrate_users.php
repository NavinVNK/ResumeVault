<?php

/**
 * migrate_users.php  –  Migrate users from users.json to MySQL
 */
require_once 'db_config.php';
require_once 'auth_ajax.php'; // to reuse bootstrap function if needed

$pdo = getDB();

echo "<h2>ResumeVault - Users Migration</h2>";

// Load existing users.json
$jsonFile = __DIR__ . '/users.json';
if (!file_exists($jsonFile)) {
    die("❌ users.json file not found!");
}

$users = json_decode(file_get_contents($jsonFile), true);
if (!is_array($users)) {
    die("❌ Invalid users.json format");
}

$migrated = 0;
$skipped = 0;

foreach ($users as $u) {
    // Check if user already exists
    $stmt = $pdo->prepare("SELECT id FROM user WHERE username = ? OR email = ?");
    $stmt->execute([$u['username'], $u['email']]);

    if ($stmt->fetch()) {
        echo "⏭️ Skipped (already exists): " . htmlspecialchars($u['username']) . "<br>";
        $skipped++;
        continue;
    }

    // Insert into MySQL
    $stmt = $pdo->prepare("INSERT INTO user 
        (id, username, email, password, role, created, active) 
        VALUES (?, ?, ?, ?, ?, ?, ?)");

    $stmt->execute([
        $u['id'],
        $u['username'],
        $u['email'],
        $u['password'],           // already hashed
        $u['role'] ?? 'user',
        $u['created'] ?? date('Y-m-d H:i:s'),
        $u['active'] ?? 1
    ]);

    echo "✅ Migrated: " . htmlspecialchars($u['username']) . " (" . $u['role'] . ")<br>";
    $migrated++;
}

// Bootstrap admin if somehow missing
require_once 'auth_ajax.php'; // This will run bootstrapAdmin()

echo "<hr>";
echo "<h3>Migration Completed!</h3>";
echo "<strong>Migrated:</strong> $migrated users<br>";
echo "<strong>Skipped:</strong> $skipped users<br><br>";
echo "<a href='users.php'>→ Go to User Management</a> | ";
echo "<a href='login.php'>→ Go to Login</a>";

<?php
/**
 * One-time MemSight setup: create database schema + demo user.
 * Visit: http://localhost/MemSight/setup.php
 * Delete or protect this file after setup.
 */
declare(strict_types=1);

$host = '127.0.0.1';
$user = 'root';
$pass = '';
$sqlFile = __DIR__ . '/sql/schema.sql';

header('Content-Type: text/html; charset=utf-8');
echo '<!DOCTYPE html><html><head><title>MemSight Setup</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<style>body{background:#050a12;color:#e8f4f8;font-family:system-ui;padding:2rem}pre{background:#0e1c30;color:#9fe7f2;padding:1rem;border-radius:12px;white-space:pre-wrap}</style>
</head><body><div class="container"><h1>MemSight Setup</h1>';

try {
    $pdo = new PDO("mysql:host={$host};charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);
    $sql = file_get_contents($sqlFile);
    if ($sql === false) {
        throw new RuntimeException('Cannot read sql/schema.sql');
    }

    // Split on semicolons carefully enough for this schema file
    $pdo->exec($sql);

    // Ensure dirs
    foreach (['uploads', 'reports', 'samples'] as $dir) {
        $path = __DIR__ . DIRECTORY_SEPARATOR . $dir;
        if (!is_dir($path)) {
            mkdir($path, 0755, true);
        }
    }

    echo '<div class="alert alert-success">Database imported successfully.</div>';
    echo '<pre>Demo login
username: investigator
password: MemSight@2026

Open: http://localhost/MemSight/
</pre>';
    echo '<p class="text-warning">For security, delete setup.php after successful installation.</p>';
    echo '<a class="btn btn-info" href="index.php">Go to MemSight</a>';
} catch (Throwable $e) {
    echo '<div class="alert alert-danger"><strong>Setup failed:</strong> ' . htmlspecialchars($e->getMessage()) . '</div>';
    echo '<p>Ensure MySQL is running in XAMPP and root has no password (default), or update credentials in config/database.php and setup.php.</p>';
}
echo '</div></body></html>';

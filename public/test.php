<?php
// Simple test file to check if PHP is working
echo "<!DOCTYPE html>
<html>
<head>
    <title>Test PHP</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; }
        .info { background: #f0f0f0; padding: 10px; margin: 10px 0; border-radius: 5px; }
    </style>
</head>
<body>
    <h1>✅ PHP Berfungsi!</h1>
    
    <div class='info'>
        <h3>Server Info:</h3>
        <p><strong>PHP Version:</strong> " . phpversion() . "</p>
        <p><strong>Server Software:</strong> " . ($_SERVER['SERVER_SOFTWARE'] ?? 'Unknown') . "</p>
        <p><strong>Document Root:</strong> " . ($_SERVER['DOCUMENT_ROOT'] ?? 'Unknown') . "</p>
        <p><strong>Script Name:</strong> " . ($_SERVER['SCRIPT_NAME'] ?? 'Unknown') . "</p>
        <p><strong>Request URI:</strong> " . ($_SERVER['REQUEST_URI'] ?? 'Unknown') . "</p>
        <p><strong>Current File:</strong> " . __FILE__ . "</p>
    </div>
    
    <div class='info'>
        <h3>File Test:</h3>";
        
// Test if we can read config
$configPath = __DIR__ . '/../app/config.php';
if (file_exists($configPath)) {
    echo "<p>✅ Config file ditemukan: $configPath</p>";
    require_once $configPath;
    echo "<p><strong>BASE_URL:</strong> " . (defined('BASE_URL') ? BASE_URL : 'Not defined') . "</p>";
    echo "<p><strong>DB_NAME:</strong> " . (defined('DB_NAME') ? DB_NAME : 'Not defined') . "</p>";
} else {
    echo "<p>❌ Config file tidak ditemukan: $configPath</p>";
}

echo "
    </div>
    
    <div class='info'>
        <h3>Database Test:</h3>";
        
try {
    $pdo = new PDO('mysql:host=127.0.0.1', 'root', '');
    echo "<p>✅ Koneksi MySQL berhasil</p>";
    
    $databases = $pdo->query('SHOW DATABASES')->fetchAll(PDO::FETCH_COLUMN);
    if (in_array('aplikasi_cuti', $databases)) {
        echo "<p>✅ Database 'aplikasi_cuti' ditemukan</p>";
    } else {
        echo "<p>⚠️ Database 'aplikasi_cuti' belum ada. Jalankan <a href='run_all.php'>run_all.php</a> untuk setup.</p>";
    }
} catch (PDOException $e) {
    echo "<p>❌ Koneksi MySQL gagal: " . htmlspecialchars($e->getMessage()) . "</p>";
}

echo "
    </div>
    
    <h3>Links:</h3>
    <ul>
        <li><a href='run_all.php'>Setup Database (run_all.php)</a></li>
        <li><a href='index.php'>Index (index.php)</a></li>
        <li><a href='login-modern.php'>Login (login-modern.php)</a></li>
    </ul>
</body>
</html>";
?>


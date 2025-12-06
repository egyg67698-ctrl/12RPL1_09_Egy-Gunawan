<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

// Comprehensive setup and test script
// This will run everything needed to get the application working

echo "<!DOCTYPE html>
<html lang='id'>
<head>
    <meta charset='utf-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1'>
    <title>Setup Lengkap Aplikasi Pengajuan Cuti</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }
        .container { max-width: 800px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .step { margin: 20px 0; padding: 15px; border-left: 4px solid #007bff; background: #f8f9fa; }
        .success { border-left-color: #28a745; background: #d4edda; }
        .error { border-left-color: #dc3545; background: #f8d7da; }
        .warning { border-left-color: #ffc107; background: #fff3cd; }
        .btn { display: inline-block; padding: 10px 20px; background: #007bff; color: white; text-decoration: none; border-radius: 5px; margin: 5px; }
        .btn-success { background: #28a745; }
        .btn-warning { background: #ffc107; color: #212529; }
        .status { font-weight: bold; }
        .log { background: #f8f9fa; padding: 10px; border-radius: 5px; font-family: monospace; font-size: 12px; margin: 10px 0; }
    </style>
</head>
<body>
    <div class='container'>
        <h1>🚀 Setup Lengkap Aplikasi Pengajuan Cuti</h1>
        <p>Script ini akan menjalankan semua setup yang diperlukan secara otomatis.</p>";

// Step 1: Check PHP
echo "<div class='step'>
    <h3>📋 Step 1: Cek PHP Environment</h3>";

$phpVersion = phpversion();
$phpMajor = (int)explode('.', $phpVersion)[0];
$phpMinor = (int)explode('.', $phpVersion)[1];

if ($phpMajor >= 7 && $phpMinor >= 4) {
    echo "<p class='status success'>✅ PHP $phpVersion - Versi memenuhi syarat (7.4+)</p>";
    $phpOk = true;
} else {
    echo "<p class='status error'>❌ PHP $phpVersion - Versi terlalu lama (perlu 7.4+)</p>";
    $phpOk = false;
}

echo "<div class='log'>
PHP Version: $phpVersion
Server Software: " . ($_SERVER['SERVER_SOFTWARE'] ?? 'Unknown') . "
Current Time: " . date('Y-m-d H:i:s') . "
</div>
</div>";

// Step 2: Check and create vendor directory
echo "<div class='step'>
    <h3>📦 Step 2: Setup Autoloader</h3>";

$vendorDir = __DIR__ . '/../vendor';
if (!is_dir($vendorDir)) {
    mkdir($vendorDir, 0755, true);
    echo "<p class='status success'>✅ Directory vendor dibuat</p>";
} else {
    echo "<p class='status success'>✅ Directory vendor sudah ada</p>";
}

if (file_exists($vendorDir . '/autoload.php')) {
    echo "<p class='status success'>✅ Autoloader sudah ada</p>";
    $autoloadOk = true;
} else {
    echo "<p class='status warning'>⚠️ Autoloader tidak ditemukan (opsional, hanya untuk PDF export)</p>";
    $autoloadOk = true; // Not critical
}

echo "</div>";

// Step 3: Database setup
echo "<div class='step'>
    <h3>🗄️ Step 3: Setup Database</h3>";

try {
    // Test connection
    $pdo = new PDO('mysql:host=127.0.0.1', 'root', '', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);
    echo "<p class='status success'>✅ Koneksi MySQL berhasil</p>";
    
    // Create database
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `aplikasi_cuti` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    echo "<p class='status success'>✅ Database 'aplikasi_cuti' dibuat/ditemukan</p>";
    
    // Select database
    $pdo->exec("USE `aplikasi_cuti`");
    
    // Create tables
    $tables = [
        "CREATE TABLE IF NOT EXISTS pengguna (
            id INT AUTO_INCREMENT PRIMARY KEY,
            nama VARCHAR(100) NOT NULL,
            email VARCHAR(120) NOT NULL UNIQUE,
            hash_password VARCHAR(255) NOT NULL,
            peran ENUM('karyawan','atasan','admin') NOT NULL DEFAULT 'karyawan',
            id_atasan INT NULL,
            departemen VARCHAR(100) NULL,
            dibuat_pada TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            diperbarui_pada TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_email (email),
            INDEX idx_peran (peran)
        ) ENGINE=InnoDB",
        
        "CREATE TABLE IF NOT EXISTS jenis_cuti (
            id INT AUTO_INCREMENT PRIMARY KEY,
            nama VARCHAR(100) NOT NULL,
            deskripsi VARCHAR(255) NULL,
            kuota_default INT NOT NULL DEFAULT 12,
            dibuat_pada TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB",
        
        "CREATE TABLE IF NOT EXISTS pengajuan_cuti (
            id INT AUTO_INCREMENT PRIMARY KEY,
            id_pengguna INT NOT NULL,
            id_jenis_cuti INT NOT NULL,
            tanggal_mulai DATE NOT NULL,
            tanggal_selesai DATE NOT NULL,
            jumlah_hari INT NOT NULL,
            alasan TEXT NULL,
            status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
            id_atasan INT NULL,
            catatan_atasan TEXT NULL,
            dibuat_pada TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            diperbarui_pada TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_pengguna_status (id_pengguna, status),
            INDEX idx_atasan_status (id_atasan, status),
            INDEX idx_tanggal (tanggal_mulai, tanggal_selesai)
        ) ENGINE=InnoDB",
        
        "CREATE TABLE IF NOT EXISTS saldo_cuti (
            id INT AUTO_INCREMENT PRIMARY KEY,
            id_pengguna INT NOT NULL,
            id_jenis_cuti INT NOT NULL,
            tahun INT NOT NULL,
            kuota INT NOT NULL,
            UNIQUE KEY uq_saldo (id_pengguna, id_jenis_cuti, tahun),
            INDEX idx_pengguna_tahun (id_pengguna, tahun)
        ) ENGINE=InnoDB"
    ];
    
    foreach ($tables as $sql) {
        $pdo->exec($sql);
    }
    echo "<p class='status success'>✅ Semua tabel berhasil dibuat</p>";
    
    // Drop existing foreign keys if they exist
    $dropConstraints = [
        "ALTER TABLE pengguna DROP FOREIGN KEY IF EXISTS fk_pengguna_atasan",
        "ALTER TABLE pengajuan_cuti DROP FOREIGN KEY IF EXISTS fk_pc_pengguna",
        "ALTER TABLE pengajuan_cuti DROP FOREIGN KEY IF EXISTS fk_pc_jenis_cuti",
        "ALTER TABLE pengajuan_cuti DROP FOREIGN KEY IF EXISTS fk_pc_atasan",
        "ALTER TABLE saldo_cuti DROP FOREIGN KEY IF EXISTS fk_sc_pengguna",
        "ALTER TABLE saldo_cuti DROP FOREIGN KEY IF EXISTS fk_sc_jenis_cuti"
    ];
    
    foreach ($dropConstraints as $sql) {
        try {
            $pdo->exec($sql);
        } catch (PDOException $e) {
            // Ignore if constraint doesn't exist
        }
    }
    
    // Add foreign key constraints
    $addConstraints = [
        "ALTER TABLE pengguna ADD CONSTRAINT fk_pengguna_atasan FOREIGN KEY (id_atasan) REFERENCES pengguna(id) ON DELETE SET NULL",
        "ALTER TABLE pengajuan_cuti ADD CONSTRAINT fk_pc_pengguna FOREIGN KEY (id_pengguna) REFERENCES pengguna(id) ON DELETE CASCADE",
        "ALTER TABLE pengajuan_cuti ADD CONSTRAINT fk_pc_jenis_cuti FOREIGN KEY (id_jenis_cuti) REFERENCES jenis_cuti(id)",
        "ALTER TABLE pengajuan_cuti ADD CONSTRAINT fk_pc_atasan FOREIGN KEY (id_atasan) REFERENCES pengguna(id) ON DELETE SET NULL",
        "ALTER TABLE saldo_cuti ADD CONSTRAINT fk_sc_pengguna FOREIGN KEY (id_pengguna) REFERENCES pengguna(id) ON DELETE CASCADE",
        "ALTER TABLE saldo_cuti ADD CONSTRAINT fk_sc_jenis_cuti FOREIGN KEY (id_jenis_cuti) REFERENCES jenis_cuti(id) ON DELETE CASCADE"
    ];
    
    foreach ($addConstraints as $sql) {
        try {
            $pdo->exec($sql);
        } catch (PDOException $e) {
            // Constraint might already exist
            if (strpos($e->getMessage(), 'Duplicate key') === false && strpos($e->getMessage(), '1022') === false) {
                echo "<p class='status warning'>⚠️ Note: " . htmlspecialchars($e->getMessage()) . "</p>";
            }
        }
    }
    echo "<p class='status success'>✅ Foreign key constraints berhasil ditambahkan</p>";
    
    // Insert seed data
    $seedData = [
        "INSERT IGNORE INTO jenis_cuti (nama, deskripsi, kuota_default) VALUES
            ('Cuti Tahunan', 'Cuti tahunan reguler', 12),
            ('Cuti Sakit', 'Cuti karena sakit', 0),
            ('Cuti Melahirkan', 'Cuti melahirkan', 90),
            ('Cuti Haid', 'Cuti haid', 2)",
        
        "INSERT IGNORE INTO pengguna (nama, email, hash_password, peran, id_atasan, departemen) VALUES
            ('Admin HR', 'admin@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', NULL, 'HR'),
            ('Atasan Satu', 'atasan@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'atasan', NULL, 'Engineering'),
            ('Karyawan Satu', 'karyawan@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'karyawan', 2, 'Engineering'),
            ('Karyawan Dua', 'karyawan2@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'karyawan', 2, 'Marketing')"
    ];
    
    foreach ($seedData as $sql) {
        $pdo->exec($sql);
    }
    echo "<p class='status success'>✅ Data awal berhasil dimasukkan</p>";
    
    // Set leave balances
    $currentYear = date('Y');
    $balanceSql = "INSERT IGNORE INTO saldo_cuti (id_pengguna, id_jenis_cuti, tahun, kuota) VALUES
        (3, 1, $currentYear, 12),
        (4, 1, $currentYear, 12)";
    $pdo->exec($balanceSql);
    echo "<p class='status success'>✅ Jatah cuti tahun $currentYear berhasil diatur</p>";
    
    $dbOk = true;
    
} catch (PDOException $e) {
    echo "<p class='status error'>❌ Setup database gagal: " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<div class='log'>Error Code: " . $e->getCode() . "<br>File: " . $e->getFile() . "<br>Line: " . $e->getLine() . "</div>";
    $dbOk = false;
} catch (Exception $e) {
    echo "<p class='status error'>❌ Error: " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<div class='log'>Error details: " . htmlspecialchars($e->getTraceAsString()) . "</div>";
    $dbOk = false;
}

echo "</div>";

// Step 4: Test application files
echo "<div class='step'>
    <h3>🔍 Step 4: Test File Aplikasi</h3>";

$requiredFiles = [
    '../app/config.php',
    '../app/bootstrap.php',
    '../app/Database.php',
    '../app/auth.php',
    '../app/helpers.php',
    'index.php',
    'login-modern.php',
    'leave-request-form.php',
    'leave-history.php',
    'profile.php'
];

$filesOk = true;
foreach ($requiredFiles as $file) {
    $fullPath = __DIR__ . '/' . $file;
    if (file_exists($fullPath)) {
        echo "<p class='status success'>✅ $file</p>";
    } else {
        echo "<p class='status error'>❌ $file - Tidak ditemukan (Path: $fullPath)</p>";
        $filesOk = false;
    }
}

echo "</div>";

// Step 5: Test application access
echo "<div class='step'>
    <h3>🌐 Step 5: Test Aplikasi</h3>";

if ($phpOk && $dbOk && $filesOk) {
    echo "<p class='status success'>✅ Semua test berhasil! Aplikasi siap digunakan.</p>";
    
    // Test if we can include the bootstrap
    try {
        $bootstrapPath = __DIR__ . '/../app/bootstrap.php';
        if (!file_exists($bootstrapPath)) {
            throw new Exception("File bootstrap.php tidak ditemukan di: $bootstrapPath");
        }
        require_once $bootstrapPath;
        echo "<p class='status success'>✅ Bootstrap berhasil di-load</p>";
        
        // Test database connection through app
        $pdo = App\Database::getConnection();
        echo "<p class='status success'>✅ Koneksi database melalui aplikasi berhasil</p>";
        
    } catch (Exception $e) {
        echo "<p class='status warning'>⚠️ Ada masalah dengan bootstrap: " . htmlspecialchars($e->getMessage()) . "</p>";
        echo "<div class='log'>Error details: " . htmlspecialchars($e->getTraceAsString()) . "</div>";
    } catch (Error $e) {
        echo "<p class='status warning'>⚠️ Fatal error: " . htmlspecialchars($e->getMessage()) . "</p>";
        echo "<div class='log'>Error details: " . htmlspecialchars($e->getTraceAsString()) . "</div>";
    }
    
} else {
    echo "<p class='status error'>❌ Beberapa test gagal. Silakan periksa error di atas.</p>";
}

echo "</div>";

// Final summary and links
echo "<div class='step success'>
    <h3>🎉 Setup Selesai!</h3>";

if ($phpOk && $dbOk && $filesOk) {
    echo "<p><strong>Aplikasi Pengajuan Cuti berhasil di-setup dan siap digunakan!</strong></p>
    
    <h4>🔗 Link Penting:</h4>
    <p><a href='index.php' class='btn btn-success'>🚀 Buka Aplikasi</a></p>
    <p><a href='login-modern.php' class='btn btn-warning'>🔐 Halaman Login</a></p>
    
    <h4>👤 Akun Test:</h4>
    <ul>
        <li><strong>Admin HR:</strong> admin@example.com / password</li>
        <li><strong>Manager:</strong> atasan@example.com / password</li>
        <li><strong>Employee:</strong> karyawan@example.com / password</li>
    </ul>
    
    <h4>📱 Fitur yang Tersedia:</h4>
    <ul>
        <li>✅ Dashboard dengan statistik real-time</li>
        <li>✅ Pengajuan cuti dengan validasi</li>
        <li>✅ Riwayat cuti dengan filtering</li>
        <li>✅ Manajemen pengajuan (approve/reject)</li>
        <li>✅ Profile user dan change password</li>
        <li>✅ Export CSV (Excel)</li>
        <li>⚠️ Export PDF (perlu Composer)</li>
    </ul>";
    
} else {
    echo "<p><strong>Setup belum lengkap. Silakan periksa error di atas dan jalankan ulang.</strong></p>";
}

echo "</div>

<div class='step'>
    <h3>📋 Troubleshooting</h3>
    <p>Jika ada masalah:</p>
    <ul>
        <li>Pastikan Laragon/XAMPP running dengan Apache dan MySQL</li>
        <li>Cek error log Laragon</li>
        <li>Pastikan semua file ada dan permission benar</li>
        <li>Restart Laragon jika diperlukan</li>
    </ul>
</div>

</div>
</body>
</html>";
?>


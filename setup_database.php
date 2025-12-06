<?php
// Database setup script
// Run this file to create the database and tables

require_once __DIR__ . '/app/config.php';

try {
    // Create connection without database first
    $pdo = new PDO('mysql:host=' . DB_HOST, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    
    echo "Connected to MySQL successfully!\n";
    
    // Create database if not exists
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    echo "Database '" . DB_NAME . "' created or already exists.\n";
    
    // Select the database
    $pdo->exec("USE `" . DB_NAME . "`");
    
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
    echo "Tables created successfully!\n";
    
    // Add foreign key constraints (cek dulu apakah sudah ada, lalu drop jika ada)
    $dropConstraints = [
        ["ALTER TABLE pengguna DROP FOREIGN KEY fk_pengguna_atasan", "pengguna"],
        ["ALTER TABLE pengajuan_cuti DROP FOREIGN KEY fk_pc_pengguna", "pengajuan_cuti"],
        ["ALTER TABLE pengajuan_cuti DROP FOREIGN KEY fk_pc_jenis_cuti", "pengajuan_cuti"],
        ["ALTER TABLE pengajuan_cuti DROP FOREIGN KEY fk_pc_atasan", "pengajuan_cuti"],
        ["ALTER TABLE saldo_cuti DROP FOREIGN KEY fk_sc_pengguna", "saldo_cuti"],
        ["ALTER TABLE saldo_cuti DROP FOREIGN KEY fk_sc_jenis_cuti", "saldo_cuti"]
    ];
    
    // Drop existing constraints first (jika ada)
    foreach ($dropConstraints as $constraint) {
        try {
            $pdo->exec($constraint[0]);
        } catch (PDOException $e) {
            // Ignore if constraint doesn't exist (error code 1025 atau 1091)
            if (strpos($e->getMessage(), '1025') === false && strpos($e->getMessage(), '1091') === false) {
                // Only show non-expected errors
            }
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
            // Constraint might already exist (error code 1022)
            if (strpos($e->getMessage(), '1022') === false && strpos($e->getMessage(), 'Duplicate key') === false) {
                echo "Note: " . $e->getMessage() . "\n";
            }
        }
    }
    echo "Foreign key constraints added!\n";
    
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
    echo "Seed data inserted!\n";
    
    // Insert leave balances for current year
    $currentYear = date('Y');
    $balanceSql = "INSERT IGNORE INTO saldo_cuti (id_pengguna, id_jenis_cuti, tahun, kuota) VALUES
        (3, 1, $currentYear, 12),
        (4, 1, $currentYear, 12)";
    $pdo->exec($balanceSql);
    echo "Leave balances set for year $currentYear!\n";
    
    echo "\n✅ Database setup completed successfully!\n";
    echo "You can now access the application at: http://localhost/APLIKASI%20PENGAJUAN%20CUTI/public/\n";
    echo "\nTest accounts:\n";
    echo "- Admin: admin@example.com / password\n";
    echo "- Manager: atasan@example.com / password\n";
    echo "- Employee: karyawan@example.com / password\n";
    
} catch (PDOException $e) {
    echo "❌ Database setup failed: " . $e->getMessage() . "\n";
    echo "Please check your database configuration in app/config.php\n";
}
?>

<?php

define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'aplikasi_cuti');
define('DB_USER', 'root');
define('DB_PASS', '');

// Base URL aplikasi - Auto detect berdasarkan environment
if (php_sapi_name() === 'cli-server') {
    // PHP built-in server dengan -t public
    define('BASE_URL', '/');
} else {
    // Apache/Laragon - detect dari SCRIPT_NAME
    $scriptName = $_SERVER['SCRIPT_NAME'] ?? '/public/index.php';
    
    // Extract path sebelum nama file
    $scriptDir = dirname($scriptName);
    
    // Normalize path (remove trailing slash, add if needed)
    $basePath = rtrim($scriptDir, '/') . '/';
    
    // Jika path kosong atau hanya '/', gunakan '/public/'
    if ($basePath === '/' || $basePath === '') {
        $basePath = '/public/';
    }
    
    define('BASE_URL', $basePath);
}

define('APP_NAME', 'Aplikasi Pengajuan Cuti'); 
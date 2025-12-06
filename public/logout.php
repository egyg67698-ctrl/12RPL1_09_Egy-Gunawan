<?php
require_once __DIR__ . '/../app/bootstrap.php';
use function App\logout;

// Logout user
logout();

// Redirect to login page
header('Location: ' . BASE_URL . 'login-modern.php');
exit;
?>
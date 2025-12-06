<?php
require_once __DIR__ . '/../app/bootstrap.php';
use function App\current_user;

// Redirect to modern dashboard if user is logged in
if (current_user()) {
	header('Location: ' . BASE_URL . 'dashboard.php');
	exit;
} else {
	// Redirect to login if not logged in
	header('Location: ' . BASE_URL . 'login-modern.php');
	exit;
} 
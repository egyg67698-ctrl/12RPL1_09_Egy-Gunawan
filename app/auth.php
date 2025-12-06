<?php
namespace App;

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/helpers.php';

if (session_status() === PHP_SESSION_NONE) {
	session_start();
}

function csrf_token(): string {
	if (empty($_SESSION['csrf_token'])) {
		$_SESSION['csrf_token'] = bin2hex(random_bytes(32));
	}
	return $_SESSION['csrf_token'];
}

function verify_csrf(): void {
	if ($_SERVER['REQUEST_METHOD'] === 'POST') {
		$token = $_POST['csrf_token'] ?? '';
		if (!$token || !hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
			http_response_code(400);
			exit('Invalid CSRF token.');
		}
	}
}

function login(string $email, string $password): bool {
	$pdo = Database::getConnection();
	$stmt = $pdo->prepare('SELECT * FROM pengguna WHERE email = ? LIMIT 1');
	$stmt->execute([$email]);
	$user = $stmt->fetch();
	if ($user && password_verify($password, $user['hash_password'])) {
		session_regenerate_id(true);
		$_SESSION['user'] = [
			'id' => (int)$user['id'],
			'name' => $user['nama'],
			'email' => $user['email'],
			'role' => $user['peran'],
			'manager_id' => $user['id_atasan'] ? (int)$user['id_atasan'] : null,
		];
		return true;
	}
	return false;
}

function logout(): void {
	$_SESSION = [];
	if (ini_get('session.use_cookies')) {
		$params = session_get_cookie_params();
		setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
	}
	session_destroy();
}

function require_login(): void {
    if (empty($_SESSION['user'])) {
        header('Location: ' . BASE_URL . 'login-modern.php');
		exit;
	}
}

function require_role(array $roles): void {
	require_login();
	if (!in_array($_SESSION['user']['role'], $roles, true)) {
		http_response_code(403);
        header('Location: ' . BASE_URL . '403.php');
		exit;
	}
}

function current_user(): ?array {
	return $_SESSION['user'] ?? null;
} 
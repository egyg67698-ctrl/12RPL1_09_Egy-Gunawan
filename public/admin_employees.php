<?php
require_once __DIR__ . '/../app/bootstrap.php';
use App\Database;
use function App\require_role;
use function App\e;
use function App\csrf_token;
use function App\verify_csrf;

require_role(['admin']);
use function App\current_user;
$user = current_user();
$pdo = Database::getConnection();

// Get user details
$userStmt = $pdo->prepare('SELECT u.*, m.nama as manager_name FROM pengguna u LEFT JOIN pengguna m ON m.id = u.id_atasan WHERE u.id = ?');
$userStmt->execute([$user['id']]);
$userDetails = $userStmt->fetch();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	verify_csrf();
	$action = $_POST['action'] ?? '';
	if ($action === 'create') {
		$name = trim($_POST['name'] ?? '');
		$email = trim($_POST['email'] ?? '');
		$role = $_POST['role'] ?? 'karyawan';
		$manager_id = $_POST['manager_id'] !== '' ? (int)$_POST['manager_id'] : null;
		if ($name && $email && in_array($role, ['karyawan','atasan','admin'], true)) {
			$hash = password_hash('password', PASSWORD_BCRYPT);
			$stmt = $pdo->prepare('INSERT INTO pengguna (nama, email, hash_password, peran, id_atasan) VALUES (?,?,?,?,?)');
			$stmt->execute([$name, $email, $hash, $role, $manager_id]);
			$success = 'Karyawan ditambahkan (password default: password)';
		} else {
			$error = 'Data tidak valid';
		}
	} elseif ($action === 'reset_password') {
		$id = (int)($_POST['id'] ?? 0);
		if ($id) {
			$hash = password_hash('password', PASSWORD_BCRYPT);
			$stmt = $pdo->prepare('UPDATE pengguna SET hash_password = ? WHERE id = ?');
			$stmt->execute([$hash, $id]);
			$success = 'Password direset ke "password"';
		}
	}
}

$users = $pdo->query('SELECT id, nama, email, peran FROM pengguna ORDER BY id DESC')->fetchAll();
$managers = $pdo->query("SELECT id, nama FROM pengguna WHERE peran = 'atasan' ORDER BY nama")->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Kelola Karyawan - <?php echo e(APP_NAME); ?></title>
	<link href="assets/modern-theme.css" rel="stylesheet">
	<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body>
	<!-- Sidebar -->
	<nav class="sidebar">
		<div class="sidebar-header">
			<a href="dashboard.php" class="navbar-brand">
				<i class="bi bi-calendar-check"></i>
				LeaveApp
			</a>
		</div>
		<div class="sidebar-nav">
			<a href="dashboard.php" class="sidebar-nav-item">
				<i class="bi bi-house sidebar-nav-icon"></i>
				Dashboard
			</a>
			<a href="manager_requests.php" class="sidebar-nav-item">
				<i class="bi bi-list-check sidebar-nav-icon"></i>
				Pengajuan Bawahan
			</a>
			<a href="leave-history.php" class="sidebar-nav-item">
				<i class="bi bi-clock-history sidebar-nav-icon"></i>
				Riwayat Cuti
			</a>
			<a href="profile.php" class="sidebar-nav-item">
				<i class="bi bi-person sidebar-nav-icon"></i>
				Profile
			</a>
			<a href="admin_employees.php" class="sidebar-nav-item active">
				<i class="bi bi-people sidebar-nav-icon"></i>
				Kelola Karyawan
			</a>
			<a href="admin_leave_types.php" class="sidebar-nav-item">
				<i class="bi bi-calendar3 sidebar-nav-icon"></i>
				Jenis Cuti
			</a>
			<a href="admin_reports.php" class="sidebar-nav-item">
				<i class="bi bi-graph-up sidebar-nav-icon"></i>
				Laporan
			</a>
			<a href="logout.php" class="sidebar-nav-item">
				<i class="bi bi-box-arrow-right sidebar-nav-icon"></i>
				Logout
			</a>
		</div>
	</nav>

	<!-- Main Content -->
	<main class="main-content">
		<!-- Content Header -->
		<header class="content-header">
			<div class="flex items-center justify-between">
				<div>
					<h1 class="text-2xl font-bold text-gray-900">Kelola Karyawan</h1>
					<p class="text-gray-600 mt-1">Tambah dan kelola data karyawan</p>
				</div>
				<div class="flex items-center gap-3">
					<div class="w-8 h-8 bg-primary rounded-full flex items-center justify-center">
						<i class="bi bi-person text-white"></i>
					</div>
					<span class="font-medium text-gray-700"><?php echo e($userDetails['nama']); ?></span>
				</div>
			</div>
		</header>

		<!-- Content Body -->
		<div class="content-body">
			<?php if ($error): ?>
				<div class="mb-6 p-4 bg-error-red-muted border border-error-red rounded-lg flex items-center">
					<i class="bi bi-exclamation-triangle-fill text-error mr-3"></i>
					<span class="text-error"><?php echo e($error); ?></span>
				</div>
			<?php endif; ?>
			
			<?php if ($success): ?>
				<div class="mb-6 p-4 bg-success-green-muted border border-success-green rounded-lg flex items-center">
					<i class="bi bi-check-circle-fill text-success mr-3"></i>
					<span class="text-success"><?php echo e($success); ?></span>
				</div>
			<?php endif; ?>

			<!-- Add Employee Form -->
			<div class="card mb-6">
				<div class="card-header">
					<h3 class="text-lg font-semibold flex items-center">
						<i class="bi bi-person-plus text-primary mr-3"></i>
						Tambah Karyawan
					</h3>
				</div>
				<div class="card-body">
					<form method="post" class="grid grid-cols-5 gap-4">
						<input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
						<input type="hidden" name="action" value="create">
						<div class="form-group">
							<label class="form-label">Nama</label>
							<input name="name" class="form-control" placeholder="Nama lengkap" required>
						</div>
						<div class="form-group">
							<label class="form-label">Email</label>
							<input type="email" name="email" class="form-control" placeholder="email@perusahaan.com" required>
						</div>
						<div class="form-group">
							<label class="form-label">Role</label>
							<select name="role" class="form-control">
								<option value="karyawan">Karyawan</option>
								<option value="atasan">Atasan</option>
								<option value="admin">Admin</option>
							</select>
						</div>
						<div class="form-group">
							<label class="form-label">Atasan</label>
							<select name="manager_id" class="form-control">
								<option value="">-</option>
								<?php foreach ($managers as $m): ?>
									<option value="<?php echo e($m['id']); ?>"><?php echo e($m['nama']); ?></option>
								<?php endforeach; ?>
							</select>
						</div>
						<div class="form-group">
							<label class="form-label">&nbsp;</label>
							<button class="btn btn-primary w-full" type="submit">
								<i class="bi bi-plus-lg btn-icon"></i>
								Tambah
							</button>
						</div>
					</form>
				</div>
			</div>

			<!-- Employees List -->
			<div class="card">
				<div class="card-header">
					<div class="flex items-center justify-between">
						<h3 class="text-lg font-semibold flex items-center">
							<i class="bi bi-people text-primary mr-3"></i>
							Daftar Karyawan
						</h3>
						<span class="text-sm text-gray-500">Total: <?php echo count($users); ?> orang</span>
					</div>
				</div>
				<div class="card-body p-0">
					<div class="table">
						<table class="w-full">
							<thead>
								<tr>
									<th>Nama</th>
									<th>Email</th>
									<th>Role</th>
									<th>Aksi</th>
								</tr>
							</thead>
							<tbody>
								<?php foreach ($users as $u): ?>
									<tr>
										<td><?php echo e($u['nama']); ?></td>
										<td><?php echo e($u['email']); ?></td>
										<td>
											<span class="badge <?php 
												echo $u['peran'] === 'admin' ? 'badge-error' : 
													($u['peran'] === 'atasan' ? 'badge-warning' : 'badge-info'); 
											?>">
												<?php echo e(ucfirst($u['peran'])); ?>
											</span>
										</td>
										<td>
											<form method="post" class="inline">
												<input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
												<input type="hidden" name="action" value="reset_password">
												<input type="hidden" name="id" value="<?php echo e($u['id']); ?>">
												<button class="btn btn-sm btn-warning" type="submit">
													<i class="bi bi-arrow-counterclockwise"></i> Reset Password
												</button>
											</form>
										</td>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					</div>
				</div>
			</div>
		</div>
	</main>

	<!-- Mobile Menu Toggle -->
	<button class="fixed top-4 left-4 z-50 lg:hidden btn btn-primary btn-sm" onclick="toggleSidebar()">
		<i class="bi bi-list"></i>
	</button>

	<script>
		// Sidebar toggle for mobile
		function toggleSidebar() {
			const sidebar = document.querySelector('.sidebar');
			sidebar.classList.toggle('open');
		}
	</script>
</body>
</html> 
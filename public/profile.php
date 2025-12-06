<?php
require_once __DIR__ . '/../app/bootstrap.php';
use App\Database;
use function App\require_login;
use function App\current_user;
use function App\e;
use function App\csrf_token;
use function App\verify_csrf;

require_login();
$user = current_user();
$pdo = Database::getConnection();

$error = '';
$success = '';

// Get user details
$stmt = $pdo->prepare('SELECT u.*, m.nama as manager_name FROM pengguna u LEFT JOIN pengguna m ON m.id = u.id_atasan WHERE u.id = ?');
$stmt->execute([$user['id']]);
$userDetails = $stmt->fetch();

// Handle password change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
	verify_csrf();
	$current_password = $_POST['current_password'] ?? '';
	$new_password = $_POST['new_password'] ?? '';
	$confirm_password = $_POST['confirm_password'] ?? '';
	
	if (!$current_password || !$new_password || !$confirm_password) {
		$error = 'Semua field password wajib diisi';
	} elseif ($new_password !== $confirm_password) {
		$error = 'Password baru dan konfirmasi tidak cocok';
	} elseif (strlen($new_password) < 6) {
		$error = 'Password minimal 6 karakter';
	} else {
		// Verify current password
		if (password_verify($current_password, $userDetails['hash_password'])) {
			$new_hash = password_hash($new_password, PASSWORD_DEFAULT);
			$updateStmt = $pdo->prepare('UPDATE pengguna SET hash_password = ? WHERE id = ?');
			if ($updateStmt->execute([$new_hash, $user['id']])) {
				$success = 'Password berhasil diubah';
			} else {
				$error = 'Gagal mengubah password';
			}
		} else {
			$error = 'Password saat ini salah';
		}
	}
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Profile - <?php echo e(APP_NAME); ?></title>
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
			<?php if ($user['role'] === 'karyawan'): ?>
			<a href="leave-request-form.php" class="sidebar-nav-item">
				<i class="bi bi-plus-circle sidebar-nav-icon"></i>
				Ajukan Cuti
			</a>
			<?php endif; ?>
			<?php if ($user['role'] === 'atasan' || $user['role'] === 'admin'): ?>
			<a href="manager_requests.php" class="sidebar-nav-item">
				<i class="bi bi-list-check sidebar-nav-icon"></i>
				Pengajuan Bawahan
			</a>
			<?php endif; ?>
			<a href="leave-history.php" class="sidebar-nav-item">
				<i class="bi bi-clock-history sidebar-nav-icon"></i>
				Riwayat Cuti
			</a>
			<a href="profile.php" class="sidebar-nav-item active">
				<i class="bi bi-person sidebar-nav-icon"></i>
				Profile
			</a>
			<?php if ($user['role'] === 'admin'): ?>
			<a href="admin_employees.php" class="sidebar-nav-item">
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
			<?php endif; ?>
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
					<h1 class="text-2xl font-bold text-gray-900">Profile Pengguna</h1>
					<p class="text-gray-600 mt-1">Kelola informasi dan password Anda</p>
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

			<div class="grid grid-cols-3 gap-6">
				<!-- User Information -->
				<div class="col-span-2">
					<div class="card mb-6">
						<div class="card-header">
							<h3 class="text-lg font-semibold flex items-center">
								<i class="bi bi-person-circle text-primary mr-3"></i>
								Informasi Pengguna
							</h3>
						</div>
						<div class="card-body">
							<div class="grid grid-cols-2 gap-4">
								<div class="form-group">
									<label class="form-label font-semibold">Nama Lengkap</label>
									<div class="form-control-plaintext"><?php echo e($userDetails['nama']); ?></div>
								</div>
								<div class="form-group">
									<label class="form-label font-semibold">Email</label>
									<div class="form-control-plaintext"><?php echo e($userDetails['email']); ?></div>
								</div>
								<div class="form-group">
									<label class="form-label font-semibold">Role</label>
									<div class="form-control-plaintext">
										<?php 
										$role_labels = [
											'karyawan' => 'Karyawan',
											'atasan' => 'Atasan/Manager',
											'admin' => 'Admin HR'
										];
										$role = $userDetails['peran'];
										$badgeClass = $role === 'admin' ? 'badge-error' : ($role === 'atasan' ? 'badge-warning' : 'badge-info');
										?>
										<span class="badge <?php echo $badgeClass; ?>"><?php echo e($role_labels[$role] ?? $role); ?></span>
									</div>
								</div>
								<div class="form-group">
									<label class="form-label font-semibold">Departemen</label>
									<div class="form-control-plaintext"><?php echo e($userDetails['departemen'] ?? '-'); ?></div>
								</div>
								<?php if ($userDetails['manager_name']): ?>
								<div class="form-group">
									<label class="form-label font-semibold">Atasan Langsung</label>
									<div class="form-control-plaintext"><?php echo e($userDetails['manager_name']); ?></div>
								</div>
								<?php endif; ?>
								<div class="form-group">
									<label class="form-label font-semibold">Bergabung Sejak</label>
									<div class="form-control-plaintext"><?php echo e(date('d M Y', strtotime($userDetails['dibuat_pada']))); ?></div>
								</div>
							</div>
						</div>
					</div>
					
					<!-- Change Password -->
					<div class="card">
						<div class="card-header">
							<h3 class="text-lg font-semibold flex items-center">
								<i class="bi bi-key text-primary mr-3"></i>
								Ubah Password
							</h3>
						</div>
						<div class="card-body">
							<form method="post" class="space-y-4">
								<input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
								<input type="hidden" name="change_password" value="1">
								<div class="grid grid-cols-2 gap-4">
									<div class="form-group">
										<label class="form-label">Password Saat Ini</label>
										<input type="password" name="current_password" class="form-control" required>
									</div>
									<div class="form-group">
										<label class="form-label">Password Baru</label>
										<input type="password" name="new_password" class="form-control" required minlength="6">
									</div>
									<div class="form-group">
										<label class="form-label">Konfirmasi Password Baru</label>
										<input type="password" name="confirm_password" class="form-control" required minlength="6">
									</div>
									<div class="form-group">
										<label class="form-label">&nbsp;</label>
										<button class="btn btn-primary" type="submit">
											<i class="bi bi-check-circle btn-icon"></i>
											Ubah Password
										</button>
									</div>
								</div>
							</form>
						</div>
					</div>
				</div>
				
				<!-- Sidebar Stats -->
				<div class="col-span-1">
					<!-- Quick Stats -->
					<div class="card mb-6">
						<div class="card-header">
							<h3 class="text-lg font-semibold flex items-center">
								<i class="bi bi-graph-up text-primary mr-3"></i>
								Statistik Cuti
							</h3>
						</div>
						<div class="card-body">
							<?php
							$year = date('Y');
							$statsStmt = $pdo->prepare("SELECT status, COUNT(*) as count FROM pengajuan_cuti WHERE id_pengguna = ? AND YEAR(tanggal_mulai) = ? GROUP BY status");
							$statsStmt->execute([$user['id'], $year]);
							$stats = $statsStmt->fetchAll();
							
							$status_counts = [];
							foreach ($stats as $s) {
								$status_counts[$s['status']] = $s['count'];
							}
							?>
							<div class="space-y-3">
								<div class="flex items-center justify-between">
									<span>Menunggu:</span>
									<span class="badge badge-warning"><?php echo e($status_counts['pending'] ?? 0); ?></span>
								</div>
								<div class="flex items-center justify-between">
									<span>Disetujui:</span>
									<span class="badge badge-success"><?php echo e($status_counts['approved'] ?? 0); ?></span>
								</div>
								<div class="flex items-center justify-between">
									<span>Ditolak:</span>
									<span class="badge badge-error"><?php echo e($status_counts['rejected'] ?? 0); ?></span>
								</div>
							</div>
						</div>
					</div>
					
					<!-- Quick Actions -->
					<div class="card">
						<div class="card-header">
							<h3 class="text-lg font-semibold flex items-center">
								<i class="bi bi-lightning text-primary mr-3"></i>
								Aksi Cepat
							</h3>
						</div>
						<div class="card-body">
							<div class="space-y-2">
								<?php if ($user['role'] === 'karyawan'): ?>
								<a href="leave-request-form.php" class="btn btn-primary w-full">
									<i class="bi bi-plus-circle btn-icon"></i>
									Ajukan Cuti
								</a>
								<?php endif; ?>
								<a href="leave-history.php" class="btn btn-secondary w-full">
									<i class="bi bi-clock-history btn-icon"></i>
									Riwayat Cuti
								</a>
								<?php if ($user['role'] === 'atasan' || $user['role'] === 'admin'): ?>
								<a href="manager_requests.php" class="btn btn-secondary w-full">
									<i class="bi bi-list-check btn-icon"></i>
									Pengajuan Bawahan
								</a>
								<?php endif; ?>
								<?php if ($user['role'] === 'admin'): ?>
								<a href="admin_employees.php" class="btn btn-secondary w-full">
									<i class="bi bi-people btn-icon"></i>
									Kelola Karyawan
								</a>
								<?php endif; ?>
							</div>
						</div>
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

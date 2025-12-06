<?php
require_once __DIR__ . '/../app/bootstrap.php';
use App\Database;
use function App\require_role;
use function App\current_user;
use function App\e;
use function App\csrf_token;
use function App\verify_csrf;

require_role(['admin']);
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
	if ($action === 'create_type') {
		$name = trim($_POST['name'] ?? '');
		$default_quota = (int)($_POST['default_quota'] ?? 0);
		if ($name) {
			$stmt = $pdo->prepare('INSERT INTO jenis_cuti (nama, kuota_default) VALUES (?, ?)');
			$stmt->execute([$name, $default_quota]);
			$success = 'Jenis cuti berhasil ditambahkan';
		} else {
			$error = 'Nama jenis cuti wajib diisi';
		}
	} elseif ($action === 'set_quota') {
		$user_id = (int)($_POST['user_id'] ?? 0);
		$leave_type_id = (int)($_POST['leave_type_id'] ?? 0);
		$year = (int)($_POST['year'] ?? date('Y'));
		$quota = (int)($_POST['quota'] ?? 0);
		if ($user_id && $leave_type_id && $year) {
			$stmt = $pdo->prepare('INSERT INTO saldo_cuti (id_pengguna, id_jenis_cuti, tahun, kuota) VALUES (?,?,?,?)
				ON DUPLICATE KEY UPDATE kuota = VALUES(kuota)');
			$stmt->execute([$user_id, $leave_type_id, $year, $quota]);
			$success = 'Jatah cuti berhasil diatur';
		} else {
			$error = 'Data tidak valid';
		}
	}
}

$types = $pdo->query('SELECT * FROM jenis_cuti ORDER BY id DESC')->fetchAll();
$users = $pdo->query('SELECT id, nama FROM pengguna ORDER BY nama')->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Jenis Cuti & Jatah - <?php echo e(APP_NAME); ?></title>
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
			<a href="admin_employees.php" class="sidebar-nav-item">
				<i class="bi bi-people sidebar-nav-icon"></i>
				Kelola Karyawan
			</a>
			<a href="admin_leave_types.php" class="sidebar-nav-item active">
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
					<h1 class="text-2xl font-bold text-gray-900">Jenis Cuti & Jatah</h1>
					<p class="text-gray-600 mt-1">Kelola jenis cuti dan atur jatah cuti karyawan</p>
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

			<div class="grid grid-cols-2 gap-6">
				<!-- Add Leave Type -->
				<div class="card">
					<div class="card-header">
						<h3 class="text-lg font-semibold flex items-center">
							<i class="bi bi-plus-circle text-primary mr-3"></i>
							Tambah Jenis Cuti
						</h3>
					</div>
					<div class="card-body">
						<form method="post" class="space-y-4">
							<input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
							<input type="hidden" name="action" value="create_type">
							<div class="form-group">
								<label class="form-label">Nama Jenis Cuti</label>
								<input name="name" class="form-control" placeholder="Contoh: Cuti Tahunan" required>
							</div>
							<div class="form-group">
								<label class="form-label">Jatah Default (hari)</label>
								<input type="number" name="default_quota" class="form-control" value="12" min="0" required>
							</div>
							<button class="btn btn-primary w-full" type="submit">
								<i class="bi bi-plus-lg btn-icon"></i>
								Tambah Jenis Cuti
							</button>
						</form>

						<div class="mt-6">
							<h4 class="font-semibold mb-3">Daftar Jenis Cuti</h4>
							<div class="table">
								<table class="w-full">
									<thead>
										<tr>
											<th>Nama</th>
											<th>Jatah Default</th>
										</tr>
									</thead>
									<tbody>
										<?php foreach ($types as $t): ?>
											<tr>
												<td><?php echo e($t['nama']); ?></td>
												<td><?php echo e($t['kuota_default']); ?> hari</td>
											</tr>
										<?php endforeach; ?>
									</tbody>
								</table>
							</div>
						</div>
					</div>
				</div>

				<!-- Set Quota -->
				<div class="card">
					<div class="card-header">
						<h3 class="text-lg font-semibold flex items-center">
							<i class="bi bi-calendar-check text-primary mr-3"></i>
							Atur Jatah Cuti Karyawan
						</h3>
					</div>
					<div class="card-body">
						<form method="post" class="space-y-4">
							<input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
							<input type="hidden" name="action" value="set_quota">
							<div class="form-group">
								<label class="form-label">Karyawan</label>
								<select name="user_id" class="form-control" required>
									<option value="">Pilih Karyawan</option>
									<?php foreach ($users as $u): ?>
										<option value="<?php echo e($u['id']); ?>"><?php echo e($u['nama']); ?></option>
									<?php endforeach; ?>
								</select>
							</div>
							<div class="form-group">
								<label class="form-label">Jenis Cuti</label>
								<select name="leave_type_id" class="form-control" required>
									<option value="">Pilih Jenis Cuti</option>
									<?php foreach ($types as $t): ?>
										<option value="<?php echo e($t['id']); ?>"><?php echo e($t['nama']); ?></option>
									<?php endforeach; ?>
								</select>
							</div>
							<div class="form-group">
								<label class="form-label">Tahun</label>
								<input type="number" name="year" class="form-control" value="<?php echo e(date('Y')); ?>" required>
							</div>
							<div class="form-group">
								<label class="form-label">Jatah (hari)</label>
								<input type="number" name="quota" class="form-control" value="12" min="0" required>
							</div>
							<button class="btn btn-primary w-full" type="submit">
								<i class="bi bi-save btn-icon"></i>
								Simpan Jatah
							</button>
						</form>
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

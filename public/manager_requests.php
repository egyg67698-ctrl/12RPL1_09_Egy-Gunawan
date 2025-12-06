<?php
require_once __DIR__ . '/../app/bootstrap.php';
use App\Database;
use function App\require_role;
use function App\current_user;
use function App\e;
use function App\csrf_token;
use function App\verify_csrf;

require_role(['atasan', 'admin']);
$user = current_user();
$pdo = Database::getConnection();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	verify_csrf();
	$id = (int)($_POST['id'] ?? 0);
	$action = $_POST['action'] ?? '';
	$manager_note = trim($_POST['manager_note'] ?? '');
	if ($id && in_array($action, ['approve','reject'], true)) {
		$status = $action === 'approve' ? 'approved' : 'rejected';
		if ($status === 'approved') {
			$req = $pdo->prepare('SELECT pc.*, p.id AS uid FROM pengajuan_cuti pc JOIN pengguna p ON p.id = pc.id_pengguna WHERE pc.id = ?');
			$req->execute([$id]);
			$data = $req->fetch();
			if ($data) {
				$year = (int)date('Y', strtotime($data['tanggal_mulai']));
				$quotaStmt = $pdo->prepare('SELECT kuota FROM saldo_cuti WHERE id_pengguna = ? AND id_jenis_cuti = ? AND tahun = ?');
				$quotaStmt->execute([$data['id_pengguna'], $data['id_jenis_cuti'], $year]);
				$balance = $quotaStmt->fetchColumn();
				$usedStmt = $pdo->prepare("SELECT COALESCE(SUM(jumlah_hari),0) FROM pengajuan_cuti WHERE id_pengguna = ? AND id_jenis_cuti = ? AND status = 'approved' AND YEAR(tanggal_mulai) = ?");
				$usedStmt->execute([$data['id_pengguna'], $data['id_jenis_cuti'], $year]);
				$used = (int)$usedStmt->fetchColumn();
				if ($balance === false || $used + (int)$data['jumlah_hari'] > (int)$balance) {
					$error = 'Persetujuan gagal: jatah cuti tidak mencukupi';
				} else {
					$stmt = $pdo->prepare('UPDATE pengajuan_cuti SET status = ?, id_atasan = ?, catatan_atasan = ? WHERE id = ? AND status = "pending"');
					$stmt->execute([$status, $user['id'], $manager_note, $id]);
					$success = 'Pengajuan telah disetujui';
				}
			}
		} else {
			$stmt = $pdo->prepare('UPDATE pengajuan_cuti SET status = ?, id_atasan = ?, catatan_atasan = ? WHERE id = ? AND status = "pending"');
			$stmt->execute([$status, $user['id'], $manager_note, $id]);
			$success = 'Pengajuan telah ditolak';
		}
	} else {
		$error = 'Data tidak valid';
	}
}

// Get user details
$userStmt = $pdo->prepare('SELECT u.*, m.nama as manager_name FROM pengguna u LEFT JOIN pengguna m ON m.id = u.id_atasan WHERE u.id = ?');
$userStmt->execute([$user['id']]);
$userDetails = $userStmt->fetch();

// Get pending requests count
$pendingCountStmt = $pdo->prepare('SELECT COUNT(*) FROM pengajuan_cuti pc JOIN pengguna p ON p.id = pc.id_pengguna WHERE p.id_atasan = ? AND pc.status = "pending"');
$pendingCountStmt->execute([$user['id']]);
$pendingCount = $pendingCountStmt->fetchColumn();

// Get all requests (for atasan: only from subordinates, for admin: all)
if ($user['role'] === 'admin') {
	$stmt = $pdo->prepare('SELECT pc.*, jc.nama AS type_name, p.nama AS employee_name FROM pengajuan_cuti pc JOIN jenis_cuti jc ON jc.id = pc.id_jenis_cuti JOIN pengguna p ON p.id = pc.id_pengguna ORDER BY pc.dibuat_pada DESC');
	$stmt->execute();
} else {
	$stmt = $pdo->prepare('SELECT pc.*, jc.nama AS type_name, p.nama AS employee_name FROM pengajuan_cuti pc JOIN jenis_cuti jc ON jc.id = pc.id_jenis_cuti JOIN pengguna p ON p.id = pc.id_pengguna WHERE p.id_atasan = ? ORDER BY pc.dibuat_pada DESC');
	$stmt->execute([$user['id']]);
}
$rows = $stmt->fetchAll();

// Get status badge class
function getStatusBadgeClass($status) {
	switch ($status) {
		case 'approved': return 'badge-success';
		case 'rejected': return 'badge-error';
		case 'pending': return 'badge-warning';
		default: return 'badge-info';
	}
}

// Get status text
function getStatusText($status) {
	switch ($status) {
		case 'approved': return 'Disetujui';
		case 'rejected': return 'Ditolak';
		case 'pending': return 'Menunggu';
		default: return 'Tidak Diketahui';
	}
}

// Format date
function formatDate($date) {
	return date('d M Y', strtotime($date));
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Pengajuan Bawahan - <?php echo e(APP_NAME); ?></title>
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
			<a href="manager_requests.php" class="sidebar-nav-item active">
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
					<h1 class="text-2xl font-bold text-gray-900">Pengajuan Bawahan</h1>
					<p class="text-gray-600 mt-1"><?php echo $user['role'] === 'admin' ? 'Semua pengajuan cuti di sistem' : 'Pengajuan cuti dari bawahan Anda'; ?></p>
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

			<!-- Statistics -->
			<div class="grid grid-cols-3 gap-6 mb-8">
				<div class="widget">
					<div class="widget-header">
						<div class="widget-icon warning">
							<i class="bi bi-clock"></i>
						</div>
						<div class="text-right">
							<p class="widget-title">Menunggu Persetujuan</p>
							<p class="widget-value"><?php echo $pendingCount; ?></p>
							<p class="widget-subtitle">pengajuan</p>
						</div>
					</div>
				</div>
				<div class="widget">
					<div class="widget-header">
						<div class="widget-icon success">
							<i class="bi bi-check-circle"></i>
						</div>
						<div class="text-right">
							<p class="widget-title">Total Pengajuan</p>
							<p class="widget-value"><?php echo count($rows); ?></p>
							<p class="widget-subtitle">semua waktu</p>
						</div>
					</div>
				</div>
				<div class="widget">
					<div class="widget-header">
						<div class="widget-icon info">
							<i class="bi bi-list-ul"></i>
						</div>
						<div class="text-right">
							<p class="widget-title">Disetujui</p>
							<p class="widget-value"><?php echo count(array_filter($rows, fn($r) => $r['status'] === 'approved')); ?></p>
							<p class="widget-subtitle">pengajuan</p>
						</div>
					</div>
				</div>
			</div>

			<!-- Requests Table -->
			<div class="card">
				<div class="card-header">
					<h3 class="text-lg font-semibold">Daftar Pengajuan</h3>
				</div>
				<div class="card-body p-0">
					<?php if (!empty($rows)): ?>
					<div class="table">
						<table class="w-full">
							<thead>
								<tr>
									<th>Karyawan</th>
									<th>Jenis Cuti</th>
									<th>Tanggal</th>
									<th>Durasi</th>
									<th>Status</th>
									<th>Aksi</th>
								</tr>
							</thead>
							<tbody>
								<?php foreach ($rows as $r): ?>
								<tr>
									<td>
										<div class="flex items-center">
											<i class="bi bi-person text-primary mr-2"></i>
											<?php echo e($r['employee_name']); ?>
										</div>
									</td>
									<td><?php echo e($r['type_name']); ?></td>
									<td>
										<div>
											<div class="font-medium"><?php echo formatDate($r['tanggal_mulai']); ?></div>
											<div class="text-sm text-gray-500">sampai</div>
											<div class="font-medium"><?php echo formatDate($r['tanggal_selesai']); ?></div>
										</div>
									</td>
									<td>
										<span class="font-medium"><?php echo $r['jumlah_hari']; ?> hari</span>
									</td>
									<td>
										<span class="badge <?php echo getStatusBadgeClass($r['status']); ?>">
											<?php echo getStatusText($r['status']); ?>
										</span>
									</td>
									<td>
										<?php if ($r['status'] === 'pending'): ?>
											<form method="post" class="flex items-center gap-2">
												<input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
												<input type="hidden" name="id" value="<?php echo e($r['id']); ?>">
												<input type="text" name="manager_note" class="form-control form-control-sm" placeholder="Catatan" style="max-width:200px">
												<button name="action" value="approve" class="btn btn-sm btn-success" type="submit">
													<i class="bi bi-check"></i> Setujui
												</button>
												<button name="action" value="reject" class="btn btn-sm btn-error" type="submit">
													<i class="bi bi-x"></i> Tolak
												</button>
											</form>
										<?php else: ?>
											<?php if ($r['catatan_atasan']): ?>
												<small class="text-gray-600"><?php echo e($r['catatan_atasan']); ?></small>
											<?php else: ?>
												<span class="text-gray-400">-</span>
											<?php endif; ?>
										<?php endif; ?>
									</td>
								</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					</div>
					<?php else: ?>
					<div class="text-center py-12">
						<i class="bi bi-inbox text-4xl text-gray-400 mb-4"></i>
						<h3 class="text-lg font-medium text-gray-900 mb-2">Tidak ada pengajuan</h3>
						<p class="text-gray-600">Belum ada pengajuan cuti yang perlu ditinjau</p>
					</div>
					<?php endif; ?>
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
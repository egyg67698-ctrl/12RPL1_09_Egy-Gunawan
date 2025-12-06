<?php
require_once __DIR__ . '/../app/bootstrap.php';
use App\Database;
use function App\require_role;
use function App\current_user;
use function App\e;
use function App\formatDate;

require_role(['admin']);
$user = current_user();
$pdo = Database::getConnection();

// Get user details
$userStmt = $pdo->prepare('SELECT u.*, m.nama as manager_name FROM pengguna u LEFT JOIN pengguna m ON m.id = u.id_atasan WHERE u.id = ?');
$userStmt->execute([$user['id']]);
$userDetails = $userStmt->fetch();

$month = (int)($_GET['month'] ?? date('n'));
$year = (int)($_GET['year'] ?? date('Y'));

$where = 'WHERE YEAR(pc.tanggal_mulai) = ?';
$params = [$year];
if ($month > 0 && $month <= 12) {
	$where .= ' AND MONTH(pc.tanggal_mulai) = ?';
	$params[] = $month;
}

$stmt = $pdo->prepare("SELECT pc.*, jc.nama AS type_name, p.nama AS employee_name FROM pengajuan_cuti pc JOIN jenis_cuti jc ON jc.id = pc.id_jenis_cuti JOIN pengguna p ON p.id = pc.id_pengguna $where ORDER BY pc.tanggal_mulai DESC");
$stmt->execute($params);
$rows = $stmt->fetchAll();

$export = $_GET['export'] ?? '';
$logoData = '';
$logoPath = __DIR__ . '/assets/logo-mrk.png';
if (is_file($logoPath)) {
	$logoData = 'data:image/png;base64,' . base64_encode((string)file_get_contents($logoPath));
}
if ($export === 'csv') {
	header('Content-Type: text/csv; charset=utf-8');
	header('Content-Disposition: attachment; filename="laporan_cuti_' . $year . '_' . $month . '.csv"');
	$out = fopen('php://output', 'w');
	// Add BOM for UTF-8
	fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));
	fputcsv($out, ['Tanggal Pengajuan', 'Nama', 'Jenis', 'Mulai', 'Selesai', 'Hari', 'Status']);
	foreach ($rows as $r) {
		fputcsv($out, [$r['dibuat_pada'], $r['employee_name'], $r['type_name'], $r['tanggal_mulai'], $r['tanggal_selesai'], $r['jumlah_hari'], $r['status']]);
	}
	fclose($out);
	exit;
} elseif ($export === 'pdf') {
	if (!class_exists('Dompdf\Dompdf')) {
		header('Content-Type: text/plain; charset=utf-8');
		echo "Export PDF tidak tersedia. Install dependensi dengan Composer:\n";
		echo "composer install\n";
		exit;
	}
	// Define month names and status classes
    $monthNames = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $statusClass = [
        'Disetujui' => 'status-approved',
        'Ditolak' => 'status-rejected',
        'approved' => 'status-approved',
        'rejected' => 'status-rejected'
    ];
    $totalDays = 0;
    $totalRequests = 0;

    // Start building HTML
    $html = '<!DOCTYPE html>
    <html>
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
        <title>Laporan Cuti ' . htmlspecialchars((string)$month) . '/' . htmlspecialchars((string)$year) . '</title>
        <style>
            body { font-family: Arial, sans-serif; margin: 1.5cm; font-size: 10pt; }
            .kop-wrapper {
                display: flex;
                align-items: center;
                gap: 20px;
                margin-bottom: 15px;
            }
            .kop-logo img {
                width: 90px;
                height: auto;
            }
            .kop-info h1 {
                margin: 0;
                font-size: 16pt;
                color: #111;
                letter-spacing: 0.5px;
            }
            .kop-info .tagline {
                margin: 3px 0 8px;
                font-size: 11pt;
                font-weight: bold;
                color: #f04a1d;
            }
            .kop-info .address {
                margin: 0;
                font-size: 10pt;
                color: #000;
                line-height: 1.4;
            }
            .kop-divider {
                border: none;
                border-top: 2px solid #000;
                margin: 10px 0 25px;
            }
            .header { text-align: center; margin-bottom: 25px; }
            .header h2 { color: #2c3e50; margin: 0; font-size: 14pt; }
            .header p { color: #7f8c8d; margin: 5px 0 0; }
            .report-date { color: #7f8c8d; font-size: 0.9em; margin-bottom: 20px; text-align: center; }
            table { width: 100%; border-collapse: collapse; margin: 15px 0; font-size: 9pt; }
            th { background-color: #3498db; color: white; text-align: left; padding: 8px; font-size: 9pt; }
            td { padding: 6px; border-bottom: 1px solid #ecf0f1; font-size: 9pt; }
            tr:nth-child(even) { background-color: #f8f9fa; }
            .status-approved { color: #27ae60; font-weight: bold; }
            .status-rejected { color: #e74c3c; font-weight: bold; }
            .footer { 
                margin-top: 20px;
                position: relative;
                width: 100%;
                padding: 10px 0;
                border-top: 1px solid #eee;
                font-size: 9pt;
            }
        </style>
    </head>
    <body>
        <div class="kop-wrapper">
            ' . ($logoData ? '<div class="kop-logo"><img src="' . $logoData . '" alt="Logo Perusahaan"></div>' : '') . '
            <div class="kop-info">
                <h1>PT. MULTI KARYA RAHARJA</h1>
                <div class="tagline">PROJECT &amp; ENGINEERING SOLUTIONS</div>
                <p class="address">
                    Jl. Festive Garden No.61 Block AA16, Lambangsari, Kec. Tambun Sel.,<br>
                    Kabupaten Bekasi, Jawa Barat 17510
                </p>
            </div>
        </div>
        <hr class="kop-divider">
        <div class="header">
            <h2>Laporan Cuti Karyawan</h2>
            <p>Periode ' . $monthNames[(int)$month - 1] . ' ' . $year . '</p>
        </div>
        <div class="report-date">Dicetak pada: ' . date('d F Y H:i:s') . '</div>
        <table>
            <thead>
                <tr>
                    <th>Tanggal Pengajuan</th>
                    <th>Nama Karyawan</th>
                    <th>Jenis Cuti</th>
                    <th>Tanggal Mulai</th>
                    <th>Tanggal Selesai</th>
                    <th>Jumlah Hari</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>';
            
    // Process each row

        // Process each row
    foreach ($rows as $r) {
        $status = $r['status'] ?? '';
        $statusText = $status === 'approved' ? 'Disetujui' : ($status === 'rejected' ? 'Ditolak' : $status);
        
        $html .= '<tr>';
        $html .= '<td>' . date('d/m/Y H:i', strtotime($r['dibuat_pada'] ?? $r['tgl_pengajuan'] ?? '')) . '</td>';
        $html .= '<td>' . htmlspecialchars($r['employee_name'] ?? $r['nama'] ?? '') . '</td>';
        $html .= '<td>' . htmlspecialchars($r['type_name'] ?? $r['jenis_cuti'] ?? '') . '</td>';
        $html .= '<td>' . date('d/m/Y', strtotime($r['tanggal_mulai'] ?? $r['tgl_mulai'] ?? '')) . '</td>';
        $html .= '<td>' . date('d/m/Y', strtotime($r['tanggal_selesai'] ?? $r['tgl_selesai'] ?? '')) . '</td>';
        $html .= '<td>' . ($r['jumlah_hari'] ?? '0') . ' hari</td>';
        $html .= '<td class="' . ($statusClass[$status] ?? '') . '">' . $statusText . '</td>';
        $html .= '</tr>';
        
        // Calculate totals
        $totalDays += (int)($r['jumlah_hari'] ?? 0);
        $totalRequests++;
    }
	// Add summary row
    $html .= '
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="5" style="text-align: right; font-weight: bold;">Total:</td>
                    <td><strong>' . $totalDays . ' hari</strong></td>
                    <td><strong>' . $totalRequests . ' pengajuan</strong></td>
                </tr>
            </tfoot>
        </table>
        <div class="footer">
            <div style="float: right; width: 300px; margin-top: 50px; text-align: right;">
                <div style="margin-top: 80px; text-align: right;">
                    <div style="margin-bottom: 5px;">
                        <br><br><br> <!-- Space for signature -->
                    </div>
                    <div style="text-align: right; margin-right: 20px;">
                        Bekasi, ...................20
                    </div>
                </div>
            </div>
            <div style="clear: both;"></div>
        </div>
    </body>
    </html>';
	    try {
        // Create new PDF instance
        $dompdf = new \Dompdf\Dompdf([
            'isHtml5ParserEnabled' => true,
            'isRemoteEnabled' => true,
            'defaultFont' => 'Arial',
            'isPhpEnabled' => true,
            'debugPng' => true
        ]);

        // Load HTML content
        $dompdf->loadHtml($html, 'UTF-8');
        
        // Set paper size and orientation to A4 portrait
        $dompdf->setPaper('A4', 'portrait');
        
        // Set options
        $options = $dompdf->getOptions();
        $options->set('defaultFont', 'Arial');
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', true);
        $options->set('isPhpEnabled', true);
        $dompdf->setOptions($options);
        
        // Render the HTML as PDF
        $dompdf->render();
        
        // Set the filename
        $filename = 'Laporan_Cuti_' . $monthNames[(int)$month - 1] . '_' . $year . '.pdf';
        
        // Output the generated PDF to Browser
        $dompdf->stream($filename, [
            'Attachment' => 1,
            'isRemoteEnabled' => true
        ]);
        
    } catch (\Exception $e) {
        // If there's an error, show a simple error message
        header('Content-Type: text/plain; charset=utf-8');
        echo "Terjadi kesalahan saat membuat PDF: " . $e->getMessage();
        exit;
    }
	exit;
}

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
?>
<!DOCTYPE html>
<html lang="id">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Laporan & Ekspor - <?php echo e(APP_NAME); ?></title>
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
			<a href="admin_leave_types.php" class="sidebar-nav-item">
				<i class="bi bi-calendar3 sidebar-nav-icon"></i>
				Jenis Cuti
			</a>
			<a href="admin_reports.php" class="sidebar-nav-item active">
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
					<h1 class="text-2xl font-bold text-gray-900">Laporan Cuti</h1>
					<p class="text-gray-600 mt-1">Lihat dan ekspor laporan pengajuan cuti</p>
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
			<!-- Filter Form -->
			<div class="card mb-6">
				<div class="card-header">
					<h3 class="text-lg font-semibold">Filter Laporan</h3>
				</div>
				<div class="card-body">
					<form method="get" class="flex items-center gap-4">
						<div class="form-group mb-0">
							<label class="form-label">Bulan</label>
							<input type="number" min="1" max="12" name="month" class="form-control" value="<?php echo e($month); ?>" placeholder="0 = Semua">
						</div>
						<div class="form-group mb-0">
							<label class="form-label">Tahun</label>
							<input type="number" name="year" class="form-control" value="<?php echo e($year); ?>" required>
						</div>
						<div class="form-group mb-0">
							<label class="form-label">&nbsp;</label>
							<div class="flex items-center gap-2">
								<button class="btn btn-primary" type="submit">
									<i class="bi bi-funnel btn-icon"></i>
									Terapkan
								</button>
								<a class="btn btn-secondary" href="?month=<?php echo e($month); ?>&year=<?php echo e($year); ?>&export=csv">
									<i class="bi bi-file-earmark-spreadsheet btn-icon"></i>
									Export CSV
								</a>
								<a class="btn btn-secondary" href="?month=<?php echo e($month); ?>&year=<?php echo e($year); ?>&export=pdf">
									<i class="bi bi-file-pdf btn-icon"></i>
									Export PDF
								</a>
							</div>
						</div>
					</form>
				</div>
			</div>

			<!-- Reports Table -->
			<div class="card">
				<div class="card-header">
					<div class="flex items-center justify-between">
						<h3 class="text-lg font-semibold">Data Laporan</h3>
						<span class="text-sm text-gray-500">Total: <?php echo count($rows); ?> pengajuan</span>
					</div>
				</div>
				<div class="card-body p-0">
					<?php if (!empty($rows)): ?>
					<div class="table">
						<table class="w-full">
							<thead>
								<tr>
									<th>Tgl Pengajuan</th>
									<th>Nama</th>
									<th>Jenis</th>
									<th>Mulai</th>
									<th>Selesai</th>
									<th>Hari</th>
									<th>Status</th>
								</tr>
							</thead>
							<tbody>
								<?php foreach ($rows as $r): ?>
									<tr>
										<td><?php echo formatDate($r['dibuat_pada']); ?></td>
										<td><?php echo e($r['employee_name']); ?></td>
										<td><?php echo e($r['type_name']); ?></td>
										<td><?php echo formatDate($r['tanggal_mulai']); ?></td>
										<td><?php echo formatDate($r['tanggal_selesai']); ?></td>
										<td><?php echo e($r['jumlah_hari']); ?> hari</td>
										<td>
											<span class="badge <?php echo getStatusBadgeClass($r['status']); ?>">
												<?php echo getStatusText($r['status']); ?>
											</span>
										</td>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					</div>
					<?php else: ?>
					<div class="text-center py-12">
						<i class="bi bi-inbox text-4xl text-gray-400 mb-4"></i>
						<h3 class="text-lg font-medium text-gray-900 mb-2">Tidak ada data</h3>
						<p class="text-gray-600">Tidak ada pengajuan cuti untuk periode yang dipilih</p>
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

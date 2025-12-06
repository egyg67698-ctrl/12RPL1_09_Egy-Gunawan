<?php
require_once __DIR__ . '/../app/bootstrap.php';
use App\Database;
use function App\require_login;
use function App\current_user;
use function App\e;

// Require login
require_login();
$user = current_user();
$pdo = Database::getConnection();

// Get filter parameters
$status = $_GET['status'] ?? '';
$year = $_GET['year'] ?? '';
$month = $_GET['month'] ?? '';

// Build query - default show all, not filtered by year
$whereConditions = ['pc.id_pengguna = ?'];
$params = [$user['id']];

if ($status) {
    $whereConditions[] = 'pc.status = ?';
    $params[] = $status;
}

if ($year) {
    $whereConditions[] = 'YEAR(pc.tanggal_mulai) = ?';
    $params[] = $year;
}

if ($month) {
    $whereConditions[] = 'MONTH(pc.tanggal_mulai) = ?';
    $params[] = $month;
}

$whereClause = implode(' AND ', $whereConditions);

// Get leave requests
$stmt = $pdo->prepare("
    SELECT pc.*, jc.nama as leave_type_name, p.nama as manager_name
    FROM pengajuan_cuti pc 
    JOIN jenis_cuti jc ON jc.id = pc.id_jenis_cuti 
    LEFT JOIN pengguna p ON p.id = pc.id_atasan 
    WHERE $whereClause
    ORDER BY pc.dibuat_pada DESC
");
$stmt->execute($params);
$leaveRequests = $stmt->fetchAll();

// Debug: Log query results
error_log("Leave History Query - User ID: {$user['id']}, Results: " . count($leaveRequests));
if (empty($leaveRequests)) {
    // Check if there are any requests at all for this user
    $checkStmt = $pdo->prepare('SELECT COUNT(*) as total FROM pengajuan_cuti WHERE id_pengguna = ?');
    $checkStmt->execute([$user['id']]);
    $total = $checkStmt->fetchColumn();
    error_log("Total requests in DB for user {$user['id']}: {$total}");
}

// Get statistics - show all time stats, not just current year
$statsWhere = ['id_pengguna = ?'];
$statsParams = [$user['id']];

if ($year) {
    $statsWhere[] = 'YEAR(tanggal_mulai) = ?';
    $statsParams[] = $year;
}

$statsWhereClause = implode(' AND ', $statsWhere);
$statsStmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
        SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected,
        SUM(CASE WHEN status = 'approved' THEN jumlah_hari ELSE 0 END) as total_days
    FROM pengajuan_cuti 
    WHERE $statsWhereClause
");
$statsStmt->execute($statsParams);
$stats = $statsStmt->fetch();

// Get available years for filter
$yearsStmt = $pdo->prepare("
    SELECT DISTINCT YEAR(tanggal_mulai) as year 
    FROM pengajuan_cuti 
    WHERE id_pengguna = ? 
    ORDER BY year DESC
");
$yearsStmt->execute([$user['id']]);
$availableYears = $yearsStmt->fetchAll();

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

// Get month name
function getMonthName($month) {
    $months = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
    ];
    return $months[$month] ?? '';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Cuti - <?php echo e(APP_NAME); ?></title>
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
            <a href="leave-request-form.php" class="sidebar-nav-item">
                <i class="bi bi-plus-circle sidebar-nav-icon"></i>
                Ajukan Cuti
            </a>
            <a href="leave-history.php" class="sidebar-nav-item active">
                <i class="bi bi-clock-history sidebar-nav-icon"></i>
                Riwayat Cuti
            </a>
            <a href="profile.php" class="sidebar-nav-item">
                <i class="bi bi-person sidebar-nav-icon"></i>
                Profile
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
                    <h1 class="text-2xl font-bold text-gray-900">Riwayat Cuti</h1>
                    <p class="text-gray-600 mt-1">Lihat semua pengajuan cuti Anda</p>
                </div>
                <div class="flex items-center gap-3">
                    <div class="w-8 h-8 bg-primary rounded-full flex items-center justify-center">
                        <i class="bi bi-person text-white"></i>
                    </div>
                    <span class="font-medium text-gray-700"><?php echo e($user['name']); ?></span>
                </div>
            </div>
        </header>

        <!-- Content Body -->
        <div class="content-body">
            <?php if (!empty($_GET['submitted'])): ?>
                <div class="mb-6 p-4 bg-success-green-muted border border-success-green rounded-lg flex items-center">
                    <i class="bi bi-check-circle-fill text-success mr-3"></i>
                    <span class="text-success">Pengajuan cuti berhasil dikirim.</span>
                </div>
            <?php endif; ?>
            
            <!-- Debug Info (akan dihapus setelah fix) -->
            <?php if (isset($_GET['debug'])): ?>
                <div class="mb-6 p-4 bg-info-blue-muted border border-info-blue rounded-lg">
                    <h4 class="font-semibold mb-2">Debug Info:</h4>
                    <p><strong>User ID:</strong> <?php echo $user['id']; ?></p>
                    <p><strong>Total Requests Found:</strong> <?php echo count($leaveRequests); ?></p>
                    <p><strong>Query WHERE:</strong> <?php echo $whereClause; ?></p>
                    <p><strong>Query Params:</strong> <?php echo implode(', ', $params); ?></p>
                    <?php if (!empty($leaveRequests)): ?>
                        <p class="mt-2"><strong>First Request ID:</strong> <?php echo $leaveRequests[0]['id']; ?></p>
                    <?php endif; ?>
                    <p class="mt-2"><a href="?<?php echo http_build_query(array_merge($_GET, ['debug' => null])); ?>" class="text-primary">Hide Debug</a></p>
                </div>
            <?php else: ?>
                <div class="mb-4 text-right">
                    <a href="?<?php echo http_build_query(array_merge($_GET, ['debug' => 1])); ?>" class="text-sm text-gray-500">Show Debug Info</a>
                </div>
            <?php endif; ?>
            <!-- Statistics Cards -->
            <div class="grid grid-cols-4 gap-6 mb-8">
                <div class="widget">
                    <div class="widget-header">
                        <div class="widget-icon primary">
                            <i class="bi bi-list-ul"></i>
                        </div>
                        <div class="text-right">
                            <p class="widget-title">Total Pengajuan</p>
                            <p class="widget-value"><?php echo $stats['total']; ?></p>
                            <p class="widget-subtitle"><?php echo $year ? 'tahun ' . $year : 'semua waktu'; ?></p>
                        </div>
                    </div>
                </div>

                <div class="widget">
                    <div class="widget-header">
                        <div class="widget-icon success">
                            <i class="bi bi-check-circle"></i>
                        </div>
                        <div class="text-right">
                            <p class="widget-title">Disetujui</p>
                            <p class="widget-value"><?php echo $stats['approved']; ?></p>
                            <p class="widget-subtitle">pengajuan</p>
                        </div>
                    </div>
                </div>

                <div class="widget">
                    <div class="widget-header">
                        <div class="widget-icon warning">
                            <i class="bi bi-clock"></i>
                        </div>
                        <div class="text-right">
                            <p class="widget-title">Menunggu</p>
                            <p class="widget-value"><?php echo $stats['pending']; ?></p>
                            <p class="widget-subtitle">pengajuan</p>
                        </div>
                    </div>
                </div>

                <div class="widget">
                    <div class="widget-header">
                        <div class="widget-icon info">
                            <i class="bi bi-calendar3"></i>
                        </div>
                        <div class="text-right">
                            <p class="widget-title">Total Hari</p>
                            <p class="widget-value"><?php echo $stats['total_days']; ?></p>
                            <p class="widget-subtitle">cuti disetujui</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Filters -->
            <div class="card mb-6">
                <div class="card-body">
                    <form method="get" class="flex items-center gap-4">
                        <div class="form-group mb-0">
                            <label class="form-label">Tahun</label>
                            <select name="year" class="form-control">
                                <option value="">Semua Tahun</option>
                                <?php 
                                // Get all years from current year to 2 years back
                                $currentYear = date('Y');
                                for ($y = $currentYear; $y >= $currentYear - 2; $y--): 
                                ?>
                                    <option value="<?php echo $y; ?>" <?php echo $year == $y ? 'selected' : ''; ?>>
                                        <?php echo $y; ?>
                                    </option>
                                <?php endfor; ?>
                                <?php foreach ($availableYears as $yearOption): ?>
                                    <?php if ($yearOption['year'] < $currentYear - 2): ?>
                                    <option value="<?php echo $yearOption['year']; ?>" <?php echo $year == $yearOption['year'] ? 'selected' : ''; ?>>
                                        <?php echo $yearOption['year']; ?>
                                    </option>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group mb-0">
                            <label class="form-label">Bulan</label>
                            <select name="month" class="form-control">
                                <option value="">Semua Bulan</option>
                                <?php for ($i = 1; $i <= 12; $i++): ?>
                                    <option value="<?php echo $i; ?>" <?php echo $month == $i ? 'selected' : ''; ?>>
                                        <?php echo getMonthName($i); ?>
                                    </option>
                                <?php endfor; ?>
                            </select>
                        </div>

                        <div class="form-group mb-0">
                            <label class="form-label">Status</label>
                            <select name="status" class="form-control">
                                <option value="">Semua Status</option>
                                <option value="pending" <?php echo $status == 'pending' ? 'selected' : ''; ?>>Menunggu</option>
                                <option value="approved" <?php echo $status == 'approved' ? 'selected' : ''; ?>>Disetujui</option>
                                <option value="rejected" <?php echo $status == 'rejected' ? 'selected' : ''; ?>>Ditolak</option>
                            </select>
                        </div>

                        <div class="form-group mb-0">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-funnel btn-icon"></i>
                                Filter
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Leave Requests Table -->
            <div class="card">
                <div class="card-header">
                    <div class="flex items-center justify-between">
                        <h3 class="text-lg font-semibold">Daftar Pengajuan Cuti</h3>
                        <a href="leave-request-form.php" class="btn btn-primary">
                            <i class="bi bi-plus-circle btn-icon"></i>
                            Ajukan Cuti Baru
                        </a>
                    </div>
                </div>
                <div class="card-body p-0">
                    <?php if (!empty($leaveRequests)): ?>
                    <div class="table">
                        <table class="w-full">
                            <thead>
                                <tr>
                                    <th>Jenis Cuti</th>
                                    <th>Tanggal</th>
                                    <th>Durasi</th>
                                    <th>Status</th>
                                    <th>Atasan</th>
                                    <th>Tanggal Pengajuan</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($leaveRequests as $request): ?>
                                <tr>
                                    <td>
                                        <div class="flex items-center">
                                            <i class="bi bi-calendar3 text-primary mr-2"></i>
                                            <?php echo e($request['leave_type_name']); ?>
                                        </div>
                                    </td>
                                    <td>
                                        <div>
                                            <div class="font-medium"><?php echo formatDate($request['tanggal_mulai']); ?></div>
                                            <div class="text-sm text-gray-500">sampai</div>
                                            <div class="font-medium"><?php echo formatDate($request['tanggal_selesai']); ?></div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="font-medium"><?php echo $request['jumlah_hari']; ?> hari</span>
                                    </td>
                                    <td>
                                        <span class="badge <?php echo getStatusBadgeClass($request['status']); ?>">
                                            <?php echo getStatusText($request['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php echo $request['manager_name'] ? e($request['manager_name']) : '-'; ?>
                                    </td>
                                    <td>
                                        <div class="text-sm">
                                            <?php echo formatDate($request['dibuat_pada']); ?>
                                        </div>
                                    </td>
                                    <td>
                                        <button class="btn btn-sm btn-secondary" onclick="showRequestDetail(<?php echo htmlspecialchars(json_encode($request)); ?>)">
                                            <i class="bi bi-eye"></i>
                                            Detail
                                        </button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php else: ?>
                    <div class="text-center py-12">
                        <i class="bi bi-calendar-x text-4xl text-gray-400 mb-4"></i>
                        <h3 class="text-lg font-medium text-gray-900 mb-2">Tidak ada pengajuan cuti</h3>
                        <p class="text-gray-600 mb-4">Belum ada pengajuan cuti untuk filter yang dipilih</p>
                        
                        <!-- Debug: Check if there are any requests at all -->
                        <?php 
                        $checkAllStmt = $pdo->prepare('SELECT COUNT(*) as total FROM pengajuan_cuti WHERE id_pengguna = ?');
                        $checkAllStmt->execute([$user['id']]);
                        $totalAll = $checkAllStmt->fetchColumn();
                        ?>
                        <?php if ($totalAll > 0): ?>
                            <div class="mt-4 p-4 bg-warning-yellow-muted border border-warning-yellow rounded-lg">
                                <p class="text-warning font-semibold">⚠️ Debug Info:</p>
                                <p>Ditemukan <strong><?php echo $totalAll; ?></strong> pengajuan cuti di database untuk user ini, tapi tidak muncul karena filter.</p>
                                <p class="text-sm mt-2">Coba: <a href="?status=&year=&month=" class="text-primary underline">Reset semua filter</a> atau <a href="debug_leave.php" class="text-primary underline">Lihat debug detail</a></p>
                            </div>
                        <?php else: ?>
                            <p class="text-sm text-gray-500 mt-2">Tidak ada pengajuan cuti sama sekali di database untuk user ini.</p>
                            <p class="text-sm text-gray-500">User ID: <?php echo $user['id']; ?> | Role: <?php echo $user['role']; ?></p>
                        <?php endif; ?>
                        
                        <div class="mt-4">
                            <a href="leave-request-form.php" class="btn btn-primary">
                                <i class="bi bi-plus-circle btn-icon"></i>
                                Ajukan Cuti Pertama
                            </a>
                            <a href="debug_leave.php" class="btn btn-secondary ml-2">
                                <i class="bi bi-bug btn-icon"></i>
                                Debug
                            </a>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>

    <!-- Request Detail Modal -->
    <div id="requestDetailModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 hidden">
        <div class="bg-white rounded-xl p-8 max-w-2xl mx-4 w-full max-h-screen overflow-y-auto">
            <div class="flex items-center justify-between mb-6">
                <h3 class="text-xl font-semibold text-gray-900">Detail Pengajuan Cuti</h3>
                <button onclick="hideRequestDetail()" class="text-gray-400 hover:text-gray-600">
                    <i class="bi bi-x text-2xl"></i>
                </button>
            </div>

            <div id="requestDetailContent">
                <!-- Content will be populated by JavaScript -->
            </div>
        </div>
    </div>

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

        // Show request detail modal
        function showRequestDetail(request) {
            const modal = document.getElementById('requestDetailModal');
            const content = document.getElementById('requestDetailContent');
            
            const statusClass = {
                'approved': 'badge-success',
                'rejected': 'badge-error',
                'pending': 'badge-warning'
            }[request.status] || 'badge-info';
            
            const statusText = {
                'approved': 'Disetujui',
                'rejected': 'Ditolak',
                'pending': 'Menunggu'
            }[request.status] || 'Tidak Diketahui';
            
            content.innerHTML = `
                <div class="space-y-6">
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="form-label">Jenis Cuti</label>
                            <p class="font-medium">${request.leave_type_name}</p>
                        </div>
                        <div>
                            <label class="form-label">Status</label>
                            <p><span class="badge ${statusClass}">${statusText}</span></p>
                        </div>
                        <div>
                            <label class="form-label">Tanggal Mulai</label>
                            <p class="font-medium">${new Date(request.tanggal_mulai).toLocaleDateString('id-ID')}</p>
                        </div>
                        <div>
                            <label class="form-label">Tanggal Selesai</label>
                            <p class="font-medium">${new Date(request.tanggal_selesai).toLocaleDateString('id-ID')}</p>
                        </div>
                        <div>
                            <label class="form-label">Durasi</label>
                            <p class="font-medium">${request.jumlah_hari} hari</p>
                        </div>
                        <div>
                            <label class="form-label">Tanggal Pengajuan</label>
                            <p class="font-medium">${new Date(request.dibuat_pada).toLocaleDateString('id-ID')}</p>
                        </div>
                    </div>
                    
                    <div>
                        <label class="form-label">Alasan Cuti</label>
                        <p class="bg-gray-50 p-3 rounded-lg">${request.alasan || '-'}</p>
                    </div>
                    
                    ${request.emergency_contact ? `
                    <div>
                        <label class="form-label">Kontak Darurat</label>
                        <p class="bg-gray-50 p-3 rounded-lg">${request.emergency_contact}</p>
                    </div>
                    ` : ''}
                    
                    ${request.handover_notes ? `
                    <div>
                        <label class="form-label">Handover Tugas</label>
                        <p class="bg-gray-50 p-3 rounded-lg">${request.handover_notes}</p>
                    </div>
                    ` : ''}
                    
                    ${request.catatan_atasan ? `
                    <div>
                        <label class="form-label">Catatan Atasan</label>
                        <p class="bg-gray-50 p-3 rounded-lg">${request.catatan_atasan}</p>
                    </div>
                    ` : ''}
                </div>
            `;
            
            modal.classList.remove('hidden');
        }

        // Hide request detail modal
        function hideRequestDetail() {
            document.getElementById('requestDetailModal').classList.add('hidden');
        }

        // Close modal when clicking outside
        document.getElementById('requestDetailModal').addEventListener('click', function(e) {
            if (e.target === this) {
                hideRequestDetail();
            }
        });

        // Animate widgets on scroll
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        };

        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.style.opacity = '1';
                    entry.target.style.transform = 'translateY(0)';
                }
            });
        }, observerOptions);

        // Observe all widgets
        document.querySelectorAll('.widget').forEach(widget => {
            widget.style.opacity = '0';
            widget.style.transform = 'translateY(20px)';
            widget.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
            observer.observe(widget);
        });
    </script>
</body>
</html>

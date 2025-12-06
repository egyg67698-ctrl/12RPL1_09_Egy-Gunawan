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

// Get user details
$stmt = $pdo->prepare('SELECT u.*, m.nama as manager_name FROM pengguna u LEFT JOIN pengguna m ON m.id = u.id_atasan WHERE u.id = ?');
$stmt->execute([$user['id']]);
$userDetails = $stmt->fetch();

// Get leave statistics
$currentYear = date('Y');

// Get leave balances
$balanceStmt = $pdo->prepare('
    SELECT jc.nama, sc.kuota, sc.tahun 
    FROM saldo_cuti sc 
    JOIN jenis_cuti jc ON jc.id = sc.id_jenis_cuti 
    WHERE sc.id_pengguna = ? AND sc.tahun = ?
');
$balanceStmt->execute([$user['id'], $currentYear]);
$leaveBalances = $balanceStmt->fetchAll();

// Get recent leave requests
$recentStmt = $pdo->prepare('
    SELECT pc.*, jc.nama as leave_type_name, m.nama as manager_name
    FROM pengajuan_cuti pc 
    JOIN jenis_cuti jc ON jc.id = pc.id_jenis_cuti 
    LEFT JOIN pengguna m ON m.id = pc.id_atasan 
    WHERE pc.id_pengguna = ? 
    ORDER BY pc.dibuat_pada DESC 
    LIMIT 5
');
$recentStmt->execute([$user['id']]);
$recentRequests = $recentStmt->fetchAll();

// Get upcoming leave
$upcomingStmt = $pdo->prepare('
    SELECT pc.*, jc.nama as leave_type_name
    FROM pengajuan_cuti pc 
    JOIN jenis_cuti jc ON jc.id = pc.id_jenis_cuti 
    WHERE pc.id_pengguna = ? AND pc.status = "approved" AND pc.tanggal_mulai >= CURDATE()
    ORDER BY pc.tanggal_mulai ASC 
    LIMIT 3
');
$upcomingStmt->execute([$user['id']]);
$upcomingLeave = $upcomingStmt->fetchAll();

// Calculate statistics
$totalUsed = 0;
$totalQuota = 0;
$pendingCount = 0;
$approvedCount = 0;

foreach ($leaveBalances as $balance) {
    $totalQuota += $balance['kuota'];
}

foreach ($recentRequests as $request) {
    if ($request['status'] === 'pending') {
        $pendingCount++;
    } elseif ($request['status'] === 'approved') {
        $approvedCount++;
        $totalUsed += $request['jumlah_hari'];
    }
}

$remainingDays = $totalQuota - $totalUsed;
$upcomingCount = count($upcomingLeave);

// Get notifications based on role
$notifications = [];
$notificationCount = 0;

if ($user['role'] === 'karyawan') {
    // Notifications for karyawan: pending requests and recent status updates
    $notifStmt = $pdo->prepare('
        SELECT pc.*, jc.nama as leave_type_name
        FROM pengajuan_cuti pc 
        JOIN jenis_cuti jc ON jc.id = pc.id_jenis_cuti 
        WHERE pc.id_pengguna = ? 
        AND (
            pc.status = "pending" 
            OR (pc.status IN ("approved", "rejected") AND pc.diperbarui_pada >= DATE_SUB(NOW(), INTERVAL 7 DAY))
        )
        ORDER BY 
            CASE WHEN pc.status = "pending" THEN 0 ELSE 1 END,
            pc.diperbarui_pada DESC, 
            pc.dibuat_pada DESC
        LIMIT 10
    ');
    $notifStmt->execute([$user['id']]);
    $notifications = $notifStmt->fetchAll();
    $notificationCount = count($notifications);
} elseif ($user['role'] === 'atasan') {
    // Notifications for atasan: pending requests from subordinates
    $notifStmt = $pdo->prepare('
        SELECT pc.*, jc.nama as leave_type_name, p.nama as employee_name
        FROM pengajuan_cuti pc 
        JOIN jenis_cuti jc ON jc.id = pc.id_jenis_cuti 
        JOIN pengguna p ON p.id = pc.id_pengguna
        WHERE pc.id_atasan = ? AND pc.status = "pending"
        ORDER BY pc.dibuat_pada DESC
        LIMIT 10
    ');
    $notifStmt->execute([$user['id']]);
    $notifications = $notifStmt->fetchAll();
    $notificationCount = count($notifications);
} elseif ($user['role'] === 'admin') {
    // Notifications for admin: all pending requests
    $notifStmt = $pdo->prepare('
        SELECT pc.*, jc.nama as leave_type_name, p.nama as employee_name
        FROM pengajuan_cuti pc 
        JOIN jenis_cuti jc ON jc.id = pc.id_jenis_cuti 
        JOIN pengguna p ON p.id = pc.id_pengguna
        WHERE pc.status = "pending"
        ORDER BY pc.dibuat_pada DESC
        LIMIT 10
    ');
    $notifStmt->execute();
    $notifications = $notifStmt->fetchAll();
    $notificationCount = count($notifications);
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
    <title>Dashboard - <?php echo e(APP_NAME); ?></title>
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
            <a href="dashboard.php" class="sidebar-nav-item active">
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
                    <h1 class="text-2xl font-bold text-gray-900">Dashboard</h1>
                    <p class="text-gray-600 mt-1">Selamat datang kembali, <?php echo e($userDetails['nama']); ?></p>
                </div>
                <div class="flex items-center gap-4">
                    <div class="relative">
                        <button class="btn btn-secondary" onclick="toggleNotifications()" id="notificationBtn">
                            <i class="bi bi-bell btn-icon"></i>
                            Notifikasi
                            <?php if ($notificationCount > 0): ?>
                                <span class="absolute -top-1 -right-1 bg-error text-white text-xs rounded-full w-5 h-5 flex items-center justify-center" id="notificationBadge"><?php echo $notificationCount; ?></span>
                            <?php endif; ?>
                        </button>
                        
                        <!-- Notification Dropdown -->
                        <div id="notificationDropdown" class="hidden absolute right-0 mt-2 w-80 bg-white rounded-lg shadow-xl border border-gray-200 z-50" style="max-height: 400px; overflow-y: auto;">
                            <div class="p-4 border-b border-gray-200">
                                <div class="flex items-center justify-between">
                                    <h3 class="font-semibold text-gray-900">Notifikasi</h3>
                                    <?php if ($notificationCount > 0): ?>
                                        <span class="text-sm text-gray-500"><?php echo $notificationCount; ?> baru</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="divide-y divide-gray-100">
                                <?php if (empty($notifications)): ?>
                                    <div class="p-6 text-center">
                                        <i class="bi bi-bell-slash text-3xl text-gray-300 mb-2"></i>
                                        <p class="text-gray-500 text-sm">Tidak ada notifikasi</p>
                                    </div>
                                <?php else: ?>
                                    <?php foreach ($notifications as $notif): ?>
                                        <a href="<?php 
                                            if ($user['role'] === 'karyawan') {
                                                echo 'leave-history.php';
                                            } elseif ($user['role'] === 'atasan' || $user['role'] === 'admin') {
                                                echo 'manager_requests.php';
                                            } else {
                                                echo '#';
                                            }
                                        ?>" class="block p-4 hover:bg-gray-50 transition-colors notification-item cursor-pointer" onclick="closeNotifications()">
                                            <div class="flex items-start gap-3">
                                                <div class="flex-shrink-0 mt-1">
                                                    <?php if ($user['role'] === 'karyawan'): ?>
                                                        <?php if ($notif['status'] === 'approved'): ?>
                                                            <i class="bi bi-check-circle-fill text-success text-xl"></i>
                                                        <?php elseif ($notif['status'] === 'rejected'): ?>
                                                            <i class="bi bi-x-circle-fill text-error text-xl"></i>
                                                        <?php elseif ($notif['status'] === 'pending'): ?>
                                                            <i class="bi bi-clock-history text-warning text-xl"></i>
                                                        <?php endif; ?>
                                                    <?php else: ?>
                                                        <i class="bi bi-clock-history text-warning text-xl"></i>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="flex-1 min-w-0">
                                                    <p class="text-sm font-medium text-gray-900">
                                                        <?php if ($user['role'] === 'karyawan'): ?>
                                                            <?php if ($notif['status'] === 'approved'): ?>
                                                                Pengajuan cuti Anda disetujui
                                                            <?php elseif ($notif['status'] === 'rejected'): ?>
                                                                Pengajuan cuti Anda ditolak
                                                            <?php elseif ($notif['status'] === 'pending'): ?>
                                                                Pengajuan cuti Anda menunggu persetujuan
                                                            <?php endif; ?>
                                                        <?php else: ?>
                                                            Pengajuan cuti dari <?php echo e($notif['employee_name'] ?? 'Karyawan'); ?>
                                                        <?php endif; ?>
                                                    </p>
                                                    <p class="text-xs text-gray-500 mt-1">
                                                        <?php echo e($notif['leave_type_name']); ?> - 
                                                        <?php echo formatDate($notif['tanggal_mulai']); ?> 
                                                        (<?php echo $notif['jumlah_hari']; ?> hari)
                                                    </p>
                                                    <p class="text-xs text-gray-400 mt-1">
                                                        <?php 
                                                        $time = strtotime($notif['diperbarui_pada'] ?? $notif['dibuat_pada']);
                                                        $diff = time() - $time;
                                                        if ($diff < 3600) {
                                                            echo floor($diff / 60) . ' menit yang lalu';
                                                        } elseif ($diff < 86400) {
                                                            echo floor($diff / 3600) . ' jam yang lalu';
                                                        } else {
                                                            echo floor($diff / 86400) . ' hari yang lalu';
                                                        }
                                                        ?>
                                                    </p>
                                                </div>
                                            </div>
                                        </a>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                            <?php if ($notificationCount > 0): ?>
                                <div class="p-3 border-t border-gray-200 text-center">
                                    <a href="<?php 
                                        if ($user['role'] === 'karyawan') {
                                            echo 'leave-history.php';
                                        } elseif ($user['role'] === 'atasan' || $user['role'] === 'admin') {
                                            echo 'manager_requests.php';
                                        }
                                    ?>" class="text-sm text-primary hover:text-primary-teal-dark font-medium">
                                        Lihat Semua
                                    </a>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="flex items-center gap-3">
                        <div class="w-8 h-8 bg-primary rounded-full flex items-center justify-center">
                            <i class="bi bi-person text-white"></i>
                        </div>
                        <div>
                            <span class="font-medium text-gray-700"><?php echo e($userDetails['nama']); ?></span>
                            <p class="text-xs text-gray-500"><?php echo ucfirst($userDetails['peran']); ?></p>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        <!-- Content Body -->
        <div class="content-body">
            <?php if (isset($_SESSION['error'])): ?>
                <div class="mb-6 p-4 bg-error-red-muted border border-error-red rounded-lg flex items-center">
                    <i class="bi bi-exclamation-triangle-fill text-error mr-3"></i>
                    <span class="text-error"><?php echo e($_SESSION['error']); ?></span>
                </div>
                <?php unset($_SESSION['error']); ?>
            <?php endif; ?>
            <!-- Quick Stats -->
            <div class="grid grid-cols-4 gap-6 mb-8">
                <!-- Sisa Cuti Widget -->
                <div class="widget animate-fade-in">
                    <div class="widget-header">
                        <div class="widget-icon primary">
                            <i class="bi bi-calendar3"></i>
                        </div>
                        <div class="text-right">
                            <p class="widget-title">Sisa Cuti Tahunan</p>
                            <p class="widget-value"><?php echo $remainingDays; ?></p>
                            <p class="widget-subtitle">dari <?php echo $totalQuota; ?> hari</p>
                        </div>
                    </div>
                </div>

                <!-- Cuti Mendatang Widget -->
                <div class="widget animate-fade-in" style="animation-delay: 0.1s;">
                    <div class="widget-header">
                        <div class="widget-icon info">
                            <i class="bi bi-calendar-event"></i>
                        </div>
                        <div class="text-right">
                            <p class="widget-title">Cuti Mendatang</p>
                            <p class="widget-value"><?php echo $upcomingCount; ?></p>
                            <p class="widget-subtitle">dalam 30 hari</p>
                        </div>
                    </div>
                </div>

                <!-- Pengajuan Pending Widget -->
                <div class="widget animate-fade-in" style="animation-delay: 0.2s;">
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

                <!-- Total Cuti Tahun Ini Widget -->
                <div class="widget animate-fade-in" style="animation-delay: 0.3s;">
                    <div class="widget-header">
                        <div class="widget-icon success">
                            <i class="bi bi-check-circle"></i>
                        </div>
                        <div class="text-right">
                            <p class="widget-title">Cuti Disetujui</p>
                            <p class="widget-value"><?php echo $approvedCount; ?></p>
                            <p class="widget-subtitle">tahun ini</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Main Content Grid -->
            <div class="grid grid-cols-3 gap-6">
                <!-- Quick Actions -->
                <div class="col-span-1">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="text-lg font-semibold">Aksi Cepat</h3>
                        </div>
                        <div class="card-body">
                            <div class="space-y-3">
                                <?php if ($user['role'] === 'karyawan'): ?>
                                <a href="leave-request-form.php" class="btn btn-primary w-full">
                                    <i class="bi bi-plus-circle btn-icon"></i>
                                    Ajukan Cuti Baru
                                </a>
                                <?php endif; ?>
                                <a href="leave-history.php" class="btn btn-secondary w-full">
                                    <i class="bi bi-calendar-check btn-icon"></i>
                                    Lihat Riwayat
                                </a>
                                <a href="profile.php" class="btn btn-secondary w-full">
                                    <i class="bi bi-person btn-icon"></i>
                                    Edit Profile
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- Upcoming Leave -->
                    <?php if (!empty($upcomingLeave)): ?>
                    <div class="card mt-6">
                        <div class="card-header">
                            <h3 class="text-lg font-semibold">Cuti Mendatang</h3>
                        </div>
                        <div class="card-body">
                            <div class="space-y-4">
                                <?php foreach ($upcomingLeave as $leave): ?>
                                <div class="flex items-center justify-between p-3 bg-info-blue-muted rounded-lg">
                                    <div>
                                        <p class="font-medium text-gray-900"><?php echo e($leave['leave_type_name']); ?></p>
                                        <p class="text-sm text-gray-600"><?php echo formatDate($leave['tanggal_mulai']); ?> - <?php echo formatDate($leave['tanggal_selesai']); ?></p>
                                    </div>
                                    <span class="badge badge-info"><?php echo $leave['jumlah_hari']; ?> hari</span>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Recent Requests -->
                <div class="col-span-2">
                    <div class="card">
                        <div class="card-header">
                            <div class="flex items-center justify-between">
                                <h3 class="text-lg font-semibold">Pengajuan Terbaru</h3>
                                <a href="leave-history.php" class="text-primary hover:text-primary-teal-dark">Lihat Semua</a>
                            </div>
                        </div>
                        <div class="card-body p-0">
                            <?php if (!empty($recentRequests)): ?>
                            <div class="table">
                                <table class="w-full">
                                    <thead>
                                        <tr>
                                            <th>Jenis Cuti</th>
                                            <th>Tanggal</th>
                                            <th>Durasi</th>
                                            <th>Status</th>
                                            <th>Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($recentRequests as $request): ?>
                                        <tr>
                                            <td>
                                                <div class="flex items-center">
                                                    <i class="bi bi-calendar3 text-primary mr-2"></i>
                                                    <?php echo e($request['leave_type_name']); ?>
                                                </div>
                                            </td>
                                            <td><?php echo formatDate($request['tanggal_mulai']); ?> - <?php echo formatDate($request['tanggal_selesai']); ?></td>
                                            <td><?php echo $request['jumlah_hari']; ?> hari</td>
                                            <td><span class="badge <?php echo getStatusBadgeClass($request['status']); ?>"><?php echo getStatusText($request['status']); ?></span></td>
                                            <td>
                                                <button class="btn btn-sm btn-secondary">Detail</button>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            <?php else: ?>
                            <div class="text-center py-12">
                                <i class="bi bi-calendar-x text-4xl text-gray-400 mb-4"></i>
                                <h3 class="text-lg font-medium text-gray-900 mb-2">Belum ada pengajuan cuti</h3>
                                <p class="text-gray-600 mb-4">Mulai dengan mengajukan cuti pertama Anda</p>
                                <a href="leave-request-form.php" class="btn btn-primary">
                                    <i class="bi bi-plus-circle btn-icon"></i>
                                    Ajukan Cuti
                                </a>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Leave Balance Chart -->
                    <?php if (!empty($leaveBalances)): ?>
                    <div class="card mt-6">
                        <div class="card-header">
                            <h3 class="text-lg font-semibold">Sisa Jatah Cuti <?php echo $currentYear; ?></h3>
                        </div>
                        <div class="card-body">
                            <div class="space-y-4">
                                <?php foreach ($leaveBalances as $balance): ?>
                                <div class="flex items-center justify-between">
                                    <span class="text-sm font-medium text-gray-700"><?php echo e($balance['nama']); ?></span>
                                    <span class="text-sm text-gray-600"><?php echo $balance['kuota']; ?> hari</span>
                                </div>
                                <div class="w-full bg-gray-200 rounded-full h-2">
                                    <div class="bg-primary h-2 rounded-full" style="width: 100%"></div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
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

    <style>
        /* Notification dropdown styles */
        #notificationDropdown {
            animation: slideDown 0.3s ease-out;
        }
        
        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .notification-item:hover {
            background-color: #f9fafb;
        }
        
        .notification-item:active {
            background-color: #f3f4f6;
        }
    </style>
    
    <script>
        // Toggle notifications dropdown
        function toggleNotifications() {
            const dropdown = document.getElementById('notificationDropdown');
            dropdown.classList.toggle('hidden');
        }
        
        // Close notifications dropdown
        function closeNotifications() {
            const dropdown = document.getElementById('notificationDropdown');
            dropdown.classList.add('hidden');
        }
        
        // Close dropdown when clicking outside
        document.addEventListener('click', function(event) {
            const btn = document.getElementById('notificationBtn');
            const dropdown = document.getElementById('notificationDropdown');
            
            if (!btn.contains(event.target) && !dropdown.contains(event.target)) {
                dropdown.classList.add('hidden');
            }
        });
        
        // Close dropdown on escape key
        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                document.getElementById('notificationDropdown').classList.add('hidden');
            }
        });
        
        // Sidebar toggle for mobile
        function toggleSidebar() {
            const sidebar = document.querySelector('.sidebar');
            sidebar.classList.toggle('open');
        }

        // Close sidebar when clicking outside on mobile
        document.addEventListener('click', function(e) {
            const sidebar = document.querySelector('.sidebar');
            const toggleBtn = document.querySelector('[onclick="toggleSidebar()"]');
            
            if (window.innerWidth < 1024 && 
                !sidebar.contains(e.target) && 
                !toggleBtn.contains(e.target)) {
                sidebar.classList.remove('open');
            }
        });

        // Add loading animation to buttons
        document.querySelectorAll('.btn').forEach(button => {
            button.addEventListener('click', function(e) {
                if (this.classList.contains('btn-primary')) {
                    const originalText = this.innerHTML;
                    this.innerHTML = '<div class="loading"></div> Memproses...';
                    this.disabled = true;
                    
                    // Re-enable after navigation
                    setTimeout(() => {
                        this.innerHTML = originalText;
                        this.disabled = false;
                    }, 1000);
                }
            });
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

<?php
require_once __DIR__ . '/../app/bootstrap.php';
use App\Database;
use function App\require_login;
use function App\current_user;
use function App\e;
use function App\csrf_token;
use function App\verify_csrf;

// Require login
require_login();
$user = current_user();
// Only 'karyawan' can submit leave
if ($user['role'] !== 'karyawan') {
	$_SESSION['error'] = 'Hanya karyawan yang dapat mengajukan cuti. Anda login sebagai: ' . $user['role'];
	header('Location: ' . BASE_URL . 'dashboard.php');
	exit;
}
$pdo = Database::getConnection();

$error = '';
$success = '';

// Get leave types
$leaveTypesStmt = $pdo->query('SELECT * FROM jenis_cuti ORDER BY nama');
$leaveTypes = $leaveTypesStmt->fetchAll();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    
    $leaveTypeId = (int)($_POST['leave_type_id'] ?? 0);
    $startDate = $_POST['start_date'] ?? '';
    $endDate = $_POST['end_date'] ?? '';
    $reason = trim($_POST['reason'] ?? '');
    // Optional fields (tidak disimpan di DB default)
    $emergencyContact = trim($_POST['emergency_contact'] ?? '');
    $handover = trim($_POST['handover'] ?? '');
    
    // Validation
    if (!$leaveTypeId || !$startDate || !$endDate || !$reason) {
        $error = 'Semua field wajib diisi. Pastikan: Jenis cuti dipilih, tanggal diisi, dan alasan diisi.';
    } elseif (strtotime($endDate) < strtotime($startDate)) {
        $error = 'Tanggal selesai tidak boleh sebelum tanggal mulai';
    } else {
        // Calculate working days
        $start = new DateTime($startDate);
        $end = new DateTime($endDate);
        $numDays = 0;
        
        while ($start <= $end) {
            $dayOfWeek = $start->format('N');
            if ($dayOfWeek < 6) { // Monday to Friday
                $numDays++;
            }
            $start->add(new DateInterval('P1D'));
        }
        
        if ($numDays <= 0) {
            $error = 'Jumlah hari cuti harus lebih dari 0 (tidak termasuk weekend)';
        } else {
            // Get manager ID from database (karena session mungkin tidak update)
            try {
                $userStmt = $pdo->prepare('SELECT id_atasan FROM pengguna WHERE id = ?');
                $userStmt->execute([$user['id']]);
                $userData = $userStmt->fetch();
                $managerId = $userData['id_atasan'] ?? null;
                
                // Insert leave request (kolom sesuai schema database.sql)
                $stmt = $pdo->prepare('
                    INSERT INTO pengajuan_cuti (id_pengguna, id_jenis_cuti, tanggal_mulai, tanggal_selesai, jumlah_hari, alasan, status, id_atasan) 
                    VALUES (?, ?, ?, ?, ?, ?, "pending", ?)
                ');
                
                // Debug: Log values before insert
                error_log("Inserting leave request - User ID: {$user['id']}, Type: {$leaveTypeId}, Start: {$startDate}, End: {$endDate}, Days: {$numDays}, Manager: " . ($managerId ?? 'NULL'));
                
                $result = $stmt->execute([$user['id'], $leaveTypeId, $startDate, $endDate, $numDays, $reason, $managerId]);
                
                if ($result) {
                    // Check if row was actually inserted
                    $lastInsertId = $pdo->lastInsertId();
                    error_log("Insert result - Last ID: {$lastInsertId}");
                    
                    if ($lastInsertId) {
                        // Verify the insert
                        $verifyStmt = $pdo->prepare('SELECT * FROM pengajuan_cuti WHERE id = ?');
                        $verifyStmt->execute([$lastInsertId]);
                        $verify = $verifyStmt->fetch();
                        
                        if ($verify) {
                            // Redirect ke riwayat agar pengguna langsung melihat entri terbaru
                            header('Location: ' . BASE_URL . 'leave-history.php?submitted=1');
                            exit;
                        } else {
                            $error = 'Pengajuan gagal disimpan (tidak dapat diverifikasi). Silakan coba lagi atau hubungi administrator.';
                        }
                    } else {
                        $error = 'Pengajuan gagal disimpan (tidak ada ID yang dihasilkan). Silakan coba lagi atau hubungi administrator.';
                    }
                } else {
                    $errorInfo = $stmt->errorInfo();
                    error_log("Insert failed - Error: " . print_r($errorInfo, true));
                    $error = 'Gagal mengirim pengajuan cuti: ' . ($errorInfo[2] ?? 'Silakan coba lagi.');
                }
            } catch (PDOException $e) {
                $error = 'Gagal mengirim pengajuan cuti: ' . $e->getMessage();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ajukan Cuti - <?php echo e(APP_NAME); ?></title>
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
            <a href="leave-request-form.php" class="sidebar-nav-item active">
                <i class="bi bi-plus-circle sidebar-nav-icon"></i>
                Ajukan Cuti
            </a>
            <a href="leave-history.php" class="sidebar-nav-item">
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
                    <h1 class="text-2xl font-bold text-gray-900">Ajukan Cuti</h1>
                    <p class="text-gray-600 mt-1">Isi formulir di bawah ini untuk mengajukan cuti</p>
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
            <div class="max-w-4xl mx-auto">
                <?php if ($error): ?>
                    <div class="mb-6 p-4 bg-error-red-muted border border-error-red rounded-lg">
                        <div class="flex items-center mb-2">
                            <i class="bi bi-exclamation-triangle-fill text-error mr-3"></i>
                            <span class="text-error font-semibold">Error: <?php echo e($error); ?></span>
                        </div>
                        <p class="text-sm text-gray-600 mt-2">
                            <strong>Debug Info:</strong><br>
                            User ID: <?php echo $user['id']; ?><br>
                            User Role: <?php echo $user['role']; ?><br>
                            <?php if (isset($leaveTypeId)): ?>Leave Type ID: <?php echo $leaveTypeId; ?><br><?php endif; ?>
                            <?php if (isset($startDate)): ?>Start Date: <?php echo $startDate; ?><br><?php endif; ?>
                            <?php if (isset($endDate)): ?>End Date: <?php echo $endDate; ?><br><?php endif; ?>
                        </p>
                    </div>
                <?php endif; ?>

                <?php if ($success): ?>
                    <div class="mb-6 p-4 bg-success-green-muted border border-success-green rounded-lg flex items-center">
                        <i class="bi bi-check-circle-fill text-success mr-3"></i>
                        <span class="text-success"><?php echo e($success); ?></span>
                    </div>
                <?php endif; ?>

                <form method="post" class="space-y-8">
                    <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                    
                    <!-- Leave Type Selection -->
                    <div class="card">
                        <div class="card-header">
                            <h3 class="text-lg font-semibold flex items-center">
                                <i class="bi bi-list-ul text-primary mr-3"></i>
                                Pilih Jenis Cuti
                            </h3>
                        </div>
                        <div class="card-body">
                            <div class="grid grid-cols-2 gap-4">
                                <?php 
                                $icons = [
                                    'Cuti Tahunan' => 'bi-calendar3',
                                    'Cuti Sakit' => 'bi-heart',
                                    'Cuti Melahirkan' => 'bi-person-heart',
                                    'Cuti Besar / Cuti Panjang' => 'bi-calendar-range',
                                    'Cuti Karena Alasan Penting' => 'bi-exclamation-triangle',
                                    'Cuti Haid' => 'bi-droplet'
                                ];
                                
                                $colors = [
                                    'Cuti Tahunan' => 'primary',
                                    'Cuti Sakit' => 'error',
                                    'Cuti Melahirkan' => 'info-blue',
                                    'Cuti Besar / Cuti Panjang' => 'warning',
                                    'Cuti Karena Alasan Penting' => 'accent-orange',
                                    'Cuti Haid' => 'success'
                                ];
                                
                                foreach ($leaveTypes as $type): 
                                    $icon = $icons[$type['nama']] ?? 'bi-calendar3';
                                    $color = $colors[$type['nama']] ?? 'primary';
                                ?>
                                <label class="leave-type-option">
                                    <input type="radio" name="leave_type_id" value="<?php echo $type['id']; ?>" class="hidden" required>
                                    <div class="option-card">
                                        <div class="option-icon bg-<?php echo $color; ?>">
                                            <i class="bi <?php echo $icon; ?>"></i>
                                        </div>
                                        <div class="option-content">
                                            <h4 class="option-title"><?php echo e($type['nama']); ?></h4>
                                            <p class="option-description"><?php echo e($type['deskripsi'] ?? ''); ?></p>
                                            <div class="option-meta">
                                                <span class="badge badge-info"><?php echo $type['kuota_default']; ?> hari</span>
                                            </div>
                                        </div>
                                    </div>
                                </label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Date Selection -->
                    <div class="card">
                        <div class="card-header">
                            <h3 class="text-lg font-semibold flex items-center">
                                <i class="bi bi-calendar-date text-primary mr-3"></i>
                                Pilih Tanggal
                            </h3>
                        </div>
                        <div class="card-body">
                            <div class="grid grid-cols-2 gap-6">
                                <div class="form-group">
                                    <label class="form-label">Tanggal Mulai</label>
                                    <input type="date" name="start_date" class="form-control" required>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Tanggal Selesai</label>
                                    <input type="date" name="end_date" class="form-control" required>
                                </div>
                            </div>
                            
                            <!-- Duration Display -->
                            <div class="mt-6 p-4 bg-primary-teal-muted rounded-lg">
                                <div class="flex items-center justify-between">
                                    <div>
                                        <h4 class="font-medium text-gray-900">Durasi Cuti</h4>
                                        <p class="text-sm text-gray-600">Total hari kerja yang akan diambil</p>
                                    </div>
                                    <div class="text-right">
                                        <span class="text-2xl font-bold text-primary" id="durationDisplay">0</span>
                                        <span class="text-sm text-gray-600 ml-1">hari</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Additional Details -->
                    <div class="card">
                        <div class="card-header">
                            <h3 class="text-lg font-semibold flex items-center">
                                <i class="bi bi-file-text text-primary mr-3"></i>
                                Detail Tambahan
                            </h3>
                        </div>
                        <div class="card-body">
                            <div class="space-y-6">
                                <div class="form-group">
                                    <label class="form-label">Alasan Cuti *</label>
                                    <textarea name="reason" class="form-control form-textarea" 
                                              placeholder="Jelaskan alasan mengapa Anda perlu mengambil cuti..." 
                                              rows="4" required></textarea>
                                </div>

                                <div class="form-group">
                                    <label class="form-label">Kontak Darurat</label>
                                    <input type="text" name="emergency_contact" class="form-control" 
                                           placeholder="Nama dan nomor telepon yang bisa dihubungi">
                                </div>

                                <div class="form-group">
                                    <label class="form-label">Handover Tugas</label>
                                    <textarea name="handover" class="form-control form-textarea" 
                                              placeholder="Jelaskan tugas-tugas yang akan dihandover dan kepada siapa..." 
                                              rows="3"></textarea>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Submit Button -->
                    <div class="flex justify-end">
                        <button type="submit" class="btn btn-primary btn-lg">
                            <i class="bi bi-send btn-icon"></i>
                            Ajukan Cuti
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </main>

    <!-- Mobile Menu Toggle -->
    <button class="fixed top-4 left-4 z-50 lg:hidden btn btn-primary btn-sm" onclick="toggleSidebar()">
        <i class="bi bi-list"></i>
    </button>

    <style>
        /* Custom styles for leave type options */
        .leave-type-option {
            cursor: pointer;
        }

        .leave-type-option input:checked + .option-card {
            border-color: var(--primary-teal);
            background: var(--primary-teal-muted);
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
        }

        .option-card {
            border: 2px solid var(--gray-200);
            border-radius: var(--radius-xl);
            padding: var(--space-6);
            transition: all var(--transition-normal);
            background: var(--white);
        }

        .option-card:hover {
            border-color: var(--primary-teal);
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }

        .option-icon {
            width: 48px;
            height: 48px;
            border-radius: var(--radius-lg);
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: var(--space-4);
            color: var(--white);
            font-size: 1.5rem;
        }

        .option-title {
            font-size: 1.125rem;
            font-weight: 600;
            color: var(--gray-900);
            margin-bottom: var(--space-2);
        }

        .option-description {
            color: var(--gray-600);
            margin-bottom: var(--space-3);
        }
    </style>

    <script>
        // Date calculation
        function calculateDuration() {
            const startDate = document.querySelector('input[name="start_date"]').value;
            const endDate = document.querySelector('input[name="end_date"]').value;
            
            if (startDate && endDate) {
                const start = new Date(startDate);
                const end = new Date(endDate);
                const diffTime = Math.abs(end - start);
                const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24)) + 1;
                
                // Calculate working days (Monday to Friday)
                let workingDays = 0;
                const current = new Date(start);
                while (current <= end) {
                    const dayOfWeek = current.getDay();
                    if (dayOfWeek >= 1 && dayOfWeek <= 5) { // Monday to Friday
                        workingDays++;
                    }
                    current.setDate(current.getDate() + 1);
                }
                
                document.getElementById('durationDisplay').textContent = workingDays;
            }
        }

        // Event listeners
        document.querySelectorAll('input[name="start_date"], input[name="end_date"]').forEach(input => {
            input.addEventListener('change', calculateDuration);
        });

        // Sidebar toggle for mobile
        function toggleSidebar() {
            const sidebar = document.querySelector('.sidebar');
            sidebar.classList.toggle('open');
        }

        // Form submission with loading state
        document.querySelector('form').addEventListener('submit', function(e) {
            const submitBtn = this.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;
            submitBtn.innerHTML = '<div class="loading"></div> Memproses...';
            submitBtn.disabled = true;
        });
    </script>
</body>
</html>

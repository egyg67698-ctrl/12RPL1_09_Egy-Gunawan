<?php
require_once __DIR__ . '/../app/bootstrap.php';
use App\Database;
use function App\e;
use function App\csrf_token;
use function App\verify_csrf;
use function App\current_user;
use function App\login;

// Redirect jika sudah login
if (current_user()) {
	header('Location: ' . BASE_URL . 'dashboard.php');
	exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	verify_csrf();
	$email = trim($_POST['email'] ?? '');
	$password = $_POST['password'] ?? '';
	
	if (!$email || !$password) {
		$error = 'Email dan password wajib diisi';
	} else {
		if (login($email, $password)) {
			header('Location: ' . BASE_URL . 'dashboard.php');
			exit;
		} else {
			$error = 'Email atau password salah';
		}
	}
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - <?php echo e(APP_NAME); ?></title>
    <link href="assets/modern-theme.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        /* Custom styles untuk form login yang lebih kecil */
        .form-control-sm,
        input.form-control {
            padding: 0.5rem 0.75rem !important;
            font-size: 0.875rem !important;
            border-radius: 0.375rem !important;
            height: auto !important;
        }
        .form-label.text-sm,
        .form-label {
            font-size: 0.875rem !important;
            margin-bottom: 0.5rem !important;
            font-weight: 500 !important;
        }
        .card-body.p-6 {
            padding: 1.5rem !important;
        }
        .max-w-sm {
            max-width: 24rem !important;
        }
        .btn.py-2 {
            padding-top: 0.5rem !important;
            padding-bottom: 0.5rem !important;
            font-size: 0.875rem !important;
        }
        .w-12 {
            width: 3rem !important;
        }
        .h-12 {
            height: 3rem !important;
        }
        .text-xl {
            font-size: 1.25rem !important;
        }
    </style>
</head>
<body>
    <!-- Background Elements -->
    <div class="fixed inset-0 bg-gradient-to-br from-primary-teal to-primary-teal-dark opacity-5"></div>
    
    <div class="min-h-screen flex items-center justify-center py-8 px-4">
        <div class="max-w-sm w-full">
            <!-- Login Form -->
            <div class="card">
                <div class="card-body p-6">
                    <!-- Header dengan Logo -->
                    <div class="text-center mb-6">
                        <div class="flex justify-center mb-3">
                            <img src="assets/logo-mrk.png" alt="Logo Perusahaan" style="height: 100px; width: auto; max-width: 100%; object-fit: contain;">
                        </div>
                        <h2 class="text-xl font-bold text-gray-900">Login</h2>
                        <p class="mt-1 text-sm text-gray-600">Aplikasi Pengajuan Cuti</p>
                    </div>

                    <?php if ($error): ?>
                        <div class="mb-4 p-3 bg-error-red-muted border border-error-red rounded-lg flex items-center text-sm">
                            <i class="bi bi-exclamation-triangle-fill text-error mr-2"></i>
                            <span class="text-error"><?php echo e($error); ?></span>
                        </div>
                    <?php endif; ?>

                    <form method="post" class="space-y-4">
                        <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                        
                        <div class="form-group">
                            <label class="form-label text-sm">
                                <i class="bi bi-envelope text-primary mr-2"></i>
                                Email
                            </label>
                            <input type="email" name="email" class="form-control form-control-sm" 
                                   placeholder="Masukkan email" required autocomplete="email">
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label text-sm">
                                <i class="bi bi-lock text-primary mr-2"></i>
                                Password
                            </label>
                            <input type="password" name="password" class="form-control form-control-sm" 
                                   placeholder="Masukkan password" required autocomplete="current-password">
                        </div>
                        
                        <button type="submit" class="btn btn-primary w-full py-2">
                            <i class="bi bi-box-arrow-in-right btn-icon"></i>
                            Masuk
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Add loading state to login form
        document.querySelector('form').addEventListener('submit', function(e) {
            const submitBtn = this.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;
            submitBtn.innerHTML = '<div class="loading"></div> Memproses...';
            submitBtn.disabled = true;
            
            // Re-enable after 3 seconds (in case of error)
            setTimeout(() => {
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            }, 3000);
        });
    </script>
</body>
</html>

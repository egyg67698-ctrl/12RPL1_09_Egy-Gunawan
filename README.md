## Aplikasi Pengajuan Cuti (PHP + MySQL)

### Fitur Utama
- **Login Multi-Role**: Karyawan, Atasan, Admin HR dengan sistem autentikasi yang aman
- **Dashboard Interaktif**: Statistik real-time dan informasi jatah cuti untuk setiap role
- **Pengajuan Cuti Cerdas**: Form dengan validasi real-time, kalkulasi hari kerja otomatis, dan preview jatah tersedia
- **Manajemen Pengajuan**: Atasan dapat menyetujui/menolak pengajuan bawahan dengan catatan
- **Riwayat Cuti Lengkap**: Filtering, statistik, dan fitur pembatalan untuk pengajuan pending
- **Kelola Karyawan & Jenis Cuti**: Admin HR dapat mengelola data karyawan, jenis cuti, dan jatah cuti
- **Laporan & Ekspor**: Export data ke PDF dan CSV dengan filtering bulan/tahun
- **Profile Pengguna**: Lihat informasi pribadi dan ubah password
- **UI/UX Modern**: Responsif dengan Bootstrap 5, ikon, dan komponen yang user-friendly

### Fitur Keamanan
- Password hashing dengan bcrypt
- CSRF protection untuk semua form
- Prepared statements untuk mencegah SQL injection
- Role-based access control
- Session management yang aman
- Security headers (.htaccess)

### Prasyarat
- PHP 7.4+ (disarankan PHP 8+)
- MySQL/MariaDB
- Composer (untuk instalasi `dompdf` - opsional)
- Laragon/XAMPP

### Instalasi
1. Clone/copy project ini ke folder web server Anda (contoh Laragon: `C:\\laragon\\www\\APLIKASI PENGAJUAN CUTI`)
2. Buat database dan tabel:
   - Buka phpMyAdmin atau MySQL client
   - Import file `database.sql`
3. Konfigurasi koneksi database di `app/config.php` jika perlu (default: root tanpa password, db: `aplikasi_cuti`)
4. **Opsional**: Install dependensi untuk ekspor PDF:
   - Jalankan perintah di terminal pada root proyek:
     ```bash
     composer install
     ```
5. Jalankan lewat Laragon/XAMPP dan akses `http://localhost/APLIKASI%20PENGAJUAN%20CUTI/public/`

### Struktur Aplikasi
```
APLIKASI PENGAJUAN CUTI/
├── app/                    # Core application files
│   ├── bootstrap.php      # Application bootstrap
│   ├── config.php         # Database & app configuration
│   ├── Database.php       # Database connection class
│   ├── auth.php           # Authentication & authorization
│   └── helpers.php        # Utility functions
├── public/                 # Public web files
│   ├── index.php          # Dashboard utama
│   ├── login.php          # Halaman login
│   ├── profile.php        # Profile pengguna
│   ├── leave-request-form.php  # Form pengajuan cuti
│   ├── leave-history.php  # Riwayat cuti karyawan
│   ├── manager_requests.php      # Pengajuan bawahan (atasan)
│   ├── admin_employees.php       # Kelola karyawan (admin)
│   ├── admin_leave_types.php     # Kelola jenis cuti (admin)
│   ├── admin_reports.php         # Laporan & ekspor (admin)
│   └── .htaccess          # Security & routing
├── database.sql           # Database schema & seed data
└── composer.json          # PHP dependencies
```

### Akun Awal (seed)
- **Admin HR**: email `admin@example.com`, password `password`
- **Atasan**: email `atasan@example.com`, password `password`
- **Karyawan**: email `karyawan@example.com`, password `password`

### Fitur Baru yang Ditambahkan
✅ **Dashboard dengan Statistik Real-time**  
✅ **Form Pengajuan Cuti yang Lebih User-friendly**  
✅ **Riwayat Cuti dengan Filtering & Statistik**  
✅ **Fitur Pembatalan Pengajuan Cuti**  
✅ **Halaman Profile Pengguna**  
✅ **UI/UX yang Lebih Modern dengan Bootstrap Icons**  
✅ **Halaman Error 404 & 403 yang User-friendly**  
✅ **Security Headers & .htaccess yang Lebih Aman**  
✅ **Validasi Real-time pada Form**  
✅ **Progress Bar untuk Jatah Cuti**  

### Cara Penggunaan

#### Karyawan
1. Login dengan akun karyawan
2. Lihat dashboard dengan statistik jatah cuti
3. Ajukan cuti dengan form yang informatif
4. Lihat riwayat cuti dengan filtering
5. Batalkan pengajuan yang masih pending
6. Update profile dan password

#### Atasan
1. Login dengan akun atasan
2. Lihat dashboard dengan jumlah pengajuan pending
3. Review dan approve/reject pengajuan bawahan
4. Berikan catatan untuk setiap keputusan

#### Admin HR
1. Login dengan akun admin
2. Kelola data karyawan dan struktur organisasi
3. Atur jenis cuti dan jatah tahunan
4. Generate laporan dan ekspor data
5. Monitor semua aktivitas cuti

### Catatan
- Ekspor Excel menggunakan format CSV agar dapat dibuka di Microsoft Excel/Google Sheets
- Ubah `BASE_URL` di `app/config.php` bila aplikasi diletakkan dalam subfolder
- Fitur ekspor PDF memerlukan Composer dan library dompdf
- Aplikasi sudah responsive dan dapat diakses dari mobile device # 12RPL1_09_Egy-Gunawan
# 12RPL1_09_Egy-Gunawan
# 12RPL1_09_Egy-gunawan

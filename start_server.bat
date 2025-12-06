@echo off
echo ========================================
echo   Starting Aplikasi Pengajuan Cuti
echo ========================================
echo.
echo Pastikan Laragon sudah berjalan!
echo.
echo Server akan berjalan di: http://localhost:8000
echo.
echo Tekan Ctrl+C untuk menghentikan server
echo.
echo ========================================
echo.

cd /d "%~dp0"
php -S localhost:8000 -t public

pause


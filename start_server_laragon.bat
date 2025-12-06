@echo off
echo ========================================
echo   Starting Aplikasi Pengajuan Cuti
echo   (Menggunakan PHP Laragon)
echo ========================================
echo.

REM Cek apakah Laragon PHP ada
if exist "C:\laragon\bin\php\php-8.1.10-Win32-vs16-x64\php.exe" (
    set PHP_PATH=C:\laragon\bin\php\php-8.1.10-Win32-vs16-x64\php.exe
) else if exist "C:\laragon\bin\php\php-8.2.0-Win32-vs16-x64\php.exe" (
    set PHP_PATH=C:\laragon\bin\php\php-8.2.0-Win32-vs16-x64\php.exe
) else if exist "C:\laragon\bin\php\php-8.3.0-Win32-vs16-x64\php.exe" (
    set PHP_PATH=C:\laragon\bin\php\php-8.3.0-Win32-vs16-x64\php.exe
) else (
    echo Mencari PHP Laragon...
    for /d %%i in ("C:\laragon\bin\php\*") do (
        if exist "%%i\php.exe" (
            set PHP_PATH=%%i\php.exe
            goto :found
        )
    )
    echo ERROR: PHP Laragon tidak ditemukan!
    echo.
    echo Silakan:
    echo 1. Pastikan Laragon sudah terinstall
    echo 2. Atau jalankan melalui Laragon: Start All
    echo 3. Lalu akses: http://localhost/APLIKASI%%20PENGAJUAN%%20CUTI/public/
    pause
    exit /b 1
)

:found
echo PHP ditemukan di: %PHP_PATH%
echo.
echo Server akan berjalan di: http://localhost:8000
echo.
echo Tekan Ctrl+C untuk menghentikan server
echo.
echo ========================================
echo.

cd /d "%~dp0"
"%PHP_PATH%" -S localhost:8000 -t public

pause


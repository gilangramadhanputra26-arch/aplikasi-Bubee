@echo off
title BUBEE AUTO LAUNCHER
color 0B
echo ========================================================
echo         MENYALAKAN SEMUA SERVICE PROYEK BUBEE
echo ========================================================

echo 1. Memeriksa dan Menyalakan Database MySQL...
tasklist /FI "IMAGENAME eq mysqld.exe" 2>NUL | find /I /N "mysqld.exe">NUL
if "%ERRORLEVEL%"=="0" (
    echo    - MySQL sudah aktif.
) else (
    echo    - Menjalankan MySQL XAMPP...
    start "" /b "C:\xampp\mysql\bin\mysqld.exe" --defaults-file="C:\xampp\mysql\bin\my.ini" --standalone
)

timeout /t 3 /nobreak >nul

echo.
echo 2. Menyalakan Laravel Server (Port 8000)...
tasklist /FI "IMAGENAME eq php.exe" 2>NUL | find /I /N "php.exe">NUL
if "%ERRORLEVEL%"=="0" (
    echo    - Laravel Server sudah aktif.
) else (
    echo    - Menjalankan Laravel Server...
    cd /d "C:\xampp\htdocs\project bubee\project bubee"
    start "" /b "C:\Users\gilan\.config\herd-lite\bin\php.exe" artisan serve --port=8000
)

timeout /t 3 /nobreak >nul

echo.
echo 3. Menghubungkan Cloudflare Tunnel Publik...
echo    Link akses publik Anda akan tampil di bawah:
echo ========================================================
cd /d "C:\xampp\htdocs\project bubee\project bubee"
.\cloudflared.exe tunnel --url http://127.0.0.1:8000

pause


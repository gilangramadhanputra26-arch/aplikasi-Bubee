@echo off
title Bubee Server + Cloudflare Tunnel
cd /d "C:\xampp\htdocs\project bubee\project bubee"

echo ======================================================
echo Menyalakan Laravel Server (PHP 8.5)...
echo ======================================================
start "Bubee Laravel Server" /min "C:\Users\gilan\.config\herd-lite\bin\php.exe" artisan serve --port=8000

echo Menunggu server siap...
timeout /t 3 /nobreak >nul

echo ======================================================
echo Menghubungkan ke Cloudflare Tunnel...
echo ======================================================
echo Link publik HTTPS Anda akan muncul di bawah ini:
echo ------------------------------------------------------
.\cloudflared.exe tunnel --url http://127.0.0.1:8000
pause


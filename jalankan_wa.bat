@echo off
REM Penjadwal WhatsApp Kos 15. Klik dua kali, lalu BIARKAN jendela ini terbuka.
REM Pengingat tagihan (H-7, H-3, H-1) dan antrean WhatsApp dikirim otomatis. Jam diatur di halaman Info Kos.
cd /d "%~dp0"
set PHPEXE=php
where php >nul 2>nul || set PHPEXE=C:\xampp\php\php.exe
"%PHPEXE%" spark wa:jalan
pause

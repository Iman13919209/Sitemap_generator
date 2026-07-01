@echo off
cd /d C:\xampp\htdocs\sitemap

:loop
C:\php_cli\php.exe worker.php
timeout /t 3 >nul
goto loop

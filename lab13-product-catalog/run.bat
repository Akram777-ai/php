@echo off
chcp 65001 >nul
where php >nul 2>nul || set "PATH=%PATH%;C:\xampp\php"
echo Запуск: http://localhost:8000/products   (остановить: Ctrl+C)
php -S localhost:8000 -t public
pause

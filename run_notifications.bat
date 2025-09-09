@echo off
echo Ejecutando verificacion de notificaciones...
cd /d "C:\xampp\htdocs\handhelhearts"
"C:\xampp\php\php.exe" "scripts\notification_checker_simple.php"
echo Verificacion completada.
timeout /t 5
@echo off
REM Get local LAN IP v4 address (for Windows)
for /f "tokens=14" %%i in ('ipconfig ^| findstr /i "IPv4"') do set LOCAL_IP=%%i

echo ========================================
echo    UNDIAN SYSTEM - Starting All Services
echo ========================================
echo. 

echo [1/3] Starting Laravel Backend...
start "Laravel Backend" cmd /k "cd /d D:\undian-system\backend && php artisan serve --host=0.0.0.0"

timeout /t 3 /nobreak > nul

echo [2/3] Starting WebSocket Server...
start "WebSocket Server" cmd /k "cd /d D:\undian-system\websocket && npm run dev"

timeout /t 2 /nobreak > nul

echo [3/3] Starting Frontend on LAN...
start "Frontend Vite" cmd /k "cd /d D:\undian-system\frontend && npm run dev -- --host 0.0.0.0"

echo. 
echo ========================================
echo    All services started! 
echo ========================================
echo.
echo    Backend:    http://%LOCAL_IP%:8000
echo    WebSocket:  http://%LOCAL_IP%:3001
echo    Frontend:   http://%LOCAL_IP%:5173
echo ========================================
echo.
echo Press any key to open frontend in browser...
pause > nul

start http://%LOCAL_IP%:5173
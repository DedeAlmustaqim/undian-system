@echo off
echo ========================================
echo    UNDIAN SYSTEM - Stopping All Services
echo ========================================
echo. 

echo Stopping PHP processes...
taskkill /F /IM php.exe 2>nul

echo Stopping Node processes...
taskkill /F /IM node.exe 2>nul

echo. 
echo ========================================
echo    All services stopped!
echo ========================================
pause
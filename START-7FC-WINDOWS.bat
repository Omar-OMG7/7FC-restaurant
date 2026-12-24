@echo off
rem =========================================================================
rem  7FC - 7alteta Fried Chicken : portable launcher for Windows
rem  Double-click this file. It starts the bundled PHP server, opens the
rem  site in your browser, and prints the address to open on your phone
rem  (same Wi-Fi). Press Ctrl+C in this window to stop the server.
rem =========================================================================
setlocal EnableExtensions
chcp 65001 >nul
title 7FC - 7alteta Fried Chicken (portable server)
cd /d "%~dp0"

rem --- Where is the app? Portable package: app\index.html. Source: index.html
set "APP_DIR=%~dp0app"
if not exist "%APP_DIR%\index.html" set "APP_DIR=%~dp0."
if not exist "%APP_DIR%\index.html" (
    echo [ERROR] Could not find the 7FC app files next to this launcher.
    echo Please extract the whole zip first, then double-click this file
    echo from the extracted folder - do not run it from inside the zip.
    pause
    exit /b 1
)

rem --- PHP: bundled runtime first, then a system PHP on PATH (XAMPP etc.)
set "PHP_EXE=%~dp0runtime\php\php.exe"
set "PHP_INI=%~dp0runtime\php\php.ini"
if exist "%PHP_EXE%" goto :php_found
where php >nul 2>nul
if %errorlevel%==0 (
    set "PHP_EXE=php"
    set "PHP_INI="
    goto :php_found
)
echo [ERROR] No PHP found. The portable package should contain
echo runtime\php\php.exe - please re-extract the full portable zip,
echo or install XAMPP and use the MySQL setup in START-HERE.txt.
pause
exit /b 1

:php_found
"%PHP_EXE%" -v >nul 2>nul
if not %errorlevel%==0 (
    echo [ERROR] PHP could not start. This usually means the Microsoft
    echo Visual C++ Redistributable ^(x64^) is missing on this PC.
    echo Install "VC_redist.x64.exe" from Microsoft, then try again:
    echo https://learn.microsoft.com/en-us/cpp/windows/latest-supported-vc-redist
    pause
    exit /b 1
)

rem --- Pick the first free port from 8000 upwards
set "PORT="
for %%P in (8000 8001 8002 8003 8004 8005) do (
    if not defined PORT (
        netstat -an | findstr /R /C:":%%P .*LISTENING" >nul
        if errorlevel 1 set "PORT=%%P"
    )
)
if not defined PORT set "PORT=8000"

rem --- Find this PC's LAN address so a phone on the same Wi-Fi can connect
set "LAN_IP="
for /f "tokens=2 delims=:" %%A in ('ipconfig ^| findstr /C:"IPv4"') do (
    if not defined LAN_IP set "LAN_IP=%%A"
)
set "LAN_IP=%LAN_IP: =%"

rem --- Portable data (SQLite database + sessions travel with the folder)
if not exist "%~dp0data" mkdir "%~dp0data"
if not exist "%~dp0runtime\php\sessions" mkdir "%~dp0runtime\php\sessions" 2>nul
set "DB_DRIVER=sqlite"
set "SQLITE_PATH=%~dp0data\7fc.sqlite"

echo.
echo ============================================================
echo   7FC - 7alteta Fried Chicken is starting...
echo.
echo   On this PC :  http://localhost:%PORT%/
if defined LAN_IP echo   On your phone ^(same Wi-Fi^):  http://%LAN_IP%:%PORT%/
echo.
echo   Staff login:  admin  /  7fc-admin-2026
echo   Keep this window open while you use the site.
echo   Press Ctrl+C to stop the server.
echo.
echo   If Windows Firewall asks, click "Allow access" so your
echo   phone can reach the site.
echo ============================================================
echo.

rem --- Open the browser shortly after the server starts
start /b powershell -NoProfile -WindowStyle Hidden -Command "Start-Sleep -Seconds 2; Start-Process 'http://localhost:%PORT%/'"

if defined PHP_INI (
    "%PHP_EXE%" -c "%PHP_INI%" -d extension_dir="%~dp0runtime\php\ext" -d session.save_path="%~dp0runtime\php\sessions" -S 0.0.0.0:%PORT% -t "%APP_DIR%"
) else (
    "%PHP_EXE%" -S 0.0.0.0:%PORT% -t "%APP_DIR%"
)

echo.
echo Server stopped. You can close this window.
pause
endlocal

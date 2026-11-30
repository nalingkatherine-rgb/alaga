@echo off
setlocal

set "APP_DIR=%~dp0alaga"
set "PHP_EXE=%~dp0.php86\php.exe"
set "APP_URL=http://127.0.0.1:8000/"

if not exist "%PHP_EXE%" (
    echo PHP was not found at "%PHP_EXE%".
    pause
    exit /b 1
)

if not exist "%APP_DIR%\artisan" (
    echo The ALAGA application was not found at "%APP_DIR%".
    pause
    exit /b 1
)

powershell -NoProfile -Command "try { $client = New-Object System.Net.Sockets.TcpClient; $client.Connect('127.0.0.1', 8000); $client.Close(); exit 0 } catch { exit 1 }" >nul 2>&1
if not errorlevel 1 goto open_browser

pushd "%APP_DIR%"
start "ALAGA Server" /min "%PHP_EXE%" artisan serve --host=0.0.0.0 --port=8000
popd

for /l %%i in (1,1,30) do (
    powershell -NoProfile -Command "try { $client = New-Object System.Net.Sockets.TcpClient; $client.Connect('127.0.0.1', 8000); $client.Close(); exit 0 } catch { exit 1 }" >nul 2>&1
    if not errorlevel 1 goto open_browser
    timeout /t 1 /nobreak >nul
)

echo ALAGA did not start. Check that the database is running and port 8000 is available.
pause
exit /b 1

:open_browser
start "" "%APP_URL%"
exit /b 0

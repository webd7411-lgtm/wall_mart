@echo off
setlocal
title Gupshup Restaurant Installer
cd /d "%~dp0"
powershell.exe -NoProfile -ExecutionPolicy Bypass -File "%~dp0installer\install.ps1" %*
set "EXITCODE=%ERRORLEVEL%"
if not "%EXITCODE%"=="0" (
    echo.
    echo Installation did not complete. Error code: %EXITCODE%
    pause
)
exit /b %EXITCODE%

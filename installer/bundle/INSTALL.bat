@echo off
setlocal
title Gupshup Restaurant Installer
cd /d "%~dp0"

set "INSTALL_SCRIPT=%~dp0installer\install.ps1"
if not exist "%INSTALL_SCRIPT%" set "INSTALL_SCRIPT=%~dp0Gupshup Restaurant\installer\install.ps1"
if not exist "%INSTALL_SCRIPT%" set "INSTALL_SCRIPT=%~dp0..\installer\install.ps1"
if not exist "%INSTALL_SCRIPT%" set "INSTALL_SCRIPT=%~dp0..\Gupshup Restaurant\installer\install.ps1"

if not exist "%INSTALL_SCRIPT%" (
    echo.
    echo ERROR: installer files were not found.
    echo Please extract the whole zip file to a new folder first, then
    echo open the extracted folder and double-click INSTALL.bat.
    echo.
    pause
    exit /b 1
)

powershell.exe -NoProfile -ExecutionPolicy Bypass -File "%INSTALL_SCRIPT%" %*
set "EXITCODE=%ERRORLEVEL%"
if not "%EXITCODE%"=="0" (
    echo.
    echo Installation did not complete. Error code: %EXITCODE%
    pause
)
exit /b %EXITCODE%

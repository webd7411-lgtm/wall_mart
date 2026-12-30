param(
    [switch]$KeepData,
    [switch]$Yes
)

. (Join-Path $PSScriptRoot 'lib.ps1')
$root = Get-InstallRootFromScript $PSScriptRoot

try {
    if (-not $Yes) {
        Write-Host ''
        Write-Host '  Uninstall Gupshup Restaurant' -ForegroundColor White
        Write-Host "  Folder: $root" -ForegroundColor DarkGray
        Write-Host ''
        $answer = Read-Host 'Remove Gupshup Restaurant from this PC? Type Y to continue'
        if ($answer -notmatch '^[Yy]') {
            Write-Host 'Cancelled.'
            exit 0
        }
        $dataAnswer = Read-Host 'Keep business data and database backup? Type K to KEEP data, or press Enter to DELETE everything'
        if ($dataAnswer -match '^[Kk]') { $KeepData = $true }
    }

    try {
        $info = Read-InstallInfo $root
        Stop-ApacheServer $root $info
        Stop-MySqlServer $root $info
    } catch {}

    $wscript = Join-Path $env:SystemRoot 'System32\wscript.exe'
    $desktop = [Environment]::GetFolderPath('Desktop')
    $programs = [Environment]::GetFolderPath('Programs')
    $startup = [Environment]::GetFolderPath('Startup')
    $menuName = 'Gupshup Restaurant'
    $shortcuts = @(
        (Join-Path $desktop "$menuName.lnk"),
        (Join-Path (Join-Path $programs $menuName) "$menuName.lnk"),
        (Join-Path (Join-Path $programs $menuName) "Stop $menuName.lnk"),
        (Join-Path (Join-Path $programs $menuName) "Uninstall $menuName.lnk"),
        (Join-Path $startup "$menuName Server.lnk")
    )
    foreach ($lnk in $shortcuts) {
        if (Test-Path $lnk) { Remove-Item $lnk -Force -ErrorAction SilentlyContinue }
    }
    $menuFolder = Join-Path $programs $menuName
    if (Test-Path $menuFolder) {
        $left = Get-ChildItem $menuFolder -Force -ErrorAction SilentlyContinue
        if (-not $left) { Remove-Item $menuFolder -Force -ErrorAction SilentlyContinue }
    }

    if ($KeepData) {
        foreach ($item in @('app', 'runtime', 'installer', 'config')) {
            $p = Join-Path $root $item
            if (Test-Path $p) { Remove-Item $p -Recurse -Force -ErrorAction SilentlyContinue }
        }
        foreach ($file in @('README.txt', 'INSTALL.bat', 'Start Gupshup Restaurant.vbs', 'Start Services (Background).vbs', 'Stop Gupshup Restaurant.vbs', 'Uninstall Gupshup Restaurant.bat')) {
            $p = Join-Path $root $file
            if (Test-Path $p) { Remove-Item $p -Force -ErrorAction SilentlyContinue }
        }
        Write-Host ''
        Write-Ok "Gupshup Restaurant program removed. Business data was kept at: $(Join-Path $root 'data')"
        if (-not $Yes) { [void](Read-Host 'Press Enter to close') }
        exit 0
    }

    $cmd = 'timeout /t 2 /nobreak >nul & rmdir /s /q "' + $root + '"'
    Start-Process -FilePath (Join-Path $env:SystemRoot 'System32\cmd.exe') -ArgumentList ('/c ' + $cmd) -WindowStyle Hidden | Out-Null
    Write-Host ''
    Write-Ok 'Gupshup Restaurant removed.'
    Start-Sleep -Milliseconds 500
    exit 0
} catch {
    Write-Err "Uninstall failed: $($_.Exception.Message)"
    if (-not $Yes) { [void](Read-Host 'Press Enter to close') }
    exit 1
}

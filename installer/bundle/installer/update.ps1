param(
    [Parameter(Mandatory = $true)][string]$InstallDir,
    [string]$PackageUrl = '',
    [string]$PackagePath = '',
    [Parameter(Mandatory = $true)][string]$Sha256,
    [Parameter(Mandatory = $true)][string]$Version,
    [string]$FeedUrl = ''
)

$ErrorActionPreference = 'Stop'

# Clear inherited Apache mpm_winnt child env vars so restarted httpd.exe runs as parent
Remove-Item Env:AP_PARENT_PID -ErrorAction SilentlyContinue

. (Join-Path $PSScriptRoot 'lib.ps1')

$InstallDir = [System.IO.Path]::GetFullPath($InstallDir)
$appDir = Join-Path $InstallDir 'app'
$installerDir = Join-Path $InstallDir 'installer'
$logsDir = Join-Path $InstallDir 'logs'
$updaterDir = Join-Path $appDir 'storage\app\updater'
$statusFile = Join-Path $updaterDir 'status.json'
$lockFile = Join-Path $updaterDir 'update.lock'
$logFile = Join-Path $logsDir 'updater.log'

if (-not (Test-Path $logsDir)) { New-Item -ItemType Directory -Force -Path $logsDir | Out-Null }
if (-not (Test-Path $updaterDir)) { New-Item -ItemType Directory -Force -Path $updaterDir | Out-Null }

function Write-UpdaterLog([string]$Message) {
    $line = "[{0}] {1}" -f (Get-Date).ToString('yyyy-MM-dd HH:mm:ss'), $Message
    try { Add-Content -Path $logFile -Value $line -Encoding UTF8 } catch {}
}

function Write-UpdaterStatus(
    [string]$Phase,
    [int]$Percent,
    [string]$Message,
    [bool]$Done = $false,
    [bool]$Success = $false,
    [string]$ErrorText = '',
    [string]$RollbackText = ''
) {
    $payload = [ordered]@{
        phase      = $Phase
        percent    = $Percent
        message    = $Message
        done       = $Done
        success    = $Success
        error      = $(if ([string]::IsNullOrWhiteSpace($ErrorText)) { $null } else { $ErrorText })
        rollback   = $(if ([string]::IsNullOrWhiteSpace($RollbackText)) { $null } else { $RollbackText })
        version    = $Version
        updated_at = (Get-Date).ToString('yyyy-MM-dd HH:mm:ss')
    }
    $json = $payload | ConvertTo-Json -Depth 4
    Write-TextFile $statusFile $json
    Write-UpdaterLog "$Phase ($Percent%): $Message"
}

function Invoke-RobocopyMirror([string]$Source, [string]$Destination, [string[]]$ExcludeDirs = @(), [string[]]$ExcludeFiles = @()) {
    if (-not (Test-Path $Source)) { throw "Source folder not found: $Source" }
    if (-not (Test-Path $Destination)) { New-Item -ItemType Directory -Force -Path $Destination | Out-Null }
    $args = @($Source, $Destination, '/MIR', '/NFL', '/NDL', '/NJH', '/NJS', '/NP', '/R:2', '/W:1')
    if ($ExcludeDirs.Count -gt 0) { $args += '/XD'; $args += $ExcludeDirs }
    if ($ExcludeFiles.Count -gt 0) { $args += '/XF'; $args += $ExcludeFiles }
    & robocopy.exe @args | Out-Null
    if ($LASTEXITCODE -ge 8) {
        throw "Robocopy mirror failed ($Source -> $Destination), exit code $LASTEXITCODE."
    }
    $global:LASTEXITCODE = 0
}

function Invoke-RobocopyCopy([string]$Source, [string]$Destination, [string[]]$ExcludeDirs = @(), [string[]]$ExcludeFiles = @()) {
    if (-not (Test-Path $Source)) { throw "Source folder not found: $Source" }
    if (-not (Test-Path $Destination)) { New-Item -ItemType Directory -Force -Path $Destination | Out-Null }
    $args = @($Source, $Destination, '/E', '/NFL', '/NDL', '/NJH', '/NJS', '/NP', '/R:2', '/W:1')
    if ($ExcludeDirs.Count -gt 0) { $args += '/XD'; $args += $ExcludeDirs }
    if ($ExcludeFiles.Count -gt 0) { $args += '/XF'; $args += $ExcludeFiles }
    & robocopy.exe @args | Out-Null
    if ($LASTEXITCODE -ge 8) {
        throw "Robocopy copy failed ($Source -> $Destination), exit code $LASTEXITCODE."
    }
    $global:LASTEXITCODE = 0
}

function Sync-AppCode([string]$SourceApp, [string]$TargetApp) {
    foreach ($dir in @('app', 'config', 'database', 'resources', 'routes', 'vendor')) {
        $src = Join-Path $SourceApp $dir
        $dst = Join-Path $TargetApp $dir
        if (Test-Path $src) {
            Invoke-RobocopyMirror $src $dst
        }
    }

    $bootstrapSrc = Join-Path $SourceApp 'bootstrap'
    $bootstrapDst = Join-Path $TargetApp 'bootstrap'
    if (Test-Path $bootstrapSrc) {
        Invoke-RobocopyMirror $bootstrapSrc $bootstrapDst @((Join-Path $bootstrapSrc 'cache'), (Join-Path $bootstrapDst 'cache'))
    }

    $publicSrc = Join-Path $SourceApp 'public'
    $publicDst = Join-Path $TargetApp 'public'
    if (Test-Path $publicSrc) {
        # Preserve public\uploads while syncing all other public assets
        Invoke-RobocopyMirror $publicSrc $publicDst @((Join-Path $publicSrc 'uploads'), (Join-Path $publicDst 'uploads'))
    }

    foreach ($file in @('artisan', 'composer.json', 'composer.lock')) {
        $srcFile = Join-Path $SourceApp $file
        if (Test-Path $srcFile) {
            Copy-Item $srcFile (Join-Path $TargetApp $file) -Force
        }
    }
}

$tempRoot = Join-Path ([System.IO.Path]::GetTempPath()) ("gupshup-update-" + [guid]::NewGuid().ToString('N').Substring(0, 8))
$tempZip = Join-Path $tempRoot 'package.zip'
$stagingDir = Join-Path $tempRoot 'staging'

$info = $null
$oldVersion = 'unknown'
$codeBackupDir = ''
$codeBackedUp = $false
$codeReplaced = $false
$servicesStopped = $false

try {
    if (-not (Test-Path (Join-Path $appDir 'artisan'))) {
        throw "Laravel app not found at $appDir"
    }

    $info = Read-InstallInfo $InstallDir
    if ($info.version) { $oldVersion = [string]$info.version }

    New-Item -ItemType Directory -Force -Path $tempRoot | Out-Null
    New-Item -ItemType Directory -Force -Path $stagingDir | Out-Null

    # 1. Download package
    Write-UpdaterStatus 'download' 10 "Downloading update v$Version..."
    if (-not [string]::IsNullOrWhiteSpace($PackagePath)) {
        if (-not (Test-Path $PackagePath)) { throw "Local package not found: $PackagePath" }
        Copy-Item $PackagePath $tempZip -Force
    } elseif (-not [string]::IsNullOrWhiteSpace($PackageUrl)) {
        [System.Net.ServicePointManager]::SecurityProtocol = [System.Net.SecurityProtocolType]::Tls12
        $wc = New-Object System.Net.WebClient
        try {
            $wc.Headers.Add('User-Agent', 'GupshupRestaurantUpdater/1.0')
            $wc.DownloadFile($PackageUrl, $tempZip)
        } finally {
            $wc.Dispose()
        }
    } else {
        throw 'Either -PackageUrl or -PackagePath must be provided.'
    }

    # 2. Verify SHA-256 and extract
    Write-UpdaterStatus 'verify' 20 'Verifying package checksum and contents...'
    $actualHash = (Get-FileHash -Path $tempZip -Algorithm SHA256).Hash.ToLowerInvariant()
    $expectedHash = $Sha256.Trim().ToLowerInvariant()
    if ($actualHash -ne $expectedHash) {
        throw "SHA-256 checksum mismatch. Expected $expectedHash, got $actualHash."
    }

    Add-Type -AssemblyName System.IO.Compression.FileSystem
    [System.IO.Compression.ZipFile]::ExtractToDirectory($tempZip, $stagingDir)

    $stagingApp = Join-Path $stagingDir 'app'
    $stagingInstaller = Join-Path $stagingDir 'installer'
    if (-not (Test-Path (Join-Path $stagingApp 'artisan'))) {
        throw 'Invalid update package: missing app\artisan.'
    }
    if (-not (Test-Path (Join-Path $stagingInstaller 'update.ps1'))) {
        throw 'Invalid update package: missing installer\update.ps1.'
    }

    $forbidden = Get-ChildItem $stagingDir -Recurse -Force -File -ErrorAction SilentlyContinue |
        Where-Object { $_.Name -in @('.env', 'private.pem') -or $_.Name -like '*.lic' }
    if ($forbidden.Count -gt 0) {
        throw "Rejected update package containing forbidden files: $($forbidden.Name -join ', ')"
    }

    # 3. Backup database BEFORE stopping MySQL
    Write-UpdaterStatus 'backup_db' 30 'Backing up database...'
    Start-MySqlServer $InstallDir $info
    $backupsDir = Join-Path $InstallDir 'backups'
    if (-not (Test-Path $backupsDir)) { New-Item -ItemType Directory -Force -Path $backupsDir | Out-Null }
    $timestamp = (Get-Date).ToString('yyyyMMdd-HHmmss')
    $dbBackupFile = Join-Path $backupsDir "db-$timestamp.sql"
    $mysqlPaths = Get-MySqlPaths $InstallDir
    if (-not (Test-Path $mysqlPaths.Dump)) {
        throw "mysqldump.exe not found at $($mysqlPaths.Dump)"
    }
    $dumpResult = Invoke-Captured $mysqlPaths.Dump @(
        "--defaults-file=$($mysqlPaths.MyIni)",
        '-u', 'root',
        "--password=$($info.db_root_password)",
        '--single-transaction',
        '--routines',
        '--triggers',
        $info.db_name,
        "--result-file=$dbBackupFile"
    )
    if ($dumpResult.ExitCode -ne 0 -or -not (Test-Path $dbBackupFile) -or (Get-Item $dbBackupFile).Length -le 0) {
        throw ("Database backup failed: " + ($dumpResult.Output -join "`n"))
    }
    Write-UpdaterLog "Database backup saved to $dbBackupFile"

    # 4. Backup current code
    Write-UpdaterStatus 'backup_code' 40 'Backing up current application code...'
    $codeBackupDir = Join-Path $backupsDir "code-$oldVersion-$timestamp"
    New-Item -ItemType Directory -Force -Path $codeBackupDir | Out-Null
    Invoke-RobocopyCopy $appDir (Join-Path $codeBackupDir 'app') @(
        (Join-Path $appDir 'storage'),
        (Join-Path $appDir 'public\uploads'),
        (Join-Path $appDir 'bootstrap\cache')
    ) @('.env')
    Invoke-RobocopyCopy $installerDir (Join-Path $codeBackupDir 'installer') @() @('install.json')
    $codeBackedUp = $true
    Write-UpdaterLog "Code backup saved to $codeBackupDir"

    # 5. Stop Apache then MySQL
    Write-UpdaterStatus 'stop' 50 'Stopping Apache and MySQL services...'
    $servicesStopped = $true
    Stop-ApacheServer $InstallDir $info
    Stop-MySqlServer $InstallDir $info

    # 6. Replace app code (preserving .env, storage, public\uploads, license.lic)
    Write-UpdaterStatus 'replace' 65 'Installing new application files...'
    $codeReplaced = $true
    Sync-AppCode $stagingApp $appDir

    if (Test-Path $stagingInstaller) {
        Invoke-RobocopyCopy $stagingInstaller $installerDir @() @('install.json')
    }

    # 7. Start MySQL and run migrations / clear caches
    Write-UpdaterStatus 'migrate' 80 'Starting MySQL and running database migrations...'
    Start-MySqlServer $InstallDir $info

    $phpExe = Join-Path $InstallDir 'runtime\php\php.exe'
    if (-not (Test-Path $phpExe)) { throw "PHP not found at $phpExe" }

    Push-Location $appDir
    try {
        foreach ($artisanArgs in @(
            @('artisan', 'config:clear'),
            @('artisan', 'migrate', '--force', '--no-interaction'),
            @('artisan', 'view:clear'),
            @('artisan', 'route:clear')
        )) {
            $res = Invoke-Captured $phpExe $artisanArgs
            if ($res.ExitCode -ne 0) {
                throw ("php $($artisanArgs -join ' ') failed: " + ($res.Output -join "`n"))
            }
        }
    } finally {
        Pop-Location
    }

    # 8. Start Apache and verify health
    Write-UpdaterStatus 'start' 90 'Starting Apache web server and verifying application...'
    Start-ApacheServer $InstallDir $info
    $baseUrl = "http://127.0.0.1:$($info.web_port)"
    if (-not (Wait-HttpUp "$baseUrl/license/locked" 45)) {
        throw "Apache did not respond on $baseUrl/license/locked after update."
    }
    $health = Get-HttpInfo "$baseUrl/license/locked" 15000
    if ($health.Status -ne 200) {
        throw "Application health check failed on $baseUrl/license/locked (HTTP $($health.Status))."
    }

    # Update install.json version and updated_at
    $info | Add-Member -NotePropertyName 'version' -NotePropertyValue $Version -Force
    $info | Add-Member -NotePropertyName 'updated_at' -NotePropertyValue ((Get-Date).ToString('yyyy-MM-dd HH:mm:ss')) -Force
    Write-InstallInfo $InstallDir $info

    Write-UpdaterStatus 'done' 100 "Updated to v$Version successfully." $true $true
} catch {
    $errMsg = $_.Exception.Message
    Write-UpdaterLog "ERROR: $errMsg"
    $rollbackMsg = 'No code changes were made.'

    try {
        if ($codeReplaced -and $codeBackedUp -and (Test-Path (Join-Path $codeBackupDir 'app'))) {
            Write-UpdaterLog "Attempting rollback from $codeBackupDir..."
            try { Stop-ApacheServer $InstallDir $info } catch {}
            try { Stop-MySqlServer $InstallDir $info } catch {}

            Sync-AppCode (Join-Path $codeBackupDir 'app') $appDir
            if (Test-Path (Join-Path $codeBackupDir 'installer')) {
                Invoke-RobocopyCopy (Join-Path $codeBackupDir 'installer') $installerDir @() @('install.json')
            }

            Start-MySqlServer $InstallDir $info
            $phpExe = Join-Path $InstallDir 'runtime\php\php.exe'
            if (Test-Path $phpExe) {
                Push-Location $appDir
                try {
                    [void](Invoke-Captured $phpExe @('artisan', 'config:clear'))
                    [void](Invoke-Captured $phpExe @('artisan', 'view:clear'))
                    [void](Invoke-Captured $phpExe @('artisan', 'route:clear'))
                } finally {
                    Pop-Location
                }
            }
            Start-ApacheServer $InstallDir $info
            $rollbackMsg = "Rolled back to v$oldVersion and restarted services."
        } elseif ($servicesStopped -and $null -ne $info) {
            try { Start-MySqlServer $InstallDir $info } catch {}
            try { Start-ApacheServer $InstallDir $info } catch {}
            $rollbackMsg = 'Services restarted on existing version.'
        }
    } catch {
        $rollbackMsg = "Rollback encountered an error: $($_.Exception.Message)"
        Write-UpdaterLog "ROLLBACK ERROR: $($_.Exception.Message)"
    }

    Write-UpdaterStatus 'failed' 100 'Update failed.' $true $false $errMsg $rollbackMsg
    exit 1
} finally {
    if (Test-Path $lockFile) { Remove-Item $lockFile -Force -ErrorAction SilentlyContinue }
    if (Test-Path $tempRoot) { Remove-Item $tempRoot -Recurse -Force -ErrorAction SilentlyContinue }
}

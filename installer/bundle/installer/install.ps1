param(
    [string]$InstallDir = '',
    [int]$WebPort = 0,
    [int]$DbPort = 0,
    [switch]$Silent,
    [switch]$NoShortcuts,
    [switch]$NoLaunch,
    [switch]$Force
)

. (Join-Path $PSScriptRoot 'lib.ps1')

function Copy-Tree([string]$Source, [string]$Destination, [string[]]$ExcludeDirs = @(), [string[]]$ExcludeFiles = @()) {
    if (-not (Test-Path $Source)) { throw "Source folder not found: $Source" }
    if (-not (Test-Path $Destination)) { New-Item -ItemType Directory -Force -Path $Destination | Out-Null }
    $args = @($Source, $Destination, '/E', '/NFL', '/NDL', '/NJH', '/NJS', '/NP', '/R:2', '/W:1')
    if ($ExcludeDirs.Count -gt 0) { $args += '/XD'; $args += $ExcludeDirs }
    if ($ExcludeFiles.Count -gt 0) { $args += '/XF'; $args += $ExcludeFiles }
    & robocopy.exe @args | Out-Null
    if ($LASTEXITCODE -ge 8) { throw "Could not copy files from $Source to $Destination (robocopy exit $LASTEXITCODE)." }
    $global:LASTEXITCODE = 0
}

function New-ShortcutFile([string]$LnkPath, [string]$Target, [string]$Arguments, [string]$WorkingDirectory, [string]$Description) {
    $dir = Split-Path $LnkPath -Parent
    if (-not (Test-Path $dir)) { New-Item -ItemType Directory -Force -Path $dir | Out-Null }
    $ws = New-Object -ComObject WScript.Shell
    $sc = $ws.CreateShortcut($LnkPath)
    $sc.TargetPath = $Target
    $sc.Arguments = $Arguments
    $sc.WorkingDirectory = $WorkingDirectory
    $sc.Description = $Description
    $sc.Save()
}

$sourceRoot = [System.IO.Path]::GetFullPath((Get-InstallRootFromScript $PSScriptRoot)).TrimEnd('\')

try {
    if ([string]::IsNullOrWhiteSpace($InstallDir)) {
        $defaultDir = 'C:\Gupshup Restaurant'
        if ($Silent) {
            $InstallDir = $defaultDir
        } else {
            Write-Host ''
            Write-Host '  Gupshup Restaurant Installer' -ForegroundColor White
            Write-Host '  -------------------------' -ForegroundColor DarkGray
            $answer = Read-Host "Install folder [$defaultDir]"
            if ([string]::IsNullOrWhiteSpace($answer)) { $InstallDir = $defaultDir } else { $InstallDir = $answer.Trim().Trim('"') }
        }
    }

    $InstallDir = [System.IO.Path]::GetFullPath($InstallDir).TrimEnd('\')
    $inPlace = ($sourceRoot -ieq $InstallDir)
    $appDir = Join-Path $InstallDir 'app'
    $runtimeDir = Join-Path $InstallDir 'runtime'
    $logsDir = Join-Path $InstallDir 'logs'
    $configDir = Join-Path $InstallDir 'config'
    $dataDir = Join-Path $InstallDir 'data'
    $mySqlDataDir = Join-Path $dataDir 'mysql'

    $existing = (Test-Path (Join-Path $InstallDir 'installer\install.json')) -and (Test-Path (Join-Path $appDir 'artisan'))
    $isFreshDb = -not (Test-Path (Join-Path $mySqlDataDir 'mysql'))

    if (-not $inPlace) {
        if ((Test-Path $InstallDir) -and -not $existing) {
            $items = Get-ChildItem -Path $InstallDir -Force -ErrorAction SilentlyContinue
            if ($items -and $items.Count -gt 0 -and -not $Force) {
                throw "Folder '$InstallDir' already exists and is not empty. Choose another folder or remove it first."
            }
        }

        if ($existing) {
            Write-Step 'Existing installation found - stopping services before update...'
            try {
                $oldInfo = Read-InstallInfo $InstallDir
                Stop-ApacheServer $InstallDir $oldInfo
                Stop-MySqlServer $InstallDir $oldInfo
            } catch {
                Write-Warn "Could not stop existing services cleanly: $($_.Exception.Message)"
            }
        }

        Write-Step "Copying application to $InstallDir ..."
        New-Item -ItemType Directory -Force -Path $InstallDir | Out-Null
        if ($existing) {
            Copy-Tree (Join-Path $sourceRoot 'app') $appDir @((Join-Path $appDir 'storage'), (Join-Path $appDir 'public\uploads')) @('.env')
        } else {
            Copy-Tree (Join-Path $sourceRoot 'app') $appDir
        }
        Copy-Tree (Join-Path $sourceRoot 'runtime') $runtimeDir
        Copy-Tree (Join-Path $sourceRoot 'installer') (Join-Path $InstallDir 'installer') @() @('install.json')
        foreach ($rootFile in @('README.txt', 'INSTALL.bat')) {
            $srcFile = Join-Path $sourceRoot $rootFile
            if (Test-Path $srcFile) { Copy-Item $srcFile (Join-Path $InstallDir $rootFile) -Force }
        }
        Write-Ok 'Application files copied.'
    }

    foreach ($dir in @(
        $logsDir, $configDir, $dataDir, $mySqlDataDir, (Join-Path $dataDir 'tmp'),
        (Join-Path $appDir 'storage\app\public'),
        (Join-Path $appDir 'storage\app\license'),
        (Join-Path $appDir 'storage\framework\cache\data'),
        (Join-Path $appDir 'storage\framework\sessions'),
        (Join-Path $appDir 'storage\framework\views'),
        (Join-Path $appDir 'storage\logs'),
        (Join-Path $appDir 'bootstrap\cache'),
        (Join-Path $appDir 'public\uploads\attendance'),
        (Join-Path $appDir 'public\uploads\categories'),
        (Join-Path $appDir 'public\uploads\faces'),
        (Join-Path $appDir 'public\uploads\human_resource'),
        (Join-Path $appDir 'public\uploads\payments'),
        (Join-Path $appDir 'public\uploads\products'),
        (Join-Path $appDir 'public\uploads\settings')
    )) {
        if (-not (Test-Path $dir)) { New-Item -ItemType Directory -Force -Path $dir | Out-Null }
    }

    if ($existing) {
        $info = Read-InstallInfo $InstallDir
        if ($WebPort -gt 0 -and $WebPort -ne [int]$info.web_port) { throw "This installation already uses web port $($info.web_port)." }
        if ($DbPort -gt 0 -and $DbPort -ne [int]$info.db_port) { throw "This installation already uses database port $($info.db_port)." }
        Write-Step "Updating existing installation at $InstallDir (web $($info.web_port), DB $($info.db_port))..."
    } else {
        if ($isFreshDb -and (Test-Path $mySqlDataDir)) {
            $left = Get-ChildItem -Path $mySqlDataDir -Force -ErrorAction SilentlyContinue
            if ($left -and $left.Count -gt 0) {
                throw "Data folder '$mySqlDataDir' is not empty but is not a valid database. Remove it and run the installer again."
            }
        }

        if ($WebPort -gt 0) {
            if (-not (Test-PortAvailable $WebPort)) { throw "Web port $WebPort is already in use." }
            $chosenWebPort = $WebPort
        } else {
            $chosenWebPort = Find-FreePort 8085 100
        }
        if ($DbPort -gt 0) {
            if (-not (Test-PortAvailable $DbPort)) { throw "Database port $DbPort is already in use." }
            $chosenDbPort = $DbPort
        } else {
            $chosenDbPort = Find-FreePort 3307 100
        }

        $bundleVersion = '1.0.0'
        $versionFile = Join-Path $sourceRoot 'installer\version.txt'
        if (Test-Path $versionFile) {
            $vText = (Get-Content $versionFile -Raw).Trim()
            if ($vText) { $bundleVersion = $vText }
        }

        $info = [pscustomobject]@{
            version           = $bundleVersion
            installed_at      = (Get-Date).ToString('yyyy-MM-dd HH:mm:ss')
            install_dir       = $InstallDir
            web_port          = $chosenWebPort
            db_port           = $chosenDbPort
            db_name           = 'gupshup'
            db_user           = 'gupshup'
            db_password       = (New-RandomString 24)
            db_root_password  = (New-RandomString 24)
            admin_email       = 'superadmin@example.com'
            admin_password    = (New-RandomString 16)
            machine_id        = ''
        }
        Write-InstallInfo $InstallDir $info
        Write-Step "Install folder: $InstallDir"
        Write-Step "Web URL: http://127.0.0.1:$($info.web_port) (port $($info.web_port)), database port $($info.db_port)"
    }

    $phpDir = Join-Path $runtimeDir 'php'
    $phpExe = Join-Path $phpDir 'php.exe'
    $apacheDir = Join-Path $runtimeDir 'apache'
    $mysqlBin = Join-Path $runtimeDir 'mysql\bin'
    $mysqlPaths = Get-MySqlPaths $InstallDir
    $rootFwd = Convert-ToForwardSlashes $InstallDir

    if (-not (Test-Path $phpExe)) { throw "PHP runtime not found: $phpExe" }
    if (-not (Test-Path (Join-Path $mysqlBin 'mysqld.exe'))) { throw "MySQL runtime not found: $mysqlBin" }
    if (-not (Test-Path (Join-Path $apacheDir 'bin\httpd.exe'))) { throw "Apache runtime not found: $apacheDir" }

    $tokens = @{
        '__ROOT__'          = $rootFwd
        '__WEB_PORT__'      = [string]$info.web_port
        '__DB_PORT__'       = [string]$info.db_port
        '__DB_NAME__'       = [string]$info.db_name
        '__DB_USER__'       = [string]$info.db_user
        '__DB_PASSWORD__'   = [string]$info.db_password
        '__APP_KEY__'       = ''
        '__APP_VERSION__'   = $(if ($info.version) { [string]$info.version } else { '1.0.0' })
        '__UPDATE_FEED_URL__' = 'https://gupshup.prowave.pk/updates/desktop/latest.json'
        '__CLOUD_SYNC_URL__' = 'https://gupshup.prowave.pk'
        '__SYNC_TOKEN__'    = '12345'
        '__ADMIN_EMAIL__'   = [string]$info.admin_email
        '__ADMIN_PASSWORD__' = [string]$info.admin_password
    }

    Write-Step 'Writing configuration files...'
    Write-TextFile (Join-Path $phpDir 'php.ini') (Render-Template (Join-Path $InstallDir 'installer\templates\php.ini.tpl') $tokens)
    Write-TextFile (Join-Path $configDir 'my.ini') (Render-Template (Join-Path $InstallDir 'installer\templates\my.ini.tpl') $tokens)
    Write-TextFile (Join-Path $apacheDir 'conf\httpd.conf') (Render-Template (Join-Path $InstallDir 'installer\templates\httpd.conf.tpl') $tokens)

    $envPath = Join-Path $appDir '.env'
    if (-not $existing) {
        $tokens['__APP_KEY__'] = New-AppKey
        $envContent = Render-Template (Join-Path $InstallDir 'installer\templates\env.tpl') $tokens
        Write-TextFile $envPath $envContent
    } elseif (-not (Test-Path $envPath)) {
        throw "Existing installation has no .env file at $envPath."
    } else {
        # Keep existing secrets and ports on update.
        $existingKey = Get-EnvValue $envPath 'APP_KEY'
        if (-not $existingKey) {
            $tokens['__APP_KEY__'] = New-AppKey
            $envContent = Render-Template (Join-Path $InstallDir 'installer\templates\env.tpl') $tokens
            Write-TextFile $envPath $envContent
        }
    }

    # Remove any stale cached Laravel config from a build/dev copy.
    foreach ($cacheFile in @('config.php', 'routes-v7.php', 'events.php')) {
        $p = Join-Path $appDir "bootstrap\cache\$cacheFile"
        if (Test-Path $p) { Remove-Item $p -Force -ErrorAction SilentlyContinue }
    }

    Write-Step 'Checking PHP runtime extensions...'
    $required = @('openssl', 'pdo_mysql', 'mbstring', 'fileinfo', 'gd', 'zip', 'curl', 'sodium', 'mysqli', 'bcmath')
    $moduleCheck = Invoke-Captured $phpExe @('-m')
    if ($moduleCheck.ExitCode -ne 0) { throw "PHP runtime failed to start: $($moduleCheck.Output -join "`n")" }
    $loaded = @($moduleCheck.Output | ForEach-Object { ([string]$_).Trim() })
    $missing = @($required | Where-Object { $loaded -notcontains $_ })
    if ($missing.Count -gt 0) {
        throw "PHP runtime is missing extensions: $($missing -join ', '). Check $phpDir\php.ini"
    }
    Write-Ok 'PHP runtime is ready.'

    if ($isFreshDb) {
        Write-Step 'Initializing local database (this may take a minute)...'
        if (Test-Path $mySqlDataDir) {
            Get-ChildItem -Path $mySqlDataDir -Force -ErrorAction SilentlyContinue | Remove-Item -Recurse -Force -ErrorAction SilentlyContinue
        }
        $initExe = $mysqlPaths.Install
        $initResult = Invoke-Captured $initExe @("--datadir=$mySqlDataDir", "--password=$($info.db_root_password)")
        if ($initResult.ExitCode -ne 0) {
            throw "Database initialization failed (exit $($initResult.ExitCode)):`n$($initResult.Output -join "`n")"
        }
        Write-Ok 'Database engine initialized.'
    }

    Write-Step 'Starting local database...'
    Start-MySqlServer $InstallDir $info

    Write-Step 'Preparing application database and user...'
    $dbName = [string]$info.db_name
    $dbUser = [string]$info.db_user
    $dbPass = [string]$info.db_password
    $rootPass = [string]$info.db_root_password
    $sql = @(
        "CREATE DATABASE IF NOT EXISTS $dbName CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;",
        "CREATE USER IF NOT EXISTS '$dbUser'@'127.0.0.1' IDENTIFIED BY '$dbPass';",
        "CREATE USER IF NOT EXISTS '$dbUser'@'localhost' IDENTIFIED BY '$dbPass';",
        "ALTER USER '$dbUser'@'127.0.0.1' IDENTIFIED BY '$dbPass';",
        "ALTER USER '$dbUser'@'localhost' IDENTIFIED BY '$dbPass';",
        "GRANT ALL PRIVILEGES ON $dbName.* TO '$dbUser'@'127.0.0.1';",
        "GRANT ALL PRIVILEGES ON $dbName.* TO '$dbUser'@'localhost';",
        "FLUSH PRIVILEGES;"
    ) -join ' '
    $sqlResult = Invoke-Captured $mysqlPaths.Client @("--defaults-file=$($mysqlPaths.MyIni)", '-u', 'root', "--password=$rootPass", '-e', $sql)
    if ($sqlResult.ExitCode -ne 0) {
        throw "Could not create database user/schema (exit $($sqlResult.ExitCode)):`n$($sqlResult.Output -join "`n")"
    }
    Write-Ok "Database '$dbName' and application user are ready."

    function Invoke-Artisan([string[]]$ArtisanArgs) {
        Push-Location $appDir
        try {
            $r = Invoke-Captured $phpExe (@('artisan') + $ArtisanArgs)
        } finally {
            Pop-Location
        }
        if ($r.ExitCode -ne 0) {
            throw "php artisan $($ArtisanArgs -join ' ') failed (exit $($r.ExitCode)):`n$($r.Output -join "`n")"
        }
        return $r.Output
    }

    Write-Step 'Running application migrations...'
    [void](Invoke-Artisan @('config:clear'))
    $migrateOut = Invoke-Artisan @('migrate', '--force', '--no-interaction')
    Write-Ok 'Migrations completed.'

    $userCount = -1
    try {
        $countResult = Invoke-Captured $mysqlPaths.Client @(
            "--defaults-file=$($mysqlPaths.MyIni)", '-h', '127.0.0.1', '-P', ([string]$info.db_port),
            '-u', $dbUser, "-p$dbPass", '-N', '-B', '-e', "SELECT COUNT(*) FROM $dbName.users;"
        )
        if ($countResult.ExitCode -eq 0 -and $countResult.Output.Count -gt 0) {
            $lastLine = @($countResult.Output | Where-Object { $_ -match '^\d+$' } | Select-Object -Last 1)
            if ($lastLine.Count -gt 0) { $userCount = [int]$lastLine[0] }
        }
    } catch {}
    if ($userCount -le 0) {
        Write-Step 'Seeding default data (roles, permissions, categories, admin user)...'
        $seedOut = Invoke-Artisan @('db:seed', '--force', '--no-interaction')
        Write-Ok 'Seeder completed automatically.'
    } else {
        Write-Step "Existing data detected ($userCount user(s)) - seed skipped."
    }

    Write-Step 'Starting local web server...'
    Start-ApacheServer $InstallDir $info
    $baseUrl = "http://127.0.0.1:$($info.web_port)"
    if (-not (Wait-HttpUp "$baseUrl/license" 45)) {
        Show-LogTail (Join-Path $logsDir 'apache-error.log') 30
        Show-LogTail (Join-Path $appDir 'storage\logs\laravel.log') 30
        throw "Web server did not start at $baseUrl"
    }

    $status = Get-HttpInfo "$baseUrl/license" 30000
    if ($status.Status -ne 200) {
        Show-LogTail (Join-Path $logsDir 'apache-error.log') 30
        Show-LogTail (Join-Path $appDir 'storage\logs\laravel.log') 30
        throw "Application health check failed at $baseUrl/license (HTTP $($status.Status))."
    }

    $machineId = Get-MachineIdFromBody $status.Body
    if ($machineId) { $info.machine_id = $machineId }

    Write-InstallInfo $InstallDir $info

    # Launcher scripts (VBS keeps the console hidden).
    $vbsHeader = 'Set shell = CreateObject("WScript.Shell")' + "`r`n"
    $quotedRoot = '"' + $InstallDir + '"'
    $launchVbs = $vbsHeader +
        'cmd = "powershell.exe -NoProfile -ExecutionPolicy Bypass -WindowStyle Hidden -File " & Chr(34) & "' + $InstallDir + '\installer\launch.ps1" & Chr(34)' + "`r`n" +
        'shell.Run cmd, 0, False' + "`r`n"
    Write-TextFile (Join-Path $InstallDir 'Start Gupshup Restaurant.vbs') $launchVbs

    $servicesVbs = $vbsHeader +
        'cmd = "powershell.exe -NoProfile -ExecutionPolicy Bypass -WindowStyle Hidden -File " & Chr(34) & "' + $InstallDir + '\installer\start-services.ps1" & Chr(34)' + "`r`n" +
        'shell.Run cmd, 0, False' + "`r`n"
    Write-TextFile (Join-Path $InstallDir 'Start Services (Background).vbs') $servicesVbs

    $stopVbs = $vbsHeader +
        'cmd = "powershell.exe -NoProfile -ExecutionPolicy Bypass -WindowStyle Hidden -File " & Chr(34) & "' + $InstallDir + '\installer\stop.ps1" & Chr(34)' + "`r`n" +
        'shell.Run cmd, 0, False' + "`r`n"
    Write-TextFile (Join-Path $InstallDir 'Stop Gupshup Restaurant.vbs') $stopVbs

    $uninstallBat = "@echo off`r`nsetlocal`r`ncd /d `"%~dp0`"`r`npowershell.exe -NoProfile -ExecutionPolicy Bypass -File `"%~dp0installer\uninstall.ps1`" %*`r`nif errorlevel 1 pause`r`n"
    Write-TextFile (Join-Path $InstallDir 'Uninstall Gupshup Restaurant.bat') $uninstallBat

    if (-not $NoShortcuts) {
        Write-Step 'Creating shortcuts...'
        $wscript = Join-Path $env:SystemRoot 'System32\wscript.exe'
        $desktop = [Environment]::GetFolderPath('Desktop')
        $programs = [Environment]::GetFolderPath('Programs')
        $startup = [Environment]::GetFolderPath('Startup')
        if ($desktop) {
            New-ShortcutFile (Join-Path $desktop 'Gupshup Restaurant.lnk') $wscript ('"' + (Join-Path $InstallDir 'Start Gupshup Restaurant.vbs') + '"') $InstallDir 'Gupshup Restaurant'
        }
        if ($programs) {
            $menuFolder = Join-Path $programs 'Gupshup Restaurant'
            New-ShortcutFile (Join-Path $menuFolder 'Gupshup Restaurant.lnk') $wscript ('"' + (Join-Path $InstallDir 'Start Gupshup Restaurant.vbs') + '"') $InstallDir 'Gupshup Restaurant'
            New-ShortcutFile (Join-Path $menuFolder 'Stop Gupshup Restaurant.lnk') $wscript ('"' + (Join-Path $InstallDir 'Stop Gupshup Restaurant.vbs') + '"') $InstallDir 'Stop Gupshup Restaurant server'
            New-ShortcutFile (Join-Path $menuFolder 'Uninstall Gupshup Restaurant.lnk') (Join-Path $InstallDir 'Uninstall Gupshup Restaurant.bat') '' $InstallDir 'Uninstall Gupshup Restaurant'
        }
        if ($startup) {
            New-ShortcutFile (Join-Path $startup 'Gupshup Restaurant Server.lnk') $wscript ('"' + (Join-Path $InstallDir 'Start Services (Background).vbs') + '"') $InstallDir 'Start Gupshup Restaurant server in background'
        }
        Write-Ok 'Shortcuts created (Desktop, Start Menu, Startup).'
    }

    Write-Host ''
    Write-Host '============================================================' -ForegroundColor Green
    Write-Host '  Gupshup Restaurant installed successfully!' -ForegroundColor Green
    Write-Host '============================================================' -ForegroundColor Green
    Write-Host ''
    Write-Host "  Open in browser : $baseUrl"
    Write-Host "  Install folder  : $InstallDir"
    Write-Host "  Admin email     : $($info.admin_email)"
    Write-Host "  Admin password  : $($info.admin_password)"
    if ($machineId) { Write-Host "  Machine ID      : $machineId" -ForegroundColor Yellow }
    Write-Host ''
    Write-Host '  First time setup:' -ForegroundColor Yellow
    Write-Host '  1. Open the License page (shown automatically when the app is locked).'
    Write-Host '  2. Send the Machine ID above to your software provider.'
    Write-Host '  3. Upload the received license.lic file -> software unlocks automatically.'
    Write-Host ''
    Write-Host "  Data folder     : $(Join-Path $InstallDir 'data')"
    Write-Host "  Logs            : $logsDir"
    Write-Host ''

    if (-not $NoLaunch -and -not $Silent) {
        Start-Process -FilePath (Join-Path $env:SystemRoot 'System32\wscript.exe') -ArgumentList ('"' + (Join-Path $InstallDir 'Start Gupshup Restaurant.vbs') + '"')
    }

    if (-not $Silent) {
        [void](Read-Host 'Press Enter to close')
    }
    exit 0
} catch {
    Write-Host ''
    Write-Err "Installation failed: $($_.Exception.Message)"
    $rootGuess = if ($InstallDir) { $InstallDir } else { 'C:\Gupshup Restaurant' }
    Show-LogTail (Join-Path $rootGuess 'logs\apache-error.log') 20
    Show-LogTail (Join-Path $rootGuess 'logs\mysql-error.log') 20
    Show-LogTail (Join-Path $rootGuess 'app\storage\logs\laravel.log') 20
    if (-not $Silent) {
        Write-Host ''
        [void](Read-Host 'Press Enter to close')
    }
    exit 1
}

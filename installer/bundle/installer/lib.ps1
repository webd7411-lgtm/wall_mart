# Shared helpers for the Gupshup Restaurant installer and launchers.
$ErrorActionPreference = 'Stop'

function Write-Step([string]$Message) {
    Write-Host "[*] $Message" -ForegroundColor Cyan
}

function Write-Ok([string]$Message) {
    Write-Host "[OK] $Message" -ForegroundColor Green
}

function Write-Warn([string]$Message) {
    Write-Host "[!] $Message" -ForegroundColor Yellow
}

function Write-Err([string]$Message) {
    Write-Host "[X] $Message" -ForegroundColor Red
}

function Convert-ToForwardSlashes([string]$Path) {
    return ($Path -replace '\\', '/')
}

function Write-TextFile([string]$Path, [string]$Content) {
    $dir = Split-Path $Path -Parent
    if ($dir -and -not (Test-Path $dir)) { New-Item -ItemType Directory -Force -Path $dir | Out-Null }
    $encoding = New-Object System.Text.UTF8Encoding($false)
    [System.IO.File]::WriteAllText($Path, $Content, $encoding)
}

function Render-Template([string]$TemplatePath, [hashtable]$Tokens) {
    $content = Get-Content -Path $TemplatePath -Raw
    foreach ($key in $Tokens.Keys) {
        $content = $content.Replace($key, [string]$Tokens[$key])
    }
    return $content
}

function Invoke-Captured([string]$FilePath, [string[]]$Arguments) {
    $previous = $ErrorActionPreference
    $ErrorActionPreference = 'Continue'
    try {
        $output = & $FilePath @Arguments 2>&1
        $code = $LASTEXITCODE
    } finally {
        $ErrorActionPreference = $previous
    }
    $lines = @()
    foreach ($item in @($output)) {
        if ($null -ne $item) { $lines += [string]$item }
    }
    return @{ Output = $lines; ExitCode = $code }
}

function Get-InstallRootFromScript([string]$ScriptRoot) {
    return (Split-Path $ScriptRoot -Parent)
}

function Read-InstallInfo([string]$Root) {
    $file = Join-Path $Root 'installer\install.json'
    if (-not (Test-Path $file)) {
        throw "Installation info not found: $file. Run INSTALL.bat first."
    }
    return (Get-Content $file -Raw | ConvertFrom-Json)
}

function Write-InstallInfo([string]$Root, $Info) {
    $file = Join-Path $Root 'installer\install.json'
    $json = $Info | ConvertTo-Json -Depth 5
    Set-Content -Path $file -Value $json -Encoding ASCII
}

function Get-EnvValue([string]$EnvFile, [string]$Key) {
    if (-not (Test-Path $EnvFile)) { return $null }
    foreach ($line in Get-Content $EnvFile) {
        if ($line -match ('^\s*' + [regex]::Escape($Key) + '\s*=\s*(.*)$')) {
            $value = $Matches[1].Trim()
            if (($value.StartsWith('"') -and $value.EndsWith('"')) -or ($value.StartsWith("'") -and $value.EndsWith("'"))) {
                $value = $value.Substring(1, $value.Length - 2)
            }
            return $value
        }
    }
    return $null
}

function New-RandomString([int]$Length = 20) {
    $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789'
    $bytes = New-Object byte[] $Length
    $rng = [System.Security.Cryptography.RandomNumberGenerator]::Create()
    try { $rng.GetBytes($bytes) } finally { $rng.Dispose() }
    $result = ''
    for ($i = 0; $i -lt $Length; $i++) {
        $result += $chars[$bytes[$i] % $chars.Length]
    }
    return $result
}

function New-AppKey() {
    $bytes = New-Object byte[] 32
    $rng = [System.Security.Cryptography.RandomNumberGenerator]::Create()
    try { $rng.GetBytes($bytes) } finally { $rng.Dispose() }
    return 'base64:' + [Convert]::ToBase64String($bytes)
}

function Test-TcpPort([string]$HostName, [int]$Port, [int]$TimeoutMs = 400) {
    $client = New-Object System.Net.Sockets.TcpClient
    try {
        $iar = $client.BeginConnect($HostName, $Port, $null, $null)
        if ($iar.AsyncWaitHandle.WaitOne($TimeoutMs, $false)) {
            $client.EndConnect($iar)
            return $true
        }
        return $false
    } catch {
        return $false
    } finally {
        try { $client.Close() } catch {}
    }
}

function Wait-TcpPort([string]$HostName, [int]$Port, [int]$TimeoutSec = 60) {
    $deadline = (Get-Date).AddSeconds($TimeoutSec)
    while ((Get-Date) -lt $deadline) {
        if (Test-TcpPort $HostName $Port 400) { return $true }
        Start-Sleep -Milliseconds 500
    }
    return $false
}

function Wait-TcpPortClosed([string]$HostName, [int]$Port, [int]$TimeoutSec = 30) {
    $deadline = (Get-Date).AddSeconds($TimeoutSec)
    while ((Get-Date) -lt $deadline) {
        if (-not (Test-TcpPort $HostName $Port 300)) { return $true }
        Start-Sleep -Milliseconds 500
    }
    return $false
}

function Test-PortAvailable([int]$Port) {
    $listener = $null
    try {
        $listener = New-Object System.Net.Sockets.TcpListener([System.Net.IPAddress]::Loopback, $Port)
        $listener.Start()
        return $true
    } catch {
        return $false
    } finally {
        if ($listener) { try { $listener.Stop() } catch {} }
    }
}

function Find-FreePort([int]$StartPort, [int]$Count = 100) {
    for ($p = $StartPort; $p -lt ($StartPort + $Count); $p++) {
        if (Test-PortAvailable $p) { return $p }
    }
    throw "Could not find a free TCP port starting at $StartPort."
}

function Get-HttpInfo([string]$Url, [int]$TimeoutMs = 8000) {
    try {
        $request = [System.Net.HttpWebRequest]::Create($Url)
        $request.Method = 'GET'
        $request.Timeout = $TimeoutMs
        $request.ReadWriteTimeout = $TimeoutMs
        $request.Proxy = $null
        $request.AllowAutoRedirect = $false
        $request.UserAgent = 'GupshupRestaurantInstaller/1.0'
        $response = $request.GetResponse()
        $code = [int]$response.StatusCode
        $reader = New-Object System.IO.StreamReader($response.GetResponseStream(), [System.Text.Encoding]::UTF8)
        $body = $reader.ReadToEnd()
        $reader.Close()
        $response.Close()
        return @{ Status = $code; Body = $body; Error = '' }
    } catch [System.Net.WebException] {
        $response = $_.Exception.Response
        if ($response) {
            $code = 0
            $body = ''
            try { $code = [int]$response.StatusCode } catch {}
            try {
                $reader = New-Object System.IO.StreamReader($response.GetResponseStream(), [System.Text.Encoding]::UTF8)
                $body = $reader.ReadToEnd()
                $reader.Close()
            } catch {}
            try { $response.Close() } catch {}
            return @{ Status = $code; Body = $body; Error = '' }
        }
        return @{ Status = 0; Body = ''; Error = $_.Exception.Message }
    } catch {
        return @{ Status = 0; Body = ''; Error = $_.Exception.Message }
    }
}

function Wait-HttpUp([string]$Url, [int]$TimeoutSec = 60) {
    $deadline = (Get-Date).AddSeconds($TimeoutSec)
    while ((Get-Date) -lt $deadline) {
        $r = Get-HttpInfo $Url 3000
        if ($r.Status -ge 200 -and $r.Status -lt 500) { return $true }
        Start-Sleep -Milliseconds 500
    }
    return $false
}

function Get-MySqlPaths([string]$Root) {
    return @{
        Exe      = Join-Path $Root 'runtime\mysql\bin\mysqld.exe'
        Client   = Join-Path $Root 'runtime\mysql\bin\mysql.exe'
        Admin    = Join-Path $Root 'runtime\mysql\bin\mysqladmin.exe'
        Install  = Join-Path $Root 'runtime\mysql\bin\mysql_install_db.exe'
        Dump     = Join-Path $Root 'runtime\mysql\bin\mysqldump.exe'
        MyIni    = Join-Path $Root 'config\my.ini'
        DataDir  = Join-Path $Root 'data\mysql'
    }
}

function Wait-MySqlReady([string]$Root, [int]$TimeoutSec = 60) {
    $paths = Get-MySqlPaths $Root
    $deadline = (Get-Date).AddSeconds($TimeoutSec)
    while ((Get-Date) -lt $deadline) {
        $r = Invoke-Captured $paths.Admin @("--defaults-file=$($paths.MyIni)", 'ping', '--silent')
        if ($r.ExitCode -eq 0) { return $true }
        Start-Sleep -Milliseconds 500
    }
    return $false
}

function Start-MySqlServer([string]$Root, $Info) {
    $paths = Get-MySqlPaths $Root
    if (Test-TcpPort '127.0.0.1' ([int]$Info.db_port) 400) { return }
    if (-not (Test-Path $paths.Exe)) { throw "MySQL server not found: $($paths.Exe)" }
    if (-not (Test-Path $paths.MyIni)) { throw "MySQL config not found: $($paths.MyIni)" }
    $logDir = Join-Path $Root 'logs'
    if (-not (Test-Path $logDir)) { New-Item -ItemType Directory -Force -Path $logDir | Out-Null }
    $arg = '--defaults-file="' + $paths.MyIni + '"'
    Start-Process -FilePath $paths.Exe -ArgumentList $arg -WorkingDirectory (Split-Path $paths.Exe) -WindowStyle Hidden `
        -RedirectStandardOutput (Join-Path $logDir 'mysqld-stdout.log') `
        -RedirectStandardError (Join-Path $logDir 'mysqld-stderr.log') | Out-Null
    if (-not (Wait-TcpPort '127.0.0.1' ([int]$Info.db_port) 60)) {
        throw "MySQL did not start on port $($Info.db_port). See $Root\logs\mysql-error.log"
    }
    if (-not (Wait-MySqlReady $Root 30)) {
        throw "MySQL is listening but not ready. See $Root\logs\mysql-error.log"
    }
}

function Stop-MySqlServer([string]$Root, $Info) {
    $paths = Get-MySqlPaths $Root
    $port = [int]$Info.db_port
    if (Test-TcpPort '127.0.0.1' $port 300) {
        [void](Invoke-Captured $paths.Admin @("--defaults-file=$($paths.MyIni)", '-u', 'root', "--password=$($Info.db_root_password)", 'shutdown'))
        if (-not (Wait-TcpPortClosed '127.0.0.1' $port 20)) {
            foreach ($proc in (Get-MySqlProcesses $Root)) {
                try { Stop-Process -Id $proc.ProcessId -Force -ErrorAction SilentlyContinue } catch {}
            }
            [void](Wait-TcpPortClosed '127.0.0.1' $port 10)
        }
    }
}

function Get-MySqlProcesses([string]$Root) {
    $needle = (Join-Path $Root 'config\my.ini').ToLower()
    $result = @()
    try {
        $procs = Get-CimInstance Win32_Process -Filter "Name='mysqld.exe'" -ErrorAction Stop
        foreach ($p in $procs) {
            if ($p.CommandLine -and $p.CommandLine.ToLower().Contains($needle)) { $result += $p }
        }
    } catch {}
    return $result
}

function Get-ApacheExe([string]$Root) {
    return (Join-Path $Root 'runtime\apache\bin\httpd.exe')
}

function Get-ApacheConf([string]$Root) {
    return (Join-Path $Root 'runtime\apache\conf\httpd.conf')
}

function Test-ApacheConfig([string]$Root) {
    Remove-Item Env:AP_PARENT_PID -ErrorAction SilentlyContinue
    $httpd = Get-ApacheExe $Root
    $conf = Get-ApacheConf $Root
    $r = Invoke-Captured $httpd @('-f', $conf, '-t')
    return @{ Ok = ($r.ExitCode -eq 0); Output = ($r.Output -join "`n") }
}

function Get-ApacheProcesses([string]$Root) {
    $needle = (Get-ApacheConf $Root).ToLower()
    $result = @()
    try {
        $procs = Get-CimInstance Win32_Process -Filter "Name='httpd.exe'" -ErrorAction Stop
        foreach ($p in $procs) {
            if ($p.CommandLine -and $p.CommandLine.ToLower().Contains($needle)) { $result += $p }
        }
    } catch {}
    return $result
}

function Start-ApacheServer([string]$Root, $Info) {
    Remove-Item Env:AP_PARENT_PID -ErrorAction SilentlyContinue
    $httpd = Get-ApacheExe $Root
    $conf = Get-ApacheConf $Root
    $port = [int]$Info.web_port
    if (Test-TcpPort '127.0.0.1' $port 400) { return }
    if (-not (Test-Path $httpd)) { throw "Apache not found: $httpd" }
    if (-not (Test-Path $conf)) { throw "Apache config not found: $conf" }
    $check = Test-ApacheConfig $Root
    if (-not $check.Ok) {
        throw "Apache config test failed:`n$($check.Output)"
    }
    $logDir = Join-Path $Root 'logs'
    if (-not (Test-Path $logDir)) { New-Item -ItemType Directory -Force -Path $logDir | Out-Null }
    $arg = '-f "' + $conf + '"'
    Start-Process -FilePath $httpd -ArgumentList $arg -WorkingDirectory (Split-Path $httpd) -WindowStyle Hidden `
        -RedirectStandardOutput (Join-Path $logDir 'httpd-stdout.log') `
        -RedirectStandardError (Join-Path $logDir 'httpd-stderr.log') | Out-Null
    if (-not (Wait-TcpPort '127.0.0.1' $port 45)) {
        throw "Apache did not start on port $port. See $Root\logs\apache-error.log"
    }
}

function Stop-ApacheServer([string]$Root, $Info) {
    $port = [int]$Info.web_port
    $procs = Get-ApacheProcesses $Root
    foreach ($p in $procs) {
        try { Stop-Process -Id $p.ProcessId -Force -ErrorAction SilentlyContinue } catch {}
    }
    if ($procs.Count -gt 0) {
        [void](Wait-TcpPortClosed '127.0.0.1' $port 15)
    }
}

function Get-MachineIdFromBody([string]$Body) {
    if (-not $Body) { return '' }
    $m = [regex]::Match($Body, 'GS-[A-Z0-9]{4}-[A-Z0-9]{4}-[A-Z0-9]{4}-[A-Z0-9]{4}')
    if ($m.Success) { return $m.Value }
    return ''
}

function Show-LogTail([string]$Path, [int]$Lines = 25) {
    if (Test-Path $Path) {
        Write-Host "----- $Path (last $Lines lines) -----" -ForegroundColor DarkGray
        Get-Content $Path -Tail $Lines -ErrorAction SilentlyContinue | ForEach-Object { Write-Host $_ -ForegroundColor DarkGray }
    }
}

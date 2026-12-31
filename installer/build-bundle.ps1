param(
    [string]$Root = '',
    [string]$XamppDir = 'C:\xampp',
    [string]$OutputDir = '',
    [string]$Version = '1.0.0',
    [switch]$SkipZip
)

$ErrorActionPreference = 'Stop'

if ([string]::IsNullOrWhiteSpace($Root)) {
    $Root = [System.IO.Path]::GetFullPath((Join-Path $PSScriptRoot '..'))
} else {
    $Root = [System.IO.Path]::GetFullPath($Root)
}
if ([string]::IsNullOrWhiteSpace($OutputDir)) {
    $OutputDir = Join-Path $Root 'dist'
}
$OutputDir = [System.IO.Path]::GetFullPath($OutputDir)

$bundleName = 'Gupshup Restaurant'
$bundleDir = Join-Path $OutputDir $bundleName
$zipPath = Join-Path $OutputDir "$bundleName.zip"

function Step([string]$Message) { Write-Host "[*] $Message" -ForegroundColor Cyan }
function Ok([string]$Message) { Write-Host "[OK] $Message" -ForegroundColor Green }

function Copy-Tree([string]$Source, [string]$Destination, [string[]]$ExcludeDirs = @(), [string[]]$ExcludeFiles = @()) {
    if (-not (Test-Path $Source)) { throw "Source folder not found: $Source" }
    if (-not (Test-Path $Destination)) { New-Item -ItemType Directory -Force -Path $Destination | Out-Null }
    $args = @($Source, $Destination, '/E', '/NFL', '/NDL', '/NJH', '/NJS', '/NP', '/R:1', '/W:1')
    if ($ExcludeDirs.Count -gt 0) { $args += '/XD'; $args += $ExcludeDirs }
    if ($ExcludeFiles.Count -gt 0) { $args += '/XF'; $args += $ExcludeFiles }
    & robocopy.exe @args | Out-Null
    if ($LASTEXITCODE -ge 8) { throw "Could not copy $Source to $Destination (robocopy exit $LASTEXITCODE)." }
    $global:LASTEXITCODE = 0
}

if (-not (Test-Path (Join-Path $Root 'artisan'))) { throw "Laravel app not found at $Root" }
if (-not (Test-Path (Join-Path $Root 'installer\bundle\INSTALL.bat'))) { throw "Installer templates not found under $Root\installer\bundle" }

if (Test-Path $bundleDir) {
    Step "Cleaning old bundle $bundleDir ..."
    Remove-Item $bundleDir -Recurse -Force
}
New-Item -ItemType Directory -Force -Path $bundleDir | Out-Null
New-Item -ItemType Directory -Force -Path $OutputDir | Out-Null

# ---------------------------------------------------------------------------
# 1. Application files (production whitelist; no tests, .env or private key)
# ---------------------------------------------------------------------------
Step 'Copying application files...'
$appOut = Join-Path $bundleDir 'app'
New-Item -ItemType Directory -Force -Path $appOut | Out-Null

foreach ($file in @('artisan', 'composer.json', 'composer.lock')) {
    $src = Join-Path $Root $file
    if (Test-Path $src) { Copy-Item $src (Join-Path $appOut $file) -Force }
}
Copy-Tree (Join-Path $Root 'app') (Join-Path $appOut 'app')
Copy-Tree (Join-Path $Root 'config') (Join-Path $appOut 'config')
Copy-Tree (Join-Path $Root 'database') (Join-Path $appOut 'database')
Copy-Tree (Join-Path $Root 'resources') (Join-Path $appOut 'resources')
Copy-Tree (Join-Path $Root 'routes') (Join-Path $appOut 'routes')
Copy-Tree (Join-Path $Root 'scripts') (Join-Path $appOut 'scripts')
Copy-Tree (Join-Path $Root 'vendor') (Join-Path $appOut 'vendor')
Copy-Tree (Join-Path $Root 'bootstrap') (Join-Path $appOut 'bootstrap') @((Join-Path $Root 'bootstrap\cache'))
Copy-Tree (Join-Path $Root 'public') (Join-Path $appOut 'public') @((Join-Path $Root 'public\uploads'))

# Never ship the operator-only license generator or local private keys/license files.
$operatorCommand = Join-Path $appOut 'app\Console\Commands\GenerateLicense.php'
if (Test-Path $operatorCommand) { Remove-Item $operatorCommand -Force }

# Clean Laravel writable directories (fresh install; no local logs or uploads).
foreach ($sub in @(
    'bootstrap\cache',
    'storage\app\public',
    'storage\framework\cache\data',
    'storage\framework\sessions',
    'storage\framework\views',
    'storage\logs',
    'public\uploads\attendance',
    'public\uploads\categories',
    'public\uploads\faces',
    'public\uploads\human_resource',
    'public\uploads\payments',
    'public\uploads\products',
    'public\uploads\settings'
)) {
    $p = Join-Path $appOut $sub
    if (Test-Path $p) { Remove-Item $p -Recurse -Force }
    New-Item -ItemType Directory -Force -Path $p | Out-Null
}
# Keep empty directories in zip archives.
foreach ($sub in @(
    'bootstrap\cache',
    'storage\app\public',
    'storage\framework\cache\data',
    'storage\framework\sessions',
    'storage\framework\views',
    'storage\logs',
    'public\uploads\attendance',
    'public\uploads\categories',
    'public\uploads\faces',
    'public\uploads\human_resource',
    'public\uploads\payments',
    'public\uploads\products',
    'public\uploads\settings'
)) {
    Set-Content -Path (Join-Path $appOut "$sub\.gitkeep") -Value '' -Encoding ASCII
}
Ok 'Application files ready.'

# ---------------------------------------------------------------------------
# 2. Portable PHP runtime
# ---------------------------------------------------------------------------
Step 'Copying portable PHP runtime...'
$phpSrc = Join-Path $XamppDir 'php'
$phpOut = Join-Path $bundleDir 'runtime\php'
if (-not (Test-Path (Join-Path $phpSrc 'php.exe'))) { throw "PHP not found at $phpSrc" }
$phpExcludeDirs = @(
    'docs', 'man', 'tests', 'pear', 'scripts', 'tmp', 'www', 'windowsXamppPhp',
    'cfg', 'dev', 'CompatInfo', 'data'
) | ForEach-Object { Join-Path $phpSrc $_ }
Copy-Tree $phpSrc $phpOut $phpExcludeDirs @(
    'php.ini', 'php.ini-development', 'php.ini-production',
    'phpdbg.exe', 'php8phpdbg.dll', 'php8embed.lib', 'news.txt', 'deplister.exe',
    'php-cgi.exe', 'pharcommand.phar'
)
Ok 'PHP runtime copied.'

# ---------------------------------------------------------------------------
# 3. Portable Apache runtime
# ---------------------------------------------------------------------------
Step 'Copying portable Apache runtime...'
$apacheSrc = Join-Path $XamppDir 'apache'
$apacheOut = Join-Path $bundleDir 'runtime\apache'
if (-not (Test-Path (Join-Path $apacheSrc 'bin\httpd.exe'))) { throw "Apache not found at $apacheSrc" }
Copy-Tree (Join-Path $apacheSrc 'bin') (Join-Path $apacheOut 'bin') @() @(
    'ab.exe', 'abs.exe', 'ApacheMonitor.exe', 'htcacheclean.exe', 'htdbm.exe',
    'htdigest.exe', 'htpasswd.exe', 'httxt2dbm.exe', 'logresolve.exe',
    'openssl.exe', 'pv.exe', 'wintty.exe', 'curl.exe', 'dbmmanage.pl'
)
Copy-Tree (Join-Path $apacheSrc 'modules') (Join-Path $apacheOut 'modules')
New-Item -ItemType Directory -Force -Path (Join-Path $apacheOut 'conf') | Out-Null
foreach ($confFile in @('mime.types', 'magic', 'openssl.cnf')) {
    $p = Join-Path $apacheSrc "conf\$confFile"
    if (Test-Path $p) { Copy-Item $p (Join-Path $apacheOut "conf\$confFile") -Force }
}
Ok 'Apache runtime copied.'

# ---------------------------------------------------------------------------
# 4. Portable MariaDB/MySQL runtime (no data directory)
# ---------------------------------------------------------------------------
Step 'Copying portable MySQL/MariaDB runtime...'
$mysqlSrc = Join-Path $XamppDir 'mysql'
$mysqlOut = Join-Path $bundleDir 'runtime\mysql'
$mysqlBinSrc = Join-Path $mysqlSrc 'bin'
$mysqlBinOut = Join-Path $mysqlOut 'bin'
New-Item -ItemType Directory -Force -Path $mysqlBinOut | Out-Null
$mysqlExes = @('mysqld.exe', 'mysql.exe', 'mysqladmin.exe', 'mysqldump.exe', 'mysql_install_db.exe', 'my_print_defaults.exe')
foreach ($exe in $mysqlExes) {
    $p = Join-Path $mysqlBinSrc $exe
    if (-not (Test-Path $p)) { throw "Required MySQL binary not found: $p" }
    Copy-Item $p (Join-Path $mysqlBinOut $exe) -Force
}
Get-ChildItem $mysqlBinSrc -Filter '*.dll' -File | ForEach-Object {
    Copy-Item $_.FullName (Join-Path $mysqlBinOut $_.Name) -Force
}
Copy-Tree (Join-Path $mysqlSrc 'share') (Join-Path $mysqlOut 'share')
Ok 'MySQL runtime copied.'

# ---------------------------------------------------------------------------
# 5. Installer scripts and templates
# ---------------------------------------------------------------------------
Step 'Copying installer scripts and templates...'
Copy-Tree (Join-Path $Root 'installer\bundle') $bundleDir
Set-Content -Path (Join-Path $bundleDir 'installer\version.txt') -Value $Version.Trim() -Encoding ASCII
$buildInfo = @(
    'Gupshup Restaurant Offline Bundle',
    "Bundle version: $Version",
    'Built: ' + (Get-Date).ToString('yyyy-MM-dd HH:mm:ss'),
    'Built from branch: feature/licensing',
    '',
    'Run INSTALL.bat to install. The installer automatically runs migrations and DatabaseSeeder.'
) -join "`r`n"
Set-Content -Path (Join-Path $bundleDir 'BUILD-INFO.txt') -Value $buildInfo -Encoding ASCII
Ok 'Installer scripts ready.'

# ---------------------------------------------------------------------------
# 6. Safety checks - never ship secrets or operator files
# ---------------------------------------------------------------------------
Step 'Verifying bundle safety...'
$forbidden = @()
$forbidden += Get-ChildItem $bundleDir -Recurse -Force -File -ErrorAction SilentlyContinue |
    Where-Object { $_.Name -in @('private.pem', '.env') -or $_.Name -like '*.lic' }
if (Test-Path (Join-Path $appOut 'tests')) { $forbidden += Get-Item (Join-Path $appOut 'tests') }
if (Test-Path (Join-Path $appOut 'storage\app\license-keys')) { $forbidden += Get-Item (Join-Path $appOut 'storage\app\license-keys') }
if (Test-Path (Join-Path $appOut 'storage\app\license')) { $forbidden += Get-Item (Join-Path $appOut 'storage\app\license') }
if ($forbidden.Count -gt 0) {
    throw "Forbidden files found in bundle: $($forbidden.FullName -join ', ')"
}
Ok 'Safety checks passed (no private key, no .env, no tests, no license files).'

$bundleSize = (Get-ChildItem $bundleDir -Recurse -File | Measure-Object Length -Sum).Sum
Write-Host ("Bundle folder: {0} ({1:N1} MB)" -f $bundleDir, ($bundleSize / 1MB))

if (-not $SkipZip) {
    Step 'Creating installer archive...'
    if (Test-Path $zipPath) { Remove-Item $zipPath -Force }
    Add-Type -AssemblyName System.IO.Compression.FileSystem
    # Store files at the archive root so Windows "Extract All" creates one
    # clean "Gupshup Restaurant" folder without nesting it twice.
    [System.IO.Compression.ZipFile]::CreateFromDirectory(
        $bundleDir,
        $zipPath,
        [System.IO.Compression.CompressionLevel]::Optimal,
        $false
    )
    $zipSize = (Get-Item $zipPath).Length
    Ok ("Archive created: {0} ({1:N1} MB)" -f $zipPath, ($zipSize / 1MB))
}
Write-Host ''
Ok 'Installer bundle build complete.'

param(
    [Parameter(Mandatory = $true)][string]$Version,
    [string]$BaseUrl = 'https://gupshup.prowave.pk/updates/desktop',
    [string]$ReleaseNotes = '',
    [switch]$FullInstallerRequired,
    [string]$Root = '',
    [string]$OutputDir = ''
)

$ErrorActionPreference = 'Stop'

$Version = $Version.Trim().TrimStart('v', 'V')
if ($Version -notmatch '^\d+\.\d+\.\d+(?:[-+][0-9A-Za-z.-]+)?$') {
    throw "Invalid semver version: $Version"
}

if ([string]::IsNullOrWhiteSpace($Root)) {
    $Root = [System.IO.Path]::GetFullPath((Join-Path $PSScriptRoot '..'))
} else {
    $Root = [System.IO.Path]::GetFullPath($Root)
}
if ([string]::IsNullOrWhiteSpace($OutputDir)) {
    $OutputDir = Join-Path $Root 'dist\updates'
}
$OutputDir = [System.IO.Path]::GetFullPath($OutputDir)

if (-not (Test-Path (Join-Path $Root 'artisan'))) { throw "Laravel app not found at $Root" }
if (-not (Test-Path (Join-Path $Root 'installer\bundle\installer\update.ps1'))) {
    throw "Updater script not found at $Root\installer\bundle\installer\update.ps1"
}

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

function Get-ChangelogSection([string]$ChangelogPath, [string]$TargetVersion) {
    if (-not (Test-Path $ChangelogPath)) { return '' }
    $lines = Get-Content -Path $ChangelogPath
    $inSection = $false
    $collected = New-Object System.Collections.Generic.List[string]
    $headerRegex = '^##\s+\[?' + [regex]::Escape($TargetVersion) + '\]?(?:\s|$|-)'
    foreach ($line in $lines) {
        if ($line -match '^##\s+') {
            if ($inSection) { break }
            if ($line -match $headerRegex) {
                $inSection = $true
                continue
            }
        } elseif ($inSection) {
            $collected.Add($line)
        }
    }
    return (($collected -join "`n").Trim())
}

if ([string]::IsNullOrWhiteSpace($ReleaseNotes)) {
    $ReleaseNotes = Get-ChangelogSection (Join-Path $Root 'CHANGELOG.md') $Version
}
if ([string]::IsNullOrWhiteSpace($ReleaseNotes)) {
    $ReleaseNotes = "Gupshup Restaurant update v$Version"
}

New-Item -ItemType Directory -Force -Path $OutputDir | Out-Null

$stagingDir = Join-Path ([System.IO.Path]::GetTempPath()) ("gupshup-pkg-" + [guid]::NewGuid().ToString('N').Substring(0, 8))
$appOut = Join-Path $stagingDir 'app'
$installerOut = Join-Path $stagingDir 'installer'
$zipName = "Gupshup-Restaurant-$Version.zip"
$zipPath = Join-Path $OutputDir $zipName
$manifestPath = Join-Path $OutputDir 'latest.json'

try {
    Step "Building update package v$Version..."
    New-Item -ItemType Directory -Force -Path $appOut | Out-Null
    New-Item -ItemType Directory -Force -Path $installerOut | Out-Null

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

    $operatorCommand = Join-Path $appOut 'app\Console\Commands\GenerateLicense.php'
    if (Test-Path $operatorCommand) { Remove-Item $operatorCommand -Force }

    # Clean bootstrap cache directory (keep empty dir)
    $bootCache = Join-Path $appOut 'bootstrap\cache'
    if (Test-Path $bootCache) { Remove-Item $bootCache -Recurse -Force }
    New-Item -ItemType Directory -Force -Path $bootCache | Out-Null
    Set-Content -Path (Join-Path $bootCache '.gitkeep') -Value '' -Encoding ASCII

    # Copy installer scripts/templates (never install.json)
    Copy-Tree (Join-Path $Root 'installer\bundle\installer') $installerOut @() @('install.json')
    Set-Content -Path (Join-Path $installerOut 'version.txt') -Value $Version -Encoding ASCII

    Step 'Verifying package safety...'
    $forbidden = @()
    $forbidden += Get-ChildItem $stagingDir -Recurse -Force -File -ErrorAction SilentlyContinue |
        Where-Object { $_.Name -in @('private.pem', '.env', 'install.json') -or $_.Name -like '*.lic' }
    if (Test-Path (Join-Path $appOut 'tests')) { $forbidden += Get-Item (Join-Path $appOut 'tests') }
    if (Test-Path (Join-Path $appOut 'storage')) { $forbidden += Get-Item (Join-Path $appOut 'storage') }
    if ($forbidden.Count -gt 0) {
        throw "Forbidden files found in update package: $($forbidden.FullName -join ', ')"
    }
    Ok 'Package safety checks passed.'

    Step "Creating update zip $zipPath..."
    if (Test-Path $zipPath) { Remove-Item $zipPath -Force }
    Add-Type -AssemblyName System.IO.Compression.FileSystem
    [System.IO.Compression.ZipFile]::CreateFromDirectory(
        $stagingDir,
        $zipPath,
        [System.IO.Compression.CompressionLevel]::Optimal,
        $false
    )

    $size = (Get-Item $zipPath).Length
    $sha256 = (Get-FileHash -Path $zipPath -Algorithm SHA256).Hash.ToLowerInvariant()
    $cleanBaseUrl = $BaseUrl.TrimEnd('/')
    $downloadUrl = "$cleanBaseUrl/$zipName"
    $releasedAt = (Get-Date).ToString('yyyy-MM-dd HH:mm:ss')

    $manifest = [ordered]@{
        version                 = $Version
        release_notes           = $ReleaseNotes
        changelog               = $ReleaseNotes
        download_url            = $downloadUrl
        sha256                  = $sha256
        size                    = $size
        full_installer_required = [bool]$FullInstallerRequired
        released_at             = $releasedAt
    }

    $utf8NoBom = New-Object System.Text.UTF8Encoding($false)
    [System.IO.File]::WriteAllText($manifestPath, ($manifest | ConvertTo-Json -Depth 4), $utf8NoBom)

    Ok ("Update package created: {0} ({1:N1} MB)" -f $zipPath, ($size / 1MB))
    Ok "Manifest written: $manifestPath"
    Write-Host "SHA-256: $sha256"
} finally {
    if (Test-Path $stagingDir) { Remove-Item $stagingDir -Recurse -Force -ErrorAction SilentlyContinue }
}

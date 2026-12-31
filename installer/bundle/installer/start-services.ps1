. (Join-Path $PSScriptRoot 'lib.ps1')
$root = Get-InstallRootFromScript $PSScriptRoot

try {
    $info = Read-InstallInfo $root
    Start-MySqlServer $root $info
    Start-ApacheServer $root $info
    exit 0
} catch {
    $log = Join-Path $root 'logs\launcher-error.log'
    try {
        $entry = "[" + (Get-Date).ToString('yyyy-MM-dd HH:mm:ss') + "] start-services: " + $_.Exception.Message + "`r`n"
        $dir = Split-Path $log -Parent
        if (-not (Test-Path $dir)) { New-Item -ItemType Directory -Force -Path $dir | Out-Null }
        Add-Content -Path $log -Value $entry -Encoding ASCII
    } catch {}
    exit 1
}

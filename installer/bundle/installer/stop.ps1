. (Join-Path $PSScriptRoot 'lib.ps1')
$root = Get-InstallRootFromScript $PSScriptRoot

try {
    $info = Read-InstallInfo $root
    Stop-ApacheServer $root $info
    Stop-MySqlServer $root $info
    exit 0
} catch {
    $log = Join-Path $root 'logs\launcher-error.log'
    try {
        $dir = Split-Path $log -Parent
        if (-not (Test-Path $dir)) { New-Item -ItemType Directory -Force -Path $dir | Out-Null }
        Add-Content -Path $log -Value ("[" + (Get-Date).ToString('yyyy-MM-dd HH:mm:ss') + "] stop: " + $_.Exception.Message) -Encoding ASCII
    } catch {}
    exit 1
}

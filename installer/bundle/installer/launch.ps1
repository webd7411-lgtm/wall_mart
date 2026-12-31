. (Join-Path $PSScriptRoot 'lib.ps1')
$root = Get-InstallRootFromScript $PSScriptRoot

try {
    $info = Read-InstallInfo $root
    Start-MySqlServer $root $info
    Start-ApacheServer $root $info
    $url = "http://127.0.0.1:$($info.web_port)"
    if (-not (Wait-HttpUp "$url/license" 45)) {
        throw "Gupshup Restaurant web server is not responding at $url"
    }

    $edgeCandidates = @()
    if (${env:ProgramFiles(x86)}) { $edgeCandidates += (Join-Path ${env:ProgramFiles(x86)} 'Microsoft\Edge\Application\msedge.exe') }
    if ($env:ProgramFiles) { $edgeCandidates += (Join-Path $env:ProgramFiles 'Microsoft\Edge\Application\msedge.exe') }
    $edge = $edgeCandidates | Where-Object { Test-Path $_ } | Select-Object -First 1
    if ($edge) {
        Start-Process -FilePath $edge -ArgumentList "--app=$url"
    } else {
        Start-Process $url
    }
    exit 0
} catch {
    $log = Join-Path $root 'logs\launcher-error.log'
    try {
        Write-TextFile $log ("[" + (Get-Date).ToString('yyyy-MM-dd HH:mm:ss') + "] " + $_.Exception.Message + "`r`n")
    } catch {}
    try {
        Add-Type -AssemblyName System.Windows.Forms
        [System.Windows.Forms.MessageBox]::Show("Gupshup Restaurant could not start.`r`n`r`n" + $_.Exception.Message + "`r`n`r`nSee: " + $log, 'Gupshup Restaurant', 'OK', 'Error') | Out-Null
    } catch {}
    exit 1
}

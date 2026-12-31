$ErrorActionPreference = 'Stop'

try {
    $printers = @()
    $items = Get-CimInstance Win32_Printer -ErrorAction Stop | Sort-Object Name
    foreach ($p in $items) {
        $printers += [pscustomobject]@{
            name       = [string]$p.Name
            is_default = [bool]$p.Default
            status     = [string]$p.PrinterStatus
            shared     = [bool]$p.Shared
        }
    }
    $json = ConvertTo-Json -InputObject $printers -Depth 3 -Compress
    if ([string]::IsNullOrWhiteSpace($json)) { $json = '[]' }
    Write-Output $json
    exit 0
} catch {
    $err = @{ error = $_.Exception.Message } | ConvertTo-Json -Compress
    Write-Output $err
    exit 1
}

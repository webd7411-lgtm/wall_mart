param(
    [Parameter(Mandatory = $true)][string]$Printer,
    [Parameter(Mandatory = $true)][string]$File
)

$ErrorActionPreference = 'Stop'

if ([string]::IsNullOrWhiteSpace($Printer)) {
    Write-Output '{"success":false,"error":"Printer name is empty."}'
    exit 1
}
if (-not (Test-Path -LiteralPath $File)) {
    Write-Output '{"success":false,"error":"Print data file not found."}'
    exit 1
}

try {
    if (-not ('GupshupRawPrinter' -as [type])) {
        Add-Type -TypeDefinition @"
using System;
using System.IO;
using System.Runtime.InteropServices;

public static class GupshupRawPrinter
{
    [StructLayout(LayoutKind.Sequential, CharSet = CharSet.Unicode)]
    private struct DOCINFO
    {
        [MarshalAs(UnmanagedType.LPWStr)] public string pDocName;
        [MarshalAs(UnmanagedType.LPWStr)] public string pOutputFile;
        [MarshalAs(UnmanagedType.LPWStr)] public string pDataType;
    }

    [DllImport("winspool.drv", EntryPoint = "OpenPrinterW", CharSet = CharSet.Unicode, SetLastError = true)]
    private static extern bool OpenPrinter(string src, out IntPtr hPrinter, IntPtr pd);

    [DllImport("winspool.drv", EntryPoint = "ClosePrinter", SetLastError = true)]
    private static extern bool ClosePrinter(IntPtr hPrinter);

    [DllImport("winspool.drv", EntryPoint = "StartDocPrinterW", CharSet = CharSet.Unicode, SetLastError = true)]
    private static extern bool StartDocPrinter(IntPtr hPrinter, int level, ref DOCINFO di);

    [DllImport("winspool.drv", EntryPoint = "EndDocPrinter", SetLastError = true)]
    private static extern bool EndDocPrinter(IntPtr hPrinter);

    [DllImport("winspool.drv", EntryPoint = "StartPagePrinter", SetLastError = true)]
    private static extern bool StartPagePrinter(IntPtr hPrinter);

    [DllImport("winspool.drv", EntryPoint = "EndPagePrinter", SetLastError = true)]
    private static extern bool EndPagePrinter(IntPtr hPrinter);

    [DllImport("winspool.drv", EntryPoint = "WritePrinter", SetLastError = true)]
    private static extern bool WritePrinter(IntPtr hPrinter, IntPtr pBytes, int dwCount, out int dwWritten);

    public static bool SendFile(string printerName, string filePath)
    {
        IntPtr hPrinter = IntPtr.Zero;
        if (!OpenPrinter(printerName, out hPrinter, IntPtr.Zero))
        {
            throw new Exception("Printer not found or spooler rejected: " + printerName);
        }

        bool docStarted = false;
        bool pageStarted = false;
        try
        {
            DOCINFO di = new DOCINFO();
            di.pDocName = "KOT";
            di.pDataType = "RAW";

            if (!StartDocPrinter(hPrinter, 1, ref di))
            {
                throw new Exception("Could not start print job for: " + printerName);
            }
            docStarted = true;

            if (!StartPagePrinter(hPrinter))
            {
                throw new Exception("Could not start print page for: " + printerName);
            }
            pageStarted = true;

            byte[] bytes = File.ReadAllBytes(filePath);
            int offset = 0;
            while (offset < bytes.Length)
            {
                int chunk = Math.Min(4096, bytes.Length - offset);
                IntPtr ptr = Marshal.AllocHGlobal(chunk);
                try
                {
                    Marshal.Copy(bytes, offset, ptr, chunk);
                    int written = 0;
                    if (!WritePrinter(hPrinter, ptr, chunk, out written) || written <= 0)
                    {
                        throw new Exception("Print spooler rejected data for: " + printerName);
                    }
                    offset += written;
                }
                finally
                {
                    Marshal.FreeHGlobal(ptr);
                }
            }

            return true;
        }
        finally
        {
            if (pageStarted) { EndPagePrinter(hPrinter); }
            if (docStarted) { EndDocPrinter(hPrinter); }
            ClosePrinter(hPrinter);
        }
    }
}
"@
    }

    $ok = [GupshupRawPrinter]::SendFile($Printer, (Resolve-Path -LiteralPath $File).Path)
    if (-not $ok) {
        throw "Could not queue print job for printer '$Printer'."
    }

    Write-Output '{"success":true}'
    exit 0
} catch {
    $msg = $_.Exception.Message
    if ($_.Exception.InnerException) { $msg = $_.Exception.InnerException.Message }
    $payload = @{ success = $false; error = $msg } | ConvertTo-Json -Compress
    Write-Output $payload
    exit 1
}

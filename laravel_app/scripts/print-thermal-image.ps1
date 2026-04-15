param(
    [Parameter(Mandatory = $true)]
    [string] $ImagePath,

    [Parameter(Mandatory = $true)]
    [string] $PrinterName,

    [Parameter(Mandatory = $true)]
    [int] $PaperWidthMm
)

$ErrorActionPreference = 'Stop'

function Normalize-PrinterName {
    param(
        [string] $Value
    )

    if ([string]::IsNullOrWhiteSpace($Value)) {
        return ''
    }

    return ($Value.Trim() -replace '/', '\\')
}

function Get-PrinterComparableKey {
    param(
        [string] $Value
    )

    return (Normalize-PrinterName -Value $Value).ToLowerInvariant()
}

function Get-PrinterLeafName {
    param(
        [string] $Value
    )

    $normalized = Normalize-PrinterName -Value $Value
    if ($normalized -match '^\\\\[^\\]+\\(.+)$') {
        return $matches[1].ToLowerInvariant()
    }

    if ($normalized -match '^(.*) on ([^\\]+)$') {
        return $matches[1].Trim().ToLowerInvariant()
    }

    return $normalized.ToLowerInvariant()
}

function Get-InstalledPrinterRecords {
    $records = @()

    try {
        $records = @(Get-CimInstance -ClassName Win32_Printer -ErrorAction Stop | ForEach-Object {
            $systemName = if ($_.PSObject.Properties.Match('SystemName').Count -gt 0) { [string] $_.SystemName } else { '' }
            $shareName = if ($_.PSObject.Properties.Match('ShareName').Count -gt 0) { [string] $_.ShareName } else { '' }
            $portName = if ($_.PSObject.Properties.Match('PortName').Count -gt 0) { [string] $_.PortName } else { '' }
            [PSCustomObject]@{
                Name = [string] $_.Name
                ShareName = $shareName
                SystemName = $systemName
                PortName = $portName
                Network = [bool] $_.Network
                Shared = [bool] $_.Shared
            }
        })
    } catch {
        $records = @()
    }

    if ($records.Count -gt 0) {
        return $records
    }

    try {
        return @([System.Drawing.Printing.PrinterSettings]::InstalledPrinters | ForEach-Object {
            [PSCustomObject]@{
                Name = [string] $_
                ShareName = ''
                SystemName = ''
                PortName = ''
                Network = $false
                Shared = $false
            }
        })
    } catch {
        return @()
    }
}

function Get-PrinterAliases {
    param(
        [Parameter(Mandatory = $true)]
        [object] $Printer
    )

    $aliases = New-Object System.Collections.Generic.List[string]
    $candidates = @(
        [string] $Printer.Name,
        [string] $Printer.ShareName,
        [string] $Printer.PortName
    )

    if (-not [string]::IsNullOrWhiteSpace($Printer.SystemName) -and -not [string]::IsNullOrWhiteSpace($Printer.ShareName)) {
        $systemName = [string] $Printer.SystemName
        if ($systemName -match '^\\\\') {
            $systemName = $systemName.TrimStart('\')
        }
        $candidates += "\\$systemName\$($Printer.ShareName)"
    }

    foreach ($candidate in $candidates) {
        if ([string]::IsNullOrWhiteSpace($candidate)) {
            continue
        }
        $normalized = Normalize-PrinterName -Value $candidate
        if (-not [string]::IsNullOrWhiteSpace($normalized) -and -not $aliases.Contains($normalized)) {
            $aliases.Add($normalized)
        }
    }

    return @($aliases)
}

function Connect-NetworkPrinter {
    param(
        [Parameter(Mandatory = $true)]
        [string] $ConnectionName
    )

    $normalized = Normalize-PrinterName -Value $ConnectionName
    if ($normalized -notmatch '^\\\\[^\\]+\\[^\\]+$') {
        return $false
    }

    try {
        Add-Printer -ConnectionName $normalized -ErrorAction Stop | Out-Null
        Start-Sleep -Milliseconds 500
        return $true
    } catch {
        try {
            $arguments = "printui.dll,PrintUIEntry /in /n `"$normalized`""
            $process = Start-Process -FilePath 'rundll32.exe' -ArgumentList $arguments -WindowStyle Hidden -Wait -PassThru -ErrorAction Stop
            Start-Sleep -Milliseconds 500
            return $process.ExitCode -eq 0
        } catch {
            return $false
        }
    }
}

function Resolve-InstalledPrinterName {
    param(
        [Parameter(Mandatory = $true)]
        [string] $RequestedName
    )

    $requested = Normalize-PrinterName -Value $RequestedName
    if ([string]::IsNullOrWhiteSpace($requested)) {
        throw 'No se recibio un nombre de impresora valido.'
    }

    $requestedKey = Get-PrinterComparableKey -Value $requested
    $requestedLeaf = Get-PrinterLeafName -Value $requested

    $matchPrinter = {
        param($printers)

        foreach ($printer in $printers) {
            foreach ($alias in (Get-PrinterAliases -Printer $printer)) {
                if ((Get-PrinterComparableKey -Value $alias) -eq $requestedKey) {
                    return [string] $printer.Name
                }
            }
        }

        foreach ($printer in $printers) {
            foreach ($alias in (Get-PrinterAliases -Printer $printer)) {
                if ((Get-PrinterLeafName -Value $alias) -eq $requestedLeaf) {
                    return [string] $printer.Name
                }
            }
        }

        return $null
    }

    $printers = @(Get-InstalledPrinterRecords)
    $resolved = & $matchPrinter $printers
    if (-not [string]::IsNullOrWhiteSpace($resolved)) {
        return $resolved
    }

    if ($requested -match '^\\\\[^\\]+\\[^\\]+$' -and (Connect-NetworkPrinter -ConnectionName $requested)) {
        $printers = @(Get-InstalledPrinterRecords)
        $resolved = & $matchPrinter $printers
        if (-not [string]::IsNullOrWhiteSpace($resolved)) {
            return $resolved
        }
    }

    $available = @($printers | ForEach-Object { [string] $_.Name } | Where-Object { -not [string]::IsNullOrWhiteSpace($_) } | Sort-Object -Unique)
    $availableList = if ($available.Count -gt 0) {
        $available -join ', '
    } else {
        'sin colas detectadas'
    }

    throw "La impresora '$RequestedName' no esta disponible en Windows. Colas detectadas: $availableList"
}

if (-not (Test-Path -LiteralPath $ImagePath)) {
    throw "No existe la imagen a imprimir: $ImagePath"
}

Add-Type -AssemblyName System.Drawing

$image = [System.Drawing.Image]::FromFile($ImagePath)
$bitmap = New-Object System.Drawing.Bitmap($image)
$bitmap.SetResolution(203, 203)
$script:ThermalTicketImage = $image
$script:ThermalTicketBitmap = $bitmap

try {
    $printDocument = New-Object System.Drawing.Printing.PrintDocument
    $printDocument.PrinterSettings = New-Object System.Drawing.Printing.PrinterSettings
    $resolvedPrinterName = Resolve-InstalledPrinterName -RequestedName $PrinterName
    $printDocument.PrinterSettings.PrinterName = $resolvedPrinterName

    if (-not $printDocument.PrinterSettings.IsValid) {
        throw "La cola '$resolvedPrinterName' no acepto el trabajo de impresion en Windows."
    }

    $widthHundredths = [Math]::Max(100, [int][Math]::Round(($PaperWidthMm / 25.4) * 100))
    $heightHundredths = [Math]::Max(100, [int][Math]::Round(($bitmap.Height / [double]$bitmap.Width) * $widthHundredths))

    $paperSize = New-Object System.Drawing.Printing.PaperSize('ThermalTicket', $widthHundredths, $heightHundredths)
    $printDocument.DefaultPageSettings.PaperSize = $paperSize
    $printDocument.DefaultPageSettings.Margins = New-Object System.Drawing.Printing.Margins(0, 0, 0, 0)
    $printDocument.OriginAtMargins = $false
    $printDocument.DefaultPageSettings.Landscape = $false
    $printDocument.DocumentName = 'ThermalTicket'
    $printDocument.PrintController = New-Object System.Drawing.Printing.StandardPrintController

    $handler = [System.Drawing.Printing.PrintPageEventHandler]{
        param(
            [object] $sender,
            [System.Drawing.Printing.PrintPageEventArgs] $eventArgs
        )

        $graphics = $eventArgs.Graphics
        if ($null -eq $graphics) {
            throw 'Windows no entrego un contexto grafico valido para la impresion del ticket.'
        }

        $ticketImage = $script:ThermalTicketBitmap
        if ($null -eq $ticketImage) {
            throw 'No se pudo conservar la imagen raster del ticket al entrar al evento de impresion.'
        }

        $graphics.Clear([System.Drawing.Color]::White)
        $graphics.CompositingMode = [System.Drawing.Drawing2D.CompositingMode]::SourceCopy
        $graphics.CompositingQuality = [System.Drawing.Drawing2D.CompositingQuality]::HighSpeed
        $graphics.InterpolationMode = [System.Drawing.Drawing2D.InterpolationMode]::NearestNeighbor
        $graphics.PixelOffsetMode = [System.Drawing.Drawing2D.PixelOffsetMode]::Half
        $graphics.SmoothingMode = [System.Drawing.Drawing2D.SmoothingMode]::None
        try {
            $graphics.TextContrast = 12
            $graphics.TextRenderingHint = [System.Drawing.Text.TextRenderingHint]::SingleBitPerPixelGridFit
        } catch {
            # Algunas colas GDI no exponen estas propiedades.
        }

        $bounds = $eventArgs.MarginBounds
        if ($null -eq $bounds -or $bounds.Width -le 0 -or $bounds.Height -le 0) {
            $bounds = $eventArgs.PageBounds
        }
        if ($null -eq $bounds -or $bounds.Width -le 0 -or $bounds.Height -le 0) {
            $bounds = New-Object System.Drawing.Rectangle(0, 0, $ticketImage.Width, $ticketImage.Height)
        }

        $target = New-Object System.Drawing.Rectangle($bounds.X, $bounds.Y, $bounds.Width, $bounds.Height)
        $graphics.DrawImage($ticketImage, $target)
        $eventArgs.HasMorePages = $false
    }.GetNewClosure()

    $printDocument.add_PrintPage($handler)
    try {
        $printDocument.Print()
    } finally {
        $printDocument.remove_PrintPage($handler)
        $printDocument.Dispose()
    }

    Write-Output 'OK'
} finally {
    if ($null -ne $bitmap) {
        $bitmap.Dispose()
    }
    $script:ThermalTicketImage = $null
    $script:ThermalTicketBitmap = $null
    $image.Dispose()
}

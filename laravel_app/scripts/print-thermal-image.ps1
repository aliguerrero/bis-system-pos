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

function Resolve-ScalarInt {
    param(
        $Value,
        [int] $Default = 0
    )

    if ($null -eq $Value) {
        return $Default
    }

    if ($Value -is [System.Array]) {
        if ($Value.Count -le 0) {
            return $Default
        }

        return Resolve-ScalarInt -Value $Value[0] -Default $Default
    }

    try {
        return [int] $Value
    } catch {
        return $Default
    }
}

function New-Rectangle {
    param(
        [int] $X,
        [int] $Y,
        [int] $Width,
        [int] $Height
    )

    $safeWidth = [Math]::Max(1, $Width)
    $safeHeight = [Math]::Max(1, $Height)

    return [System.Drawing.Rectangle]::FromLTRB(
        $X,
        $Y,
        $X + $safeWidth,
        $Y + $safeHeight
    )
}

function Resolve-RectangleValue {
    param(
        $Value,
        [int] $FallbackWidth,
        [int] $FallbackHeight
    )

    if ($Value -is [System.Array]) {
        foreach ($candidate in $Value) {
            if ($candidate -is [System.Drawing.Rectangle]) {
                return $candidate
            }
            if ($candidate -is [System.Drawing.RectangleF]) {
                return [System.Drawing.Rectangle]::Round($candidate)
            }
        }

        if ($Value.Count -gt 0) {
            $Value = $Value[0]
        }
    }

    if ($Value -is [System.Drawing.Rectangle]) {
        return $Value
    }

    if ($Value -is [System.Drawing.RectangleF]) {
        return [System.Drawing.Rectangle]::Round($Value)
    }

    return New-Rectangle -X 0 -Y 0 -Width $FallbackWidth -Height $FallbackHeight
}

function New-PaddedBitmap {
    param(
        [Parameter(Mandatory = $true)]
        [System.Drawing.Bitmap] $SourceBitmap,

        [double] $PadMmLeft = 0.0,
        [double] $PadMmRight = 0.0,
        [double] $PadMmTop = 0.0,
        [double] $PadMmBottom = 0.0
    )

    if ($null -eq $SourceBitmap) {
        return $null
    }

    $dpiX = if ($SourceBitmap.HorizontalResolution -gt 0) { [double] $SourceBitmap.HorizontalResolution } else { 203.0 }
    $dpiY = if ($SourceBitmap.VerticalResolution -gt 0) { [double] $SourceBitmap.VerticalResolution } else { 203.0 }
    $padLeft = [Math]::Max(0, [int][Math]::Round(($PadMmLeft / 25.4) * $dpiX))
    $padRight = [Math]::Max(0, [int][Math]::Round(($PadMmRight / 25.4) * $dpiX))
    $padTop = [Math]::Max(0, [int][Math]::Round(($PadMmTop / 25.4) * $dpiY))
    $padBottom = [Math]::Max(0, [int][Math]::Round(($PadMmBottom / 25.4) * $dpiY))

    if ($padLeft -le 0 -and $padRight -le 0 -and $padTop -le 0 -and $padBottom -le 0) {
        return $null
    }

    $targetWidth = [Math]::Max(1, $SourceBitmap.Width + $padLeft + $padRight)
    $targetHeight = [Math]::Max(1, $SourceBitmap.Height + $padTop + $padBottom)
    $padded = New-Object System.Drawing.Bitmap($targetWidth, $targetHeight)
    $padded.SetResolution($dpiX, $dpiY)

    $graphics = [System.Drawing.Graphics]::FromImage($padded)
    try {
        $graphics.Clear([System.Drawing.Color]::White)
        $graphics.CompositingMode = [System.Drawing.Drawing2D.CompositingMode]::SourceCopy
        $graphics.CompositingQuality = [System.Drawing.Drawing2D.CompositingQuality]::HighSpeed
        $graphics.InterpolationMode = [System.Drawing.Drawing2D.InterpolationMode]::NearestNeighbor
        $graphics.PixelOffsetMode = [System.Drawing.Drawing2D.PixelOffsetMode]::Half
        $graphics.SmoothingMode = [System.Drawing.Drawing2D.SmoothingMode]::None
        $graphics.DrawImageUnscaled($SourceBitmap, $padLeft, $padTop)
    } finally {
        $graphics.Dispose()
    }

    return $padded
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
$paddedBitmap = $null
$internalPadMmLeft = if ($PaperWidthMm -ge 80) { 0.75 } else { 0.60 }
$internalPadMmRight = if ($PaperWidthMm -ge 80) { 0.75 } else { 0.60 }
$internalPadMmTop = if ($PaperWidthMm -ge 80) { 0.22 } else { 0.18 }
$internalPadMmBottom = if ($PaperWidthMm -ge 80) { 9.00 } else { 8.00 }
$paddedBitmap = New-PaddedBitmap `
    -SourceBitmap $bitmap `
    -PadMmLeft $internalPadMmLeft `
    -PadMmRight $internalPadMmRight `
    -PadMmTop $internalPadMmTop `
    -PadMmBottom $internalPadMmBottom
$script:ThermalTicketImage = $image
$script:ThermalTicketBitmap = if ($null -ne $paddedBitmap) { $paddedBitmap } else { $bitmap }
$script:ThermalPaperWidthMm = $PaperWidthMm

try {
    $printDocument = New-Object System.Drawing.Printing.PrintDocument
    $printDocument.PrinterSettings = New-Object System.Drawing.Printing.PrinterSettings
    $resolvedPrinterName = Resolve-InstalledPrinterName -RequestedName $PrinterName
    $printDocument.PrinterSettings.PrinterName = $resolvedPrinterName

    if (-not $printDocument.PrinterSettings.IsValid) {
        throw "La cola '$resolvedPrinterName' no acepto el trabajo de impresion en Windows."
    }

    $widthHundredths = [Math]::Max(100, [int][Math]::Round(($PaperWidthMm / 25.4) * 100))
    $printBitmap = if ($null -ne $script:ThermalTicketBitmap) { $script:ThermalTicketBitmap } else { $bitmap }
    $heightHundredths = [Math]::Max(100, [int][Math]::Round(($printBitmap.Height / [double]$printBitmap.Width) * $widthHundredths))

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

        $pageBounds = Resolve-RectangleValue -Value $eventArgs.PageBounds -FallbackWidth $ticketImage.Width -FallbackHeight $ticketImage.Height
        if ($null -eq $pageBounds -or (Resolve-ScalarInt -Value $pageBounds.Width) -le 0 -or (Resolve-ScalarInt -Value $pageBounds.Height) -le 0) {
            $pageBounds = New-Rectangle -X 0 -Y 0 -Width $ticketImage.Width -Height $ticketImage.Height
        }

        $clipBounds = Resolve-RectangleValue -Value $graphics.VisibleClipBounds -FallbackWidth $pageBounds.Width -FallbackHeight $pageBounds.Height
        $bounds = $pageBounds
        if ($null -ne $clipBounds -and (Resolve-ScalarInt -Value $clipBounds.Width) -gt 0 -and (Resolve-ScalarInt -Value $clipBounds.Height) -gt 0) {
            $intersected = [System.Drawing.Rectangle]::Intersect($pageBounds, $clipBounds)
            if ((Resolve-ScalarInt -Value $intersected.Width) -gt 0 -and (Resolve-ScalarInt -Value $intersected.Height) -gt 0) {
                $bounds = $intersected
            } else {
                $bounds = $clipBounds
            }
        }
        if ($null -eq $bounds -or (Resolve-ScalarInt -Value $bounds.Width) -le 0 -or (Resolve-ScalarInt -Value $bounds.Height) -le 0) {
            $bounds = New-Rectangle -X 0 -Y 0 -Width $ticketImage.Width -Height $ticketImage.Height
        }

        $paperWidthForInset = [double] $script:ThermalPaperWidthMm
        if ($paperWidthForInset -ge 80) {
            $safeInsetMmLeft = 0.45
            $safeInsetMmRight = 0.45
            $safeInsetMmTop = 0.12
            $safeInsetMmBottom = 0.55
        } else {
            $safeInsetMmLeft = 0.35
            $safeInsetMmRight = 0.35
            $safeInsetMmTop = 0.10
            $safeInsetMmBottom = 0.45
        }

        $safeInsetLeft = [Math]::Max(1, [int][Math]::Round(($safeInsetMmLeft / 25.4) * $graphics.DpiX))
        $safeInsetRight = [Math]::Max(1, [int][Math]::Round(($safeInsetMmRight / 25.4) * $graphics.DpiX))
        $safeInsetTop = [Math]::Max(0, [int][Math]::Round(($safeInsetMmTop / 25.4) * $graphics.DpiY))
        $safeInsetBottom = [Math]::Max(1, [int][Math]::Round(($safeInsetMmBottom / 25.4) * $graphics.DpiY))
        $boundsX = Resolve-ScalarInt -Value $bounds.X
        $boundsY = Resolve-ScalarInt -Value $bounds.Y
        $boundsWidth = Resolve-ScalarInt -Value $bounds.Width -Default $ticketImage.Width
        $boundsHeight = Resolve-ScalarInt -Value $bounds.Height -Default $ticketImage.Height

        if ($boundsWidth - $safeInsetLeft - $safeInsetRight -gt 0 -and $boundsHeight - $safeInsetTop - $safeInsetBottom -gt 0) {
            $bounds = New-Rectangle `
                -X ($boundsX + $safeInsetLeft) `
                -Y ($boundsY + $safeInsetTop) `
                -Width ($boundsWidth - $safeInsetLeft - $safeInsetRight) `
                -Height ($boundsHeight - $safeInsetTop - $safeInsetBottom)
            $boundsX = Resolve-ScalarInt -Value $bounds.X
            $boundsY = Resolve-ScalarInt -Value $bounds.Y
            $boundsWidth = Resolve-ScalarInt -Value $bounds.Width -Default $ticketImage.Width
            $boundsHeight = Resolve-ScalarInt -Value $bounds.Height -Default $ticketImage.Height
        }

        $widthScale = $boundsWidth / [double] $ticketImage.Width
        $heightScale = $boundsHeight / [double] $ticketImage.Height
        $fitScale = [Math]::Min($widthScale, $heightScale)
        if ($fitScale -le 0) {
            $fitScale = 1.0
        }

        $targetWidth = [Math]::Max(1, [int][Math]::Round($ticketImage.Width * $fitScale))
        $targetHeight = [Math]::Max(1, [int][Math]::Round($ticketImage.Height * $fitScale))
        $targetX = $boundsX + [Math]::Max(0, [int][Math]::Floor(($boundsWidth - $targetWidth) / 2))
        $targetY = $boundsY

        $target = New-Rectangle -X $targetX -Y $targetY -Width $targetWidth -Height $targetHeight
        $graphics.DrawImage(
            $ticketImage,
            $target,
            0,
            0,
            $ticketImage.Width,
            $ticketImage.Height,
            [System.Drawing.GraphicsUnit]::Pixel
        )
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
    if ($null -ne $paddedBitmap) {
        $paddedBitmap.Dispose()
    }
    if ($null -ne $bitmap) {
        $bitmap.Dispose()
    }
    $script:ThermalTicketImage = $null
    $script:ThermalTicketBitmap = $null
    $script:ThermalPaperWidthMm = $null
    $image.Dispose()
}

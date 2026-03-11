param(
    [Parameter(Mandatory = $true)]
    [string] $ImagePath,

    [Parameter(Mandatory = $true)]
    [string] $PrinterName,

    [Parameter(Mandatory = $true)]
    [int] $PaperWidthMm
)

$ErrorActionPreference = 'Stop'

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
    $printDocument.PrinterSettings.PrinterName = $PrinterName

    if (-not $printDocument.PrinterSettings.IsValid) {
        throw "La impresora '$PrinterName' no esta disponible en Windows."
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

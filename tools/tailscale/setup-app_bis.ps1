param(
    [string]$TailscaleExe = "$env:ProgramFiles\Tailscale\tailscale.exe",
    [switch]$ResetPort80
)

$ErrorActionPreference = "Stop"

if (-not (Test-Path -Path $TailscaleExe)) {
    throw "No se encontro tailscale.exe en: $TailscaleExe"
}

if ($ResetPort80.IsPresent) {
    & $TailscaleExe serve --http=80 off | Out-Null
}

# Publica Apache local para mantener rutas existentes.
& $TailscaleExe serve --bg --http=80 http://localhost:80 | Out-Null

# Mantiene ruta historica existente.
& $TailscaleExe serve --bg --http=80 --set-path /app_metro http://localhost:80 | Out-Null

# Publica esta app Laravel en su path real de public.
& $TailscaleExe serve --bg --http=80 --set-path /app_bis/laravel_app/public http://localhost:80/app_bis/laravel_app/public | Out-Null

Write-Host "Configuracion Tailscale aplicada."
& $TailscaleExe serve status


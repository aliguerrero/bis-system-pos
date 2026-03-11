param(
    [Parameter(Mandatory = $false)]
    [string]$DumpPath = 'd:\Users\Ali Guerrero\Downloads\app_facturacion (3).sql',

    [Parameter(Mandatory = $false)]
    [string]$DatabaseName = 'app_facturacion',

    [Parameter(Mandatory = $false)]
    [string]$MySqlExe = 'c:\xampp\mysql\bin\mysql.exe',

    [Parameter(Mandatory = $false)]
    [string]$MySqlUser = 'root'
)

$ErrorActionPreference = 'Stop'

if (-not (Test-Path $MySqlExe)) {
    throw "No se encontro mysql.exe en: $MySqlExe"
}

if (-not (Test-Path $DumpPath)) {
    throw "No se encontro el dump SQL en: $DumpPath"
}

$scriptDir = Split-Path -Parent $MyInvocation.MyCommand.Path
$patchFiles = Get-ChildItem -Path $scriptDir -Filter '*.sql' -File | Sort-Object Name

if (-not $patchFiles -or $patchFiles.Count -eq 0) {
    throw "No se encontraron parches SQL en: $scriptDir"
}

Write-Host "[1/3] Recreando base de datos $DatabaseName..."
& $MySqlExe -u $MySqlUser -e "DROP DATABASE IF EXISTS $DatabaseName; CREATE DATABASE $DatabaseName CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

Write-Host "[2/3] Importando dump base..."
Get-Content -Raw $DumpPath | & $MySqlExe -u $MySqlUser $DatabaseName

Write-Host "[3/3] Aplicando parches SQL..."
foreach ($patch in $patchFiles) {
    Write-Host ("  - Aplicando {0}" -f $patch.Name)
    Get-Content -Raw $patch.FullName | & $MySqlExe -u $MySqlUser $DatabaseName
}

Write-Host "Proceso completado para la base: $DatabaseName"

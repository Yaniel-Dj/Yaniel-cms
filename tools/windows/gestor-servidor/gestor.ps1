$configPath = Join-Path $PSScriptRoot '..\config.local.ps1'
if (-not (Test-Path -LiteralPath $configPath)) { throw 'Falta tools\windows\config.local.ps1. Copia config.example.ps1 y complétalo.' }
. $configPath
$mysqlConfig = Join-Path $PSScriptRoot '..\mysql.cnf'
if (-not (Test-Path -LiteralPath $mysqlConfig)) { throw 'Falta tools\windows\mysql.cnf. Copia mysql.cnf.example y complétalo.' }
foreach ($key in @('Auth','World','MySqlDump','Bases','Copias','SoapUrl','SoapUri','SoapUser','SoapPass')) {
  if (-not $Cfg.ContainsKey($key) -or [string]::IsNullOrWhiteSpace([string]$Cfg[$key])) { throw "Configuración incompleta: $key" }
}
New-Item -ItemType Directory -Force -Path $Cfg.Copias | Out-Null
$log = Join-Path $PSScriptRoot 'gestor.log'
$caidas = @{}
$hechoCopia = ''
$hechoReinicio = ''

function Log($t) { "$(Get-Date -Format 'yyyy-MM-dd HH:mm:ss')  $t" | Tee-Object -FilePath $log -Append }

function Vigilar($exe) {
  if (-not (Test-Path -LiteralPath $exe)) { Log "ERROR: no existe el ejecutable $exe"; return }
  $nombre = [IO.Path]::GetFileNameWithoutExtension($exe)
  if (Get-Process -Name $nombre -ErrorAction SilentlyContinue) { return }
  $recientes = @($caidas[$nombre] | Where-Object { $_ -and $_ -gt (Get-Date).AddMinutes(-10) })
  if ($recientes.Count -ge 5) { return }
  $caidas[$nombre] = $recientes + (Get-Date)
  try {
    Start-Process -FilePath $exe -WorkingDirectory (Split-Path $exe) -ErrorAction Stop
    Log "Iniciado $nombre"
    if ($recientes.Count -eq 4) { Log "AVISO: $nombre falla repetidamente; revisa su log" }
  } catch { Log ('ERROR al iniciar ' + $nombre + ': ' + $_) }
}

function Copiar {
  $ok = $true
  foreach ($base in $Cfg.Bases) {
    if ($base -notmatch '^[A-Za-z0-9_]+$') { Log "ERROR: nombre de base no válido: $base"; $ok = $false; continue }
    $archivo = Join-Path $Cfg.Copias ($base + '_' + (Get-Date -Format 'yyyyMMdd_HHmm') + '.sql')
    & $Cfg.MySqlDump "--defaults-extra-file=$mysqlConfig" --single-transaction --routines "--result-file=$archivo" $base
    if ($LASTEXITCODE -eq 0) { Log "Copia OK: $archivo" }
    else { $ok = $false; Remove-Item $archivo -ErrorAction SilentlyContinue; Log "ERROR en la copia de $base" }
  }
  if ($ok) {
    Get-ChildItem $Cfg.Copias -Filter '*.sql' |
      Where-Object { $_.LastWriteTime -lt (Get-Date).AddDays(-([int]$Cfg.DiasGuardar)) } | Remove-Item
  }
}

function Soap($comando) {
  $safeCommand = [Security.SecurityElement]::Escape([string]$comando)
  $safeUri = [Security.SecurityElement]::Escape([string]$Cfg.SoapUri)
  $xml = '<?xml version="1.0" encoding="utf-8"?><SOAP-ENV:Envelope xmlns:SOAP-ENV="http://schemas.xmlsoap.org/soap/envelope/" xmlns:ns1="' + $safeUri + '"><SOAP-ENV:Body><ns1:executeCommand><command>' + $safeCommand + '</command></ns1:executeCommand></SOAP-ENV:Body></SOAP-ENV:Envelope>'
  $basic = [Convert]::ToBase64String([Text.Encoding]::ASCII.GetBytes("$($Cfg.SoapUser):$($Cfg.SoapPass)"))
  Invoke-WebRequest -Uri $Cfg.SoapUrl -Method Post -Body ([Text.Encoding]::UTF8.GetBytes($xml)) -ContentType 'text/xml; charset=utf-8' -Headers @{ Authorization = "Basic $basic" } -UseBasicParsing | Out-Null
}

Log 'Gestor encendido'
while ($true) {
  try {
    Vigilar $Cfg.Auth
    Vigilar $Cfg.World
    $hoy = Get-Date -Format 'yyyy-MM-dd'
    $hora = Get-Date -Format 'HH:mm'
    if ($hora -eq $Cfg.HoraCopia -and $hechoCopia -ne $hoy) { $hechoCopia = $hoy; Copiar }
    if (-not [string]::IsNullOrWhiteSpace([string]$Cfg.HoraReinicio) -and $hora -eq $Cfg.HoraReinicio -and $hechoReinicio -ne $hoy) {
      $hechoReinicio = $hoy
      Soap 'announce El servidor se reiniciará en 5 minutos'
      Soap 'server restart 300'
      Log 'Reinicio programado solicitado por SOAP'
    }
  } catch { Log "ERROR: $_" }
  Start-Sleep -Seconds 20
}

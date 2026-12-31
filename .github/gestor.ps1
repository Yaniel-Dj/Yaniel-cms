. "$PSScriptRoot\config.ps1"
New-Item -ItemType Directory -Force -Path $Cfg.Copias | Out-Null
$log = Join-Path $PSScriptRoot 'gestor.log'
$caidas = @{}
$hechoCopia = ''
$hechoReinicio = ''

function Log($t) { "$(Get-Date -Format 'yyyy-MM-dd HH:mm:ss')  $t" | Tee-Object -FilePath $log -Append }

function Vigilar($exe) {
  $nombre = [IO.Path]::GetFileNameWithoutExtension($exe)
  if (Get-Process -Name $nombre -ErrorAction SilentlyContinue) { return }
  # Si cae 5 veces en 10 minutos, deja de insistir hasta que pasen
  $recientes = @($caidas[$nombre] | Where-Object { $_ -and $_ -gt (Get-Date).AddMinutes(-10) })
  if ($recientes.Count -ge 5) { return }
  $caidas[$nombre] = $recientes + (Get-Date)
  try {
    Start-Process -FilePath $exe -WorkingDirectory (Split-Path $exe) -ErrorAction Stop
    Log "Iniciado $nombre"
    if ($recientes.Count -eq 4) { Log "AVISO: $nombre falla mucho, revisa su log" }
  } catch { Log "ERROR al iniciar ${nombre}: $_" }
}

function Copiar {
  $ok = $true
  foreach ($base in $Cfg.Bases) {
    $archivo = Join-Path $Cfg.Copias "${base}_$(Get-Date -Format 'yyyyMMdd_HHmm').sql"
    & $Cfg.MySqlDump "--defaults-extra-file=$PSScriptRoot\mysql.cnf" --single-transaction --routines "--result-file=$archivo" $base
    if ($LASTEXITCODE -eq 0) { Log "Copia OK: $archivo" }
    else { $ok = $false; Remove-Item $archivo -ErrorAction SilentlyContinue; Log "ERROR en la copia de $base" }
  }
  # Solo borra copias viejas si las de hoy salieron bien
  if ($ok) {
    Get-ChildItem $Cfg.Copias -Filter '*.sql' |
      Where-Object { $_.LastWriteTime -lt (Get-Date).AddDays(-$Cfg.DiasGuardar) } | Remove-Item
  }
}

function Soap($comando) {
  $xml = "<?xml version=`"1.0`" encoding=`"utf-8`"?><SOAP-ENV:Envelope xmlns:SOAP-ENV=`"http://schemas.xmlsoap.org/soap/envelope/`" xmlns:ns1=`"urn:AC`"><SOAP-ENV:Body><ns1:executeCommand><command>$comando</command></ns1:executeCommand></SOAP-ENV:Body></SOAP-ENV:Envelope>"
  $basic = [Convert]::ToBase64String([Text.Encoding]::ASCII.GetBytes("$($Cfg.SoapUser):$($Cfg.SoapPass)"))
  Invoke-WebRequest -Uri $Cfg.SoapUrl -Method Post -Body $xml -ContentType 'text/xml' -Headers @{ Authorization = "Basic $basic" } -UseBasicParsing | Out-Null
}

Log 'Gestor encendido'
while ($true) {
  try {
    Vigilar $Cfg.Auth
    Vigilar $Cfg.World
    $hoy = Get-Date -Format 'yyyy-MM-dd'
    $hora = Get-Date -Format 'HH:mm'
    if ($hora -eq $Cfg.HoraCopia -and $hechoCopia -ne $hoy) { $hechoCopia = $hoy; Copiar }
    if ($hora -eq $Cfg.HoraReinicio -and $hechoReinicio -ne $hoy) {
      $hechoReinicio = $hoy
      Soap 'announce El servidor se reiniciara en 5 minutos'
      Soap 'server restart 300'
      Log 'Reinicio programado enviado'
    }
  } catch { Log "ERROR: $_" }
  Start-Sleep -Seconds 20
}

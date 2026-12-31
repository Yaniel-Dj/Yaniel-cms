$configPath = Join-Path $PSScriptRoot '..\config.local.ps1'
if (-not (Test-Path -LiteralPath $configPath)) { throw 'Falta tools\windows\config.local.ps1. Copia config.example.ps1 y complétalo.' }
. $configPath
$mysqlConfig = Join-Path $PSScriptRoot '..\mysql.cnf'
if (-not (Test-Path -LiteralPath $mysqlConfig)) { throw 'Falta tools\windows\mysql.cnf. Copia mysql.cnf.example y complétalo.' }
foreach ($key in @('MySqlClient','AuthDatabase','CharactersDatabase','SoapUrl','SoapUri','SoapUser','SoapPass')) {
  if (-not $Cfg.ContainsKey($key) -or [string]::IsNullOrWhiteSpace([string]$Cfg[$key])) { throw "Configuración incompleta: $key" }
}
if ($Cfg.AuthDatabase -notmatch '^[A-Za-z0-9_]+$' -or $Cfg.CharactersDatabase -notmatch '^[A-Za-z0-9_]+$') { throw 'Nombres de base de datos no válidos.' }
$Nombre = [string]$Cfg.VoiceName
$Cada = [Math]::Max(1, [int]$Cfg.VoiceEveryMinutes)
$Saludar = [bool]$Cfg.VoiceGreet

function Decir($texto) {
  $comando = [Security.SecurityElement]::Escape("announce [$Nombre] $texto")
  $uri = [Security.SecurityElement]::Escape([string]$Cfg.SoapUri)
  $xml = '<?xml version="1.0" encoding="utf-8"?><SOAP-ENV:Envelope xmlns:SOAP-ENV="http://schemas.xmlsoap.org/soap/envelope/" xmlns:ns1="' + $uri + '"><SOAP-ENV:Body><ns1:executeCommand><command>' + $comando + '</command></ns1:executeCommand></SOAP-ENV:Body></SOAP-ENV:Envelope>'
  $basic = [Convert]::ToBase64String([Text.Encoding]::ASCII.GetBytes("$($Cfg.SoapUser):$($Cfg.SoapPass)"))
  try {
    Invoke-WebRequest -Uri $Cfg.SoapUrl -Method Post -Body ([Text.Encoding]::UTF8.GetBytes($xml)) -ContentType 'text/xml; charset=utf-8' -Headers @{ Authorization = "Basic $basic" } -UseBasicParsing | Out-Null
    Write-Host "$(Get-Date -Format HH:mm) $texto"
  } catch { Write-Host "Error SOAP: $_" }
}

function Conectados {
  $sql = "SELECT c.name FROM $($Cfg.CharactersDatabase).characters c JOIN $($Cfg.AuthDatabase).account a ON a.id=c.account WHERE c.online=1 AND a.username NOT LIKE 'RNDBOT%'"
  $r = & $Cfg.MySqlClient "--defaults-extra-file=$mysqlConfig" -N -B -e $sql
  if ($LASTEXITCODE -ne 0) { return $null }
  return ,@($r)
}

$antes = $null
$ultima = ''
$proxima = Get-Date
while ($true) {
  if ($Saludar) {
    $ahora = Conectados
    if ($null -ne $ahora) {
      if ($null -ne $antes) {
        $nuevos = @($ahora | Where-Object { $antes -notcontains $_ } | Select-Object -First 3)
        foreach ($p in $nuevos) { Decir "Bienvenido, $p!" }
      }
      $antes = $ahora
    }
  }
  if ((Get-Date) -ge $proxima) {
    $frasesPath = Join-Path $PSScriptRoot 'frases.txt'
    $frases = @(Get-Content $frasesPath -Encoding UTF8 | Where-Object { $_.Trim() })
    $opciones = @($frases | Where-Object { $_ -ne $ultima })
    if ($opciones.Count -gt 0) { $ultima = $opciones | Get-Random; Decir $ultima }
    $proxima = (Get-Date).AddMinutes($Cada)
  }
  Start-Sleep -Seconds 30
}

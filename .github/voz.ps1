# ===== CONFIGURA AQUI =====
$Nombre   = 'Yaniel'
$Cada     = 10        # minutos entre frases
$Saludar  = $true     # saludar a quien se conecta
$SoapUrl  = 'http://127.0.0.1:7878/'
$SoapUser = 'CUENTA_GM'
$SoapPass = 'CONTRASENA'
$MySql    = 'C:\Program Files\MySQL\MySQL Server 8.0\bin\mysql.exe'
# ==========================

function Decir($texto) {
  $seguro = [Security.SecurityElement]::Escape("announce [$Nombre] $texto")
  $xml = "<?xml version=`"1.0`" encoding=`"utf-8`"?><SOAP-ENV:Envelope xmlns:SOAP-ENV=`"http://schemas.xmlsoap.org/soap/envelope/`" xmlns:ns1=`"urn:AC`"><SOAP-ENV:Body><ns1:executeCommand><command>$seguro</command></ns1:executeCommand></SOAP-ENV:Body></SOAP-ENV:Envelope>"
  $basic = [Convert]::ToBase64String([Text.Encoding]::ASCII.GetBytes("${SoapUser}:${SoapPass}"))
  try {
    Invoke-WebRequest -Uri $SoapUrl -Method Post -Body ([Text.Encoding]::UTF8.GetBytes($xml)) -ContentType 'text/xml; charset=utf-8' -Headers @{ Authorization = "Basic $basic" } -UseBasicParsing | Out-Null
    Write-Host "$(Get-Date -Format HH:mm) $texto"
  } catch { Write-Host "Error SOAP: $_" }
}

function Conectados {
  # Sin contar las cuentas de bots (RNDBOT)
  $sql = "SELECT c.name FROM acore_characters.characters c JOIN acore_auth.account a ON a.id=c.account WHERE c.online=1 AND a.username NOT LIKE 'RNDBOT%'"
  $r = & $MySql "--defaults-extra-file=$PSScriptRoot\mysql.cnf" -N -B -e $sql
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
    $frases = @(Get-Content "$PSScriptRoot\frases.txt" -Encoding UTF8 | Where-Object { $_.Trim() })
    $opciones = @($frases | Where-Object { $_ -ne $ultima })
    if ($opciones.Count -gt 0) { $ultima = $opciones | Get-Random; Decir $ultima }
    $proxima = (Get-Date).AddMinutes($Cada)
  }
  Start-Sleep -Seconds 30
}

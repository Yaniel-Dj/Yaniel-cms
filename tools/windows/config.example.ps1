# Copia este archivo como config.local.ps1 y rellena los valores en tu servidor.
# config.local.ps1 está excluido de Git: nunca subas credenciales reales.
$Cfg = @{
  Auth = 'C:\Server\authserver.exe'
  World = 'C:\Server\worldserver.exe'
  MySqlDump = 'C:\Program Files\MySQL\MySQL Server 8.0\bin\mysqldump.exe'
  MySqlClient = 'C:\Program Files\MySQL\MySQL Server 8.0\bin\mysql.exe'
  AuthDatabase = 'acore_auth'
  CharactersDatabase = 'acore_characters'
  Bases = @('acore_auth','acore_characters','acore_world','acore_shop')
  Copias = 'C:\Server\copias'
  DiasGuardar = 7
  HoraCopia = '04:00'
  HoraReinicio = ''
  SoapUrl = 'http://127.0.0.1:7878/'
  SoapUri = 'urn:AC'
  SoapUser = 'CAMBIAR_CUENTA_GM'
  SoapPass = 'CAMBIAR_CONTRASENA'
  VoiceName = 'Yaniel'
  VoiceEveryMinutes = 10
  VoiceGreet = $true
}

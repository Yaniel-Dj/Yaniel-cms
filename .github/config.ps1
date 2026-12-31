# Cambia estas rutas por las de tu servidor
$Cfg = @{
  Auth         = 'C:\Server\authserver.exe'
  World        = 'C:\Server\worldserver.exe'
  MySqlDump    = 'C:\Program Files\MySQL\MySQL Server 8.0\bin\mysqldump.exe'
  Bases        = @('acore_auth','acore_characters','acore_world')  # agrega la base de tu CMS
  Copias       = 'C:\Server\copias'
  DiasGuardar  = 7
  HoraCopia    = '04:00'
  HoraReinicio = '05:00'   # '' = sin reinicio diario
  SoapUrl      = 'http://127.0.0.1:7878/'
  SoapUser     = 'CUENTA_GM'
  SoapPass     = 'CONTRASENA'
}

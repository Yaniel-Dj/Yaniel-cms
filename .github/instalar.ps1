# Ejecutar una vez, como administrador: hace que el gestor arranque al iniciar sesion
$accion = New-ScheduledTaskAction -Execute 'powershell.exe' -Argument "-NoProfile -ExecutionPolicy Bypass -File `"$PSScriptRoot\gestor.ps1`""
$disparo = New-ScheduledTaskTrigger -AtLogOn
$ajustes = New-ScheduledTaskSettingsSet -ExecutionTimeLimit ([TimeSpan]::Zero) -MultipleInstances IgnoreNew
Register-ScheduledTask -TaskName 'YanielGestor' -Action $accion -Trigger $disparo -Settings $ajustes -Force

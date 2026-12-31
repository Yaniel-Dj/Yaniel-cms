$configPath = Join-Path $PSScriptRoot '..\config.local.ps1'
$mysqlConfig = Join-Path $PSScriptRoot '..\mysql.cnf'
if (-not (Test-Path -LiteralPath $configPath)) { throw 'Configura primero tools\windows\config.local.ps1.' }
if (-not (Test-Path -LiteralPath $mysqlConfig)) { throw 'Configura primero tools\windows\mysql.cnf.' }
$scriptPath = Join-Path $PSScriptRoot 'gestor.ps1'
$argument = '-NoProfile -ExecutionPolicy RemoteSigned -File "' + $scriptPath + '"'
$accion = New-ScheduledTaskAction -Execute 'powershell.exe' -Argument $argument
$disparo = New-ScheduledTaskTrigger -AtLogOn
$ajustes = New-ScheduledTaskSettingsSet -ExecutionTimeLimit ([TimeSpan]::Zero) -MultipleInstances IgnoreNew
Register-ScheduledTask -TaskName 'YanielGestor' -Action $accion -Trigger $disparo -Settings $ajustes -Description 'Supervisión y copias de seguridad de Yaniel CMS/WoW' -Force

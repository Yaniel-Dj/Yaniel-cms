<?php
declare(strict_types=1);
$root=dirname(__DIR__);
$required=['correo/index.php','correo/register.php','correo/login.php','correo/logout.php','correo/mailbox.php','correo/message.php','correo/message_action.php','correo/compose.php','correo/api.php','correo/assets/css/app.css','correo/assets/js/app.js','database/migrations/020_yaniel_mail_trash.sql','storage/yaniel-mail/app/bootstrap.php','database/migrations/019_yaniel_mail.sql','app/Services/YanielMailInstaller.php','install-mail.php'];
$fail=[];
foreach($required as $p)if(!is_file($root.'/'.$p))$fail[]='Falta archivo: '.$p;
$layout=(string)@file_get_contents($root.'/app/Views/layouts/main.php');
if(substr_count($layout,'href="/correo/"')!==1||str_contains($layout,'href="/correo/register.php"'))$fail[]='El menú de visitantes debe ofrecer un único acceso a Yaniel Mail sin duplicar el registro.';
$messageViewer=(string)@file_get_contents($root.'/correo/message.php');
$mailbox=(string)@file_get_contents($root.'/correo/mailbox.php');
$compose=(string)@file_get_contents($root.'/correo/compose.php');
$messageAction=(string)@file_get_contents($root.'/correo/message_action.php');
$mailCss=(string)@file_get_contents($root.'/correo/assets/css/app.css');
$mailJs=(string)@file_get_contents($root.'/correo/assets/js/app.js');
if(str_contains($messageViewer,'<iframe'))$fail[]='El visor de mensajes aún aísla el enlace de recuperación dentro de un iframe.';
if(!str_contains($messageViewer,'sanitize_message_html($htmlBody)'))$fail[]='El visor debe volver a sanear el HTML antes de mostrarlo fuera del iframe.';
if(!str_contains($messageViewer,'$safeHtmlBody !=='))$fail[]='El contenido del mensaje no tiene una salida HTML saneada con alternativa de texto seguro.';
if(!str_contains($mailbox,"'trash'")||!str_contains($mailbox,"'sent'")||!str_contains($mailbox,'sender_purged_at')||!str_contains($mailbox,'recipient_purged_at'))$fail[]='El buzón debe separar Recibidos, Enviados y Papelera para cada usuario.';
if(str_contains($compose,'http_response_code(404)')||!str_contains($compose,'INSERT INTO yaniel_mail_messages')||!str_contains($compose,'status = \'active\''))$fail[]='La redacción no permite enviar correo a otra cuenta activa.';
if(!str_contains($messageAction,"['trash', 'restore', 'purge']")||!str_contains($messageAction,'La otra cuenta conserva su copia'))$fail[]='Las acciones de papelera deben ser independientes por participante.';
$boot=(string)@file_get_contents($root.'/storage/yaniel-mail/app/bootstrap.php');
if(!str_contains($boot,'data-theme-toggle')||!str_contains($boot,'href="/"')||!str_contains($mailCss,':root[data-theme="light"]')||!str_contains($mailJs,'localStorage.setItem'))$fail[]='Falta el selector de tema claro/oscuro o el acceso a YanielCMS.';
if(!str_contains($boot,'function ensure_mail_trash_schema(): void')||!str_contains($boot,'ALTER TABLE yaniel_mail_messages ADD COLUMN')||!str_contains($mailbox,'ensure_mail_trash_schema();')||!str_contains($messageViewer,'ensure_mail_trash_schema();')||!str_contains($messageAction,'ensure_mail_trash_schema();'))$fail[]='Yaniel Mail no actualiza automáticamente la estructura de papelera en operaciones autenticadas.';
foreach(["Database::connection('shop')","session_name('yaniel_mail_session')","YANIEL_MAIL_API_SECRET","YANIEL_MAIL_SKIP_CMS_SESSION"] as $s)if(!str_contains($boot,$s))$fail[]='Bootstrap incompleto: '.$s;
$cmsBootstrap=(string)@file_get_contents($root.'/app/bootstrap.php');
if(!str_contains($cmsBootstrap,'if (!defined(\'YANIEL_MAIL_SKIP_CMS_SESSION\'))'))$fail[]='El bootstrap del CMS no permite omitir la sesión principal al cargar Mail.';
if(str_contains($boot,'session_write_close()'))$fail[]='Mail aún intenta cambiar de sesión después de iniciar la sesión del CMS.';
if(!str_contains($boot,"ini_set('session.use_strict_mode', '1')")||!str_contains($boot,'session_start()'))$fail[]='Mail no inicia su sesión independiente con el modo estricto.';
$sql=(string)@file_get_contents($root.'/database/migrations/019_yaniel_mail.sql');
$trashMigration=(string)@file_get_contents($root.'/database/migrations/020_yaniel_mail_trash.sql');
foreach(['CREATE TABLE IF NOT EXISTS yaniel_mail_users','CREATE TABLE IF NOT EXISTS yaniel_mail_messages','noreply@yaniel.mail'] as $s)if(!str_contains($sql,$s))$fail[]='Migración incompleta: '.$s;
$tableExpectations=[
 'correo/api.php'=>['yaniel_mail_users','yaniel_mail_messages'],
 'correo/register.php'=>['yaniel_mail_users'],
 'correo/login.php'=>['yaniel_mail_users'],
 'correo/mailbox.php'=>['yaniel_mail_users','yaniel_mail_messages'],
 'correo/message.php'=>['yaniel_mail_users','yaniel_mail_messages'],
];
foreach($tableExpectations as $p=>$tables)foreach($tables as $table)if(!str_contains((string)@file_get_contents($root.'/'.$p),$table))$fail[]=$p.' no utiliza '.$table;
if(str_contains($boot,"config/config.php")||str_contains($boot,"database.name"))$fail[]='Yaniel Mail aún depende de config MySQL independiente.';
$installer=(string)@file_get_contents($root.'/install.php');
$mailInstaller=(string)@file_get_contents($root.'/install-mail.php');
$mailService=(string)@file_get_contents($root.'/app/Services/YanielMailInstaller.php');
if(str_contains($installer,"['019', '019_yaniel_mail.sql'"))$fail[]='La migración 019 sigue acoplada a la instalación principal del CMS.';
if(!str_contains($installer,'action="install-mail.php"')||!str_contains($installer,'Instalar Yaniel Mail'))$fail[]='El instalador no ofrece el segundo paso para instalar Yaniel Mail.';
if(!str_contains($mailInstaller,'YanielMailInstaller::install')||!str_contains($mailInstaller,'Database::connection'))$fail[]='El instalador independiente de Mail no usa el servicio o la conexión compartida.';
if(!str_contains($mailService,"019_yaniel_mail.sql")||!str_contains($mailService,"INSERT IGNORE INTO web_schema_migrations")||!str_contains($mailService,"yaniel_mail_legacy_import"))$fail[]='El servicio Mail no aplica la migración o conserva la importación heredada.';
if(!str_contains($mailService,'ensureTrashColumns')||!str_contains($mailService,"['020', '020_yaniel_mail_trash.sql']")||!str_contains($trashMigration,'sender_purged_at')||!str_contains($trashMigration,'recipient_purged_at'))$fail[]='La actualización de Mail no prepara las columnas para una papelera independiente.';
if(!str_contains($mailInstaller,'YANIEL_MAIL_API_SECRET')||!str_contains($mailInstaller,'YANIEL_MAIL_API_URL'))$fail[]='El segundo paso no prepara la configuración de integración de Yaniel Mail.';
if($fail){fwrite(STDERR,implode(PHP_EOL,$fail).PHP_EOL);exit(1);}
echo "Yaniel Mail: conexión acore_shop, tablas aisladas, sesión propia y migración 019 verificados.".PHP_EOL;

<?php
declare(strict_types=1);
$root=dirname(__DIR__);
$required=['correo/index.php','correo/register.php','correo/login.php','correo/logout.php','correo/mailbox.php','correo/message.php','correo/api.php','correo/assets/css/app.css','storage/yaniel-mail/app/bootstrap.php','database/migrations/019_yaniel_mail.sql'];
$fail=[];
foreach($required as $p)if(!is_file($root.'/'.$p))$fail[]='Falta archivo: '.$p;
$layout=(string)@file_get_contents($root.'/app/Views/layouts/main.php');
if(!str_contains($layout,'href="/correo/"')||!str_contains($layout,'href="/correo/register.php"'))$fail[]='Faltan enlaces de Mail en el menú.';
$boot=(string)@file_get_contents($root.'/storage/yaniel-mail/app/bootstrap.php');
foreach(["Database::connection('shop')","session_name('yaniel_mail_session')","YANIEL_MAIL_API_SECRET"] as $s)if(!str_contains($boot,$s))$fail[]='Bootstrap incompleto: '.$s;
$sql=(string)@file_get_contents($root.'/database/migrations/019_yaniel_mail.sql');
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
if(!str_contains($installer,"019_yaniel_mail.sql")||!str_contains($installer,"'yaniel_mail_users', 'yaniel_mail_messages'"))$fail[]='El instalador del CMS no aplica/verifica la migración 019.';
if($fail){fwrite(STDERR,implode(PHP_EOL,$fail).PHP_EOL);exit(1);}
echo "Yaniel Mail: conexión acore_shop, tablas aisladas, sesión propia y migración 019 verificados.".PHP_EOL;

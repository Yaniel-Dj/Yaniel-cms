<?php
declare(strict_types=1);
if (!defined('YANIEL_MAIL_SKIP_CMS_SESSION')) {
 define('YANIEL_MAIL_SKIP_CMS_SESSION', true);
}
require_once dirname(__DIR__, 3) . '/app/bootstrap.php';
use Yaniel\Core\Database;
use Yaniel\Core\Env;
if (session_status() !== PHP_SESSION_ACTIVE) {
 ini_set('session.use_strict_mode', '1');
 ini_set('session.use_only_cookies', '1');
 ini_set('session.use_trans_sid', '0');
 session_name('yaniel_mail_session');
 session_set_cookie_params([
  'lifetime' => 0,
  'httponly' => true,
  'secure' => !empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off',
  'samesite' => 'Lax',
  'path' => '/',
 ]);
 if (!session_start()) {
  throw new RuntimeException('No se pudo iniciar la sesión de Yaniel Mail.');
 }
}
date_default_timezone_set(Env::get('APP_TIMEZONE','America/Havana')??'America/Havana');
function app_config(string $key,mixed $default=null): mixed {
 $domain=strtolower(trim((string)Env::get('YANIEL_MAIL_DOMAIN','yaniel.mail')));
 $settings=['app'=>['name'=>'Yaniel Mail','base_url'=>rtrim((string)Env::get('APP_URL',''),'/').'/correo','mail_domain'=>$domain],
 'integration'=>['api_secret'=>(string)Env::get('YANIEL_MAIL_API_SECRET',''),'system_email'=>'noreply@'.$domain]];
 $v=$settings;foreach(explode('.',$key) as $s){if(!is_array($v)||!array_key_exists($s,$v))return $default;$v=$v[$s];}return $v;
}
function db(): PDO { return Database::connection('shop'); }

/**
 * Safe additive runtime upgrade for existing Yaniel Mail installations.
 * It only adds the two per-account purge markers; it never deletes messages.
 */
function ensure_mail_trash_schema(): void
{
 static $ready = false;
 if ($ready) return;

 $pdo = db();
 $tableCheck = $pdo->prepare(
  "SELECT COUNT(*) FROM information_schema.TABLES
   WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'yaniel_mail_messages'
   AND TABLE_TYPE = 'BASE TABLE'"
 );
 $tableCheck->execute();
 if ((int) $tableCheck->fetchColumn() !== 1) return;

 foreach (['sender_purged_at', 'recipient_purged_at'] as $column) {
  $columnCheck = $pdo->prepare(
   'SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'
  );
  $columnCheck->execute(['yaniel_mail_messages', $column]);
  if ((int) $columnCheck->fetchColumn() === 0) {
   try {
    // Column names come only from the fixed allow-list above.
    $pdo->exec('ALTER TABLE yaniel_mail_messages ADD COLUMN ' . $column . ' TIMESTAMP NULL DEFAULT NULL');
   } catch (\Throwable $error) {
    // A concurrent first request may have added the same column; re-check before failing.
    $columnCheck->execute(['yaniel_mail_messages', $column]);
    if ((int) $columnCheck->fetchColumn() === 0) throw $error;
   }
  }
 }

 $migrationTable = $pdo->prepare(
  "SELECT COUNT(*) FROM information_schema.TABLES
   WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'web_schema_migrations'
   AND TABLE_TYPE = 'BASE TABLE'"
 );
 $migrationTable->execute();
 if ((int) $migrationTable->fetchColumn() === 1) {
  $record = $pdo->prepare(
   'INSERT IGNORE INTO web_schema_migrations (version, migration_name) VALUES (?, ?)'
  );
  $record->execute(['020', '020_yaniel_mail_trash.sql']);
 }
 $ready = true;
}
function e(?string $v): string { return htmlspecialchars($v??'',ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8'); }
function sanitize_message_html(string $html): string {
 $html=preg_replace('~<!--.*?-->~s','',$html)??'';
 $html=preg_replace('~<![^>]*>~','',$html)??'';
 // Style blocks and active content remain prohibited. Presentation is accepted only
 // through a strict inline-property allow-list suitable for email layouts.
 $html=preg_replace('~<(script|style|iframe|object|embed|svg|math|form|textarea|select|option|button|video|audio|noscript)\b[^>]*>.*?</\1\s*>~is','',$html)??'';
 $html=preg_replace('~<(script|style|iframe|object|embed|svg|math|form|textarea|select|option|button|video|audio|noscript)\b[^>]*/?>~is','',$html)??'';
 $tags=['a','p','br','strong','b','em','i','u','ul','ol','li','h1','h2','h3','h4','blockquote','hr','div','span','table','thead','tbody','tr','td','th','small'];
 $allowedStyles=['color','background-color','font-family','font-size','font-weight','font-style','line-height','text-align','padding','padding-top','padding-right','padding-bottom','padding-left','margin','margin-top','margin-right','margin-bottom','margin-left','border','border-color','border-width','border-style','border-left','border-right','border-top','border-bottom','border-radius','text-decoration','max-width','min-width','width','height','box-sizing','word-break','overflow-wrap','border-collapse','vertical-align','letter-spacing','display'];
 $clean=preg_replace_callback('~</?([a-z][a-z0-9]*)\b([^>]*)>~i',static function($m)use($tags,$allowedStyles){
  $tag=strtolower($m[1]);
  if(!in_array($tag,$tags,true))return '';
  if(str_starts_with($m[0],'</'))return '</'.$tag.'>';
  $attrs='';
  if($tag==='a'&&preg_match('~\bhref\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s>]+))~i',$m[2],$h)){
   $href=html_entity_decode((string)($h[1]?:($h[2]?:($h[3]??''))),ENT_QUOTES|ENT_HTML5,'UTF-8');
   $parts=parse_url($href);
   if(is_array($parts)&&in_array(strtolower((string)($parts['scheme']??'')),['http','https'],true)&&!empty($parts['host'])&&!isset($parts['user'])&&!isset($parts['pass'])){
    $attrs.=' href="'.htmlspecialchars($href,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8').'" target="_blank" rel="noopener noreferrer nofollow"';
   }
  }
  if(preg_match('~\bstyle\s*=\s*(?:"([^"]*)"|\'([^\']*)\')~i',$m[2],$styleMatch)){
   $style=(string)($styleMatch[1]??$styleMatch[2]??'');
   $safeDeclarations=[];
   foreach(explode(';',$style) as $declaration){
    if(!str_contains($declaration,':'))continue;
    [$property,$value]=array_map('trim',explode(':',$declaration,2));
    $property=strtolower($property);
    $value=preg_replace('/\s+/',' ',trim($value))??trim($value);
    if(!in_array($property,$allowedStyles,true)||$value===''||strlen($value)>160)continue;
    if(preg_match('~url\s*\(|expression|javascript|behavior|@import|var\s*\(|!important|[<>\\\\]~i',$value))continue;
    if(!preg_match('~^[a-zA-Z0-9#(),.%\s_-]+$~',$value))continue;
    if($property==='display'&&!in_array(strtolower($value),['inline','inline-block','block','table','table-cell'],true))continue;
    if($property==='text-align'&&!in_array(strtolower($value),['left','right','center','justify'],true))continue;
    $safeDeclarations[]=$property.':'.$value;
   }
   if($safeDeclarations)$attrs.=' style="'.htmlspecialchars(implode(';',$safeDeclarations),ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8').'"';
  }
  return '<'.$tag.$attrs.'>';
 },$html);
 return trim($clean??'');
}
function url(string $path=''): string { return '/correo/'.ltrim($path,'/'); }
function redirect(string $path): never { header('Location: '.url($path));exit; }
function csrf_token(): string { if(empty($_SESSION['_csrf']))$_SESSION['_csrf']=bin2hex(random_bytes(32));return (string)$_SESSION['_csrf']; }
function verify_csrf(): void { $t=$_POST['_csrf']??'';if(!is_string($t)||!hash_equals(csrf_token(),$t)){http_response_code(419);exit('La sesión del formulario expiró. Vuelve atrás y prueba de nuevo.');} }
function flash(string $m,string $type='success'): void { $_SESSION['_flash']=['message'=>$m,'type'=>$type]; }
function take_flash(): ?array { $f=$_SESSION['_flash']??null;unset($_SESSION['_flash']);return is_array($f)?$f:null; }
function current_user(): ?array { return isset($_SESSION['user'])&&is_array($_SESSION['user'])?$_SESSION['user']:null; }
function require_auth(): array { $u=current_user();if(!$u)redirect('login.php');return $u; }
function require_guest(): void { if(current_user())redirect('mailbox.php'); }
function layout_start(string $title,?array $user=null): void {
 $name=(string)app_config('app.name','Yaniel Mail');
 ?>
 <!doctype html><html lang="es"><head>
 <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
 <meta name="theme-color" content="#111827"><title><?=e($title)?> · <?=e($name)?></title>
 <link rel="stylesheet" href="assets/css/app.css?v=yaniel-mail-2">
 </head><body><div class="app-shell">
 <header class="topbar">
  <a class="brand" href="<?=e(url('mailbox.php'))?>"><span class="brand-mark">Y</span><?=e($name)?></a>
  <nav class="top-nav" aria-label="Navegación principal">
   <?php if($user): ?><span class="mail-user-address"><?=e($user['email_address'])?></span><?php endif; ?>
   <button class="theme-toggle" type="button" data-theme-toggle aria-label="Cambiar tema" title="Cambiar tema"><span data-theme-icon aria-hidden="true">☾</span></button>
   <a class="cms-home-link" href="/" title="Volver a Yaniel CMS"><span aria-hidden="true">⌂</span> Yaniel CMS</a>
   <?php if($user): ?>
    <form method="post" action="logout.php"><input type="hidden" name="_csrf" value="<?=e(csrf_token())?>"><button class="link-button" type="submit">Salir</button></form>
   <?php else: ?>
    <a href="login.php">Iniciar sesión</a><a href="register.php">Crear cuenta</a>
   <?php endif; ?>
  </nav>
 </header>
 <?php $f=take_flash();if($f): ?><div class="notice <?=e($f['type'])?>"><?=e($f['message'])?></div><?php endif;
}
function layout_end(): void { ?></div><footer class="site-footer">Yaniel Mail · Mensajería privada interna · <a href="/">Volver a Yaniel CMS</a></footer><script src="assets/js/app.js?v=yaniel-mail-2" defer></script></body></html><?php }

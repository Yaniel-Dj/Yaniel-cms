<?php
declare(strict_types=1);
$configFile = dirname(__DIR__) . '/config/config.php';
if (!is_file($configFile)) { http_response_code(500); exit('Falta config/config.php. Copia config/config.example.php y configura la base de datos.'); }
$config = require $configFile;
date_default_timezone_set('UTC');
if (session_status() !== PHP_SESSION_ACTIVE) {
 session_name('yaniel_mail_session');
 session_set_cookie_params(['httponly'=>true,'secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='off','samesite'=>'Lax','path'=>'/']);
 session_start();
}
function app_config(string $key, mixed $default=null): mixed { global $config; $v=$config; foreach(explode('.',$key) as $s){if(!is_array($v)||!array_key_exists($s,$v))return $default;$v=$v[$s];}return $v; }
function db(): PDO { static $pdo=null; if($pdo instanceof PDO)return $pdo; $dsn=sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s',app_config('database.host','127.0.0.1'),(int)app_config('database.port',3306),app_config('database.name','yaniel_mail'),app_config('database.charset','utf8mb4')); $pdo=new PDO($dsn,(string)app_config('database.username','root'),(string)app_config('database.password',''),[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]);return $pdo; }
function e(?string $v): string { return htmlspecialchars($v??'',ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8'); }

/**
 * Keeps a small formatting allow-list for system messages. All attributes are
 * discarded except safe HTTP(S) links and a restricted set of inline styles.
 * Scripts, forms, embeds, images and remote resources are never retained.
 */
function sanitize_message_html(string $html): string
{
    $html = preg_replace('~<!--.*?-->~s', '', $html) ?? '';
    $html = preg_replace('~<(script|style|iframe|object|embed|svg|math|form|textarea|select|option|button|video|audio|noscript)\b[^>]*>.*?</\1\s*>~is', '', $html) ?? '';
    $html = preg_replace('~<(script|style|iframe|object|embed|svg|math|form|textarea|select|option|button|video|audio|noscript)\b[^>]*/?>~is', '', $html) ?? '';
    $html = preg_replace('~<![^>]*>~', '', $html) ?? '';

    $allowedTags = ['a','p','br','strong','b','em','i','u','ul','ol','li','h1','h2','h3','h4','blockquote','hr','div','span','table','thead','tbody','tr','td','th','small'];
    $allowedStyles = ['color','background-color','font-family','font-size','font-weight','font-style','line-height','text-align','padding','padding-top','padding-right','padding-bottom','padding-left','margin','margin-top','margin-right','margin-bottom','margin-left','border','border-color','border-width','border-style','border-radius','display','text-decoration','max-width','width','box-sizing','word-break'];
    $clean = preg_replace_callback('~</?([a-z][a-z0-9]*)\b([^>]*)>~i', static function (array $match) use ($allowedTags, $allowedStyles): string {
        $tag = strtolower($match[1]);
        if (!in_array($tag, $allowedTags, true)) return '';
        $closing = str_starts_with($match[0], '</');
        if ($closing) return '</' . $tag . '>';
        $attributes = '';

        if ($tag === 'a' && preg_match('~\bhref\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s>]+))~i', $match[2], $hrefMatch)) {
            $href = html_entity_decode((string)($hrefMatch[1] ?: ($hrefMatch[2] ?: ($hrefMatch[3] ?? ''))), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $parts = parse_url($href);
            if (is_array($parts) && in_array(strtolower((string)($parts['scheme'] ?? '')), ['http','https'], true) && !empty($parts['host'])) {
                $attributes .= ' href="' . htmlspecialchars($href, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '" target="_blank" rel="noopener noreferrer nofollow"';
            }
        }

        if (preg_match('~\bstyle\s*=\s*(?:"([^"]*)"|\'([^\']*)\')~i', $match[2], $styleMatch)) {
            $style = (string)($styleMatch[1] ?? $styleMatch[2] ?? '');
            $safeDeclarations = [];
            foreach (explode(';', $style) as $declaration) {
                if (!str_contains($declaration, ':')) continue;
                [$property, $value] = array_map('trim', explode(':', $declaration, 2));
                $property = strtolower($property);
                if (!in_array($property, $allowedStyles, true) || $value === '' || strlen($value) > 120) continue;
                if (preg_match('~url\s*\(|expression|javascript|behavior|@import|[<>\\\\]~i', $value)) continue;
                if (!preg_match('~^[a-zA-Z0-9#(),.%\s_-]+$~', $value)) continue;
                $safeDeclarations[] = $property . ':' . $value;
            }
            if ($safeDeclarations) $attributes .= ' style="' . htmlspecialchars(implode(';', $safeDeclarations), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '"';
        }

        foreach (['colspan','rowspan'] as $numericAttribute) {
            if (in_array($tag, ['td','th'], true) && preg_match('~\b' . $numericAttribute . '\s*=\s*["\']?([1-9][0-9]?)~i', $match[2], $numericMatch)) {
                $attributes .= ' ' . $numericAttribute . '="' . (int)$numericMatch[1] . '"';
            }
        }
        return '<' . $tag . $attributes . '>';
    }, $html);

    return trim($clean ?? '');
}
function url(string $path=''): string { return rtrim((string)app_config('app.base_url',''),'/').'/'.ltrim($path,'/'); }
function redirect(string $path): never { header('Location: '.url($path)); exit; }
function csrf_token(): string { if(empty($_SESSION['_csrf']))$_SESSION['_csrf']=bin2hex(random_bytes(32));return $_SESSION['_csrf']; }
function verify_csrf(): void { $t=$_POST['_csrf']??''; if(!is_string($t)||!hash_equals(csrf_token(),$t)){http_response_code(419);exit('La sesión del formulario expiró. Vuelve atrás y prueba de nuevo.');} }
function flash(string $message, string $type='success'): void { $_SESSION['_flash']=['message'=>$message,'type'=>$type]; }
function take_flash(): ?array { $f=$_SESSION['_flash']??null;unset($_SESSION['_flash']);return is_array($f)?$f:null; }
function current_user(): ?array { return isset($_SESSION['user'])&&is_array($_SESSION['user'])?$_SESSION['user']:null; }
function require_auth(): array { $u=current_user();if(!$u)redirect('login.php');return $u; }
function require_guest(): void { if(current_user())redirect('mailbox.php'); }
function layout_start(string $title, ?array $user=null): void { $name=(string)app_config('app.name','Yaniel Mail'); ?><!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="theme-color" content="#111827"><title><?=e($title)?> · <?=e($name)?></title><link rel="stylesheet" href="assets/css/app.css"></head><body><div class="app-shell"><header class="topbar"><a class="brand" href="<?=e(url('index.php'))?>"><span class="brand-mark">Y</span><?=e($name)?></a><?php if($user): ?><nav class="top-nav"><span><?=e($user['email_address'])?></span><form method="post" action="logout.php"><input type="hidden" name="_csrf" value="<?=e(csrf_token())?>"><button class="link-button" type="submit">Salir</button></form></nav><?php else: ?><nav class="top-nav"><a href="login.php">Iniciar sesión</a><a href="register.php">Crear cuenta</a></nav><?php endif; ?></header><?php $f=take_flash();if($f): ?><div class="notice <?=e($f['type'])?>"><?=e($f['message'])?></div><?php endif; }
function layout_end(): void { ?></div><footer class="site-footer">Yaniel Mail · Mensajería privada interna</footer></body></html><?php }

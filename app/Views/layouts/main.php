<?php
use Yaniel\Core\{Auth,Captcha,Csrf,Http,Translator};
use Yaniel\Models\AccountProfileRepository;
use Yaniel\Services\ProfileAvatarCatalog;
$flash=$flash??null;
$versionedPageAsset = static function (string $asset): string {
  $path = parse_url($asset, PHP_URL_PATH);
  if (!is_string($path) || $path === '' || $path[0] !== '/') return $asset;
  $file = YANIEL_ROOT . $path;
  if (!is_file($file)) return $asset;
  $queryString = parse_url($asset, PHP_URL_QUERY);
  $query = [];
  if (is_string($queryString) && $queryString !== '') parse_str($queryString, $query);
  $query['v'] = (string) filemtime($file);
  return $path . '?' . http_build_query($query);
};
$siteJsFile=dirname(__DIR__,3).'/assets/js/site.js';
$siteJsVersion=is_file($siteJsFile)?(string)filemtime($siteJsFile):'1';
$siteCssFile=dirname(__DIR__,3).'/assets/css/site.css';
$siteCssVersion=is_file($siteCssFile)?(string)filemtime($siteCssFile):'1';
$navIconsCssFile=dirname(__DIR__,3).'/assets/css/nav-icons.css';
$navIconsCssVersion=is_file($navIconsCssFile)?(string)filemtime($navIconsCssFile):'1';
$avatarUrl=null;
$displayName=(string)(Auth::username() ?? '');
if(Auth::check()){
  $headerAccountId=(int)Auth::id();
  $profileRepository=null;
  try{
    if(class_exists(AccountProfileRepository::class)){
      $profileRepository=new AccountProfileRepository();
      $headerProfileCache=$_SESSION['_yaniel_header_profile_cache']??null;
      $headerCacheValid=is_array($headerProfileCache)
        && (int)($headerProfileCache['account_id']??0)===$headerAccountId
        && (int)($headerProfileCache['expires_at']??0)>time();

      // Cache profile details in the session; gracefully fall back on older installs.
      if(!$headerCacheValid){
        try{
          if(method_exists($profileRepository,'headerProfileFor')){
            $profile=$profileRepository->headerProfileFor($headerAccountId);
          }else{
            // Older installations without the combined method must not trigger extra queries.
            $profile=['avatar'=>null,'display_name'=>null];
          }
          $headerProfileCache=[
            'account_id'=>$headerAccountId,
            'expires_at'=>time()+600,
            'avatar'=>$profile['avatar']??null,
            'display_name'=>$profile['display_name']??null,
          ];
        }catch(\Throwable $error){
          $headerProfileCache=[
            'account_id'=>$headerAccountId,
            'expires_at'=>time()+60,
            'avatar'=>null,
            'display_name'=>null,
          ];
          error_log('[layout:avatar] '.$error->getMessage());
        }
        $_SESSION['_yaniel_header_profile_cache']=$headerProfileCache;
      }

      $avatar=is_string($headerProfileCache['avatar']??null)?$headerProfileCache['avatar']:null;
      $displayName=is_string($headerProfileCache['display_name']??null)
        ?$headerProfileCache['display_name']
        :$displayName;

      $preset=null;
      if(class_exists(ProfileAvatarCatalog::class) && method_exists(ProfileAvatarCatalog::class,'filenameFromStored')){
        $preset=ProfileAvatarCatalog::filenameFromStored($avatar);
      }
      if($preset!==null){
        $presetPath=YANIEL_ROOT.'/assets/images/profiles/'.$preset;
        if(is_file($presetPath) && is_readable($presetPath)){
          $avatarUrl='/assets/images/profiles/'.rawurlencode($preset);
        }
      }elseif(
        $profileRepository!==null
        && method_exists($profileRepository,'avatarUrlFor')
        && class_exists(ProfileAvatarCatalog::class)
        && method_exists(ProfileAvatarCatalog::class,'isUploadedFilename')
        && ProfileAvatarCatalog::isUploadedFilename($avatar)
      ){
        $avatarPath=YANIEL_ROOT.'/uploads/perfiles/'.$avatar;
        if(is_file($avatarPath) && is_readable($avatarPath)){
          $avatarUrl=$profileRepository->avatarUrlFor($headerAccountId,$avatar);
        }
      }
    }
  }catch(\Throwable $error){
    error_log('[layout:avatar] '.$error->getMessage());
  }
  if($avatarUrl===null){
    $avatarUrl='/assets/images/profiles/default.png';
  }
}
$navIconsFile=dirname(__DIR__,3).'/assets/icons/nav.svg';
$navIconsVersion=is_file($navIconsFile)?(string)filemtime($navIconsFile):'1';
$navIcon=static fn(string $name): string => '<svg class="nav-icon" aria-hidden="true" focusable="false"><use href="/assets/icons/nav.svg?v='.Http::escape($navIconsVersion).'#'.Http::escape($name).'"></use></svg>';
$requestPath = (string) (parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/');
$isAdminRequest = $requestPath === '/admin' || str_starts_with($requestPath, '/admin/');
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
  <meta name="color-scheme" content="dark">
  <link rel="icon" type="image/svg+xml" href="/favicon.svg">
  <title><?= Http::escape($pageTitle??'Yaniel CMS') ?> · <?= Http::escape(\Yaniel\Core\Env::get('SERVER_NAME','Yaniel CMS')) ?></title>
  <link rel="stylesheet" href="/assets/css/site.css?v=<?= Http::escape($siteCssVersion) ?>">
  <?php if ($isAdminRequest): ?>
  <?php $adminCssFile = dirname(__DIR__,3).'/assets/css/admin-panel.css'; $adminCssVersion = is_file($adminCssFile) ? (string) filemtime($adminCssFile) : '1'; ?>
  <link rel="stylesheet" href="/assets/css/admin-panel.css?v=<?= Http::escape($adminCssVersion) ?>">
  <?php endif; ?>
  <link rel="stylesheet" href="/assets/css/nav-icons.css?v=<?= Http::escape($navIconsCssVersion) ?>">
  <?php $userMenuCssFile = dirname(__DIR__,3).'/assets/css/user-menu.css'; $userMenuCssVersion = is_file($userMenuCssFile) ? (string) filemtime($userMenuCssFile) : '1'; ?>
  <link rel="stylesheet" href="/assets/css/user-menu.css?v=<?= Http::escape($userMenuCssVersion) ?>">
  <?php $avatarFrameCssFile = dirname(__DIR__,3).'/assets/css/avatar-frame.css'; $avatarFrameCssVersion = is_file($avatarFrameCssFile) ? (string) filemtime($avatarFrameCssFile) : '1'; ?>
  <link rel="stylesheet" href="/assets/css/avatar-frame.css?v=<?= Http::escape($avatarFrameCssVersion) ?>">
  <?php if ($requestPath !== '/armeria' && !str_starts_with($requestPath, '/armeria/')): ?>
  <?php $socialRanksCss = dirname(__DIR__,3).'/assets/css/social-ranks.css'; $socialRanksCssVersion = is_file($socialRanksCss) ? (string) filemtime($socialRanksCss) : '1'; ?>
  <link rel="stylesheet" href="/assets/css/social-ranks.css?v=<?= Http::escape($socialRanksCssVersion) ?>">
  <?php endif; ?>
  <?php foreach (($pageStylesheets ?? []) as $stylesheet): ?>
    <?php $stylesheetUrl = $versionedPageAsset((string) $stylesheet); ?>
    <link rel="stylesheet" href="<?= Http::escape($stylesheetUrl) ?>">
  <?php endforeach; ?>
  <link rel="stylesheet" href="<?= Http::escape($versionedPageAsset('/assets/css/wow-cursor.css')) ?>">
  <link rel="stylesheet" href="<?= Http::escape($versionedPageAsset('/assets/css/interface-options.css')) ?>">
  <link rel="stylesheet" href="<?= Http::escape($versionedPageAsset('/assets/css/page-background.css')) ?>">
  <link rel="stylesheet" href="<?= Http::escape($versionedPageAsset('/assets/css/brand-logo.css')) ?>">
</head>
<body>
<header class="site-header">
  <a class="brand brand-logo-link" href="/" aria-label="Ir al inicio de YanielCMS" title="YanielCMS">
    <img class="brand-logo" src="<?= Http::escape($versionedPageAsset('/assets/images/brand/wow-wrath-logo.webp')) ?>" alt="World of Warcraft: Wrath of the Lich King">
  </a>
  <div class="header-actions">
    <details class="nav-menu">
      <summary aria-label="Abrir menú de navegación"><span></span><span></span><span></span></summary>
      <nav class="nav-menu-list" aria-label="Navegación principal">
    <a href="/noticias"><?= $navIcon('newspaper') ?><span>Noticias</span></a><a href="/reglas"><?= $navIcon('scroll') ?><span>Reglas</span></a><a href="/guias"><?= $navIcon('book-open') ?><span>Guías</span></a><a href="/facciones"><?= $navIcon('users') ?><span>Facciones</span></a><a href="/ranking"><?= $navIcon('trophy') ?><span>Ranking</span></a><a href="/pvp"><?= $navIcon('swords') ?><span>PvP y JcJ</span></a><a href="/logros"><?= $navIcon('trophy') ?><span>Logros</span></a><a href="/mapa"><?= $navIcon('map-pin') ?><span>Mapa</span></a><a href="/hermandades"><?= $navIcon('users') ?><span>Hermandades</span></a><a href="/sanciones"><?= $navIcon('ban') ?><span>Sanciones</span></a><a href="/armeria"><?= $navIcon('shield') ?><span>Armería</span></a><a href="/calculador-talentos"><?= $navIcon('book-open') ?><span>Talentos</span></a><a href="/profesiones"><?= $navIcon('briefcase') ?><span>Profesiones</span></a><a href="/chat-global"><?= $navIcon('users') ?><span>Chat Global</span></a><a href="/foro"><?= $navIcon('users') ?><span>Foro</span></a>
    <?php if(Auth::check()): ?>
      <a href="/tienda"><?= $navIcon('shopping-bag') ?><span>Tienda</span></a><a href="/teletransporte"><?= $navIcon('map-pin') ?><span>Teletransporte</span></a><a href="/ruleta"><?= $navIcon('trophy') ?><span>Ruleta</span></a>

    <?php endif; ?>
      </nav>
    </details>
    <details class="user-menu" data-user-menu>
      <summary class="user-menu-trigger" aria-label="<?= Auth::check() ? 'Abrir menú de usuario' : 'Abrir menú de perfil' ?>">
        <span class="header-avatar-round">
          <?php if(Auth::check() && $avatarUrl): ?>
            <img id="yaniel-header-avatar-img" width="32" height="32" src="<?= Http::escape($avatarUrl) ?>" alt="Foto de perfil">
          <?php elseif(Auth::check()): ?>
            <span class="header-avatar-fallback" aria-hidden="true"><?= Http::escape(mb_substr((string)Auth::username(),0,1)) ?></span>
          <?php else: ?>
            <?= $navIcon('user') ?>
          <?php endif; ?>
        </span>
        <span class="signed-user"><?= Auth::check() ? Http::escape($displayName) : 'Mi perfil' ?></span>
        <span class="user-menu-caret" aria-hidden="true"></span>
      </summary>
      <div class="user-menu-dropdown">
        <?php if(Auth::check()): ?>
          <a class="user-menu-item" href="/cuenta"><?= $navIcon('user') ?><span>Mi cuenta</span></a>
          <a class="user-menu-item" href="/amigos"><?= $navIcon('users') ?><span>Amigos</span></a>
          <a class="user-menu-item" href="/mensajes"><?= $navIcon('message-circle') ?><span>Mensajes</span></a>
          <?php if(Auth::isAdmin()): ?>
            <a class="user-menu-item user-menu-gm" href="/admin"><?= $navIcon('shield') ?><span>Panel GM</span></a>
          <?php endif; ?>
          <div class="user-menu-divider" aria-hidden="true"></div>
          <form method="post" action="/logout" class="user-menu-logout">
            <?= Csrf::field() ?>
            <button class="user-menu-item user-menu-logout-button" type="submit"><?= $navIcon('log-out') ?><span>Cerrar sesión</span></button>
          </form>
        <?php else: ?>
          <div class="user-menu-heading">
            <strong>Tu cuenta</strong>
            <small>Entra al reino o crea tu cuenta.</small>
          </div>
          <button class="user-menu-item user-menu-auth-button" type="button" data-open-auth="login"><?= $navIcon('user') ?><span>Iniciar sesión</span></button>
          <button class="user-menu-item user-menu-auth-button" type="button" data-open-auth="register"><?= $navIcon('user-plus') ?><span>Registrarse</span></button>
          <a class="user-menu-item user-menu-mail-link" href="/correo/" aria-label="Abrir Yaniel Mail"><?= $navIcon('message-circle') ?><span>Correo</span></a>
        <?php endif; ?>
      </div>
    </details>
    <details class="interface-options" data-interface-options>
      <summary class="interface-options-trigger" aria-label="Abrir opciones de interfaz" aria-expanded="false" title="Opciones de interfaz">
        <span class="interface-options-gear" aria-hidden="true">⚙</span>
      </summary>
      <section class="interface-options-panel" aria-labelledby="interface-options-title">
        <header class="interface-options-heading">
          <div>
            <span class="interface-options-eyebrow">PERSONALIZACIÓN</span>
            <h2 id="interface-options-title">Opciones de interfaz</h2>
            <p>Ajusta los detalles de tu experiencia en YanielCMS.</p>
          </div>
        </header>

        <div class="interface-options-list">
          <label class="interface-option-row" for="wow-cursor-setting">
            <span class="interface-option-copy">
              <strong>Cursor de World of Warcraft</strong>
              <small>Usar el cursor clásico de WoW en toda la página.</small>
            </span>
            <span class="interface-switch">
              <input id="wow-cursor-setting" type="checkbox" role="switch" data-wow-cursor-setting checked>
              <span class="interface-switch-track" aria-hidden="true"></span>
            </span>
          </label>

          <label class="interface-option-row" for="page-sound-setting">
            <span class="interface-option-copy">
              <strong>Sonidos de la página</strong>
              <small>Activar o desactivar los efectos de sonido de la interfaz y del mapa.</small>
            </span>
            <span class="interface-switch">
              <input id="page-sound-setting" type="checkbox" role="switch" data-page-sound-setting checked>
              <span class="interface-switch-track" aria-hidden="true"></span>
            </span>
          </label>

          <label class="interface-option-row" for="page-background-auto-setting">
            <span class="interface-option-copy">
              <strong>Cambiar el fondo automáticamente</strong>
              <small>Mostrar otra ilustración de WoW cada minuto.</small>
            </span>
            <span class="interface-switch">
              <input id="page-background-auto-setting" type="checkbox" role="switch" data-page-background-auto-setting>
              <span class="interface-switch-track" aria-hidden="true"></span>
            </span>
          </label>
        </div>

        <footer class="interface-options-footer">
          <div class="interface-options-footer-status">
            <span data-wow-cursor-status aria-live="polite">Cursor activado · sonidos activados</span>
            <span data-page-background-status aria-live="polite">Fondo 1 de 6</span>
          </div>
          <div class="interface-options-footer-actions">
            <button type="button" class="interface-options-next-background" data-page-background-next>
              <span aria-hidden="true">◈</span> Cambiar fondo
            </button>
            <button type="button" data-interface-options-close>Cerrar</button>
          </div>
        </footer>
      </section>
    </details>
  </div>
</header>
<?php if(!Auth::check()): ?>
<dialog class="account-auth-dialog" id="account-auth-dialog" aria-labelledby="account-auth-title">
  <section class="auth-card account-auth-dialog-card">
    <button class="account-auth-dialog-close" type="button" data-close-auth aria-label="Cerrar ventana">×</button>
    <div class="auth-card-heading">
      <div class="auth-card-mark" aria-hidden="true">Y</div>
      <div><span class="eyebrow">CUENTA DE JUGADOR</span><h2 id="account-auth-title">Tu aventura comienza aquí</h2></div>
    </div>
    <div class="auth-tabs" role="tablist" aria-label="Acceso o registro">
      <button class="auth-tab is-active" type="button" role="tab" aria-selected="true" data-switch-auth="login">Iniciar sesión</button>
      <button class="auth-tab" type="button" role="tab" aria-selected="false" data-switch-auth="register">Registrarse</button>
    </div>
    <div class="auth-forms">
      <div data-auth-panel="login">
        <form class="form auth-form auth-login" method="post" action="/login" id="login">
          <div class="auth-form-intro"><h3>Inicia tu aventura</h3><p>Introduce los datos de tu cuenta para continuar.</p></div>
          <?= Csrf::field() ?>
          <label>Nombre de cuenta
            <input name="username" minlength="3" maxlength="16" required autocomplete="username" placeholder="Tu nombre de usuario">
          </label>
          <label>Contraseña
            <input name="password" type="password" required autocomplete="current-password" placeholder="Tu contraseña">
          </label>
          <p class="auth-form-footer"><a href="/recuperar">¿Has olvidado tu contraseña?</a></p>
          
          <?php if (class_exists(Captcha::class) && method_exists(Captcha::class,'question') && method_exists(Captcha::class,'tokenField')): ?>
          <label class="auth-captcha-label">Verificación matemática · <?= Http::escape(Captcha::question('login')) ?>
            <input name="captcha_answer" type="text" inputmode="numeric" pattern="[0-9]+" maxlength="2" required autocomplete="off" placeholder="Resultado">
          </label>
          <?= Captcha::tokenField('login') ?>
          <?php endif; ?>
          <button class="button auth-submit" type="submit">Entrar al reino</button>
          <p class="auth-form-footer">¿Todavía no tienes cuenta? <button class="auth-form-footer-switch" type="button" data-switch-auth="register">Registrarse</button></p>
        </form>
      </div>
      <div data-auth-panel="register" hidden>
        <form class="form auth-form auth-register" method="post" action="/register" id="register">
          <div class="auth-form-intro"><h3>Crea tu cuenta</h3><p>Prepárate para descubrir Azeroth.</p></div>
          <?= Csrf::field() ?>
          <label>Nombre de cuenta
            <input name="username" minlength="3" maxlength="16" pattern="[A-Za-z0-9]+" required autocomplete="username" placeholder="Elige un nombre de usuario">
          </label>
          <label>Correo de Yaniel Mail
            <input name="email" type="email" maxlength="254" required autocomplete="email" placeholder="jugador@yaniel.mail">
          </label>
          <label>Contraseña
            <input name="password" type="password" minlength="6" maxlength="16" required autocomplete="new-password" placeholder="Crea una contraseña">
          </label>
          <label>Repetir contraseña
            <input name="password_confirm" type="password" minlength="6" maxlength="16" required autocomplete="new-password" placeholder="Repite tu contraseña">
          </label>
          
          <?php if (class_exists(Captcha::class) && method_exists(Captcha::class,'question') && method_exists(Captcha::class,'tokenField')): ?>
          <label class="auth-captcha-label">Verificación matemática · <?= Http::escape(Captcha::question('register')) ?>
            <input name="captcha_answer" type="text" inputmode="numeric" pattern="[0-9]+" maxlength="2" required autocomplete="off" placeholder="Resultado">
          </label>
          <?= Captcha::tokenField('register') ?>
          <?php endif; ?>
          <button class="button auth-submit" type="submit">Crear mi cuenta</button>
          <p class="auth-form-footer">¿Ya tienes una cuenta? <button class="auth-form-footer-switch" type="button" data-switch-auth="login">Iniciar sesión</button></p>
        </form>
      </div>
    </div>
    <div class="auth-security"><span aria-hidden="true">🔒</span> Acceso protegido · Autenticación SRP6 de WoW 3.3.5a</div>
  </section>
</dialog>
<?php endif; ?>

<main class="container">
  <?php if($flash): ?><div class="alert <?= Http::escape($flash['type']??'info') ?>"><?= Http::escape($flash['message']??'') ?></div><?php endif; ?>
  <?= $content ?>
</main>

<section class="cookie-consent" id="cookie-consent" aria-label="Preferencias de cookies" hidden>
  <div class="cookie-consent-card">
    <div class="cookie-consent-copy">
      <span class="cookie-consent-eyebrow">TU PRIVACIDAD</span>
      <h2>Tu privacidad importa</h2>
      <p>Usamos almacenamiento necesario para que YanielCMS funcione. Las categorías opcionales quedan guardadas según tu elección. Actualmente no hay herramientas de analítica conectadas; si se añaden, deberán respetar este consentimiento. Puedes cambiar tu elección cuando quieras.</p>
    </div>
    <div class="cookie-consent-actions">
      <button type="button" class="cookie-button cookie-button-primary" data-cookie-accept-all>Aceptar todas</button>
      <button type="button" class="cookie-button" data-cookie-reject>Rechazar opcionales</button>
      <button type="button" class="cookie-button cookie-button-text" data-cookie-settings>Configurar</button>
    </div>
    <div class="cookie-consent-settings" data-cookie-settings-panel hidden>
      <div class="cookie-setting-row"><span><strong>Necesarias</strong><small>Imprescindibles para seguridad, sesión y funcionamiento.</small></span><label class="cookie-switch"><input type="checkbox" checked disabled aria-label="Cookies necesarias siempre activas"><span></span></label></div>
      <div class="cookie-setting-row"><span><strong>Preferencias</strong><small>Recordar opciones y personalización de la web.</small></span><label class="cookie-switch"><input type="checkbox" data-cookie-preferences><span></span></label></div>
      <div class="cookie-setting-row"><span><strong>Estadísticas</strong><small>Medir el uso de la web para mejorarla. No se activa ningún servicio de análisis hasta que se configure.</small></span><label class="cookie-switch"><input type="checkbox" data-cookie-analytics><span></span></label></div>
      <button type="button" class="cookie-button cookie-button-primary" data-cookie-save>Guardar mi elección</button>
    </div>
  </div>
</section>
<footer class="site-footer">© <?= date('Y') ?> <?= Http::escape(\Yaniel\Core\Env::get('SERVER_NAME','Yaniel CMS')) ?> · AzerothCore 3.3.5a</footer>
<button type="button" class="cookie-preferences-link" data-cookie-reopen hidden>Preferencias de cookies</button>
<?php foreach (($pageScripts ?? []) as $script): ?>
<?php $scriptUrl = $versionedPageAsset((string) $script); ?>
<script src="<?= Http::escape($scriptUrl) ?>" defer></script>
<?php endforeach; ?>
<script src="<?= Http::escape($versionedPageAsset('/assets/js/interface-options.js')) ?>" defer></script>
<script src="<?= Http::escape($versionedPageAsset('/assets/js/ui-sounds.js')) ?>" defer></script>
<script src="/assets/js/site.js?v=<?= Http::escape($siteJsVersion) ?>" defer></script>
</body></html>

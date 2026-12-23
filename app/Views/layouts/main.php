<?php
use Yaniel\Core\{Auth,Csrf,Http,Translator};
use Yaniel\Models\AccountProfileRepository;
$flash=$flash??null;
$siteJsFile=dirname(__DIR__,3).'/assets/js/site.js';
$siteJsVersion=is_file($siteJsFile)?(string)filemtime($siteJsFile):'1';
$avatarUrl=null;
$displayName=(string)(Auth::username() ?? '');
if(Auth::check()){
  try{
    $profileRepository=new AccountProfileRepository();
    $avatar=$profileRepository->avatarFor((int)Auth::id());
    if(is_string($avatar) && preg_match('/^avatar_[a-f0-9]{32}\\.(?:jpg|gif|webp)$/', $avatar)){
      $avatarPath=YANIEL_ROOT.'/uploads/perfiles/'.$avatar;
      if(is_file($avatarPath) && is_readable($avatarPath)){
        $avatarUrl='/cuenta/avatar?v='.(string)filemtime($avatarPath);
      }
    }
    $displayName=$profileRepository->displayNameFor((int)Auth::id()) ?? $displayName;
  }catch(\Throwable $error){error_log('[layout:avatar] '.$error->getMessage());}
}
$navIcon=static fn(string $name): string => '<svg class="nav-icon" aria-hidden="true" focusable="false"><use href="/assets/icons/nav.svg#'.Http::escape($name).'"></use></svg>';
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
  <meta name="color-scheme" content="dark">
  <link rel="icon" type="image/svg+xml" href="/favicon.svg">
  <title><?= Http::escape($pageTitle??'Yaniel CMS') ?> · <?= Http::escape(\Yaniel\Core\Env::get('SERVER_NAME','Yaniel CMS')) ?></title>
  <link rel="stylesheet" href="/assets/css/site.css">
  <?php $adminCssFile = dirname(__DIR__,3).'/assets/css/admin-panel.css'; $adminCssVersion = is_file($adminCssFile) ? (string) filemtime($adminCssFile) : '1'; ?>
  <link rel="stylesheet" href="/assets/css/admin-panel.css?v=<?= Http::escape($adminCssVersion) ?>">
  <link rel="stylesheet" href="/assets/css/nav-icons.css">
  <?php $userMenuCssFile = dirname(__DIR__,3).'/assets/css/user-menu.css'; $userMenuCssVersion = is_file($userMenuCssFile) ? (string) filemtime($userMenuCssFile) : '1'; ?>
  <link rel="stylesheet" href="/assets/css/user-menu.css?v=<?= Http::escape($userMenuCssVersion) ?>">
  <?php $avatarFrameCssFile = dirname(__DIR__,3).'/assets/css/avatar-frame.css'; $avatarFrameCssVersion = is_file($avatarFrameCssFile) ? (string) filemtime($avatarFrameCssFile) : '1'; ?>
  <link rel="stylesheet" href="/assets/css/avatar-frame.css?v=<?= Http::escape($avatarFrameCssVersion) ?>">
  <?php foreach (($pageStylesheets ?? []) as $stylesheet): ?>
    <link rel="stylesheet" href="<?= Http::escape($stylesheet) ?>">
  <?php endforeach; ?>
</head>
<body>
<header class="site-header">
  <a class="brand" href="/">YANIEL <span>CMS</span></a>
  <nav class="main-nav" aria-label="Navegación principal">
    <a href="/noticias"><?= $navIcon('newspaper') ?><span>Noticias</span></a><a href="/reglas"><?= $navIcon('scroll') ?><span>Reglas</span></a><a href="/guias"><?= $navIcon('book-open') ?><span>Guías</span></a><a href="/facciones"><?= $navIcon('users') ?><span>Facciones</span></a><a href="/ranking"><?= $navIcon('trophy') ?><span>Ranking</span></a><a href="/mapa"><?= $navIcon('map-pin') ?><span>Mapa</span></a><a href="/hermandades"><?= $navIcon('users') ?><span>Hermandades</span></a><a href="/sanciones"><?= $navIcon('ban') ?><span>Sanciones</span></a><a href="/armeria"><?= $navIcon('shield') ?><span>Armería</span></a><a href="/calculador-talentos"><?= $navIcon('book-open') ?><span>Talentos</span></a><a href="/profesiones"><?= $navIcon('briefcase') ?><span>Profesiones</span></a>
    <?php if(Auth::check()): ?>
      <a href="/tienda"><?= $navIcon('shopping-bag') ?><span>Tienda</span></a><a href="/teletransporte"><?= $navIcon('map-pin') ?><span>Teletransporte</span></a>
    <?php endif; ?>
  </nav>
  <div class="header-actions">
    <?php if(Auth::check()): ?>
      <details class="user-menu" data-user-menu>
        <summary class="user-menu-trigger" aria-label="Abrir menú de usuario">
          <span class="header-avatar-round">
            <?php if($avatarUrl): ?>
              <img id="yaniel-header-avatar-img" width="32" height="32" src="<?= Http::escape($avatarUrl) ?>" alt="Foto de perfil">
            <?php else: ?>
              <span class="header-avatar-fallback" aria-hidden="true"><?= Http::escape(mb_substr((string)Auth::username(),0,1)) ?></span>
            <?php endif; ?>
          </span>
          <span class="signed-user"><?= Http::escape($displayName) ?></span>
          <span class="user-menu-caret" aria-hidden="true"></span>
        </summary>
        <div class="user-menu-dropdown">
          <a class="user-menu-item" href="/cuenta"><?= $navIcon('user') ?><span>Mi cuenta</span></a>
          <?php if(Auth::isAdmin()): ?>
            <a class="user-menu-item user-menu-gm" href="/admin"><?= $navIcon('shield') ?><span>Panel GM</span></a>
          <?php endif; ?>
          <div class="user-menu-divider" aria-hidden="true"></div>
          <form method="post" action="/logout" class="user-menu-logout">
            <?= Csrf::field() ?>
            <button class="user-menu-item user-menu-logout-button" type="submit"><?= $navIcon('log-out') ?><span>Cerrar sesión</span></button>
          </form>
        </div>
      </details>
    <?php endif; ?>
  </div>
</header>
<main class="container">
  <?php if($flash): ?><div class="alert <?= Http::escape($flash['type']??'info') ?>"><?= Http::escape($flash['message']??'') ?></div><?php endif; ?>
  <?= $content ?>
</main>
<footer class="site-footer">© <?= date('Y') ?> <?= Http::escape(\Yaniel\Core\Env::get('SERVER_NAME','Yaniel CMS')) ?> · AzerothCore 3.3.5a</footer>
<?php foreach (($pageScripts ?? []) as $script): ?>
<script src="<?= Http::escape($script) ?>" defer></script>
<?php endforeach; ?>
<script src="/assets/js/site.js?v=<?= Http::escape($siteJsVersion) ?>" defer></script>
</body></html>

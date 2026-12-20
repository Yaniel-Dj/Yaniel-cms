<?php
use Yaniel\Core\{Auth,Csrf,Http,Translator};
use Yaniel\Models\AccountProfileRepository;
$lang=Translator::lang();
$flash=$flash??null;
$siteJsFile=dirname(__DIR__,3).'/assets/js/site.js';
$siteJsVersion=is_file($siteJsFile)?(string)filemtime($siteJsFile):'1';
$avatarUrl=null;
$displayName=(string)(Auth::username() ?? '');
$avatarFrameUrl='/assets/images/avatar-frames/marco-legendario.svg';
if(Auth::check()){
  try{
    $profileRepository=new AccountProfileRepository();
    $avatar=$profileRepository->avatarFor((int)Auth::id());
    if(is_string($avatar) && preg_match('/^avatar_[a-f0-9]{32}\\.jpg$/', $avatar)){
      $avatarPath=YANIEL_ROOT.'/uploads/perfiles/'.$avatar;
      if(is_file($avatarPath) && is_readable($avatarPath)){
        $avatarUrl='/cuenta/avatar?v='.(string)filemtime($avatarPath);
      }
    }
    $displayName=$profileRepository->displayNameFor((int)Auth::id()) ?? $displayName;
    $avatarFrame=$profileRepository->frameFor((int)Auth::id());
    if(in_array($avatarFrame,['marco-bronce','marco-arcano','marco-legendario','marco-esmeralda','marco-escarcha','marco-sombra'],true)){
      $avatarFrameUrl='/assets/images/avatar-frames/'.$avatarFrame.'.svg';
    }
  }catch(\Throwable $error){error_log('[layout:avatar] '.$error->getMessage());}
}
$navIcon=static fn(string $name): string => '<svg class="nav-icon" aria-hidden="true" focusable="false"><use href="/assets/icons/nav.svg#'.Http::escape($name).'"></use></svg>';
?>
<!doctype html>
<html lang="<?= Http::escape($lang) ?>">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
  <meta name="color-scheme" content="dark">
  <link rel="icon" type="image/svg+xml" href="/favicon.svg">
  <title><?= Http::escape($pageTitle??'Yaniel CMS') ?> · <?= Http::escape(\Yaniel\Core\Env::get('SERVER_NAME','Yaniel CMS')) ?></title>
  <link rel="stylesheet" href="/assets/css/site.css">
  <link rel="stylesheet" href="/assets/css/nav-icons.css">
  <link rel="stylesheet" href="/assets/css/avatar-frame.css">
  <?php foreach (($pageStylesheets ?? []) as $stylesheet): ?>
    <link rel="stylesheet" href="<?= Http::escape($stylesheet) ?>">
  <?php endforeach; ?>
</head>
<body>
<header class="site-header">
  <a class="brand" href="/">YANIEL <span>CMS</span></a>
  <nav class="main-nav" aria-label="<?= Http::escape($lang === 'en' ? 'Main navigation' : 'Navegación principal') ?>">
    <a href="/noticias"><?= $navIcon('newspaper') ?><span>Noticias</span></a><a href="/reglas"><?= $navIcon('scroll') ?><span>Reglas</span></a><a href="/guias"><?= $navIcon('book-open') ?><span>Guías</span></a><a href="/facciones"><?= $navIcon('users') ?><span>Facciones</span></a><a href="/ranking"><?= $navIcon('trophy') ?><span>Ranking</span></a><a href="/sanciones"><?= $navIcon('ban') ?><span>Sanciones</span></a><a href="/armeria"><?= $navIcon('shield') ?><span>Armería</span></a><a href="/profesiones"><?= $navIcon('briefcase') ?><span>Profesiones</span></a>
    <?php if(Auth::check()): ?>
      <a href="/cuenta"><?= $navIcon('user') ?><span>Mi cuenta</span></a><a href="/tienda"><?= $navIcon('shopping-bag') ?><span>Tienda</span></a><a href="/teletransporte"><?= $navIcon('map-pin') ?><span>Teletransporte</span></a><a href="/rifa"><?= $navIcon('ticket') ?><span>Rifa</span></a><a href="/canjear"><?= $navIcon('ticket') ?><span>Canjear</span></a>
      <?php if(Auth::isAdmin()): ?><a class="gm-link" href="/admin"><?= $navIcon('shield') ?><span>Panel GM</span></a><?php endif; ?>
    <?php endif; ?>
  </nav>
  <div class="header-actions">
    <a class="lang" href="?lang=es" aria-label="Español"><?= $navIcon('languages') ?><span>ES</span></a><a class="lang" href="?lang=en" aria-label="English"><span>EN</span></a>
    <?php if(Auth::check()): ?><span class="header-avatar-frame"><span class="header-avatar-inner"><?php if($avatarUrl): ?><img src="<?= Http::escape($avatarUrl) ?>" alt="Foto de perfil"><?php else: ?><span class="header-avatar-fallback" aria-hidden="true"><?= Http::escape(mb_substr((string)Auth::username(),0,1)) ?></span><?php endif; ?></span><img class="header-avatar-art" src="<?= Http::escape($avatarFrameUrl) ?>" alt=""></span><span class="signed-user"><?= Http::escape($displayName) ?></span><form method="post" action="/logout" class="inline-form"><?= Csrf::field() ?><button class="button button-small button-danger" type="submit"><?= $navIcon('log-out') ?><span>Salir</span></button></form><?php endif; ?>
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

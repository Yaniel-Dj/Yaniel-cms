<?php
use Yaniel\Core\{Auth,Csrf,Http,Translator};
$lang=Translator::lang();
$flash=$flash??null;
$siteJsFile=dirname(__DIR__,3).'/assets/js/site.js';
$siteJsVersion=is_file($siteJsFile)?(string)filemtime($siteJsFile):'1';
?>
<!doctype html>
<html lang="<?= Http::escape($lang) ?>">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
  <meta name="color-scheme" content="dark">
  <link rel="icon" type="image/svg+xml" href="/favicon.svg">
  <title><?= Http::escape($pageTitle??'Yaniel CMS') ?> · <?= Http::escape(\Yaniel\Core\Env::get('SERVER_NAME','Yaniel CMS')) ?></title>
  <link rel="stylesheet" href="/assets/css/site.css">
  <?php foreach (($pageStylesheets ?? []) as $stylesheet): ?>
    <link rel="stylesheet" href="<?= Http::escape($stylesheet) ?>">
  <?php endforeach; ?>
</head>
<body>
<header class="site-header">
  <a class="brand" href="/">YANIEL <span>CMS</span></a>
  <nav class="main-nav">
    <a href="/noticias">Noticias</a><a href="/reglas">Reglas</a><a href="/guias">Guías</a><a href="/facciones">Facciones</a><a href="/ranking">Ranking</a><a href="/sanciones">Sanciones</a><a href="/armeria">Armería</a><a href="/profesiones">Profesiones</a>
    <?php if(Auth::check()): ?>
      <a href="/cuenta">Mi cuenta</a><a href="/tienda">Tienda</a><a href="/teletransporte">Teletransporte</a><a href="/rifa">Rifa</a><a href="/canjear">Canjear</a>
      <?php if(Auth::isAdmin()): ?><a class="gm-link" href="/admin">Panel GM</a><?php endif; ?>
    <?php endif; ?>
  </nav>
  <div class="header-actions">
    <a class="lang" href="?lang=es">ES</a><a class="lang" href="?lang=en">EN</a>
    <?php if(Auth::check()): ?><span class="signed-user"><?= Http::escape(Auth::username()) ?></span><form method="post" action="/logout" class="inline-form"><?= Csrf::field() ?><button class="button button-small button-danger" type="submit">Salir</button></form><?php endif; ?>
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

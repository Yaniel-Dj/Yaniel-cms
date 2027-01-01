<?php
use Yaniel\Core\Http;
$author = $profile['author'];
$registeredAt = is_string($profile['registered_at'] ?? null) ? strtotime($profile['registered_at']) : false;
?>
<section class="forum-page">
  <?php require __DIR__ . '/toolbar.php'; ?>
  <nav class="forum-breadcrumb" aria-label="Ruta de navegación"><a href="/foro">Foro</a><span>›</span><strong>Perfil de jugador</strong></nav>
  <header class="forum-profile-card">
    <img class="forum-profile-avatar" src="<?= Http::escape($author['avatar_url']) ?>" alt="Foto de perfil de <?= Http::escape($author['name']) ?>" width="128" height="128" loading="eager" decoding="async" fetchpriority="high">
    <div class="forum-profile-main">
      <span class="eyebrow">PERFIL DE LA COMUNIDAD</span>
      <h1><?= Http::escape($author['name']) ?></h1>
      <?php if (!empty($author['rank']['image'])): ?><img class="yaniel-rank-image" src="<?= Http::escape($author['rank']['image']) ?>" alt="<?= Http::escape($author['rank']['label']) ?>" title="<?= Http::escape($author['rank']['label']) ?>" loading="eager" decoding="async"><?php elseif (!empty($author['rank'])): ?><span class="<?= Http::escape($author['rank']['class']) ?>"><?= Http::escape($author['rank']['label']) ?></span><?php endif; ?>
      <p><?= !empty($author['is_staff']) ? 'Equipo del reino' : 'Miembro de la comunidad' ?></p>
      <small><?= $registeredAt ? 'Cuenta registrada el ' . date('d/m/Y', $registeredAt) : 'Miembro de Yaniel CMS' ?></small>
    </div>
    <?php if (!empty($author['is_staff'])): ?><span class="forum-flag is-staff">Equipo</span><?php endif; ?>
  </header>
  <div class="forum-profile-stats">
    <div><strong><?= (int) $profile['topics'] ?></strong><span>Temas creados</span></div>
    <div><strong><?= (int) $profile['replies'] ?></strong><span>Respuestas</span></div>
    <div><strong><?= (int) $profile['reactions_received'] ?></strong><span>Me gusta recibidos</span></div>
  </div>
  <a class="forum-back-link" href="/foro">← Volver al foro</a>
</section>

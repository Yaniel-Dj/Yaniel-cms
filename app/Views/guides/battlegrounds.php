<?php use Yaniel\Core\Http; ?>
<section class="battleground-library" id="campos-batalla">
  <header class="battleground-heading">
    <div><div class="eyebrow">JcJ · WOTLK 3.3.5a</div><h2>Campos de batalla</h2>
    <p>Guías de objetivos, reglas, puntos estratégicos, tácticas y recompensas de los seis campos de batalla de Wrath of the Lich King.</p></div>
    <span class="battleground-total"><?= count($battlegrounds ?? []) ?> CAMPOS</span>
  </header>
  <nav class="battleground-nav" aria-label="Campos de batalla">
    <?php foreach (($battlegrounds ?? []) as $bg): ?>
      <a href="#campo-<?= Http::escape($bg['slug']) ?>"><?= Http::escape($bg['name']) ?></a>
    <?php endforeach; ?>
  </nav>
  <div class="battleground-grid">
  <?php foreach (($battlegrounds ?? []) as $bg): ?>
    <?php $heroPath = '/assets/img/guias/pvp/' . ($bg['images']['hero'] ?? ''); ?>
    <article class="battleground-card">
      <a class="battleground-card-link" href="#campo-<?= Http::escape($bg['slug']) ?>">
        <div class="battleground-card-art">
          <?php if (!empty($bg['existing_detail']) && is_file(dirname(__DIR__, 3) . '/assets/img/guias/pvp/' . $bg['existing_detail'])): ?>
            <img src="/assets/img/guias/pvp/<?= Http::escape($bg['existing_detail']) ?>" alt="Mapa de <?= Http::escape($bg['name']) ?>" loading="lazy">
          <?php else: ?><span>CAMPO DE BATALLA</span><?php endif; ?>
        </div>
        <div class="battleground-card-body"><h3><?= Http::escape($bg['name']) ?></h3><p><?= Http::escape($bg['level']) ?> · <?= Http::escape($bg['teams']) ?></p><span>Ver guía completa →</span></div>
      </a>
    </article>
  <?php endforeach; ?>
  </div>
  <div class="battleground-details">
  <?php foreach (($battlegrounds ?? []) as $bg): ?>
    <article class="battleground-detail" id="campo-<?= Http::escape($bg['slug']) ?>">
      <header><div class="eyebrow">GUÍA DE CAMPO DE BATALLA</div><h3><?= Http::escape($bg['name']) ?></h3><p><?= Http::escape($bg['factions']) ?></p></header>
      <div class="battleground-facts">
        <div><span>Nivel</span><strong><?= Http::escape($bg['level']) ?></strong></div>
        <div><span>Jugadores</span><strong><?= Http::escape($bg['teams']) ?></strong></div>
        <div><span>Ubicación</span><strong><?= Http::escape($bg['location']) ?></strong></div>
      </div>
      <div class="battleground-images">
        <?php if (!empty($bg['existing_detail']) && is_file(dirname(__DIR__, 3) . '/assets/img/guias/pvp/' . $bg['existing_detail'])): ?>
          <figure><img src="/assets/img/guias/pvp/<?= Http::escape($bg['existing_detail']) ?>" alt="Detalle del mapa de <?= Http::escape($bg['name']) ?>"><figcaption>Imagen de referencia de la zona</figcaption></figure>
        <?php endif; ?>
        <?php if (!empty($bg['existing_map']) && is_file(dirname(__DIR__, 3) . '/assets/img/guias/pvp/' . $bg['existing_map'])): ?>
          <figure><img src="/assets/img/guias/pvp/<?= Http::escape($bg['existing_map']) ?>" alt="Mapa de <?= Http::escape($bg['name']) ?>"><figcaption>Mapa del campo de batalla</figcaption></figure>
        <?php else: ?>
          <figure class="battleground-image-pending"><span>Imagen pendiente</span><figcaption><?= Http::escape($bg['images']['hero']) ?></figcaption></figure>
          <figure class="battleground-image-pending"><span>Mapa pendiente</span><figcaption><?= Http::escape($bg['images']['map']) ?></figcaption></figure>
        <?php endif; ?>
      </div>
      <section><h4>Objetivo principal</h4><p><?= Http::escape($bg['objective']) ?></p></section>
      <section><h4>Cómo se gana</h4><p><?= Http::escape($bg['win']) ?></p></section>
      <section><h4>Reglas del campo</h4><ul><?php foreach ($bg['rules'] as $rule): ?><li><?= Http::escape($rule) ?></li><?php endforeach; ?></ul></section>
      <section><h4>Puntos estratégicos</h4><ul><?php foreach ($bg['points'] as $point): ?><li><?= Http::escape($point) ?></li><?php endforeach; ?></ul></section>
      <section><h4>Estrategia y consejos</h4><ul><?php foreach ($bg['strategy'] as $tip): ?><li><?= Http::escape($tip) ?></li><?php endforeach; ?></ul></section>
      <section class="battleground-rewards"><h4>Recompensas</h4><p><?= Http::escape($bg['rewards']) ?></p></section>
      <a class="battleground-back" href="#campos-batalla">Volver a los campos de batalla ↑</a>
    </article>
  <?php endforeach; ?>
  </div>
</section>

<?php
use Yaniel\\Core\\Http;

$totalOnline = (int) ($onlineStats['total'] ?? 0);
$characterCount = count($onlineCharacters ?? []);
?>
<section class="online-page" data-online-players data-refresh-seconds="10" data-refresh-url="/jugadores.php?format=json">
  <header class="page-heading online-heading">
    <div class="eyebrow"><?= 'ACTIVIDAD DEL REINO EN DIRECTO' ?></div>
    <div class="online-heading-row">
      <div>
        <h1><?= 'Jugadores conectados' ?></h1>
        <p><?= 'Descubre quién está recorriendo Azeroth en este momento.' ?></p>
      </div>
      <div class="online-live"><span></span><?= 'EN VIVO' ?></div>
    </div>
    <p class="online-updated" data-online-updated><?= 'Última actualización:' ?> <?= Http::escape($onlineUpdatedAt ?? '') ?> · <?= 'Se actualiza cada 10 segundos' ?></p>
  </header>

  <?php if (!empty($onlineDatabaseError)): ?>
    <div class="alert error"><?= 'No se pudo cargar la lista de jugadores. Revisa la conexión con la base de datos de personajes.' ?></div>
  <?php else: ?>
    <section class="online-stats" aria-label="<?= 'Totales de jugadores conectados' ?>">
      <article class="panel online-stat online-stat-total"><span><?= 'Jugadores conectados' ?></span><strong data-online-total><?= number_format($totalOnline) ?></strong><small><?= 'En todo el reino' ?></small></article>
      <article class="panel online-stat online-stat-alliance"><span><?= \\Yaniel\\Support\\CharacterIcons::faction(1) ?> <?= 'Alianza' ?></span><strong data-online-alliance><?= number_format((int) ($onlineStats['alliance'] ?? 0)) ?></strong><small><?= 'Personajes conectados' ?></small></article>
      <article class="panel online-stat online-stat-horde"><span><?= \\Yaniel\\Support\\CharacterIcons::faction(2) ?> <?= 'Horda' ?></span><strong data-online-horde><?= number_format((int) ($onlineStats['horde'] ?? 0)) ?></strong><small><?= 'Personajes conectados' ?></small></article>
    </section>

    <section class="panel online-list-panel">
      <div class="section-heading online-list-heading">
        <div><div class="eyebrow"><?= 'EL REINO AHORA MISMO' ?></div><h2><?= 'Personajes conectados' ?></h2></div>
        <span class="tag" data-online-count><?= number_format(min($totalOnline, 200)) ?><?= $totalOnline > 200 ? '+' : '' ?> / <?= number_format($totalOnline) ?></span>
      </div>

      <div class="table-wrap online-table-wrap" data-online-table-wrap <?= $characterCount === 0 ? 'hidden' : '' ?>>
        <table class="online-table">
          <thead><tr><th><?= 'Personaje' ?></th><th><?= 'Nivel' ?></th><th><?= 'Raza / Clase' ?></th><th><?= 'Hermandad' ?></th><th><?= 'Ubicación' ?></th><th><?= 'Estado' ?></th></tr></thead>
          <tbody data-online-rows><?php require __DIR__ . '/rows.php'; ?></tbody>
        </table>
      </div>
      <div class="online-empty" data-online-empty <?= $characterCount > 0 ? 'hidden' : '' ?>>
        <span aria-hidden="true">⚔</span><h3><?= 'No hay jugadores conectados' ?></h3><p><?= 'Cuando alguien entre al reino, su personaje aparecerá aquí.' ?></p>
      </div>
      <p class="online-location-note"><?= 'La ubicación se basa en la última zona guardada por el servidor del juego.' ?></p>
      <p class="online-limit-note" data-online-limit-note <?= $totalOnline <= $characterCount ? 'hidden' : '' ?>><?= 'Mostrando los primeros 200 personajes conectados.' ?></p>
    </section>
  <?php endif; ?>
</section>

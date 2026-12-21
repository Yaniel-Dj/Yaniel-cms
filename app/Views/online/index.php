<?php
use Yaniel\Core\Http;
use Yaniel\Support\CharacterIcons;

$totalOnline = (int) ($onlineStats['total'] ?? 0);
?>
<section class="online-page" data-online-players data-refresh-seconds="30">
  <header class="page-heading online-heading">
    <div class="eyebrow"><?= 'ACTIVIDAD DEL REINO EN DIRECTO' ?></div>
    <div class="online-heading-row">
      <div>
        <h1><?= 'Jugadores conectados' ?></h1>
        <p><?= 'Descubre quién está recorriendo Azeroth en este momento.' ?></p>
      </div>
      <div class="online-live"><span></span><?= 'EN VIVO' ?></div>
    </div>
    <p class="online-updated"><?= 'Última actualización:' ?> <?= Http::escape($onlineUpdatedAt ?? '') ?> · <?= 'Se actualiza cada 30 segundos' ?></p>
  </header>

  <?php if (!empty($onlineDatabaseError)): ?>
    <div class="alert error"><?= 'No se pudo cargar la lista de jugadores. Revisa la conexión con la base de datos de personajes.' ?></div>
  <?php else: ?>
    <section class="online-stats" aria-label="<?= 'Totales de jugadores conectados' ?>">
      <article class="panel online-stat online-stat-total"><span><?= 'Jugadores conectados' ?></span><strong><?= number_format($totalOnline) ?></strong><small><?= 'En todo el reino' ?></small></article>
      <article class="panel online-stat online-stat-alliance"><span><?= CharacterIcons::faction(1) ?> <?= 'Alianza' ?></span><strong><?= number_format((int) ($onlineStats['alliance'] ?? 0)) ?></strong><small><?= 'Personajes conectados' ?></small></article>
      <article class="panel online-stat online-stat-horde"><span><?= CharacterIcons::faction(2) ?> <?= 'Horda' ?></span><strong><?= number_format((int) ($onlineStats['horde'] ?? 0)) ?></strong><small><?= 'Personajes conectados' ?></small></article>
    </section>

    <section class="panel online-list-panel">
      <div class="section-heading online-list-heading">
        <div><div class="eyebrow"><?= 'EL REINO AHORA MISMO' ?></div><h2><?= 'Personajes conectados' ?></h2></div>
        <span class="tag"><?= number_format(min($totalOnline, 200)) ?><?= $totalOnline > 200 ? '+' : '' ?> / <?= number_format($totalOnline) ?></span>
      </div>

      <?php if (empty($onlineCharacters)): ?>
        <div class="online-empty"><span aria-hidden="true">⚔</span><h3><?= 'No hay jugadores conectados' ?></h3><p><?= 'Cuando alguien entre al reino, su personaje aparecerá aquí.' ?></p></div>
      <?php else: ?>
        <div class="table-wrap online-table-wrap">
          <table class="online-table">
            <thead><tr><th><?= 'Personaje' ?></th><th><?= 'Nivel' ?></th><th><?= 'Raza / Clase' ?></th><th><?= 'Hermandad' ?></th><th><?= 'Ubicación' ?></th><th><?= 'Estado' ?></th></tr></thead>
            <tbody>
              <?php foreach ($onlineCharacters as $character): ?>
                <tr>
                  <td>
                    <a class="online-character" href="/armeria?guid=<?= (int) $character['guid'] ?>">
                      <?= CharacterIcons::avatar((int) $character['race'], (int) $character['gender'], 'online-avatar') ?>
                      <span><strong><?= Http::escape($character['name']) ?></strong><small><?= CharacterIcons::faction((int) $character['race']) ?> <?= in_array((int) $character['race'], [2,5,6,8,10], true) ? ('Horda') : ('Alianza') ?></small></span>
                    </a>
                  </td>
                  <td><span class="online-level"><?= (int) $character['level'] ?></span></td>
                  <td><?= CharacterIcons::identity((int) $character['race'], (int) $character['gender'], (int) $character['class']) ?></td>
                  <td><?= trim((string) ($character['guild_name'] ?? '')) !== '' ? Http::escape($character['guild_name']) : '<span class="online-muted">' . ('Sin hermandad') . '</span>' ?></td>
                  <td>
                    <span class="online-location" title="<?= Http::escape($character['location_name'] ?? 'Ubicación no disponible') ?>">
                      <span class="online-location-icon" aria-hidden="true">⌖</span>
                      <span class="online-location-copy">
                        <strong><?= Http::escape($character['location_name'] ?? 'Ubicación no disponible') ?></strong>
                        <?php if (!empty($character['location_map_name'])): ?><small><?= Http::escape($character['location_map_name']) ?></small><?php endif; ?>
                      </span>
                    </span>
                  </td>
                  <td><span class="online-status"><i></i><?= 'En línea' ?></span></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <p class="online-location-note"><?= 'La ubicación se basa en la última zona guardada por el servidor del juego.' ?></p>
        <?php if ($totalOnline > count($onlineCharacters)): ?><p class="online-limit-note"><?= 'Mostrando los primeros 200 personajes conectados.' ?></p><?php endif; ?>
      <?php endif; ?>
    </section>
  <?php endif; ?>
</section>

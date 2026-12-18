<?php
use Yaniel\Core\Http;
use Yaniel\Support\CharacterIcons;

$isEnglish = ($lang ?? 'es') === 'en';
$totalOnline = (int) ($onlineStats['total'] ?? 0);
?>
<section class="online-page" data-online-players data-refresh-seconds="30">
  <header class="page-heading online-heading">
    <div class="eyebrow"><?= $isEnglish ? 'LIVE REALM ACTIVITY' : 'ACTIVIDAD DEL REINO EN DIRECTO' ?></div>
    <div class="online-heading-row">
      <div>
        <h1><?= $isEnglish ? 'Players online' : 'Jugadores conectados' ?></h1>
        <p><?= $isEnglish ? 'See who is exploring Azeroth right now.' : 'Descubre quién está recorriendo Azeroth en este momento.' ?></p>
      </div>
      <div class="online-live"><span></span><?= $isEnglish ? 'LIVE' : 'EN VIVO' ?></div>
    </div>
    <p class="online-updated"><?= $isEnglish ? 'Last update:' : 'Última actualización:' ?> <?= Http::escape($onlineUpdatedAt ?? '') ?> · <?= $isEnglish ? 'Refreshes every 30 seconds' : 'Se actualiza cada 30 segundos' ?></p>
  </header>

  <?php if (!empty($onlineDatabaseError)): ?>
    <div class="alert error"><?= $isEnglish ? 'The online player list could not be loaded. Check the characters database connection.' : 'No se pudo cargar la lista de jugadores. Revisa la conexión con la base de datos de personajes.' ?></div>
  <?php else: ?>
    <section class="online-stats" aria-label="<?= $isEnglish ? 'Online player totals' : 'Totales de jugadores conectados' ?>">
      <article class="panel online-stat online-stat-total"><span><?= $isEnglish ? 'Players online' : 'Jugadores conectados' ?></span><strong><?= number_format($totalOnline) ?></strong><small><?= $isEnglish ? 'Across the realm' : 'En todo el reino' ?></small></article>
      <article class="panel online-stat online-stat-alliance"><span><?= CharacterIcons::faction(1) ?> <?= $isEnglish ? 'Alliance' : 'Alianza' ?></span><strong><?= number_format((int) ($onlineStats['alliance'] ?? 0)) ?></strong><small><?= $isEnglish ? 'Online characters' : 'Personajes conectados' ?></small></article>
      <article class="panel online-stat online-stat-horde"><span><?= CharacterIcons::faction(2) ?> <?= $isEnglish ? 'Horde' : 'Horda' ?></span><strong><?= number_format((int) ($onlineStats['horde'] ?? 0)) ?></strong><small><?= $isEnglish ? 'Online characters' : 'Personajes conectados' ?></small></article>
    </section>

    <section class="panel online-list-panel">
      <div class="section-heading online-list-heading">
        <div><div class="eyebrow"><?= $isEnglish ? 'THE REALM RIGHT NOW' : 'EL REINO AHORA MISMO' ?></div><h2><?= $isEnglish ? 'Connected characters' : 'Personajes conectados' ?></h2></div>
        <span class="tag"><?= number_format(min($totalOnline, 200)) ?><?= $totalOnline > 200 ? '+' : '' ?> / <?= number_format($totalOnline) ?></span>
      </div>

      <?php if (empty($onlineCharacters)): ?>
        <div class="online-empty"><span aria-hidden="true">⚔</span><h3><?= $isEnglish ? 'No players online' : 'No hay jugadores conectados' ?></h3><p><?= $isEnglish ? 'When someone enters the realm, their character will appear here.' : 'Cuando alguien entre al reino, su personaje aparecerá aquí.' ?></p></div>
      <?php else: ?>
        <div class="table-wrap online-table-wrap">
          <table class="online-table">
            <thead><tr><th><?= $isEnglish ? 'Character' : 'Personaje' ?></th><th><?= $isEnglish ? 'Level' : 'Nivel' ?></th><th><?= $isEnglish ? 'Race / Class' : 'Raza / Clase' ?></th><th><?= $isEnglish ? 'Guild' : 'Hermandad' ?></th><th><?= $isEnglish ? 'Status' : 'Estado' ?></th></tr></thead>
            <tbody>
              <?php foreach ($onlineCharacters as $character): ?>
                <tr>
                  <td>
                    <a class="online-character" href="/armeria?guid=<?= (int) $character['guid'] ?>">
                      <?= CharacterIcons::avatar((int) $character['race'], (int) $character['gender'], 'online-avatar') ?>
                      <span><strong><?= Http::escape($character['name']) ?></strong><small><?= CharacterIcons::faction((int) $character['race']) ?> <?= in_array((int) $character['race'], [2,5,6,8,10], true) ? ($isEnglish ? 'Horde' : 'Horda') : ($isEnglish ? 'Alliance' : 'Alianza') ?></small></span>
                    </a>
                  </td>
                  <td><span class="online-level"><?= (int) $character['level'] ?></span></td>
                  <td><?= CharacterIcons::identity((int) $character['race'], (int) $character['gender'], (int) $character['class']) ?></td>
                  <td><?= trim((string) ($character['guild_name'] ?? '')) !== '' ? Http::escape($character['guild_name']) : '<span class="online-muted">' . ($isEnglish ? 'No guild' : 'Sin hermandad') . '</span>' ?></td>
                  <td><span class="online-status"><i></i><?= $isEnglish ? 'Online' : 'En línea' ?></span></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <?php if ($totalOnline > count($onlineCharacters)): ?><p class="online-limit-note"><?= $isEnglish ? 'Showing the first 200 connected characters.' : 'Mostrando los primeros 200 personajes conectados.' ?></p><?php endif; ?>
      <?php endif; ?>
    </section>
  <?php endif; ?>
</section>

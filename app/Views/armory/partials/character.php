<?php
use Yaniel\Core\Http;
use Yaniel\Support\ArmoryPresenter;
use Yaniel\Support\CharacterIcons;

$race = (int) $character['race'];
$class = (int) $character['class'];
$gender = (int) ($character['gender'] ?? 0);
$horde = ArmoryPresenter::isHorde($race);
$preservedSearch = $search !== '' ? '&amp;search=' . rawurlencode($search) : '';
?>
<header class="char-header <?= $horde ? 'horde' : 'alliance' ?>">
  <div class="char-avatar">
    <?= CharacterIcons::avatar($race, $gender, 'char-avatar-img') ?>
  </div>

  <div class="char-identity-copy">
    <h2 class="char-title" style="color:<?= Http::escape(ArmoryPresenter::classColor($class)) ?>;">
      <?= CharacterIcons::classOnly($class, 'lg') ?>
      <span><?= Http::escape($character['name']) ?></span>
      <?php if (!empty($character['title_name'])): ?>
        <span class="title-name"><?= Http::escape($character['title_name']) ?></span>
      <?php endif; ?>
    </h2>
    <div class="char-subtitle">
      Nivel <?= (int) $character['level'] ?>
      <?php if ((int) $character['online'] === 1): ?>
        <span class="online-status">● En línea</span>
      <?php else: ?>
        <span class="offline-status">● Desconectado</span>
      <?php endif; ?>
    </div>
    <?php if (!empty($character['guild']['guild_name'])): ?>
      <a href="/hermandad?id=<?= (int) ($character['guild']['guildid'] ?? 0) ?>" class="char-guild">♜ &lt;<?= Http::escape($character['guild']['guild_name']) ?>&gt;</a>
    <?php endif; ?>
  </div>

  <div class="char-header-actions">
    <?= CharacterIcons::faction($race, 'lg') ?>
    <a href="/armeria<?= $search !== '' ? '?search=' . rawurlencode($search) : '' ?>" class="nice_button back-button">← Volver</a>
  </div>
</header>

<nav class="char-tabs" aria-label="Secciones de la armería">
  <a href="/armeria?guid=<?= (int) $character['guid'] ?>&amp;tab=equipo<?= $preservedSearch ?>" class="char-tab <?= $tab === 'equipo' ? 'active' : '' ?>">Equipo</a>
  <a href="/armeria?guid=<?= (int) $character['guid'] ?>&amp;tab=stats<?= $preservedSearch ?>" class="char-tab <?= $tab === 'stats' ? 'active' : '' ?>">Estadísticas</a>
  <a href="/armeria?guid=<?= (int) $character['guid'] ?>&amp;tab=reputacion<?= $preservedSearch ?>" class="char-tab <?= $tab === 'reputacion' ? 'active' : '' ?>">Reputación</a>
  <a href="/armeria?guid=<?= (int) $character['guid'] ?>&amp;tab=talentos<?= $preservedSearch ?>" class="char-tab <?= $tab === 'talentos' ? 'active' : '' ?>">Talentos</a>
  <a href="/armeria?guid=<?= (int) $character['guid'] ?>&amp;tab=monturas<?= $preservedSearch ?>" class="char-tab <?= $tab === 'monturas' ? 'active' : '' ?>">Monturas</a>
  <a href="/armeria?guid=<?= (int) $character['guid'] ?>&amp;tab=mascotas<?= $preservedSearch ?>" class="char-tab <?= $tab === 'mascotas' ? 'active' : '' ?>">Mascotas</a>
  <a href="/logros?search=<?= rawurlencode((string) $character['name']) ?>" class="char-tab" title="Ver el ranking de logros de este personaje">Logros</a>
</nav>

<?php if ($tab === 'equipo'): ?>
  <?php require __DIR__ . '/equipment.php'; ?>
<?php elseif ($tab === 'stats'): ?>
  <?php require __DIR__ . '/stats.php'; ?>
<?php elseif ($tab === 'reputacion'): ?>
  <?php require __DIR__ . '/reputations.php'; ?>
<?php elseif ($tab === 'talentos'): ?>
  <?php require __DIR__ . '/talents.php'; ?>
<?php elseif ($tab === 'monturas'): ?>
  <?php require __DIR__ . '/mounts.php'; ?>
<?php else: ?>
  <?php require __DIR__ . '/pets.php'; ?>
<?php endif; ?>

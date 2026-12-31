<?php
use Yaniel\Core\Http;
use Yaniel\Support\ArmoryPresenter;

$raceId = (int) ($character['race'] ?? 0);
$honorIcon = in_array($raceId, [1, 3, 4, 7, 11], true)
    ? '/assets/img/pvp/IMG_3934.webp'
    : '/assets/img/pvp/IMG_3933.webp';
$honorAlt = in_array($raceId, [1, 3, 4, 7, 11], true) ? 'Alianza' : 'Horda';
$combatStats = is_array($characterStats ?? null) ? $characterStats : null;
$statNumber = static fn(string $key): string => number_format((int) ($combatStats[$key] ?? 0), 0, '.', ',');
$statPercent = static fn(string $key): string => number_format((float) ($combatStats[$key] ?? 0), 2, '.', ',') . '%';
?>
<section class="armory-character-stats" aria-label="Character stats">
  <div class="armory-stats-title">
    <div>
      <span class="armory-stats-eyebrow">CHARACTER PROFILE</span>
      <h3>Character stats</h3>
    </div>
    <span class="armory-stats-level">Level <?= (int) ($character['level'] ?? 0) ?></span>
  </div>

  <?php if (!empty($statsError)): ?>
    <p class="armory-stats-notice is-error" role="alert"><?= Http::escape($statsError) ?></p>
  <?php elseif ($combatStats === null): ?>
    <p class="armory-stats-notice">No hay una captura de estadísticas guardada para este personaje. Comprueba que el servidor tenga habilitado el guardado de <code>character_stats</code> y vuelve a guardar el personaje dentro del juego.</p>
  <?php else: ?>
    <div class="armory-stats-groups">
      <section class="armory-stat-group armory-stat-attributes">
        <h4><span class="armory-stat-group-icon">✦</span> Attributes</h4>
        <dl>
          <div><dt>Health</dt><dd><?= $statNumber('maxhealth') ?></dd></div>
          <div><dt>Mana</dt><dd><?= $statNumber('maxpower1') ?></dd></div>
          <div><dt>Strength</dt><dd><?= $statNumber('strength') ?></dd></div>
          <div><dt>Agility</dt><dd><?= $statNumber('agility') ?></dd></div>
          <div><dt>Stamina</dt><dd><?= $statNumber('stamina') ?></dd></div>
          <div><dt>Intellect</dt><dd><?= $statNumber('intellect') ?></dd></div>
          <div><dt>Spirit</dt><dd><?= $statNumber('spirit') ?></dd></div>
        </dl>
      </section>

      <section class="armory-stat-group">
        <h4><span class="armory-stat-group-icon">⬟</span> Defense</h4>
        <dl>
          <div><dt>Armor</dt><dd><?= $statNumber('armor') ?></dd></div>
          <div><dt>Dodge</dt><dd><?= $statPercent('dodgePct') ?></dd></div>
          <div><dt>Parry</dt><dd><?= $statPercent('parryPct') ?></dd></div>
          <div><dt>Block</dt><dd><?= $statPercent('blockPct') ?></dd></div>
          <div><dt>Resilience</dt><dd><?= $statNumber('resilience') ?></dd></div>
        </dl>
      </section>

      <section class="armory-stat-group">
        <h4><span class="armory-stat-group-icon">◈</span> Resistances</h4>
        <dl>
          <div><dt>Arcane</dt><dd><?= $statNumber('resArcane') ?></dd></div>
          <div><dt>Fire</dt><dd><?= $statNumber('resFire') ?></dd></div>
          <div><dt>Nature</dt><dd><?= $statNumber('resNature') ?></dd></div>
          <div><dt>Frost</dt><dd><?= $statNumber('resFrost') ?></dd></div>
          <div><dt>Shadow</dt><dd><?= $statNumber('resShadow') ?></dd></div>
        </dl>
      </section>

      <section class="armory-stat-group">
        <h4><span class="armory-stat-group-icon">⚔</span> Melee</h4>
        <dl>
          <div><dt>Power</dt><dd><?= $statNumber('attackPower') ?></dd></div>
          <div><dt>Critical</dt><dd><?= $statPercent('critPct') ?></dd></div>
        </dl>
      </section>

      <section class="armory-stat-group">
        <h4><span class="armory-stat-group-icon">➶</span> Ranged</h4>
        <dl>
          <div><dt>Power</dt><dd><?= $statNumber('rangedAttackPower') ?></dd></div>
          <div><dt>Critical</dt><dd><?= $statPercent('rangedCritPct') ?></dd></div>
        </dl>
      </section>

      <section class="armory-stat-group">
        <h4><span class="armory-stat-group-icon">✧</span> Spell</h4>
        <dl>
          <div><dt>Power</dt><dd><?= $statNumber('spellPower') ?></dd></div>
          <div><dt>Critical</dt><dd><?= $statPercent('spellCritPct') ?></dd></div>
        </dl>
      </section>
    </div>
  <?php endif; ?>
</section>

<section class="stats-blizzard" aria-label="Datos adicionales del personaje">
  <h3 class="stats-blizzard-titulo">Datos del personaje</h3>
  <div class="stats-grid">
    <div class="stat-block">
      <span class="stat-label">Bajas con honor</span>
      <span class="stat-value"><?= number_format((int) ($character['totalKills'] ?? 0)) ?></span>
      <span class="stat-subtext">asesinatos</span>
    </div>
    <div class="stat-block">
      <span class="stat-label stat-label-currency"><img class="stat-currency-icon" src="/assets/img/pvp/IMG_3935.webp" alt="" width="18" height="18">Puntos Arena</span>
      <span class="stat-value"><?= number_format((int) ($character['arenaPoints'] ?? 0)) ?></span>
      <span class="stat-subtext">disponibles</span>
    </div>
    <div class="stat-block">
      <span class="stat-label stat-label-currency"><img class="stat-currency-icon" src="<?= Http::escape($honorIcon) ?>" alt="<?= Http::escape($honorAlt) ?>" width="18" height="18">Puntos Honor</span>
      <span class="stat-value"><?= number_format((int) ($character['totalHonorPoints'] ?? 0)) ?></span>
      <span class="stat-subtext">acumulados</span>
    </div>
    <div class="stat-block">
      <span class="stat-label">Oro Actual</span>
      <span class="stat-value"><?= number_format((int) floor(((int) ($character['money'] ?? 0)) / 10000)) ?></span>
      <span class="stat-subtext">piezas de oro</span>
    </div>
    <div class="stat-block">
      <span class="stat-label">Tiempo Jugado</span>
      <span class="stat-value"><?= Http::escape(ArmoryPresenter::formatPlayTime((int) ($character['totaltime'] ?? 0))) ?></span>
      <span class="stat-subtext">en el servidor</span>
    </div>
    <?php if ((int) ($character['avg_ilvl'] ?? 0) > 0): ?>
      <div class="stat-block">
        <span class="stat-label">Nivel de objeto</span>
        <span class="stat-value"><?= (int) $character['avg_ilvl'] ?></span>
        <span class="stat-subtext">promedio equipado</span>
      </div>
    <?php endif; ?>
  </div>
</section>

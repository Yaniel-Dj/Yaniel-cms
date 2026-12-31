<?php
declare(strict_types=1);

use Yaniel\Core\Http;
use Yaniel\Support\ArmoryPresenter;
use Yaniel\Support\CharacterIcons;

$selectedCharacter = $selectedCharacter ?? null;
$earnedAchievements = $earnedAchievements ?? [];
$detailSummary = $detailSummary ?? [];
?>
<section class="achievements-page">
<header class="achievements-hero">
  <div>
    <span class="achievements-eyebrow">YANIEL CMS · HAZAÑAS DEL REINO</span>
    <h1><?= $selectedCharacter !== null ? 'Logros de ' . Http::escape((string) $selectedCharacter['name']) : 'Logros del reino' ?></h1>
    <p><?= $selectedCharacter !== null
      ? 'Historial de logros conseguidos por este personaje, con sus puntos y la fecha exacta registrada por el reino.'
      : 'Descubre quiénes han reunido más puntos de logro en Azeroth. La clasificación se calcula con los logros realmente obtenidos por cada personaje.' ?></p>
  </div>
  <div class="achievements-hero-emblem" aria-hidden="true"><span>★</span><strong>WOTLK</strong><small>3.3.5a</small></div>
</header>

<?php if ($selectedCharacter !== null): ?>
  <div class="achievements-character-summary">
    <div class="achievements-character-ident">
      <?= CharacterIcons::avatar((int) $selectedCharacter['race'], (int) ($selectedCharacter['gender'] ?? 0), 'achievements-detail-avatar') ?>
      <div>
        <strong style="color:<?= Http::escape(ArmoryPresenter::classColor((int) $selectedCharacter['class'])) ?>"><?= Http::escape((string) $selectedCharacter['name']) ?></strong>
        <span>Nivel <?= (int) $selectedCharacter['level'] ?> · <?= Http::escape(ArmoryPresenter::className((int) $selectedCharacter['class'])) ?></span>
      </div>
      <a href="/armeria?guid=<?= (int) $selectedCharacter['guid'] ?>">Ver armería</a>
    </div>
    <div class="achievements-summary achievements-detail-summary" aria-label="Resumen de logros del personaje">
      <article><strong><?= number_format((int) ($detailSummary['total_points'] ?? 0)) ?></strong><span>Puntos de logro</span></article>
      <article><strong><?= number_format((int) ($detailSummary['achievement_count'] ?? 0)) ?></strong><span>Logros obtenidos</span></article>
      <article><strong><?= number_format((int) ($detailSummary['mapped_achievement_count'] ?? 0)) ?></strong><span>Logros reconocidos en el catálogo de puntos</span></article>
    </div>
  </div>

  <?php if ($error !== ''): ?><div class="achievements-error" role="alert"><?= Http::escape($error) ?></div><?php endif; ?>
  <?php if (!empty($sourceInfo['available']) && empty($sourceInfo['complete'])): ?><p class="achievements-notice" role="status"><?= Http::escape((string) $sourceInfo['message']) ?></p><?php endif; ?>
  <?php if ($missingAchievementNames > 0): ?>
    <p class="achievements-notice" role="status">
      No se pudieron resolver <?= number_format((int) $missingAchievementNames) ?> nombre(s) en esta página. El CMS busca los nombres españoles en world.achievement_dbc y después en el archivo local
      <code>assets/data/achievements/Achievement.dbc</code>. Copia allí el Achievement.dbc de tu cliente WotLK 3.3.5a para completar el catálogo.
    </p>
  <?php endif; ?>

  <div class="achievements-detail-toolbar">
    <a href="/logros" class="achievements-back-link">← Volver al ranking del reino</a>
    <span><?= number_format((int) $detailTotal) ?> logros registrados</span>
  </div>

  <section class="achievements-ranking">
    <header class="achievements-ranking-heading">
      <div><span class="achievements-eyebrow">HISTORIAL DEL PERSONAJE</span><h2>Logros obtenidos</h2></div>
      <span>Del más reciente al más antiguo</span>
    </header>
    <div class="achievements-table-scroll">
      <table class="achievements-earned-table">
        <thead><tr><th>Logro</th><th>ID</th><th>Puntos</th><th>Fecha obtenida</th></tr></thead>
        <tbody>
        <?php if ($earnedAchievements === []): ?>
          <tr><td colspan="4" class="achievements-empty">Este personaje todavía no tiene logros registrados.</td></tr>
        <?php else: foreach ($earnedAchievements as $achievement): ?>
          <tr>
            <td>
              <strong class="achievements-earned-name"><?= Http::escape((string) ($achievement['name'] !== '' ? $achievement['name'] : 'Logro #' . (int) $achievement['achievement_id'])) ?></strong>
              <?php if (empty($achievement['name_available'])): ?><small class="achievements-name-fallback">Nombre no disponible en el catálogo local</small><?php endif; ?>
            </td>
            <td><span class="achievements-id">#<?= (int) $achievement['achievement_id'] ?></span></td>
            <td><strong class="achievements-points"><?= number_format((int) $achievement['points']) ?></strong></td>
            <td class="achievements-earned-date">
              <?php $earnedAt = (int) ($achievement['earned_at'] ?? 0); ?>
              <?= $earnedAt > 0 ? Http::escape(date('d/m/Y H:i', $earnedAt)) : 'Fecha no disponible' ?>
            </td>
          </tr>
        <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </section>

  <?php if ($detailTotalPages > 1): ?>
    <nav class="achievements-pagination" aria-label="Paginación de logros">
      <?php for ($number = 1; $number <= $detailTotalPages; $number++): ?>
        <a class="<?= $number === $detailCurrentPage ? 'is-current' : '' ?>" href="/logros?<?= Http::escape(http_build_query(['guid' => (int) $selectedCharacter['guid'], 'page' => $number])) ?>" <?= $number === $detailCurrentPage ? 'aria-current="page"' : '' ?>><?= $number ?></a>
      <?php endfor; ?>
    </nav>
  <?php endif; ?>
  <p class="achievements-footnote">Las fechas se muestran según la zona horaria configurada en el CMS. Se utiliza la fecha guardada por el emulador al completar cada logro.</p>

<?php else: ?>
  <div class="achievements-summary" aria-label="Estadísticas de logros">
    <article><strong><?= number_format((int) ($summary['characters'] ?? 0)) ?></strong><span>Personajes con puntos</span></article>
    <article><strong><?= number_format((int) ($summary['points'] ?? 0)) ?></strong><span>Puntos acumulados</span></article>
    <article><strong><?= number_format((int) ($summary['completions'] ?? 0)) ?></strong><span>Logros obtenidos</span></article>
  </div>
  <?php if (!empty($sourceInfo['available']) && empty($sourceInfo['complete'])): ?><p class="achievements-notice" role="status"><?= Http::escape((string) $sourceInfo['message']) ?></p><?php endif; ?>
  <?php if ($error !== ''): ?><div class="achievements-error" role="alert"><?= Http::escape($error) ?></div><?php endif; ?>

  <?php if ($topCharacters !== [] && $search === '' && $classFilter === 0 && $factionFilter === ''): ?>
    <section class="achievements-podium" aria-label="Los tres primeros personajes">
      <?php foreach ($topCharacters as $index => $character): $place = $index + 1; ?>
        <a class="achievements-podium-card place-<?= $place ?>" href="/armeria?guid=<?= (int) $character['guid'] ?>">
          <span class="achievements-podium-position">#<?= $place ?></span>
          <?= CharacterIcons::avatar((int) $character['race'], (int) $character['gender'], 'achievements-podium-avatar') ?>
          <span class="achievements-podium-name" style="color:<?= Http::escape(ArmoryPresenter::classColor((int) $character['class'])) ?>"><?= Http::escape($character['name']) ?></span>
          <span class="achievements-podium-class"><?= Http::escape(ArmoryPresenter::className((int) $character['class'])) ?></span>
          <strong><?= number_format((int) $character['total_points']) ?> <small>puntos</small></strong>
        </a>
      <?php endforeach; ?>
    </section>
  <?php endif; ?>

  <form class="achievements-filters" method="get" action="/logros" role="search">
    <label class="achievements-search"><span>Buscar personaje</span><input type="search" name="search" value="<?= Http::escape($search) ?>" maxlength="60" placeholder="Nombre del personaje..." autocomplete="off"></label>
    <label><span>Clase</span><select name="class"><option value="0" <?= $classFilter === 0 ? 'selected' : '' ?>>Todas las clases</option><?php foreach ($classes as $id => $name): ?><option value="<?= (int) $id ?>" <?= $classFilter === (int) $id ? 'selected' : '' ?>><?= Http::escape($name) ?></option><?php endforeach; ?></select></label>
    <label><span>Facción</span><select name="faction"><option value="" <?= $factionFilter === '' ? 'selected' : '' ?>>Todas</option><option value="alliance" <?= $factionFilter === 'alliance' ? 'selected' : '' ?>>Alianza</option><option value="horde" <?= $factionFilter === 'horde' ? 'selected' : '' ?>>Horda</option></select></label>
    <button type="submit">Filtrar</button>
    <?php if ($search !== '' || $classFilter > 0 || $factionFilter !== ''): ?><a class="achievements-clear-filter" href="/logros">Limpiar</a><?php endif; ?>
  </form>

  <section class="achievements-ranking">
    <header class="achievements-ranking-heading">
      <div><span class="achievements-eyebrow">CLASIFICACIÓN GENERAL</span><h2>Personajes con más logros</h2></div>
      <span><?= number_format($totalCharacters) ?> resultados</span>
    </header>
    <div class="achievements-table-scroll">
      <table><thead><tr><th>Posición</th><th>Personaje</th><th>Nivel</th><th>Logros</th><th>Puntos</th><th>Acciones</th></tr></thead><tbody>
      <?php if ($characters === []): ?>
        <tr><td colspan="6" class="achievements-empty">No hay personajes que coincidan con estos filtros.</td></tr>
      <?php else: foreach ($characters as $index => $character): $position = (($currentPage - 1) * 25) + $index + 1; $classId = (int) $character['class']; $raceId = (int) $character['race']; ?>
        <tr>
          <td><span class="achievements-position"><?= $position ?></span></td>
          <td><a class="achievements-character" href="/logros?guid=<?= (int) $character['guid'] ?>" title="Ver los logros obtenidos"><?= CharacterIcons::raceOnly($raceId, (int) $character['gender'], 'sm') ?><?= CharacterIcons::classOnly($classId, 'sm') ?><span style="color:<?= Http::escape(ArmoryPresenter::classColor($classId)) ?>"><?= Http::escape($character['name']) ?></span></a></td>
          <td><?= (int) $character['level'] ?></td>
          <td><?= number_format((int) $character['achievement_count']) ?></td>
          <td><strong class="achievements-points"><?= number_format((int) $character['total_points']) ?></strong></td>
          <td class="achievements-row-actions"><a class="achievements-view-link" href="/logros?guid=<?= (int) $character['guid'] ?>">Ver logros</a><a class="achievements-view-link" href="/armeria?guid=<?= (int) $character['guid'] ?>">Armería</a></td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody></table>
    </div>
  </section>

  <?php if ($totalPages > 1): ?>
    <nav class="achievements-pagination" aria-label="Paginación del ranking">
      <?php for ($number = 1; $number <= $totalPages; $number++): $pageQuery = $query; $pageQuery['page'] = $number; ?>
        <a class="<?= $number === $currentPage ? 'is-current' : '' ?>" href="/logros?<?= Http::escape(http_build_query($pageQuery)) ?>" <?= $number === $currentPage ? 'aria-current="page"' : '' ?>><?= $number ?></a>
      <?php endfor; ?>
    </nav>
  <?php endif; ?>
  <p class="achievements-footnote">Los puntos proceden de la información de logros del reino. El ranking no modifica personajes ni bases de datos del emulador.</p>
<?php endif; ?>
</section>

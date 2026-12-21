<?php
use Yaniel\Core\Http;

$guilds = $guilds ?? [];
$search = (string) ($search ?? '');
$page = (int) ($page ?? 1);
$totalPages = (int) ($totalPages ?? 1);
$total = (int) ($total ?? 0);
$startPage = max(1, $page - 2);
$endPage = min($totalPages, $page + 2);
?>
<section class="page-heading guilds-heading">
  <div class="eyebrow">COMUNIDAD DEL REINO</div>
  <h1><span aria-hidden="true">⚔</span> Hermandades</h1>
  <p>Explora las hermandades del reino y descubre quiénes forman parte de cada una.</p>
</section>

<section class="guild-directory-panel">
  <form class="guild-search" method="get" action="/hermandades">
    <label for="guild-search-input">Buscar hermandad</label>
    <div class="guild-search-controls">
      <input id="guild-search-input" type="search" name="buscar" maxlength="80"
             value="<?= Http::escape($search) ?>" placeholder="Escribe el nombre...">
      <button class="button" type="submit">Buscar</button>
      <?php if ($search !== ''): ?><a class="guild-clear-search" href="/hermandades">Limpiar</a><?php endif; ?>
    </div>
  </form>

  <?php if (!empty($databaseError)): ?>
    <div class="empty guild-empty" role="alert">No se pudieron cargar las hermandades. Comprueba la conexión con la base de personajes.</div>
  <?php elseif ($guilds === []): ?>
    <div class="empty guild-empty"><?= $search !== '' ? 'No hay hermandades que coincidan con esa búsqueda.' : 'Todavía no hay hermandades registradas en el reino.' ?></div>
  <?php else: ?>
    <div class="guild-directory-summary">
      <strong><?= number_format($total) ?></strong>
      <span><?= $total === 1 ? 'hermandad encontrada' : 'hermandades encontradas' ?></span>
      <?php if ($totalPages > 1): ?><small>Página <?= $page ?> de <?= $totalPages ?></small><?php endif; ?>
    </div>

    <div class="guild-directory-grid">
      <?php foreach ($guilds as $row): ?>
        <?php
          $guildId = (int) ($row['guild_id'] ?? 0);
          $members = (int) ($row['members'] ?? 0);
          $online = (int) ($row['online_members'] ?? 0);
          $alliance = (int) ($row['alliance_members'] ?? 0);
          $horde = (int) ($row['horde_members'] ?? 0);
          $knownFactions = $alliance + $horde;
          $alliancePercent = $knownFactions > 0 ? round(($alliance / $knownFactions) * 100, 1) : 0;
          $hordePercent = $knownFactions > 0 ? 100 - $alliancePercent : 0;
        ?>
        <article class="guild-directory-card">
          <div class="guild-card-topline"><span class="guild-crest" aria-hidden="true">⚜</span><span class="guild-card-count"><?= number_format($members) ?> miembros</span></div>
          <h2><a href="/hermandad?id=<?= $guildId ?>"><?= Http::escape($row['guild_name'] ?? 'Hermandad') ?></a></h2>
          <p class="guild-card-leader">Maestro: <strong><?= Http::escape(($row['leader_name'] ?? '') !== '' ? $row['leader_name'] : 'No disponible') ?></strong></p>
          <div class="guild-card-stats">
            <span><i class="guild-dot online"></i><?= number_format($online) ?> en línea</span>
            <span>Nivel medio <strong><?= (int) ($row['average_level'] ?? 0) ?></strong></span>
            <span>Mayor nivel <strong><?= (int) ($row['top_level'] ?? 0) ?></strong></span>
          </div>
          <div class="guild-faction-bar" role="img" aria-label="Alianza <?= $alliance ?>; Horda <?= $horde ?>">
            <span class="guild-faction-alliance" style="width:<?= $alliancePercent ?>%"></span>
            <span class="guild-faction-horde" style="width:<?= $hordePercent ?>%"></span>
          </div>
          <div class="guild-faction-legend"><span>Alianza <?= number_format($alliance) ?></span><span>Horda <?= number_format($horde) ?></span></div>
          <a class="guild-open-link" href="/hermandad?id=<?= $guildId ?>">Ver participantes <span aria-hidden="true">→</span></a>
        </article>
      <?php endforeach; ?>
    </div>

    <?php if ($totalPages > 1): ?>
      <nav class="guild-pagination" aria-label="Paginación de hermandades">
        <?php if ($page > 1): ?>
          <a href="/hermandades?<?= Http::escape(http_build_query(['pagina' => $page - 1, 'buscar' => $search])) ?>">← Anterior</a>
        <?php endif; ?>
        <?php for ($number = $startPage; $number <= $endPage; $number++): ?>
          <a href="/hermandades?<?= Http::escape(http_build_query(['pagina' => $number, 'buscar' => $search])) ?>"
             class="<?= $number === $page ? 'active' : '' ?>" <?= $number === $page ? 'aria-current="page"' : '' ?>><?= $number ?></a>
        <?php endfor; ?>
        <?php if ($page < $totalPages): ?>
          <a href="/hermandades?<?= Http::escape(http_build_query(['pagina' => $page + 1, 'buscar' => $search])) ?>">Siguiente →</a>
        <?php endif; ?>
      </nav>
    <?php endif; ?>
  <?php endif; ?>
</section>

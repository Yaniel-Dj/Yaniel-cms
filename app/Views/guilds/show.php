<?php
use Yaniel\Core\Http;
use Yaniel\Support\CharacterIcons;

$guild = $guild ?? null;
$members = $members ?? [];
$page = (int) ($page ?? 1);
$totalPages = (int) ($totalPages ?? 1);
$guildId = (int) ($guild['guild_id'] ?? 0);
$leaderGuid = (int) ($guild['leader_guid'] ?? 0);
$startPage = max(1, $page - 2);
$endPage = min($totalPages, $page + 2);
?>
<?php if ($guild === null): ?>
  <section class="guild-detail-panel"><div class="empty" role="alert">No se pudo cargar la información de esta hermandad.</div></section>
<?php else: ?>
  <div class="guild-back-row"><a href="/hermandades">← Volver a todas las hermandades</a></div>
  <section class="page-heading guilds-heading guild-detail-heading">
    <div class="eyebrow">FICHA DE HERMANDAD</div>
    <h1><span aria-hidden="true">⚜</span> <?= Http::escape($guild['guild_name'] ?? 'Hermandad') ?></h1>
    <p>Participantes y actividad de la hermandad en el reino.</p>
  </section>

  <section class="guild-detail-panel">
    <div class="guild-detail-overview">
      <div class="guild-detail-crest" aria-hidden="true">⚜</div>
      <div class="guild-detail-info">
        <span class="eyebrow">MAESTRO DE HERMANDAD</span>
        <h2><?= Http::escape(($guild['leader_name'] ?? '') !== '' ? $guild['leader_name'] : 'No disponible') ?></h2>
        <p><?= number_format((int) ($guild['members'] ?? 0)) ?> participantes registrados</p>
      </div>
      <div class="guild-detail-numbers">
        <div><strong><?= number_format((int) ($guild['online_members'] ?? 0)) ?></strong><span>En línea</span></div>
        <div><strong><?= (int) ($guild['average_level'] ?? 0) ?></strong><span>Nivel medio</span></div>
        <div><strong><?= (int) ($guild['top_level'] ?? 0) ?></strong><span>Nivel máximo</span></div>
      </div>
    </div>

    <?php
      $createdAt = (int) ($guild['created_at'] ?? 0);
      $guildInfo = trim((string) ($guild['guild_info'] ?? ''));
      $guildMotd = trim((string) ($guild['guild_motd'] ?? ''));
    ?>
    <?php if ($guildMotd !== '' || $guildInfo !== '' || $createdAt > 0): ?>
      <section class="guild-profile-details" aria-label="Información de la hermandad">
        <?php if ($guildMotd !== ''): ?><article><span class="eyebrow">MENSAJE DEL DÍA</span><p><?= Http::escape($guildMotd) ?></p></article><?php endif; ?>
        <?php if ($guildInfo !== ''): ?><article><span class="eyebrow">INFORMACIÓN</span><p><?= nl2br(Http::escape($guildInfo)) ?></p></article><?php endif; ?>
        <?php if ($createdAt > 0): ?><div class="guild-created-date">Fundada el <strong><?= date('d/m/Y', $createdAt) ?></strong></div><?php endif; ?>
      </section>
    <?php endif; ?>

    <?php if (!empty($databaseError)): ?>
      <div class="empty guild-empty" role="alert">No se pudo cargar la lista de participantes.</div>
    <?php elseif ($members === []): ?>
      <div class="empty guild-empty">Esta hermandad todavía no tiene participantes registrados.</div>
    <?php else: ?>
      <div class="guild-members-heading">
        <div><span class="eyebrow">ROSTER</span><h2>Participantes</h2></div>
        <span><?= number_format((int) ($memberTotal ?? 0)) ?> personajes</span>
      </div>
      <div class="table-wrap guild-members-table-wrap">
        <table class="guild-members-table">
          <thead><tr><th>Personaje</th><th>Rango</th><th>Nivel</th><th>Raza / clase</th><th>Estado</th></tr></thead>
          <tbody>
            <?php foreach ($members as $member): ?>
              <?php
                $guid = (int) ($member['guid'] ?? 0);
                $race = (int) ($member['race'] ?? 0);
                $class = (int) ($member['class'] ?? 0);
                $gender = (int) ($member['gender'] ?? 0);
                $isOnline = (int) ($member['online'] ?? 0) === 1;
                $isLeader = $leaderGuid > 0 && $guid === $leaderGuid;
              ?>
              <tr>
                <td class="guild-member-character">
                  <?= CharacterIcons::avatar($race, $gender, 'guild-member-avatar') ?>
                  <span><a href="/armeria?guid=<?= $guid ?>"><?= Http::escape($member['name'] ?? '') ?></a><?php if ($isLeader): ?><small class="guild-leader-tag">Maestro</small><?php endif; ?></span>
                </td>
                <td class="guild-member-rank"><?= Http::escape($member['guild_rank_name'] ?? 'Miembro') ?></td>
                <td class="guild-member-level"><?= (int) ($member['level'] ?? 0) ?></td>
                <td class="guild-member-identity"><?= CharacterIcons::identity($race, $gender, $class) ?></td>
                <td><span class="guild-member-status <?= $isOnline ? 'is-online' : 'is-offline' ?>"><?= $isOnline ? 'En línea' : 'Desconectado' ?></span></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php if ($totalPages > 1): ?>
        <nav class="guild-pagination" aria-label="Paginación de participantes">
          <?php if ($page > 1): ?><a href="/hermandad?id=<?= $guildId ?>&amp;pagina=<?= $page - 1 ?>">← Anterior</a><?php endif; ?>
          <?php for ($number = $startPage; $number <= $endPage; $number++): ?>
            <a href="/hermandad?id=<?= $guildId ?>&amp;pagina=<?= $number ?>" class="<?= $number === $page ? 'active' : '' ?>" <?= $number === $page ? 'aria-current="page"' : '' ?>><?= $number ?></a>
          <?php endfor; ?>
          <?php if ($page < $totalPages): ?><a href="/hermandad?id=<?= $guildId ?>&amp;pagina=<?= $page + 1 ?>">Siguiente →</a><?php endif; ?>
        </nav>
      <?php endif; ?>
    <?php endif; ?>
  </section>
<?php endif; ?>

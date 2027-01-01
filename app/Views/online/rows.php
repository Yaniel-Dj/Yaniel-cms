<?php foreach (($onlineCharacters ?? []) as $character): ?>
<tr>
  <td>
    <a class="online-character" href="/armeria?guid=<?= (int) $character['guid'] ?>">
      <?= \\Yaniel\\Support\\CharacterIcons::avatar((int) $character['race'], (int) $character['gender'], 'online-avatar') ?>
      <span><strong><?= \\Yaniel\\Core\\Http::escape($character['name']) ?></strong><small><?= \\Yaniel\\Support\\CharacterIcons::faction((int) $character['race']) ?> <?= in_array((int) $character['race'], [2,5,6,8,10], true) ? 'Horda' : 'Alianza' ?></small></span>
    </a>
  </td>
  <td><span class="online-level"><?= (int) $character['level'] ?></span></td>
  <td><?= \\Yaniel\\Support\\CharacterIcons::identity((int) $character['race'], (int) $character['gender'], (int) $character['class']) ?></td>
  <td><?= trim((string) ($character['guild_name'] ?? '')) !== '' ? \\Yaniel\\Core\\Http::escape($character['guild_name']) : '<span class="online-muted">Sin hermandad</span>' ?></td>
  <td>
    <span class="online-location" title="<?= \\Yaniel\\Core\\Http::escape($character['location_name'] ?? 'Ubicación no disponible') ?>">
      <span class="online-location-icon" aria-hidden="true">⌖</span>
      <span class="online-location-copy">
        <strong><?= \\Yaniel\\Core\\Http::escape($character['location_name'] ?? 'Ubicación no disponible') ?></strong>
        <?php if (!empty($character['location_map_name'])): ?><small><?= \\Yaniel\\Core\\Http::escape($character['location_map_name']) ?></small><?php endif; ?>
      </span>
    </span>
  </td>
  <td><span class="online-status"><i></i><?= 'En línea' ?></span></td>
</tr>
<?php endforeach; ?>

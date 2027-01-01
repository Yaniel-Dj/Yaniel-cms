<?php
declare(strict_types=1);

use Yaniel\Core\Http;
use Yaniel\Support\CharacterIcons;

$overview = $professionOverview ?? ['entries' => 0, 'characters' => 0, 'professions' => 0];
$catalog = $professionCatalog ?? [];
$selectedCharacter = $selectedCharacter ?? null;
$characterSkills = $characterSkills ?? [];
$hordeRaces = [2, 5, 6, 8, 10];

$professionIconFiles = [
    171 => 'IMG_3899.webp', // Alquimia
    164 => 'IMG_3900.webp', // Herrería
    165 => 'IMG_3911.jpeg', // Peletería
    202 => 'IMG_3902.webp', // Ingeniería
    197 => 'IMG_3906.webp', // Sastrería
    333 => 'encantamiento.svg', // Encantamiento
    755 => 'IMG_3905.webp', // Joyería
    773 => 'IMG_3901.webp', // Inscripción
    182 => 'IMG_3903.webp', // Herboristería
    186 => 'IMG_3904.webp', // Minería
    393 => 'IMG_3912.jpeg', // Desuello
    185 => 'IMG_3907.webp', // Cocina
    356 => 'IMG_3909.webp', // Pesca
    129 => 'IMG_3908.webp', // Primeros auxilios
];

$primarySkills = [];
$secondarySkills = [];
foreach ($characterSkills as $skill) {
    $skillId = (int) ($skill['skill'] ?? 0);
    if (!isset($catalog[$skillId])) continue;
    $skill['catalog'] = $catalog[$skillId];
    if ($catalog[$skillId]['type'] === 'primary') $primarySkills[] = $skill;
    else $secondarySkills[] = $skill;
}
$sortSkills = static function (array &$skills): void {
    usort($skills, static fn(array $a, array $b): int => strcasecmp($a['catalog']['name'], $b['catalog']['name']));
};
$sortSkills($primarySkills);
$sortSkills($secondarySkills);
$knownPrimary = count($primarySkills);
$knownSecondary = count($secondarySkills);
$totalKnown = $knownPrimary + $knownSecondary;
$character = $selectedCharacter ?? [];
$isHorde = $character && in_array((int) ($character['race'] ?? 0), $hordeRaces, true);
$profileFaction = $isHorde ? 'horde' : 'alliance';
$listQuery = array_filter([
    'buscar' => $professionSearch ?? '',
    'profesion' => $selectedProfession ?? '',
    'tipo' => $selectedType ?? '',
    'pagina' => (int) ($professionPage ?? 1) > 1 ? (int) $professionPage : '',
], static fn($value): bool => $value !== '' && $value !== null);
?>
<div class="mvc-armory professions-armory">
  <section class="armeria-wrap">
    <div class="armeria-container">
      <?php if ($selectedCharacter !== null): ?>
        <div class="profession-profile-topbar">
          <a class="nice_button profession-back-button" href="<?= Http::escape($professionBackUrl ?? '/profesiones') ?>">‹ <?= 'Volver a personajes' ?></a>
          <a class="nice_button profession-armory-button" href="/armeria?guid=<?= (int) $character['guid'] ?>"><?= 'Ver armería' ?> ›</a>
        </div>

        <header class="char-header <?= $profileFaction ?> profession-character-header">
          <div class="char-avatar"><?= CharacterIcons::avatar((int) $character['race'], (int) $character['gender'], 'char-avatar-img') ?></div>
          <div class="char-identity-copy">
            <h1 class="char-title">
              <?= CharacterIcons::classOnly((int) $character['class'], 'sm') ?>
              <span><?= Http::escape($character['name']) ?></span>
            </h1>
            <div class="char-subtitle">
              <?= 'Nivel' ?> <?= (int) $character['level'] ?>
              · <?= CharacterIcons::raceOnly((int) $character['race'], (int) $character['gender']) ?>
              · <?= CharacterIcons::classOnly((int) $character['class']) ?>
              · <?= ($isHorde ? 'Horda' : 'Alianza') ?>
              <span class="<?= (int) ($character['online'] ?? 0) === 1 ? 'online-status' : 'offline-status' ?>">● <?= (int) ($character['online'] ?? 0) === 1 ? ('En línea') : ('Desconectado') ?></span>
            </div>
            <?php if (trim((string) ($character['guild_name'] ?? '')) !== ''): ?>
              <div class="char-guild">♜ <?= Http::escape($character['guild_name']) ?></div>
            <?php endif; ?>
          </div>
          <div class="char-header-actions">
            <?= CharacterIcons::faction((int) $character['race']) ?>
            <span class="profession-character-level"><?= 'NIVEL' ?> <?= (int) $character['level'] ?></span>
          </div>
        </header>

        <div class="profession-profile-title profession-profile-title-simple">
          <div class="eyebrow"><?= 'HABILIDADES DE ARTESANÍA Y RECOLECCIÓN' ?></div>
          <h2><?= 'Profesiones' ?></h2>
          <p><?= 'Nivel y progreso de cada profesión aprendida por este personaje.' ?></p>
        </div>

        <?php if ($totalKnown === 0): ?>
          <div class="profession-profile-empty">
            <span aria-hidden="true">⚒</span>
            <h3><?= 'Este personaje no tiene profesiones aprendidas' ?></h3>
            <p><?= 'Cuando el personaje aprenda una profesión, aparecerá aquí.' ?></p>
          </div>
        <?php else: ?>
          <?php foreach ([['title' => 'Profesiones principales', 'subtitle' => 'Hasta dos profesiones principales', 'items' => $primarySkills, 'typeLabel' => 'Principal'], ['title' => 'Profesiones secundarias', 'subtitle' => 'Profesiones secundarias', 'items' => $secondarySkills, 'typeLabel' => 'Secundaria']] as $group): ?>
            <?php if (!empty($group['items'])): ?>
              <section class="profession-detail-section">
                <div class="profession-detail-heading">
                  <div>
                    <div class="eyebrow"><?= 'PROFESIONES DEL PERSONAJE' ?></div>
                    <h3><?= $group['title'] ?></h3>
                    <p><?= $group['subtitle'] ?></p>
                  </div>
                  <span class="tag"><?= count($group['items']) ?></span>
                </div>
                <div class="profession-detail-grid">
                  <?php foreach ($group['items'] as $skill): ?>
                    <?php
                      $skillId = (int) ($skill['skill'] ?? 0);
                      $skillValue = max(0, (int) ($skill['skill_value'] ?? 0));
                      $skillMax = max(1, (int) ($skill['skill_max'] ?? 1));
                      $progress = min(100, (int) round(($skillValue / $skillMax) * 100));
                    ?>
                    <article class="profession-card profession-profile-card">
                      <?php $professionIconFile = $professionIconFiles[$skillId] ?? null; ?>
                      <div class="profession-card-top">
                        <div class="profession-name-wrap">
                          <?php if ($professionIconFile !== null): ?>
                            <img class="profession-icon-image" src="/assets/img/profesiones/<?= Http::escape($professionIconFile) ?>" alt="" width="36" height="36" loading="lazy" decoding="async">
                          <?php endif; ?>
                          <span class="profession-name"><?= Http::escape($skill['catalog']['name']) ?></span>
                        </div>
                        <span class="profession-rank"><?= $skillValue ?> / <?= $skillMax ?></span>
                      </div>
                      <div class="profession-progress" role="progressbar" aria-valuenow="<?= $skillValue ?>" aria-valuemin="0" aria-valuemax="<?= $skillMax ?>" aria-label="<?= Http::escape($skill['catalog']['name']) ?> <?= $skillValue ?> / <?= $skillMax ?>"><span style="width:<?= $progress ?>%"></span></div>
                      <div class="profession-card-footer">
                        <span><?= $group['typeLabel'] ?></span>
                        <span><?= $progress ?>%</span>
                      </div>
                    </article>
                  <?php endforeach; ?>
                </div>
              </section>
            <?php endif; ?>
          <?php endforeach; ?>
        <?php endif; ?>

      <?php else: ?>
        <header class="profession-directory-heading">
          <div class="eyebrow"><?= 'CONOCIMIENTOS DE AZEROTH' ?></div>
          <h1><?= 'Profesiones de personajes' ?></h1>
          <p><?= 'Selecciona un personaje para consultar todas las profesiones que tiene aprendidas.' ?></p>
        </header>

        <section class="profession-directory-stats">
          <article><span><?= 'Personajes con profesiones' ?></span><strong><?= number_format((int) $overview['characters']) ?></strong></article>
          <article><span><?= 'Profesiones registradas' ?></span><strong><?= number_format((int) $overview['professions']) ?></strong></article>
          <article><span><?= 'Habilidades aprendidas' ?></span><strong><?= number_format((int) $overview['entries']) ?></strong></article>
        </section>

        <form class="input-group profession-directory-search" method="get" action="/profesiones" role="search">
          <input type="search" name="buscar" value="<?= Http::escape($professionSearch ?? '') ?>" placeholder="<?= 'Buscar personaje...' ?>" autocomplete="off" maxlength="40" aria-label="<?= 'Buscar personaje' ?>">
          <button type="submit" class="nice_button"><?= 'Buscar' ?></button>
          <?php if (($professionSearch ?? '') !== '' || ($selectedProfession ?? null) !== null || ($selectedType ?? '') !== ''): ?><a class="nice_button profession-clear-button" href="/profesiones"><?= 'Limpiar' ?></a><?php endif; ?>
        </form>

        <form class="profession-directory-filters" method="get" action="/profesiones">
          <input type="hidden" name="buscar" value="<?= Http::escape($professionSearch ?? '') ?>">
          <label><?= 'Profesión' ?>
            <select name="profesion"><option value=""><?= 'Todas las profesiones' ?></option>
              <?php foreach ($catalog as $id => $profession): ?><option value="<?= (int) $id ?>" <?= (int) ($selectedProfession ?? 0) === (int) $id ? 'selected' : '' ?>><?= Http::escape($profession['name']) ?> (<?= (int) ($professionCounts[$id] ?? 0) ?>)</option><?php endforeach; ?>
            </select>
          </label>
          <label><?= 'Categoría' ?>
            <select name="tipo"><option value="" <?= ($selectedType ?? '') === '' ? 'selected' : '' ?>><?= 'Todas las categorías' ?></option><option value="primary" <?= ($selectedType ?? '') === 'primary' ? 'selected' : '' ?>><?= 'Principales' ?></option><option value="secondary" <?= ($selectedType ?? '') === 'secondary' ? 'selected' : '' ?>><?= 'Secundarias' ?></option></select>
          </label>
          <button type="submit" class="nice_button"><?= 'Filtrar' ?></button>
        </form>

        <div class="profession-directory-results-heading">
          <div><div class="eyebrow"><?= 'PERSONAJES DEL REINO' ?></div><h2><?= 'Elige un personaje' ?></h2></div>
          <span class="profession-directory-count"><?= number_format((int) ($professionTotalCharacters ?? 0)) ?> <?= 'personajes' ?></span>
        </div>

        <?php if (!empty($characterNotFound)): ?>
          <div class="armory-error" role="alert"><?= 'No se encontró el personaje seleccionado.' ?></div>
        <?php elseif (empty($professionCharacters)): ?>
          <div class="profession-profile-empty"><span aria-hidden="true">⚒</span><h3><?= 'No se encontraron personajes' ?></h3><p><?= 'Prueba con otro nombre o filtro de profesión.' ?></p></div>
        <?php else: ?>
          <div class="armory-results profession-character-grid">
            <?php foreach ($professionCharacters as $row): ?>
              <?php
                $race = (int) $row['race'];
                $horde = in_array($race, $hordeRaces, true);
                $knownIds = array_filter(array_map('intval', explode(',', (string) ($row['profession_ids'] ?? ''))));
                $knownNames = [];
                foreach ($knownIds as $skillId) if (isset($catalog[$skillId])) $knownNames[] = $catalog[$skillId]['name'];
                $previewNames = array_slice($knownNames, 0, 3);
                $remainingNames = max(0, count($knownNames) - count($previewNames));
              ?>
              <a class="panel armory-result profession-directory-card <?= $horde ? 'horde' : 'alliance' ?>" href="/profesiones?<?= http_build_query($listQuery + ['guid' => (int) $row['guid']]) ?>">
                <span class="profession-directory-avatar"><?= CharacterIcons::avatar($race, (int) $row['gender'], 'profession-directory-avatar-img') ?></span>
                <span class="armory-result-copy profession-directory-copy">
                  <strong><?= Http::escape($row['name']) ?></strong>
                  <small><?= 'Nivel' ?> <?= (int) $row['level'] ?> · <?= CharacterIcons::identity($race, (int) $row['gender'], (int) $row['class']) ?></small>
                  <span class="profession-directory-chips"><?php foreach ($previewNames as $name): ?><i><?= Http::escape($name) ?></i><?php endforeach; ?><?php if ($remainingNames > 0): ?><i>+<?= $remainingNames ?></i><?php endif; ?></span>
                </span>
                <span class="profession-directory-card-side"><b><?= (int) $row['profession_count'] ?></b><small><?= 'profesiones' ?></small><span>›</span></span>
              </a>
            <?php endforeach; ?>
          </div>

          <?php if (($professionTotalPages ?? 1) > 1): ?>
            <nav class="profession-directory-pagination" aria-label="<?= 'Páginas' ?>">
              <?php if (($professionPage ?? 1) > 1): ?><a class="nice_button" href="?<?= http_build_query($listQuery + ['pagina' => $professionPage - 1]) ?>">‹ <?= 'Anterior' ?></a><?php endif; ?>
              <span><?= (int) $professionPage ?> / <?= (int) $professionTotalPages ?></span>
              <?php if (($professionPage ?? 1) < ($professionTotalPages ?? 1)): ?><a class="nice_button" href="?<?= http_build_query($listQuery + ['pagina' => $professionPage + 1]) ?>"><?= 'Siguiente' ?> ›</a><?php endif; ?>
            </nav>
          <?php endif; ?>
        <?php endif; ?>
      <?php endif; ?>

      <p class="profession-local-note"><?= 'La información se consulta localmente en la base de personajes del emulador WotLK configurado. No se utiliza ninguna API externa.' ?></p>
    </div>
  </section>
</div>

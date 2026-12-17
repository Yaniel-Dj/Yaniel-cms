<?php
declare(strict_types=1);

use Yaniel\Core\Http;
?>
<div class="mvc-armory">
  <section class="armeria-wrap" aria-label="Armería de personajes">
    <div class="armeria-container">
      <form class="input-group" method="get" action="/armeria" role="search">
        <input
          type="search"
          name="search"
          value="<?= Http::escape($search) ?>"
          placeholder="Escribe un nombre para buscar..."
          autocomplete="off"
          maxlength="60"
          aria-label="Buscar personaje por nombre"
        >
        <button type="submit" class="nice_button">Buscar</button>
      </form>

      <?php if ($error !== ''): ?>
        <p class="armory-error" role="alert"><?= Http::escape($error) ?></p>
      <?php endif; ?>

      <?php if ($character !== null): ?>
        <?php require __DIR__ . '/partials/character.php'; ?>
      <?php else: ?>
        <?php require __DIR__ . '/partials/results.php'; ?>
      <?php endif; ?>
    </div>
  </section>
</div>

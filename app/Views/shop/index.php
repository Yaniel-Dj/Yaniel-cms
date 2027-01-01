<?php use Yaniel\Core\{Csrf,Http}; ?>
<section class="page-heading"><div class="eyebrow">SERVICIOS DEL REINO</div><h1>Tienda</h1><p>Compra objetos con el oro de tus personajes. El personaje debe estar desconectado para que se pueda descontar el oro.</p><p class="muted">Los objetos se envían por correo dentro del juego. La entrega necesita SOAP de AzerothCore habilitado y una cuenta GM de servicio con permisos suficientes.</p></section>
<?php if (!empty($shopError)): ?><div class="alert error shop-load-error"><?= Http::escape($shopError) ?></div><?php elseif (!empty($shopWarning)): ?><div class="alert warning shop-load-warning"><?= Http::escape($shopWarning) ?></div><?php endif; ?>
<div class="filter-row"><a class="chip <?= $selectedCategory==='all'?'active':'' ?>" href="/tienda">Todas</a><?php foreach($categories as $category): ?><a class="chip <?= $selectedCategory===$category['slug']?'active':'' ?>" href="/tienda?cat=<?= rawurlencode($category['slug']) ?>"><?= Http::escape($category['nombre']) ?></a><?php endforeach; ?></div>
<?php if(empty($items) && empty($shopError)): ?>
  <div class="empty"><?= $currentPage > 1 ? 'No hay más productos en esta página.' : 'No hay productos disponibles en esta categoría.' ?></div>
<?php elseif (!empty($items)): ?>
  <div class="cards-grid shop-grid">
    <?php foreach($items as $item): ?>
      <article class="panel product-card">
        <?php $imagePath=YANIEL_ROOT.'/uploads/tienda/'.basename((string)($item['imagen']??'')); if(!empty($item['imagen']) && is_file($imagePath)): ?>
          <img class="product-image" src="/uploads/tienda/<?= rawurlencode((string)$item['imagen']) ?>" alt="" loading="lazy" decoding="async">
        <?php else: ?>
          <div class="product-placeholder">⚔</div>
        <?php endif; ?>
        <div class="product-copy">
          <div class="eyebrow">OBJETO #<?= (int)$item['item_entry'] ?></div>
          <h3><?= Http::escape($item['nombre']) ?></h3>
          <p><?= number_format((int)$item['precio']/10000,0) ?> oro</p>
          <form method="post" action="/tienda/comprar" class="form compact">
            <?= Csrf::field() ?>
            <input type="hidden" name="_operation" value="<?= bin2hex(random_bytes(24)) ?>">
            <input type="hidden" name="item_id" value="<?= (int)$item['id'] ?>">
            <label>Personaje<select name="character_guid" required><option value="">Selecciona...</option><?php foreach($characters as $character): ?><option value="<?= (int)$character['guid'] ?>"><?= Http::escape($character['name']) ?> · Nv. <?= (int)$character['level'] ?></option><?php endforeach; ?></select></label>
            <button class="button button-gold" type="submit" <?= empty($characters)?'disabled':'' ?>>Comprar</button>
          </form>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php if ($currentPage > 1 || $hasNextPage): ?>
  <nav class="filter-row shop-pagination" aria-label="Paginación de productos">
    <?php if ($currentPage > 1): ?>
      <a class="chip" href="/tienda?<?= $selectedCategory !== 'all' ? 'cat=' . rawurlencode($selectedCategory) . '&amp;' : '' ?>page=<?= $currentPage - 1 ?>">← Anterior</a>
    <?php endif; ?>
    <span class="chip active">Página <?= (int)$currentPage ?></span>
    <?php if ($hasNextPage): ?>
      <a class="chip" href="/tienda?<?= $selectedCategory !== 'all' ? 'cat=' . rawurlencode($selectedCategory) . '&amp;' : '' ?>page=<?= $currentPage + 1 ?>">Siguiente →</a>
    <?php endif; ?>
  </nav>
<?php endif; ?>

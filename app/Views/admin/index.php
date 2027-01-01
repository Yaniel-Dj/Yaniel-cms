<?php use Yaniel\Core\{Csrf,Http}; ?>
<div class="admin-page">
<section class="page-heading"><div class="eyebrow">GESTIÓN DEL REINO</div><h1>Panel GM</h1><p>Administra los artículos, el contenido web, las cuentas, los personajes, los códigos de regalo y las rifas.</p><p class="muted admin-permission-note">Después de cambiar tu nivel GM o actualizar permisos, cierra sesión y vuelve a entrar para renovar los permisos del panel.</p></section>
<nav class="admin-tabs" aria-label="Secciones del Panel GM">
<?php
$adminTabIcons=['items'=>'▣','noticias'=>'✦','reglas'=>'⚑','usuarios'=>'♙','personajes'=>'⚔','codigos'=>'✧','rifas'=>'🎟','ruleta'=>'🎰','monturas'=>'♞','teletransporte'=>'⌖','anuncios'=>'📢','consultas'=>'✉'];
$adminTabs=['items'=>'Tienda','noticias'=>'Noticias','reglas'=>'Reglas','usuarios'=>'Cuentas','personajes'=>'Personajes','codigos'=>'Códigos','rifas'=>'Rifas','ruleta'=>'Ruleta','monturas'=>'Monturas','teletransporte'=>'Teletransporte','consultas'=>'Consultas GM'];
if(!empty($canManageAnnouncements)) $adminTabs['anuncios']='Avisos en pantalla';
?>
<?php foreach($adminTabs as $key=>$label): ?>
<a class="chip <?= $tab===$key?'active':'' ?>" href="/admin?tab=<?= $key ?>" <?= $tab===$key?'aria-current="page"':'' ?>><span class="admin-tab-icon" aria-hidden="true"><?= $adminTabIcons[$key] ?></span><span><?= $label ?></span><?php if($key==='consultas'): ?><span class="admin-tab-badge" data-gm-ticket-count aria-label="Consultas nuevas" <?= (int)($ticketCounts['new']??0)>0?'':'hidden' ?>><?= (int)($ticketCounts['new']??0) ?></span><?php endif; ?></a>
<?php endforeach; ?>
</nav>
<p class="admin-builds-link"><a class="chip" href="/admin/builds">✦ Administrar builds de talentos</a></p>
<?php if(!empty($loadError)): ?><div class="alert error"><?= Http::escape($loadError) ?></div><?php endif; ?>

<?php if($tab==='items'): ?>
<section class="panel admin-panel">
  <h2>Compras pendientes de revisión</h2>
  <p class="muted">No reenvíes estos objetos automáticamente. Comprueba primero el correo del personaje y el estado del oro. Si la entrega no ocurrió, gestiona el reembolso manualmente antes de cerrar el caso.</p>
  <div class="table-wrap"><table><thead><tr><th>Compra</th><th>Personaje</th><th>Objeto</th><th>Cantidad</th><th>Oro cobrado</th><th>Estado</th><th>Fecha</th></tr></thead><tbody>
  <?php foreach(($shopPending??[]) as $pending): ?>
  <tr><td>#<?= (int)$pending['id'] ?></td><td><?= Http::escape($pending['char_name']??('GUID '.(int)$pending['character_guid'])) ?> · Cuenta <?= (int)$pending['account_id'] ?></td><td><?= Http::escape($pending['item_nombre']??('Objeto #'.(int)$pending['item_entry'])) ?></td><td><?= (int)$pending['cantidad'] ?></td><td><?= number_format((int)$pending['precio_pagado']) ?> cobre</td><td>Pendiente</td><td><?= Http::escape($pending['fecha_compra']) ?></td></tr>
  <?php endforeach; ?>
  <?php if(empty($shopPending)): ?><tr><td colspan="7">No hay compras pendientes de revisión.</td></tr><?php endif; ?>
  </tbody></table></div>
</section>
<section class="panel admin-panel">
  <h2>Cobros pendientes sin registro de compra</h2>
  <p class="muted">Estos casos ocurrieron antes de que pudiera guardarse el registro de compra. Comprueba el saldo del personaje y el historial del reino antes de devolver el oro.</p>
  <div class="table-wrap"><table><thead><tr><th>Operación</th><th>Cuenta</th><th>Estado</th><th>Detalle</th><th>Fecha</th></tr></thead><tbody>
  <?php foreach(($shopLedgerPending??[]) as $pending): ?>
  <tr><td>#<?= (int)$pending['id'] ?></td><td><?= (int)$pending['account_id'] ?></td><td><?= ($pending['state']??'')==='pending'?'Pendiente':'Proceso detenido (>5 min)' ?></td><td><?= Http::escape($pending['detail']??'Revisión requerida') ?></td><td><?= Http::escape($pending['created_at']) ?></td></tr>
  <?php endforeach; ?>
  <?php if(empty($shopLedgerPending)): ?><tr><td colspan="5">No hay cobros sin registro pendientes.</td></tr><?php endif; ?>
  </tbody></table></div>
</section>
<section class="panel admin-panel">
  <h2>Añadir objeto a la tienda</h2><p class="muted">La fotografía se guarda en <code>uploads/tienda</code>, se valida y se convierte a JPG de 500 × 500. Formatos: JPG, PNG, GIF y WEBP. Límite: 5 MB.</p>
  <form class="form admin-form" method="post" enctype="multipart/form-data" action="/admin/accion">
    <?= Csrf::field() ?><input type="hidden" name="tab" value="items"><input type="hidden" name="action" value="item_create">
    <label>ID del objeto<input type="number" name="item_entry" min="1" required></label><label>Nombre del artículo<input name="name_es" maxlength="100" required></label><label>Precio en oro<input type="number" name="price_gold" min="1" max="200000" step="1" required></label>
    <label>Categoría<select name="category_id" required><?php foreach(($categories??[]) as $c): ?><option value="<?= (int)$c['id'] ?>"><?= Http::escape($c['nombre']) ?></option><?php endforeach; ?></select></label>
    <label>Fotografía del artículo<input id="new_item_image" type="file" name="item_image" accept="image/jpeg,image/png,image/gif,image/webp"></label>
    <div class="admin-image-preview"><img id="new_item_preview" alt="Vista previa" hidden><span id="new_item_placeholder">Vista previa de la imagen</span></div><button class="button button-gold" type="submit">Añadir artículo</button>
  </form>
</section>
<section class="panel admin-panel"><div class="section-heading"><div><h2>Artículos de la tienda</h2><p class="muted">Edita nombres, precio, categoría, estado y fotografía.</p></div><span class="tag"><?= count($items??[]) ?> artículos</span></div>
<?php if(empty($items)): ?><div class="empty">Todavía no hay artículos registrados.</div><?php else: ?><div class="admin-items-grid">
<?php foreach(($items??[]) as $item): ?><article class="admin-item-card"><div class="admin-item-image"><?php $itemImagePath=YANIEL_ROOT.'/uploads/tienda/'.basename((string)($item['imagen']??'')); if(!empty($item['imagen']) && is_file($itemImagePath)): ?><img src="/uploads/tienda/<?= rawurlencode((string)$item['imagen']) ?>" alt="<?= Http::escape($item['nombre']) ?>" loading="lazy"><?php else: ?><span>⚔</span><?php endif; ?></div><div class="admin-item-info"><div class="eyebrow">OBJETO #<?= (int)$item['item_entry'] ?> · ID <?= (int)$item['id'] ?></div><h3><?= Http::escape($item['nombre']) ?></h3><p><?= number_format((int)$item['precio']/10000,0,',','.') ?> oro · <?= (int)$item['activo']?'Activo':'Inactivo' ?></p>
<div class="admin-item-actions"><form method="post" action="/admin/accion" class="inline-form"><?= Csrf::field() ?><input type="hidden" name="tab" value="items"><input type="hidden" name="id" value="<?= (int)$item['id'] ?>"><button name="action" value="item_toggle" class="button button-small">Activar / desactivar</button></form><form method="post" action="/admin/accion" class="inline-form" onsubmit="return confirm('¿Eliminar este artículo?')"><?= Csrf::field() ?><input type="hidden" name="tab" value="items"><input type="hidden" name="id" value="<?= (int)$item['id'] ?>"><button name="action" value="item_delete" class="button button-small button-danger">Eliminar</button></form></div>
<details class="admin-item-edit"><summary>Editar artículo y fotografía</summary><form method="post" enctype="multipart/form-data" action="/admin/accion" class="form">
<?= Csrf::field() ?><input type="hidden" name="tab" value="items"><input type="hidden" name="action" value="item_update"><input type="hidden" name="id" value="<?= (int)$item['id'] ?>">
<label>Nombre del artículo<input name="name_es" maxlength="100" value="<?= Http::escape($item['nombre']) ?>" required></label><label>Precio en oro<input type="number" name="price_gold" min="1" max="200000" step="1" value="<?= (int)round((int)$item['precio']/10000) ?>" required></label>
<label>Categoría<select name="category_id" required><?php foreach(($categories??[]) as $c): ?><option value="<?= (int)$c['id'] ?>" <?= (int)$item['categoria_id']===(int)$c['id']?'selected':'' ?>><?= Http::escape($c['nombre']) ?></option><?php endforeach; ?></select></label>
<label>Cambiar fotografía<input type="file" name="item_image" accept="image/jpeg,image/png,image/gif,image/webp" data-preview="edit_preview_<?= (int)$item['id'] ?>"></label><div class="admin-image-preview small"><?php if(!empty($item['imagen']) && is_file(YANIEL_ROOT.'/uploads/tienda/'.basename((string)$item['imagen']))): ?><img id="edit_preview_<?= (int)$item['id'] ?>" src="/uploads/tienda/<?= rawurlencode((string)$item['imagen']) ?>" alt="Fotografía actual"><?php else: ?><img id="edit_preview_<?= (int)$item['id'] ?>" alt="Vista previa" hidden><span>Sin fotografía</span><?php endif; ?></div>
<?php if(!empty($item['imagen'])): ?><label class="admin-check"><input type="checkbox" name="remove_image" value="1"> Quitar fotografía actual</label><?php endif; ?><label class="admin-check"><input type="checkbox" name="activo" value="1" <?= (int)$item['activo']===1?'checked':'' ?>> Artículo activo</label><button class="button button-gold">Guardar cambios</button></form></details></div></article><?php endforeach; ?></div><?php endif; ?></section>

<?php elseif($tab==='noticias'||$tab==='reglas'): $isNews=$tab==='noticias'; $createAction=$isNews?'news_create':'rules_create'; $updateAction=$isNews?'news_update':'rules_update'; $deleteAction=$isNews?'news_delete':'rules_delete'; ?>
<section class="panel admin-panel">
  <h2><?= $isNews?'Publicar noticia':'Añadir regla' ?></h2>
  <?php if($isNews): ?><p class="muted">Añade una imagen destacada para que la noticia aparezca como tarjeta visual en la portada, al estilo BlizzCMS. Se guarda localmente como JPG de 1200 × 675. Formatos: JPG, PNG y WEBP · Máximo 5 MB.</p><?php endif; ?>
  <form method="post" enctype="multipart/form-data" action="/admin/accion" class="form">
    <?= Csrf::field() ?>
    <input type="hidden" name="tab" value="<?= Http::escape($tab) ?>">
    <input type="hidden" name="action" value="<?= $createAction ?>">
    <div>
      <label>Título<input name="title_es" maxlength="180" required></label>
      <label>Contenido<textarea name="body_es" rows="7" maxlength="30000" required></textarea></label>
    </div>
    <?php if($isNews): ?>
      <label>Imagen destacada (opcional)<input type="file" name="news_image" accept="image/jpeg,image/png,image/webp" data-news-image-input data-news-preview-target="news-create-preview"></label>
      <div class="admin-news-preview" id="news-create-preview"><img alt="Vista previa de la noticia" hidden><span>La vista previa de la imagen aparecerá aquí</span></div>
    <?php endif; ?>
    <label>Fecha<input type="date" name="date" value="<?= date('Y-m-d') ?>"></label>
    <button class="button button-gold"><?= $isNews?'Publicar noticia':'Guardar regla' ?></button>
  </form>
</section>
<section class="content-list admin-content-list">
  <div class="section-heading"><div><h2>Contenido publicado</h2><p class="muted">Gestiona las entradas y sus imágenes destacadas.</p></div><span class="tag"><?= count($rowsEs??[]) ?> entradas</span></div>
  <?php foreach(($rowsEs??[]) as $i=>$row): ?>
    <?php
      $adminNewsImage=(string)($row['imagen']??'');
      $adminNewsImage=preg_match('/^news_[a-f0-9]{32}\.jpg$/D',$adminNewsImage)?$adminNewsImage:'';
      $adminNewsImagePath=YANIEL_ROOT.'/uploads/noticias/'.$adminNewsImage;
      $adminNewsImageExists=$isNews && $adminNewsImage!=='' && is_file($adminNewsImagePath);
    ?>
    <article class="panel content-card admin-news-entry">
      <?php if($adminNewsImageExists): ?><img class="admin-news-entry-image" src="/uploads/noticias/<?= rawurlencode($adminNewsImage) ?>" alt="Imagen de <?= Http::escape($row['titulo']??'noticia') ?>" loading="lazy"><?php endif; ?>
      <div class="section-heading">
        <div><div class="eyebrow"><?= Http::escape($row['fecha']??'') ?> · ID <?= (int)$i ?></div><h3><?= Http::escape($row['titulo']??'') ?></h3></div>
        <span class="tag"><?= Http::escape($row['autor']??'GM') ?></span>
      </div>
      <p><?= Http::escape(mb_substr((string)($row['contenido']??''),0,220)) ?><?= mb_strlen((string)($row['contenido']??''))>220?'…':'' ?></p>
      <details class="admin-item-edit">
        <summary>Editar esta entrada<?= $adminNewsImageExists?' e imagen':'' ?></summary>
        <form method="post" enctype="multipart/form-data" action="/admin/accion" class="form">
          <?= Csrf::field() ?>
          <input type="hidden" name="tab" value="<?= Http::escape($tab) ?>">
          <input type="hidden" name="action" value="<?= $updateAction ?>">
          <input type="hidden" name="id" value="<?= (int)$i ?>">
          <div>
            <label>Título<input name="title_es" maxlength="180" value="<?= Http::escape($row['titulo']??'') ?>" required></label>
            <label>Contenido<textarea name="body_es" rows="7" maxlength="30000" required><?= Http::escape($row['contenido']??'') ?></textarea></label>
          </div>
          <?php if($isNews): ?>
            <label>Cambiar imagen destacada (JPG, PNG o WEBP; máximo 5 MB)<input type="file" name="news_image" accept="image/jpeg,image/png,image/webp" data-news-image-input data-news-preview-target="news-edit-preview-<?= (int)$i ?>"></label>
            <div class="admin-news-preview" id="news-edit-preview-<?= (int)$i ?>">
              <?php if($adminNewsImageExists): ?><img src="/uploads/noticias/<?= rawurlencode($adminNewsImage) ?>" alt="Imagen actual de la noticia"><?php else: ?><img alt="Vista previa de la noticia" hidden><span>La noticia todavía no tiene imagen</span><?php endif; ?>
            </div>
            <?php if($adminNewsImageExists): ?><label class="admin-check"><input type="checkbox" name="remove_image" value="1"> Quitar imagen actual</label><?php endif; ?>
          <?php endif; ?>
          <label>Fecha<input type="date" name="date" value="<?= Http::escape($row['fecha']??date('Y-m-d')) ?>"></label>
          <button class="button button-gold">Guardar edición</button>
        </form>
      </details>
      <form method="post" action="/admin/accion" class="inline-form" onsubmit="return confirm('¿Eliminar esta entrada?')">
        <?= Csrf::field() ?>
        <input type="hidden" name="tab" value="<?= Http::escape($tab) ?>">
        <input type="hidden" name="action" value="<?= $deleteAction ?>">
        <input type="hidden" name="id" value="<?= (int)$i ?>">
        <button class="button button-small button-danger">Eliminar</button>
      </form>
    </article>
  <?php endforeach; ?>
  <?php if(empty($rowsEs)): ?><div class="empty">Todavía no hay contenido publicado.</div><?php endif; ?>
</section>
<?php if($isNews): ?>
<script>
(() => {
  document.querySelectorAll('[data-news-image-input]').forEach((input) => {
    input.addEventListener('change', () => {
      const file = input.files && input.files[0];
      const target = document.getElementById(input.dataset.newsPreviewTarget || '');
      if (!target) return;
      const image = target.querySelector('img');
      const placeholder = target.querySelector('span');
      if (!file) return;
      if (!file.type || !['image/jpeg','image/png','image/webp'].includes(file.type)) {
        input.value = '';
        return;
      }
      if (image) {
        image.src = URL.createObjectURL(file);
        image.hidden = false;
      }
      if (placeholder) placeholder.hidden = true;
    });
  });
})();
</script>
<?php endif; ?>

<?php elseif($tab==='usuarios'): ?>
<section class="panel admin-panel"><h2>Buscar cuentas</h2><p class="muted">Los rangos GM se detectan automáticamente. Las cuentas normales aparecen como Jugador; desde este panel puedes asignar VIP o UltraVIP. El estado CMS de las cuentas nuevas solo lo confirma o desactiva un GM nivel 4. Los cambios de rango social no modifican los permisos del juego. Los mutes se aplican a toda la cuenta y a todos sus personajes.</p><form method="get" action="/admin" class="admin-search"><input type="hidden" name="tab" value="usuarios"><input name="buscar" value="<?= htmlspecialchars((string)($_GET['buscar']??''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" placeholder="Nombre de cuenta o ID"><button class="button">Buscar</button></form></section>
<div class="table-wrap"><table><thead><tr><th>ID</th><th>Cuenta</th><th>Correo</th><th>GM</th><th>Estado CMS</th><th>Sanción de cuenta</th><th>Chat</th><th>Acciones</th></tr></thead><tbody><?php foreach(($users??[]) as $user): $banned=(int)($user['banned']??0)===1; $muteValue=(int)($user['mutetime']??0); $muted=$muteValue<0 || $muteValue>time(); $mutePermanent=$muted && ($muteValue < -315360000 || $muteValue > time()+315360000); ?><tr><td><?= (int)$user['id'] ?></td><td><?= Http::escape($user['username']) ?></td><td><?= Http::escape(trim((string)($user['email']??'')) !== '' ? (string)$user['email'] : 'Sin correo') ?></td><td><?= (int)$user['gmlevel'] ?></td><?php $activationStatus=(string)($accountStatuses[(int)$user['id']]['status']??'active'); ?><td><strong><?= $activationStatus==='active'?'Activa':($activationStatus==='pending'?'Pendiente de activación':'Desactivada') ?></strong><?php if((int)$user['gmlevel']<4): ?><form method="post" action="/admin/accion" class="inline-form" onsubmit="return confirm('¿Cambiar el estado de acceso de esta cuenta?')"><?= Csrf::field() ?><input type="hidden" name="tab" value="usuarios"><input type="hidden" name="id" value="<?= (int)$user['id'] ?>"><input type="hidden" name="account_status" value="<?= $activationStatus==='active'?'disabled':'active' ?>"><button class="button button-small <?= $activationStatus==='active'?'button-danger':'button-gold' ?>" name="action" value="user_account_status"><?= $activationStatus==='active'?'Desactivar':($activationStatus==='pending'?'Activar cuenta':'Reactivar') ?></button></form><?php else: ?><small class="muted">Protegida · GM4+</small><?php endif; ?></td><td><?= $banned?'Baneada':'Activa' ?></td><td><?php if($muted): ?><strong>Silenciada<?= $mutePermanent?' permanentemente':'' ?></strong><?php if($muteValue<0): ?><br><small>Se activará al iniciar sesión (cuenta desconectada)</small><?php elseif(!$mutePermanent): ?><br><small>Hasta <?= date('d/m/Y H:i',$muteValue) ?></small><?php endif; ?><?php if(!empty($user['mutereason'])): ?><br><small><?= Http::escape($user['mutereason']) ?></small><?php endif; ?><form method="post" action="/admin/accion" class="inline-form"><?= Csrf::field() ?><input type="hidden" name="tab" value="usuarios"><input type="hidden" name="id" value="<?= (int)$user['id'] ?>"><button class="button button-small" name="action" value="user_unmute">Retirar mute</button></form><?php else: ?><span>Sin mute activo</span><form method="post" action="/admin/accion" class="inline-form"><?= Csrf::field() ?><input type="hidden" name="tab" value="usuarios"><input type="hidden" name="id" value="<?= (int)$user['id'] ?>"><input name="reason" placeholder="Motivo del mute" class="small-input" maxlength="200"><select name="mute_duration"><option value="3600">1 hora</option><option value="21600">6 horas</option><option value="86400">1 día</option><option value="604800">7 días</option><option value="2592000">30 días</option><option value="0">Permanente</option></select><button class="button button-small button-danger" name="action" value="user_mute">Silenciar</button></form><?php endif; ?></td><td><form method="post" action="/admin/accion" class="inline-form"><?= Csrf::field() ?><input type="hidden" name="tab" value="usuarios"><input type="hidden" name="id" value="<?= (int)$user['id'] ?>"><input type="hidden" name="action" value="<?= $banned?'user_unban':'user_ban' ?>"><input name="reason" placeholder="Motivo del baneo" class="small-input"><select name="duration"><option value="0">Permanente</option><option value="3600">1 hora</option><option value="86400">1 día</option><option value="604800">7 días</option><option value="2592000">30 días</option></select><button class="button button-small <?= $banned?'':'button-danger' ?>"><?= $banned?'Retirar baneo':'Banear cuenta' ?></button></form><form method="post" action="/admin/accion" class="inline-form"><?= Csrf::field() ?><input type="hidden" name="tab" value="usuarios"><input type="hidden" name="id" value="<?= (int)$user['id'] ?>"><input type="hidden" name="action" value="user_gm"><select name="gmlevel"><option value="0">Jugador</option><?php for($g=1;$g<=3;$g++): ?><option value="<?= $g ?>" <?= (int)$user['gmlevel']===$g?'selected':'' ?>>GM <?= $g ?></option><?php endfor; ?></select><button class="button button-small">Guardar GM</button></form><?php if((int)$user['gmlevel']>0): ?><small class="muted">Insignia GM automática</small><?php else: ?><form method="post" action="/admin/accion" class="inline-form"><?= Csrf::field() ?><input type="hidden" name="tab" value="usuarios"><input type="hidden" name="id" value="<?= (int)$user['id'] ?>"><input type="hidden" name="action" value="user_social_rank"><select name="social_rank" aria-label="Rango social"><?php foreach(['player'=>'Jugador','vip'=>'VIP','ultravip'=>'UltraVIP'] as $rankKey=>$rankLabel): ?><option value="<?= $rankKey ?>" <?= ($user['social_rank_key']??'player')===$rankKey?'selected':'' ?>><?= $rankLabel ?></option><?php endforeach; ?></select><button class="button button-small">Guardar rango social</button></form><?php endif; ?></td></tr><?php endforeach; ?><?php if(empty($users)): ?><tr><td colspan="8">No se encontraron cuentas.</td></tr><?php endif; ?></tbody></table></div>

<?php elseif($tab==='personajes'): ?>
<section class="panel admin-panel"><h2>Buscar personajes para moderación</h2><p class="muted">Esta acción usa la tabla oficial <code>character_banned</code> de la base de datos de personajes. No bloquea toda la cuenta.</p><form method="get" action="/admin" class="admin-search"><input type="hidden" name="tab" value="personajes"><input name="buscar" value="<?= htmlspecialchars((string)($_GET['buscar']??''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" placeholder="Nombre de personaje o cuenta"><button class="button">Buscar</button></form></section>
<div class="table-wrap"><table><thead><tr><th>GUID</th><th>Personaje</th><th>Cuenta</th><th>Nivel</th><th>Clase / raza</th><th>Estado</th><th>Acción</th></tr></thead><tbody><?php foreach(($characters??[]) as $character): $isBanned=(int)($character['character_banned']??0)===1; ?><tr><td><?= (int)$character['guid'] ?></td><td><?= Http::escape($character['name']) ?></td><td><?= Http::escape($character['username']??('#'.(int)$character['account'])) ?></td><td><?= (int)$character['level'] ?></td><td><?= \Yaniel\Support\CharacterIcons::identity((int)$character['race'],(int)($character['gender']??0),(int)$character['class']) ?></td><td><?= $isBanned?'Baneado':'Activo' ?></td><td><?php if($isBanned): ?><form method="post" action="/admin/accion" class="inline-form"><?= Csrf::field() ?><input type="hidden" name="tab" value="personajes"><input type="hidden" name="guid" value="<?= (int)$character['guid'] ?>"><button class="button button-small" name="action" value="character_unban">Desbanear</button></form><?php else: ?><form method="post" action="/admin/accion" class="inline-form"><?= Csrf::field() ?><input type="hidden" name="tab" value="personajes"><input type="hidden" name="guid" value="<?= (int)$character['guid'] ?>"><input name="reason" class="small-input" placeholder="Motivo" required><select name="duration"><option value="0">Permanente</option><option value="3600">1 hora</option><option value="86400">1 día</option><option value="604800">7 días</option><option value="2592000">30 días</option></select><button class="button button-small button-danger" name="action" value="character_ban">Banear</button></form><?php endif; ?></td></tr><?php endforeach; ?><?php if(empty($characters)): ?><tr><td colspan="7">No se encontraron personajes.</td></tr><?php endif; ?></tbody></table></div>

<?php elseif($tab==='monturas'): ?>
<?php $selectedMount=$selectedMount??null; ?>
<section class="panel admin-panel">
<div class="section-heading"><div><h2>Imágenes y nombres de monturas</h2><p class="muted">Administra las monturas WotLK y las personalizadas del reino. Las imágenes se guardan localmente en <code>uploads/monturas</code>; no se modifica ninguna base de datos World del emulador.</p></div><span class="tag"><?= count($mounts??[]) ?> monturas</span></div>
<form method="get" action="/admin" class="admin-search"><input type="hidden" name="tab" value="monturas"><label style="flex:1">Buscar montura<input id="mount-admin-search" type="search" placeholder="Buscar montura..." autocomplete="off"></label><label style="flex:2">Seleccionar montura<select id="mount-admin-select" name="mount" required><?php foreach(($mounts??[]) as $mount): ?><option value="<?= Http::escape($mount['key']) ?>" <?= $selectedMount && $selectedMount['key']===$mount['key']?'selected':'' ?>><?= Http::escape($mount['name_es']) ?></option><?php endforeach; ?></select></label><button class="button">Abrir</button></form>
<?php if($selectedMount): ?><div class="mount-admin-editor"><div class="mount-admin-preview"><?php if(!empty($selectedMount['image']) && is_file(YANIEL_ROOT.'/uploads/monturas/'.basename($selectedMount['image']))): ?><img src="/uploads/monturas/<?= rawurlencode(basename($selectedMount['image'])) ?>" alt="<?= Http::escape($selectedMount['name_es']) ?>"><?php else: ?><div class="mount-admin-placeholder">Sin imagen propia</div><?php endif; ?></div><div class="mount-admin-fields"><div class="eyebrow">ID · <?= Http::escape($selectedMount['key']) ?> · HECHIZO <?= (int)($selectedMount['spell_ids'][0]??0) ?></div><h3><?= Http::escape($selectedMount['name_es']) ?></h3><form method="post" enctype="multipart/form-data" action="/admin/accion" class="form"><?= Csrf::field() ?><input type="hidden" name="tab" value="monturas"><input type="hidden" name="action" value="mount_update"><input type="hidden" name="mount_key" value="<?= Http::escape($selectedMount['key']) ?>"><label>Nombre en español<input name="name_es" maxlength="120" value="<?= Http::escape($selectedMount['name_es']) ?>" required></label><label>Imagen (JPG, PNG o WEBP; máximo 8 MB)<input id="mount-admin-image" type="file" name="mount_image" accept="image/jpeg,image/png,image/webp"></label><div class="mount-admin-preview mount-admin-new-preview"><img id="mount-admin-new-preview" alt="Vista previa de la nueva imagen" hidden><span id="mount-admin-new-placeholder">Vista previa de la nueva imagen</span></div><?php if(!empty($selectedMount['image'])): ?><label class="admin-check"><input type="checkbox" name="remove_image" value="1"> Quitar imagen actual</label><?php endif; ?><button class="button button-gold">Guardar montura</button></form></div></div><?php endif; ?>
</section>
<style>.mount-admin-editor{display:grid;grid-template-columns:minmax(180px,300px) minmax(0,1fr);gap:24px;margin-top:24px;align-items:start}.mount-admin-preview{min-height:210px;background:#0c1420;border:1px solid rgba(212,175,55,.22);border-radius:12px;display:flex;align-items:center;justify-content:center;overflow:hidden}.mount-admin-preview img{display:block;width:100%;max-height:300px;object-fit:contain}.mount-admin-placeholder,.mount-admin-new-preview span{color:#9aa8b8;padding:24px;text-align:center}.mount-admin-fields{min-width:0}.mount-admin-new-preview{min-height:110px;max-width:260px}.mount-admin-new-preview img{max-height:180px}@media(max-width:650px){.mount-admin-editor{grid-template-columns:1fr}.mount-admin-preview{min-height:170px}}</style>
<script>(()=>{const search=document.getElementById('mount-admin-search'),select=document.getElementById('mount-admin-select');if(search&&select)search.addEventListener('input',()=>{const q=search.value.toLocaleLowerCase();for(const o of select.options)o.hidden=!o.text.toLocaleLowerCase().includes(q);});const input=document.getElementById('mount-admin-image'),img=document.getElementById('mount-admin-new-preview'),placeholder=document.getElementById('mount-admin-new-placeholder');if(input&&img)input.addEventListener('change',()=>{const file=input.files&&input.files[0];if(!file){img.hidden=true;if(placeholder)placeholder.hidden=false;return;}img.src=URL.createObjectURL(file);img.hidden=false;if(placeholder)placeholder.hidden=true;});})();</script>

<?php elseif($tab==='teletransporte'): ?>
<section class="panel admin-panel">
  <h2>Viajes pendientes de verificación</h2>
  <p class="muted">Si el servidor perdió la conexión durante la confirmación, comprueba primero la ubicación y el oro del personaje. No vuelvas a cobrar ni a teletransportar automáticamente.</p>
  <div class="table-wrap"><table><thead><tr><th>Operación</th><th>Cuenta</th><th>Estado</th><th>Detalle</th><th>Fecha</th></tr></thead><tbody>
  <?php foreach(($teleportPending??[]) as $pending): ?>
  <tr><td>#<?= (int)$pending['id'] ?></td><td><?= (int)$pending['account_id'] ?></td><td><?= Http::escape($pending['state']) ?></td><td><?= Http::escape($pending['detail']??'Revisión requerida') ?></td><td><?= Http::escape($pending['created_at']) ?></td></tr>
  <?php endforeach; ?>
  <?php if(empty($teleportPending)): ?><tr><td colspan="5">No hay viajes pendientes de revisión.</td></tr><?php endif; ?>
  </tbody></table></div>
</section>
<section class="panel admin-panel">
  <h2>Crear destino de teletransporte</h2>
  <p class="muted">Las coordenadas se aplican al personaje cuando está desconectado. Precio expresado en oro; el servidor almacena el equivalente en cobre.</p>
  <form method="post" action="/admin/accion" class="form admin-form">
    <?= Csrf::field() ?><input type="hidden" name="tab" value="teletransporte"><input type="hidden" name="action" value="teleport_save">
    <label>Nombre en español<input name="name_es" maxlength="80" required></label>
    <label>Identificador (slug)<input name="slug" pattern="[a-z0-9-]{2,80}" placeholder="ciudad-nueva" required></label>
    <label>Mapa ID<input type="number" name="map_id" min="0" max="65535" required></label>
    <label>Coordenada X<input type="number" name="position_x" step="any" required></label>
    <label>Coordenada Y<input type="number" name="position_y" step="any" required></label>
    <label>Coordenada Z<input type="number" name="position_z" step="any" required></label>
    <label>Orientación<input type="number" name="orientation" step="any" value="0" required></label>
    <label>Precio en oro<input type="number" name="price_gold" min="1" max="429496" required></label>
    <label>Facción<select name="faction"><option value="0">Todas</option><option value="1">Alianza</option><option value="2">Horda</option></select></label>
    <label>Orden<input type="number" name="sort_order" value="100"></label>
    <label class="admin-check"><input type="checkbox" name="active" value="1" checked> Destino activo</label>
    <button class="button button-gold">Crear destino</button>
  </form>
</section>
<section class="panel admin-panel">
  <div class="section-heading"><div><h2>Destinos configurados</h2><p class="muted">Edita coordenadas y precios. Desactivar un destino lo oculta sin borrar el historial.</p></div><span class="tag"><?= count($teleportDestinations??[]) ?> destinos</span></div>
  <?php foreach(($teleportDestinations??[]) as $destination): ?>
  <article class="panel content-card">
    <div class="section-heading"><div><h3><?= Http::escape($destination['name_es']) ?></h3><p class="muted"><?= Http::escape($destination['slug']) ?> · Mapa <?= (int)$destination['map_id'] ?> · <?= number_format((int)$destination['price_copper']/10000,0,',','.') ?> oro</p></div><span class="tag"><?= (int)$destination['active']?'Activo':'Inactivo' ?></span></div>
    <details class="admin-item-edit"><summary>Editar destino y coordenadas</summary>
      <form method="post" action="/admin/accion" class="form admin-form">
        <?= Csrf::field() ?><input type="hidden" name="tab" value="teletransporte"><input type="hidden" name="action" value="teleport_save"><input type="hidden" name="id" value="<?= (int)$destination['id'] ?>">
        <label>Nombre ES<input name="name_es" maxlength="80" value="<?= Http::escape($destination['name_es']) ?>" required></label>
        <label>Slug<input name="slug" pattern="[a-z0-9-]{2,80}" value="<?= Http::escape($destination['slug']) ?>" required></label>
        <label>Mapa ID<input type="number" name="map_id" min="0" max="65535" value="<?= (int)$destination['map_id'] ?>" required></label>
        <label>X<input type="number" step="any" name="position_x" value="<?= Http::escape((string)$destination['position_x']) ?>" required></label>
        <label>Y<input type="number" step="any" name="position_y" value="<?= Http::escape((string)$destination['position_y']) ?>" required></label>
        <label>Z<input type="number" step="any" name="position_z" value="<?= Http::escape((string)$destination['position_z']) ?>" required></label>
        <label>Orientación<input type="number" step="any" name="orientation" value="<?= Http::escape((string)$destination['orientation']) ?>" required></label>
        <label>Precio en oro<input type="number" min="1" max="429496" name="price_gold" value="<?= (int)floor((int)$destination['price_copper']/10000) ?>" required></label>
        <label>Facción<select name="faction"><option value="0" <?= (int)$destination['faction']===0?'selected':'' ?>>Todas</option><option value="1" <?= (int)$destination['faction']===1?'selected':'' ?>>Alianza</option><option value="2" <?= (int)$destination['faction']===2?'selected':'' ?>>Horda</option></select></label>
        <label>Orden<input type="number" name="sort_order" value="<?= (int)$destination['sort_order'] ?>"></label>
        <label class="admin-check"><input type="checkbox" name="active" value="1" <?= (int)$destination['active']===1?'checked':'' ?>> Activo</label>
        <button class="button button-gold">Guardar cambios</button>
      </form>
    </details>
    <div class="admin-item-actions">
      <form method="post" action="/admin/accion" class="inline-form"><?= Csrf::field() ?><input type="hidden" name="tab" value="teletransporte"><input type="hidden" name="id" value="<?= (int)$destination['id'] ?>"><button class="button button-small" name="action" value="teleport_toggle"><?= (int)$destination['active']===1?'Desactivar':'Activar' ?></button></form>
      <form method="post" action="/admin/accion" class="inline-form" onsubmit="return confirm('¿Eliminar este destino?')"><?= Csrf::field() ?><input type="hidden" name="tab" value="teletransporte"><input type="hidden" name="id" value="<?= (int)$destination['id'] ?>"><button class="button button-small button-danger" name="action" value="teleport_delete">Eliminar</button></form>
    </div>
  </article>
  <?php endforeach; ?>
  <?php if(empty($teleportDestinations)): ?><div class="empty">No hay destinos configurados.</div><?php endif; ?>
</section>
<?php elseif($tab==='anuncios'): ?>
<section class="panel admin-panel">
  <div class="section-heading">
    <div>
      <h2>Secuencia de avisos en pantalla</h2>
      <p class="muted">Escribe un aviso por línea. Worldserver lo mostrará en rojo en el centro de la pantalla y lo refrescará para mantenerlo visible. Los avisos se repetirán en rotación según el intervalo hasta que detengas la secuencia. Solo esta cuenta autorizada puede utilizar esta herramienta.</p>
    </div>
    <span class="tag"><?= !empty($announcementState['bridgeOnline']) ? 'Worldserver conectado' : 'Puente desconectado' ?></span>
  </div>
  <?php if(empty($announcementState['bridgeOnline'])): ?>
    <div class="alert error">El puente Lua no está conectado o todavía no tiene creada la tabla de programación. Instala la versión actualizada de yaniel_global_chat.lua y reinicia Worldserver.</div>
  <?php endif; ?>
  <form method="post" action="/admin/accion" class="form admin-form">
    <?= Csrf::field() ?>
    <input type="hidden" name="tab" value="anuncios">
    <input type="hidden" name="action" value="announcement_schedule">
    <label for="announcement-messages">Anuncios (uno por línea)
      <textarea id="announcement-messages" name="announcement_messages" rows="8" maxlength="15000" required placeholder="¡Bienvenidos al reino!&#10;Evento de mazmorras en 10 minutos.&#10;Recordatorio: revisa las noticias del servidor."></textarea>
    </label>
    <label for="announcement-interval">Intervalo entre anuncios (segundos)
      <input id="announcement-interval" type="number" name="interval_seconds" min="1" max="3600" value="10" required>
    </label>
    <small class="muted">Máximo 50 anuncios por secuencia y 240 caracteres por anuncio. Con un solo anuncio, se repetirá cada intervalo indicado. Con varias líneas, se mostrarán en ese orden y volverán a empezar al terminar la lista. La secuencia continúa hasta que pulses “Detener secuencia”. Las nuevas secuencias se añaden detrás de las que ya están activas.</small>
    <button class="button button-gold" type="submit" <?= empty($announcementState['bridgeOnline']) ? 'disabled' : '' ?>>Programar avisos en pantalla</button>
  </form>
</section>

<section class="panel admin-panel">
  <div class="section-heading">
    <div>
      <h2>Cola de avisos</h2>
      <p class="muted">Las secuencias activas continúan repitiéndose hasta que las detengas. Después podrás eliminar los anuncios del historial.</p>
    </div>
    <span class="tag"><?= count($announcementState['rows'] ?? []) ?> registros</span>
  </div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Secuencia</th><th>Anuncio</th><th>Programado para</th><th>Intervalo</th><th>Estado</th><th>Acción</th></tr></thead>
      <tbody>
      <?php foreach(($announcementState['rows'] ?? []) as $announcement): ?>
        <?php
          $announcementStatus=(int)($announcement['status']??0);
          $announcementStatusLabel=$announcementStatus===0?'Activo · se repite':($announcementStatus===1?'Publicado':'Cancelado');
          $announcementTime=strtotime((string)($announcement['send_at']??''));
        ?>
        <tr>
          <td>#<?= (int)$announcement['sequence_no'] ?></td>
          <td><?= Http::escape($announcement['message'] ?? '') ?></td>
          <td><?= $announcementTime ? date('d/m/Y H:i:s',$announcementTime) : '—' ?></td>
          <td><?= (int)$announcement['interval_seconds'] ?> s</td>
          <td><?= Http::escape($announcementStatusLabel) ?></td>
          <td>
            <?php if($announcementStatus===0): ?>
              <form method="post" action="/admin/accion" class="inline-form" onsubmit="return confirm('¿Detener la repetición de esta secuencia?')">
                <?= Csrf::field() ?>
                <input type="hidden" name="tab" value="anuncios">
                <input type="hidden" name="action" value="announcement_cancel">
                <input type="hidden" name="batch_id" value="<?= Http::escape($announcement['batch_id'] ?? '') ?>">
                <button class="button button-small button-danger" type="submit">Detener secuencia</button>
              </form>
            <?php else: ?>
              <form method="post" action="/admin/accion" class="inline-form" onsubmit="return confirm('¿Eliminar este anuncio del historial?')">
                <?= Csrf::field() ?>
                <input type="hidden" name="tab" value="anuncios">
                <input type="hidden" name="action" value="announcement_delete">
                <input type="hidden" name="id" value="<?= (int)$announcement['id'] ?>">
                <button class="button button-small button-danger" type="submit">Eliminar</button>
              </form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if(empty($announcementState['rows'])): ?>
        <tr><td colspan="6">Todavía no hay anuncios programados.</td></tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</section>

<?php elseif($tab==='codigos'): ?>
<section class="panel admin-panel"><h2>Crear código de canje</h2><p class="muted">Tipo Oro: entrega oro al personaje elegido. Tipo Objeto: envía el ID del objeto por SOAP al correo del personaje.</p><form method="post" action="/admin/accion" class="form admin-form"><?= Csrf::field() ?><input type="hidden" name="tab" value="codigos"><input type="hidden" name="action" value="gift_create"><label>Código<input name="code" pattern="[A-Za-z0-9-]{4,50}" maxlength="50" placeholder="YANIEL-2026" required></label><label>Recompensa<select name="reward_type"><option value="oro">Oro</option><option value="item">Objeto (ID de item_template)</option></select></label><label>Valor (oro o ID de objeto)<input type="number" name="value" min="1" max="2147483647" required></label><small class="muted">Para recompensas en oro, límite: 429 496 de oro (campo money del emulador WotLK).</small><label>Usos máximos<input type="number" name="max_uses" min="1" max="100000" value="1" required></label><label>Fecha de expiración (opcional)<input type="datetime-local" name="expires_at"></label><button class="button button-gold">Crear código</button></form></section>
<div class="table-wrap"><table><thead><tr><th>Código</th><th>Recompensa</th><th>Valor</th><th>Usos</th><th>Vence</th><th>Estado</th><th>Acciones</th></tr></thead><tbody><?php foreach(($codes??[]) as $code): ?><tr><td><?= Http::escape($code['codigo']) ?></td><td><?= Http::escape($code['tipo']) ?></td><td><?= number_format((int)$code['valor']) ?></td><td><?= (int)$code['usos_actuales'] ?>/<?= (int)$code['usos_maximos'] ?></td><td><?= Http::escape($code['fecha_expiracion']??'Sin vencimiento') ?></td><td><?= (int)$code['activo']?'Activo':'Inactivo' ?></td><td><form method="post" action="/admin/accion" class="inline-form"><?= Csrf::field() ?><input type="hidden" name="tab" value="codigos"><input type="hidden" name="id" value="<?= (int)$code['id'] ?>"><button class="button button-small" name="action" value="gift_toggle">Activar / desactivar</button><button class="button button-small button-danger" name="action" value="gift_delete" data-confirm="¿Eliminar código?">Eliminar</button></form></td></tr><?php endforeach; ?><?php if(empty($codes)): ?><tr><td colspan="7">Todavía no hay códigos creados.</td></tr><?php endif; ?></tbody></table></div>

<section class="panel admin-panel">
<h2>Entregas de códigos pendientes de revisión</h2>
<p class="muted">Estas recompensas no se reenvían automáticamente. Comprueba primero el correo del personaje o el saldo en el juego para evitar duplicar una entrega.</p>
<div class="table-wrap"><table><thead><tr><th>Código</th><th>Recompensa</th><th>Cuenta</th><th>Personaje GUID</th><th>Estado</th><th>Fecha</th></tr></thead><tbody>
<?php foreach(($giftPending??[]) as $pending): ?>
<tr><td><?= Http::escape($pending['codigo']) ?></td><td><?= Http::escape($pending['tipo']) ?> · <?= number_format((int)$pending['valor']) ?></td><td><?= (int)$pending['account_id'] ?></td><td><?= (int)$pending['character_guid'] ?></td><td><?= $pending['delivery_state']==='pending'?'Pendiente':'En proceso' ?></td><td><?= Http::escape($pending['fecha_canje']) ?></td></tr>
<?php endforeach; ?>
<?php if(empty($giftPending)): ?><tr><td colspan="6">No hay entregas pendientes.</td></tr><?php endif; ?>
</tbody></table></div>
</section>

<?php elseif($tab==='rifas'): ?>
<section class="panel admin-panel">
  <h2>Compras de boletos pendientes de revisión</h2>
  <p class="muted">Estas operaciones pueden tener oro descontado sin que el boleto o el reembolso se hayan podido confirmar. Comprueba los boletos y el saldo del personaje antes de realizar cualquier devolución. No repitas la compra ni reembolses a ciegas.</p>
  <div class="table-wrap"><table><thead><tr><th>Operación</th><th>Cuenta</th><th>Estado</th><th>Detalle</th><th>Fecha</th></tr></thead><tbody>
  <?php foreach(($raffleMoneyPending??[]) as $pending): ?>
  <tr><td>#<?= (int)$pending['id'] ?></td><td><?= (int)$pending['account_id'] ?></td><td><?= Http::escape($pending['state']) ?></td><td><?= Http::escape($pending['detail']??'Revisión requerida') ?></td><td><?= Http::escape($pending['created_at']) ?></td></tr>
  <?php endforeach; ?>
  <?php if(empty($raffleMoneyPending)): ?><tr><td colspan="5">No hay compras pendientes de revisión.</td></tr><?php endif; ?>
  </tbody></table></div>
</section>
<section class="panel admin-panel"><h2>Crear rifa</h2><form method="post" action="/admin/accion" class="form admin-form"><?= Csrf::field() ?><input type="hidden" name="tab" value="rifas"><input type="hidden" name="action" value="raffle_create"><label>ID objeto premio<input type="number" name="item_entry" min="1" required></label><label>Nombre del premio<input name="item_name" maxlength="100" required></label><label>Precio de boleto (oro)<input type="number" name="ticket_price" min="1" required></label><label>Duración en segundos<input type="number" name="duration_seconds" min="60" max="31536000" required></label><button class="button button-gold">Crear rifa</button></form></section>
<div class="table-wrap"><table><thead><tr><th>ID</th><th>Premio</th><th>Precio</th><th>Finaliza</th><th>Estado</th><th>Ganador</th><th>Entrega del premio</th><th>Acciones</th></tr></thead><tbody><?php foreach(($raffles??[]) as $raffle): ?><tr><td><?= (int)$raffle['id'] ?></td><td><?= Http::escape($raffle['item_nombre']) ?></td><td><?= number_format((int)$raffle['precio_boleto']) ?> oro</td><td><?= Http::escape($raffle['fecha_fin']) ?></td><td><?= Http::escape($raffle['estado']) ?></td><td><?= Http::escape($raffle['ganador_nombre']??'—') ?></td><td><?php if(($raffle['estado']??'')==='finalizada'): ?><?= ($raffle['premio_estado']??'pendiente')==='completado'?'Entregado / confirmado':'Pendiente de revisión' ?><?php else: ?>—<?php endif; ?></td><td><form method="post" action="/admin/accion" class="inline-form"><?= Csrf::field() ?><input type="hidden" name="tab" value="rifas"><input type="hidden" name="id" value="<?= (int)$raffle['id'] ?>"><?php if(($raffle['estado']??'')!=='finalizada'): ?><button class="button button-small" name="action" value="raffle_toggle">Pausar / activar</button><button class="button button-small button-gold" name="action" value="raffle_finish" data-confirm="¿Finalizar y elegir ganador?">Finalizar</button><?php elseif(($raffle['premio_estado']??'pendiente')!=='completado'): ?><button class="button button-small button-gold" name="action" value="raffle_prize_confirm" data-confirm="Confirma solo después de comprobar que el ganador recibió el objeto.">Confirmar entrega revisada</button><?php endif; ?><?php if(($raffle['estado']??'')!=='finalizada'): ?><button class="button button-small button-danger" name="action" value="raffle_delete" data-confirm="¿Eliminar la rifa y sus boletos?">Eliminar</button><?php endif; ?></form></td></tr><?php endforeach; ?><?php if(empty($raffles)): ?><tr><td colspan="8">No hay rifas creadas.</td></tr><?php endif; ?></tbody></table></div>
<?php elseif($tab==='ruleta'): ?>
<?php require YANIEL_ROOT.'/app/Views/roulette/admin.php'; ?>

<?php elseif($tab==='consultas'): ?>
<?php require YANIEL_ROOT.'/app/Views/admin/gm-tickets.php'; ?>

<?php endif; ?>

<div hidden data-gm-ticket-notification-seed="<?= Http::escape((string)(json_encode($ticketNotifications??[], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE) ?: '[]')) ?>"></div>
<script>
(() => {
  const badge = document.querySelector('[data-gm-ticket-count]');
  const seed = document.querySelector('[data-gm-ticket-notification-seed]');
  if (!badge || !seed) return;

  const toast = document.createElement('a');
  toast.className = 'gm-ticket-toast';
  toast.href = '/admin?tab=consultas&estado=nuevas';
  toast.setAttribute('role', 'status');
  toast.hidden = true;
  document.body.append(toast);

  let knownEvents = new Set();
  try {
    const initial = JSON.parse(seed.getAttribute('data-gm-ticket-notification-seed') || '[]');
    initial.forEach(ticket => knownEvents.add(eventKey(ticket)));
  } catch (_) {}

  let soundEnabled = false;
  let audioContext = null;
  const status = document.querySelector('[data-gm-notification-status]');

  function eventKey(ticket) {
    return [
      Number(ticket.id || 0),
      Number(ticket.needMoreHelp || 0),
      Number(ticket.lastModifiedTime || ticket.createTime || 0)
    ].join(':');
  }

  function playNotificationSound() {
    if (!soundEnabled || !audioContext) return;
    try {
      const now = audioContext.currentTime;
      [740, 980].forEach((frequency, index) => {
        const oscillator = audioContext.createOscillator();
        const gain = audioContext.createGain();
        oscillator.type = 'sine';
        oscillator.frequency.setValueAtTime(frequency, now + index * 0.14);
        gain.gain.setValueAtTime(0.0001, now + index * 0.14);
        gain.gain.exponentialRampToValueAtTime(0.12, now + index * 0.14 + 0.025);
        gain.gain.exponentialRampToValueAtTime(0.0001, now + index * 0.14 + 0.18);
        oscillator.connect(gain);
        gain.connect(audioContext.destination);
        oscillator.start(now + index * 0.14);
        oscillator.stop(now + index * 0.14 + 0.2);
      });
    } catch (_) {}
  }

  function notifyTicket(ticket) {
    const name = String(ticket.name || 'Un jugador');
    const description = String(ticket.description || '').replace(/\s+/g, ' ').slice(0, 150);
    const ticketId = Number(ticket.id || 0);

    toast.textContent = 'Nueva consulta #' + ticketId + ' · ' + name + ' · Ver ahora';
    toast.href = '/admin?tab=consultas&estado=nuevas&buscar=' + encodeURIComponent(name);
    toast.hidden = false;
    playNotificationSound();

    if ('Notification' in window && Notification.permission === 'granted') {
      try {
        new Notification('Nueva consulta GM · #' + ticketId, {
          body: description ? name + ': ' + description : name + ' ha solicitado ayuda.',
          icon: '/favicon.svg',
          tag: 'yaniel-gm-ticket-' + ticketId
        });
      } catch (_) {}
    }
  }

  document.querySelector('[data-gm-notifications-enable]')?.addEventListener('click', async event => {
    const button = event.currentTarget;
    button.disabled = true;
    try {
      if ('Notification' in window && Notification.permission === 'default') {
        await Notification.requestPermission();
      }
      const AudioContextClass = window.AudioContext || window.webkitAudioContext;
      if (AudioContextClass) {
        audioContext = audioContext || new AudioContextClass();
        if (audioContext.state === 'suspended') await audioContext.resume();
        soundEnabled = true;
      }
      if (status) {
        const permission = !('Notification' in window)
          ? 'Este navegador no admite notificaciones; se mostrarán avisos dentro del panel.'
          : Notification.permission === 'granted'
            ? 'Avisos del navegador y sonido activados.'
            : 'Avisos dentro del panel activados. El navegador no concedió permiso para notificaciones.';
        status.textContent = permission;
      }
      button.textContent = soundEnabled ? 'Avisos y sonido activados' : 'Avisos activados';
    } catch (_) {
      if (status) status.textContent = 'Los avisos del panel siguen activos; el navegador no permitió activar sonido o notificaciones.';
      button.textContent = 'Avisos del panel activos';
    } finally {
      button.disabled = false;
    }
  });

  async function copyCommand(button) {
    const command = button.getAttribute('data-copy-gm-command') || '';
    if (!command) return;
    const original = button.textContent;
    try {
      if (navigator.clipboard && window.isSecureContext) {
        await navigator.clipboard.writeText(command);
      } else {
        const field = document.createElement('textarea');
        field.value = command;
        field.setAttribute('readonly', '');
        field.style.position = 'fixed';
        field.style.opacity = '0';
        document.body.append(field);
        field.select();
        const copied = document.execCommand('copy');
        field.remove();
        if (!copied) throw new Error('clipboard unavailable');
      }
      button.textContent = 'Comando copiado';
      const card = button.closest('.gm-ticket-card');
      const copyStatus = card?.querySelector('[data-gm-copy-status]');
      if (copyStatus) copyStatus.textContent = 'Copiado: ' + command + ' · Pégalo en el chat del juego con tu personaje GM.';
    } catch (_) {
      const card = button.closest('.gm-ticket-card');
      const copyStatus = card?.querySelector('[data-gm-copy-status]');
      if (copyStatus) copyStatus.textContent = 'Copia este comando manualmente: ' + command;
      button.textContent = 'Ver comando';
    }
    window.setTimeout(() => { button.textContent = original; }, 2200);
  }

  document.addEventListener('click', event => {
    const button = event.target.closest('[data-copy-gm-command]');
    if (button) copyCommand(button);
  });

  let refreshInProgress = false;
  async function refreshNotifications() {
    if (refreshInProgress) return;
    refreshInProgress = true;
    try {
      const response = await fetch('/admin/consultas/resumen', {
        credentials: 'same-origin',
        cache: 'no-store',
        headers: { 'Accept': 'application/json' }
      });
      if (!response.ok) return;
      const payload = await response.json();
      if (!payload || !payload.ok || !payload.counts) return;

      const newCount = Number(payload.counts.new || 0);
      badge.textContent = String(newCount);
      badge.hidden = newCount <= 0;

      const pending = Array.isArray(payload.notifications) ? payload.notifications : [];
      const fresh = [];
      pending.forEach(ticket => {
        const key = eventKey(ticket);
        if (!knownEvents.has(key)) {
          knownEvents.add(key);
          fresh.push(ticket);
        }
      });
      while (knownEvents.size > 2000) knownEvents.delete(knownEvents.values().next().value);
      fresh.reverse().forEach(notifyTicket);
    } catch (_) {
      // A temporary connection failure must not interrupt the admin panel.
    } finally {
      refreshInProgress = false;
    }
  }

  window.setInterval(refreshNotifications, 3000);
  refreshNotifications();
})();
</script>

</div>

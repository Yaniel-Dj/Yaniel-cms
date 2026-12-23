<?php use Yaniel\Core\{Csrf,Http}; ?>
<section class="page-heading"><div class="eyebrow">GESTIÓN DEL REINO</div><h1>Administrar builds de talentos</h1><p>Publica configuraciones verificadas para que aparezcan en la biblioteca pública.</p><a class="button" href="/admin">← Panel GM</a> <a class="button" href="/talentos-populares">Ver biblioteca</a></section>
<?php if(!empty($flash)): ?><div class="alert <?= ($flash['type']??'')==='error'?'error':'success' ?>"><?= Http::escape($flash['message']??'') ?></div><?php endif; ?>
<section class="panel admin-panel"><h2>Crear o actualizar build</h2><p class="muted">Primero crea la configuración en el calculador y pulsa «Copiar build». Pega aquí el enlace completo. Los puntos se validan contra los datos WotLK locales.</p>
<form method="post" action="/admin/builds/guardar" class="form admin-form"><?= Csrf::field() ?>
<label>ID existente (vacío para nueva)<input name="id" maxlength="100"></label>
<label>Nombre de la build<input name="title" maxlength="100" required></label>
<label>Clase<select name="class" required><?php foreach(['Warrior'=>'Guerrero','Paladin'=>'Paladín','Hunter'=>'Cazador','Rogue'=>'Pícaro','Priest'=>'Sacerdote','Deathknight'=>'Caballero de la Muerte','Shaman'=>'Chamán','Mage'=>'Mago','Warlock'=>'Brujo','Druid'=>'Druida'] as $key=>$label): ?><option value="<?= Http::escape($key) ?>"><?= Http::escape($label) ?></option><?php endforeach; ?></select></label>
<label>Especialización<input name="specialization" maxlength="80" required placeholder="Ej. Armas, Fuego, Sagrado"></label>
<label>Modalidad<select name="category"><option value="pve">PvE</option><option value="pvp">PvP</option><option value="leveling">Leveo</option></select></label>
<label>Función<input name="role" maxlength="80" placeholder="DPS, Tanque, Sanador"></label>
<label>Descripción<textarea name="summary" rows="3" maxlength="1200"></textarea></label>
<label>Enlace compartido del calculador<input name="build_url" type="url" maxlength="2000" required placeholder="https://tudominio/calculador-talentos?build=..."></label>
<label>Glifos (uno por línea)<textarea name="glyphs" rows="4"></textarea></label>
<label>Orden de talentos (un paso por línea)<textarea name="talent_order" rows="4"></textarea></label>
<label class="admin-check"><input type="checkbox" name="published" value="1" checked> Publicar en la biblioteca</label>
<button class="button button-gold">Guardar build</button></form></section>
<section class="panel admin-panel"><h2>Builds registradas (<?= count($builds) ?>)</h2><?php if(empty($builds)): ?><div class="empty">Todavía no hay builds creadas.</div><?php else: ?><div class="table-wrap"><table><thead><tr><th>Build</th><th>Clase</th><th>Modalidad</th><th>Estado</th><th>Acciones</th></tr></thead><tbody><?php foreach($builds as $build): ?><tr><td><?= Http::escape($build['title']) ?><br><small><?= Http::escape($build['id']) ?></small></td><td><?= Http::escape($build['class_label']) ?></td><td><?= Http::escape($build['category']) ?></td><td><?= !empty($build['published'])?'Publicada':'Borrador' ?></td><td><a href="/talentos-populares/build?id=<?= rawurlencode($build['id']) ?>">Ver</a><form method="post" action="/admin/builds/eliminar" class="inline-form" onsubmit="return confirm('¿Eliminar esta build?')"><?= Csrf::field() ?><input type="hidden" name="id" value="<?= Http::escape($build['id']) ?>"><button class="button button-small button-danger">Eliminar</button></form></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></section>

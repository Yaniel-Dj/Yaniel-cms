<?php use Yaniel\Core\Http; ?>
<section class="page-heading"><div class="eyebrow">MODERACIÓN DEL REINO</div><h1>Sanciones activas</h1><p>Listado público de sanciones vigentes sobre cuentas y personajes.</p></section>
<p class="muted"><?= (int)($totalRows??count($rows)) ?> sanciones activas</p><div class="table-wrap"><table><thead><tr><th>Tipo</th><th>Cuenta / Personaje</th><th>Motivo</th><th>Aplicada</th><th>Expira</th><th>GM</th></tr></thead><tbody>
<?php foreach($rows as $row): ?><tr><td><?= Http::escape($row['tipo']??'Cuenta') ?></td><td><?= Http::escape($row['username']??'Desconocido') ?></td><td><?= Http::escape($row['banreason']??'') ?></td><td><?= (int)($row['bandate']??0)>0?date('Y-m-d H:i',(int)$row['bandate']):'—' ?></td><td><?= (int)($row['unbandate']??0)===0||(int)($row['unbandate']??0)<=(int)($row['bandate']??0)?'Permanente':date('Y-m-d H:i',(int)$row['unbandate']) ?></td><td><?= Http::escape($row['bannedby']??'') ?></td></tr><?php endforeach; ?>
<?php if(empty($rows)): ?><tr><td colspan="6">No hay sanciones activas registradas.</td></tr><?php endif; ?></tbody></table></div>

<?php if (($totalPages??1)>1): ?><nav class="filter-row" aria-label="Paginación de sanciones"><?php for($i=1;$i<=$totalPages;$i++): ?><a class="chip <?= $i===($page??1)?'active':'' ?>" href="/sanciones?pagina=<?= $i ?>"><?= $i ?></a><?php endfor; ?></nav><?php endif; ?>

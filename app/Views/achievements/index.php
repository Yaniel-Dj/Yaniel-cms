<?php
declare(strict_types=1);
use Yaniel\Core\Http;
use Yaniel\Support\ArmoryPresenter;
use Yaniel\Support\CharacterIcons;
?>
<section class="achievements-page">
<header class="achievements-hero"><div><span class="achievements-eyebrow">YANIEL CMS · HAZAÑAS DEL REINO</span><h1>Logros del reino</h1><p>Descubre quiénes han reunido más puntos de logro en Azeroth. La clasificación se calcula con los logros realmente obtenidos por cada personaje.</p></div><div class="achievements-hero-emblem" aria-hidden="true"><span>★</span><strong>WOTLK</strong><small>3.3.5a</small></div></header>
<div class="achievements-summary" aria-label="Estadísticas de logros">
<article><strong><?= number_format((int)($summary['characters']??0)) ?></strong><span>Personajes con puntos</span></article>
<article><strong><?= number_format((int)($summary['points']??0)) ?></strong><span>Puntos acumulados</span></article>
<article><strong><?= number_format((int)($summary['completions']??0)) ?></strong><span>Logros obtenidos</span></article></div>
<?php if(!empty($sourceInfo['available'])&&empty($sourceInfo['complete'])): ?><p class="achievements-notice" role="status"><?= Http::escape((string)$sourceInfo['message']) ?></p><?php endif; ?>
<?php if($error!==''): ?><div class="achievements-error" role="alert"><?= Http::escape($error) ?></div><?php endif; ?>
<?php if($topCharacters!==[]&&$search===''&&$classFilter===0&&$factionFilter===''): ?>
<section class="achievements-podium" aria-label="Los tres primeros personajes">
<?php foreach($topCharacters as $i=>$character):$place=$i+1; ?>
<a class="achievements-podium-card place-<?= $place ?>" href="/armeria?guid=<?= (int)$character['guid'] ?>"><span class="achievements-podium-position">#<?= $place ?></span><?= CharacterIcons::avatar((int)$character['race'],(int)$character['gender'],'achievements-podium-avatar') ?><span class="achievements-podium-name" style="color:<?= Http::escape(ArmoryPresenter::classColor((int)$character['class'])) ?>"><?= Http::escape($character['name']) ?></span><span class="achievements-podium-class"><?= Http::escape(ArmoryPresenter::className((int)$character['class'])) ?></span><strong><?= number_format((int)$character['total_points']) ?> <small>puntos</small></strong></a>
<?php endforeach; ?></section><?php endif; ?>
<form class="achievements-filters" method="get" action="/logros" role="search">
<label class="achievements-search"><span>Buscar personaje</span><input type="search" name="search" value="<?= Http::escape($search) ?>" maxlength="60" placeholder="Nombre del personaje..." autocomplete="off"></label>
<label><span>Clase</span><select name="class"><option value="0" <?= $classFilter===0?'selected':'' ?>>Todas las clases</option><?php foreach($classes as $id=>$name): ?><option value="<?= (int)$id ?>" <?= $classFilter===(int)$id?'selected':'' ?>><?= Http::escape($name) ?></option><?php endforeach; ?></select></label>
<label><span>Facción</span><select name="faction"><option value="" <?= $factionFilter===''?'selected':'' ?>>Todas</option><option value="alliance" <?= $factionFilter==='alliance'?'selected':'' ?>>Alianza</option><option value="horde" <?= $factionFilter==='horde'?'selected':'' ?>>Horda</option></select></label>
<button type="submit">Filtrar</button><?php if($search!==''||$classFilter>0||$factionFilter!==''): ?><a class="achievements-clear-filter" href="/logros">Limpiar</a><?php endif; ?>
</form>
<section class="achievements-ranking"><header class="achievements-ranking-heading"><div><span class="achievements-eyebrow">CLASIFICACIÓN GENERAL</span><h2>Personajes con más logros</h2></div><span><?= number_format($totalCharacters) ?> resultados</span></header>
<div class="achievements-table-scroll"><table><thead><tr><th>Posición</th><th>Personaje</th><th>Nivel</th><th>Logros</th><th>Puntos</th><th></th></tr></thead><tbody>
<?php if($characters===[]): ?><tr><td colspan="6" class="achievements-empty">No hay personajes que coincidan con estos filtros.</td></tr><?php else: foreach($characters as $i=>$character):$position=(($currentPage-1)*25)+$i+1;$classId=(int)$character['class'];$raceId=(int)$character['race']; ?>
<tr><td><span class="achievements-position"><?= $position ?></span></td><td><a class="achievements-character" href="/armeria?guid=<?= (int)$character['guid'] ?>"><?= CharacterIcons::raceOnly($raceId,(int)$character['gender'],'sm') ?><?= CharacterIcons::classOnly($classId,'sm') ?><span style="color:<?= Http::escape(ArmoryPresenter::classColor($classId)) ?>"><?= Http::escape($character['name']) ?></span></a></td><td><?= (int)$character['level'] ?></td><td><?= number_format((int)$character['achievement_count']) ?></td><td><strong class="achievements-points"><?= number_format((int)$character['total_points']) ?></strong></td><td><a class="achievements-view-link" href="/armeria?guid=<?= (int)$character['guid'] ?>">Ver personaje</a></td></tr>
<?php endforeach;endif; ?></tbody></table></div></section>
<?php if($totalPages>1): ?><nav class="achievements-pagination" aria-label="Paginación del ranking"><?php for($n=1;$n<=$totalPages;$n++):$pageQuery=$query;$pageQuery['page']=$n; ?><a class="<?= $n===$currentPage?'is-current':'' ?>" href="/logros?<?= Http::escape(http_build_query($pageQuery)) ?>" <?= $n===$currentPage?'aria-current="page"':'' ?>><?= $n ?></a><?php endfor; ?></nav><?php endif; ?>
<p class="achievements-footnote">Los puntos proceden de la información de logros del reino. El ranking no modifica personajes ni bases de datos del emulador.</p></section>

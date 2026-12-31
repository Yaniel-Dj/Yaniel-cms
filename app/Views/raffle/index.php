<?php use Yaniel\Core\{Csrf,Http}; ?>
<section class="page-heading"><div class="eyebrow">EVENTO DEL REINO</div><h1>Rifa</h1><p>Compra boletos con oro y participa por el objeto anunciado.</p></section>
<?php if(!$raffle): ?>
    <?php if(!empty($raffleResult)): ?>
        <section class="panel raffle-card">
            <div class="eyebrow">RIFA FINALIZADA · PREMIO #<?= (int)$raffleResult['item_entry'] ?></div>
            <h2><?= Http::escape($raffleResult['item_nombre']) ?></h2>
            <?php if(!empty($raffleResult['ganador_nombre'])): ?>
                <p>Ganador: <strong><?= Http::escape($raffleResult['ganador_nombre']) ?></strong></p>
                <?php if(($raffleResult['premio_estado']??'completado')==='pendiente'): ?>
                    <p>La entrega del premio está pendiente de revisión por un GM.</p>
                <?php else: ?>
                    <p>El premio fue enviado al personaje ganador.</p>
                <?php endif; ?>
            <?php else: ?>
                <p>La rifa terminó sin participantes. No hubo ganador.</p>
            <?php endif; ?>
        </section>
    <?php else: ?>
        <div class="empty">No hay ninguna rifa activa en este momento.</div>
    <?php endif; ?>
<?php else: ?>
    <section class="panel raffle-card">
        <div class="eyebrow">PREMIO #<?= (int)$raffle['item_entry'] ?></div>
        <h2><?= Http::escape($raffle['item_nombre']) ?></h2>
        <p>Precio por boleto: <strong><?= number_format((int)$raffle['precio_boleto']) ?> oro</strong></p>
        <p>Finaliza: <?= Http::escape($raffle['fecha_fin']) ?></p>
        <form method="post" action="/rifa/comprar" class="form raffle-form">
            <?= Csrf::field() ?>
            <input type="hidden" name="_operation" value="<?= Http::escape($operationKey) ?>">
            <label>Personaje<select name="character_guid" required><option value="">Selecciona...</option><?php foreach($characters as $character): ?><option value="<?= (int)$character['guid'] ?>"><?= Http::escape($character['name']) ?></option><?php endforeach; ?></select></label>
            <label>Cantidad<input type="number" name="quantity" min="1" max="100" value="1" required></label>
            <button class="button button-gold" type="submit">Comprar boletos</button>
        </form>
    </section>
    <section class="section">
        <h2>Participantes</h2>
        <div class="table-wrap"><table><thead><tr><th>Personaje</th><th>Boletos</th></tr></thead><tbody>
        <?php foreach($participants as $p): ?><tr><td><?= Http::escape($p['character_name']) ?></td><td><?= (int)$p['total_boletos'] ?></td></tr><?php endforeach; ?>
        <?php if(empty($participants)): ?><tr><td colspan="2">Todavía no hay participantes.</td></tr><?php endif; ?>
        </tbody></table></div>
    </section>
<?php endif; ?>

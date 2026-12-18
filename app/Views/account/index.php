<?php
use Yaniel\Core\{Csrf, Http, Translator};

$tabs = [
    'perfil' => 'Perfil', 'personajes' => 'Personajes', 'password' => 'Contraseña',
    'historial' => 'Historial', 'canjear' => 'Canjear código', 'rifa' => 'Rifa',
];
$goldPerCopper = 10000;
$races = [1 => 'Humano', 2 => 'Orco', 3 => 'Enano', 4 => 'Elfo de la Noche', 5 => 'No-Muerto', 6 => 'Tauren', 7 => 'Gnomo', 8 => 'Trol', 10 => 'Elfo de Sangre', 11 => 'Draenei'];
$classes = [1 => 'Guerrero', 2 => 'Paladín', 3 => 'Cazador', 4 => 'Pícaro', 5 => 'Sacerdote', 6 => 'Caballero de la Muerte', 7 => 'Chamán', 8 => 'Mago', 9 => 'Brujo', 11 => 'Druida'];
$passwordMinLength = 6;
$passwordMaxLength = 16;
?>

<div class="account-page account-dashboard">
    <header class="account-heading"><div><span class="account-eyebrow">YANIEL REALM · CENTRO DE JUGADOR</span><h1>Mi cuenta</h1><p>Administra tu perfil, tus personajes y los servicios del reino.</p></div></header>
    <div class="account-layout">
        <aside class="account-sidebar">
            <div class="account-sidebar-label">MI ESPACIO</div>
            <nav class="account-side-nav" aria-label="Secciones de mi cuenta">
                <?php foreach ($tabs as $tabKey => $tabLabel): ?>
                    <a href="/cuenta?tab=<?= Http::escape($tabKey) ?>" class="account-side-link<?= $activeTab === $tabKey ? ' active' : '' ?>" <?= $activeTab === $tabKey ? 'aria-current="page"' : '' ?>>
                        <span class="account-side-icon" aria-hidden="true"><?= ['perfil'=>'◈','personajes'=>'⚔','password'=>'♜','historial'=>'▤','canjear'=>'✧','rifa'=>'🎟'][$tabKey] ?></span><span><?= Http::escape($tabLabel) ?></span>
                        <?php if ($activeTab === $tabKey): ?><span class="account-side-current"></span><?php endif; ?>
                    </a>
                <?php endforeach; ?>
            </nav>
            <div class="account-sidebar-divider"></div><div class="account-sidebar-label">MUNDO DE AZEROTH</div>
            <a class="account-side-link" href="/profesiones"><span class="account-side-icon">⚒</span><span>Profesiones</span><span class="account-side-arrow">↗</span></a>
            <a class="account-side-link" href="/armeria"><span class="account-side-icon">♜</span><span>Armería</span><span class="account-side-arrow">↗</span></a>
            <a class="account-side-link" href="/tienda"><span class="account-side-icon">◇</span><span>Tienda</span><span class="account-side-arrow">↗</span></a>
            <div class="account-sidebar-foot">Tu aventura continúa.</div>
        </aside>
        <div class="account-main">
            <section class="account-profile-hero panel" aria-label="Perfil de jugador">
                <div class="account-profile-art"><div class="account-avatar-stage"><div class="account-avatar-photo">
                    <?php if (!empty($avatarUrl)): ?><img src="<?= Http::escape($avatarUrl) ?>" alt="Tu foto de perfil"><?php else: ?><span aria-hidden="true"><?= Http::escape(mb_substr((string) \Yaniel\Core\Auth::username(), 0, 1)) ?></span><?php endif; ?>
                </div><img class="account-avatar-frame-art" src="<?= Http::escape($avatarFrameUrl) ?>" alt=""></div><span class="account-profile-status"><i></i> Cuenta activa</span></div>
                <div class="account-profile-copy"><span class="account-eyebrow">PERFIL DEL JUGADOR</span><h2><?= Http::escape(\Yaniel\Core\Auth::username()) ?></h2>
                    <p>Esta es tu identidad en Yaniel. Personaliza tu retrato y el marco que verán los demás jugadores.</p>
                    <div class="account-profile-actions">
                        <form method="post" action="/cuenta/perfil" enctype="multipart/form-data" class="account-avatar-form">
                            <?= Csrf::field() ?><input type="hidden" name="avatar_action" value="upload">
                            <label class="account-file-button">Cambiar foto<input type="file" name="avatar" accept="image/jpeg,image/png,image/webp,image/gif" required></label>
                            <button class="button button-gold" type="submit">Guardar foto</button>
                        </form>
                        <?php if (!empty($avatarUrl)): ?><form method="post" action="/cuenta/perfil" class="account-avatar-delete" onsubmit="return confirm('¿Eliminar tu foto de perfil?');"><?= Csrf::field() ?><input type="hidden" name="avatar_action" value="delete"><button class="button button-danger" type="submit">Eliminar</button></form><?php endif; ?>
                    </div><small class="account-upload-hint">JPG, PNG o WEBP · Máximo 5 MB · Se guarda en tu servidor.</small>
                </div>
            </section>
            <section class="account-frame-panel panel">
                <div class="account-section-heading"><div><span class="account-eyebrow">PERSONALIZACIÓN</span><h2>Marcos de perfil</h2><p>Elige el marco que acompañará tu avatar en la cabecera y en tu cuenta.</p></div></div>
                <form method="post" action="/cuenta/marco" class="account-frame-form"><?= Csrf::field() ?>
                    <div class="account-frame-options">
                        <?php foreach ($availableAvatarFrames as $frameKey => $frameLabel): ?>
                            <label class="account-frame-option<?= $avatarFrame === $frameKey ? ' selected' : '' ?>">
                                <input type="radio" name="avatar_frame" value="<?= Http::escape($frameKey) ?>" <?= $avatarFrame === $frameKey ? 'checked' : '' ?>>
                                <span class="account-frame-thumb"><img src="/assets/images/avatar-frames/<?= Http::escape($frameKey) ?>.svg" alt=""></span><span class="account-frame-name"><?= Http::escape($frameLabel) ?></span><span class="account-frame-check">✓</span>
                            </label>
                        <?php endforeach; ?>
                        <label class="account-frame-option account-frame-none<?= $avatarFrame === '' ? ' selected' : '' ?>"><input type="radio" name="avatar_frame" value="ninguno" <?= $avatarFrame === '' ? 'checked' : '' ?>><span class="account-frame-no-art">Ø</span><span class="account-frame-name">Sin marco</span><span class="account-frame-check">✓</span></label>
                    </div><button class="button button-gold" type="submit">Aplicar marco seleccionado</button>
                </form>
            </section>
            <section class="seccion-cuenta<?= $activeTab === 'perfil' ? ' activa' : '' ?>" id="perfil">
                <div class="account-welcome-panel"><div><span class="account-eyebrow">TU CUENTA, TU AVENTURA</span><h2>Bienvenido a tu centro de jugador</h2><p>Desde aquí puedes gestionar tus personajes, proteger tu cuenta y consultar tus movimientos en el reino.</p></div><div class="account-welcome-mark">✦</div></div>
                <div class="account-shortcuts"><a href="/cuenta?tab=personajes"><strong><?= count($characters) ?></strong><span>Personajes</span></a><a href="/profesiones"><strong>⚒</strong><span>Profesiones</span></a><a href="/armeria"><strong>♜</strong><span>Armería</span></a><a href="/cuenta?tab=historial"><strong><?= count($purchases) ?></strong><span>Compras recientes</span></a></div>
            </section>
    <!-- 1. MIS PERSONAJES -->
    <section class="seccion-cuenta<?= $activeTab === 'personajes' ? ' activa' : '' ?>" id="personajes">
        <?php if (empty($characters)): ?>
            <div class="empty">No tienes personajes en este servidor.</div>
        <?php else: ?>
            <?php foreach ($characters as $character): ?>
                <article class="char-card">
                    <div class="char-info">
                        <h4>
                            <?= Http::escape($character['name']) ?>
                            <?php if ((int) $character['online'] === 1): ?>
                                <span class="char-online">● Online</span>
                            <?php endif; ?>
                        </h4>
                        <span>Nivel <?= (int) $character['level'] ?></span>
                        <span><?= Http::escape($races[(int) $character['race']] ?? '?') ?> / <?= Http::escape($classes[(int) $character['class']] ?? '?') ?></span>
                    </div>
                    <div class="char-oro">💰 <?= number_format((int) floor((int) $character['money'] / $goldPerCopper)) ?> oro</div>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>

    <!-- 2. CAMBIAR CONTRASEÑA -->
    <section class="seccion-cuenta<?= $activeTab === 'password' ? ' activa' : '' ?>" id="password">
        <p class="account-note">
            El coste para cambiar la contraseña es de <strong>500 de oro</strong> (se descuenta del personaje que elijas).
        </p>
        <?php if (empty($characters)): ?>
            <div class="empty">No tienes personajes.</div>
        <?php else: ?>
            <form method="post" action="/cuenta/accion" class="form account-form account-form-narrow">
                <?= Csrf::field() ?>
                <input type="hidden" name="action" value="change_password">
                <input type="hidden" name="_operation" value="<?= Http::escape($passwordOperationKey) ?>">

                <label for="char_guid">Personaje que pagará</label>
                <select id="char_guid" name="char_guid" required>
                    <option value="">-- Selecciona personaje --</option>
                    <?php foreach ($characters as $character): ?>
                        <option value="<?= (int) $character['guid'] ?>">
                            <?= Http::escape($character['name']) ?> (<?= number_format((int) floor((int) $character['money'] / $goldPerCopper)) ?> oro)
                        </option>
                    <?php endforeach; ?>
                </select>

                <label for="pass_actual">Contraseña actual</label>
                <input type="password" id="pass_actual" name="pass_actual" required autocomplete="current-password">

                <label for="pass_nueva">Nueva contraseña</label>
                <input type="password" id="pass_nueva" name="pass_nueva" required minlength="<?= $passwordMinLength ?>" maxlength="<?= $passwordMaxLength ?>" autocomplete="new-password">

                <label for="pass_nueva2">Repetir nueva contraseña</label>
                <input type="password" id="pass_nueva2" name="pass_nueva2" required minlength="<?= $passwordMinLength ?>" maxlength="<?= $passwordMaxLength ?>" autocomplete="new-password">

                <button class="button button-gold" type="submit">Cambiar Contraseña</button>
            </form>
        <?php endif; ?>
    </section>

    <!-- 3. HISTORIAL DE COMPRAS -->
    <section class="seccion-cuenta<?= $activeTab === 'historial' ? ' activa' : '' ?>" id="historial">
        <?php if (empty($purchases)): ?>
            <div class="empty">No has realizado compras todavía.</div>
        <?php else: ?>
            <?php foreach ($purchases as $purchase): ?>
                <?php
                    $purchaseDate = !empty($purchase['fecha_compra']) ? strtotime((string) $purchase['fecha_compra']) : false;
                    $purchaseStatus = (string) ($purchase['estado'] ?? 'pendiente');
                    $statusColor = $purchaseStatus === 'enviado' ? '#5ac86b' : ($purchaseStatus === 'fallido' ? '#ff5c5c' : '#f0c94a');
                    $itemName = $purchase['item_nombre'] ?? ('Item #' . (int) $purchase['item_entry']);
                ?>
                <article class="compra-item">
                    <div>
                        <strong class="compra-nombre"><?= Http::escape($itemName) ?></strong><br>
                        <span class="compra-meta">
                            👤 <?= Http::escape($purchase['char_name'] ?? '?') ?> ·
                            🕐 <?= $purchaseDate !== false ? date('d/m/Y H:i', $purchaseDate) : '?' ?>
                        </span>
                    </div>
                    <div class="compra-resumen">
                        <span class="compra-precio"><?= number_format((int) $purchase['precio_pagado'] / $goldPerCopper) ?> oro</span><br>
                        <span class="compra-estado" style="color:<?= Http::escape($statusColor) ?>;">
                            <?= Http::escape(ucfirst($purchaseStatus)) ?>
                        </span>
                    </div>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>

    <!-- 4. CANJEAR CÓDIGO -->
    <section class="seccion-cuenta<?= $activeTab === 'canjear' ? ' activa' : '' ?>" id="canjear">
        <p class="account-note">Canjea tu código de regalo.</p>
        <form method="post" action="/cuenta/accion" class="form account-form account-form-narrow">
            <?= Csrf::field() ?>
            <input type="hidden" name="action" value="redeem_code">

            <label for="codigo">Código</label>
            <input type="text" id="codigo" name="codigo" placeholder="Ej: BIENVENIDO2026" required maxlength="64" style="text-transform:uppercase;">

            <label for="char_guid_canjear">Selecciona personaje</label>
            <select id="char_guid_canjear" name="char_guid_canjear" required>
                <option value="">-- Selecciona personaje --</option>
                <?php foreach ($characters as $character): ?>
                    <option value="<?= (int) $character['guid'] ?>"><?= Http::escape($character['name']) ?></option>
                <?php endforeach; ?>
            </select>

            <button class="button button-gold" type="submit">Canjear Código</button>
        </form>
    </section>

    <!-- 5. RIFA ACTUAL -->
    <section class="seccion-cuenta<?= $activeTab === 'rifa' ? ' activa' : '' ?>" id="rifa">
        <?php if (!$raffle): ?>
            <div class="empty">No hay ninguna rifa activa en este momento.</div>
        <?php else: ?>
            <div class="rifa-card-cuenta">
                <h3>🎟️ Rifa: <?= Http::escape($raffleName) ?></h3>
                <p class="rifa-subtitle">¡Compra boletos y llévate este item!</p>

                <div class="timer">
                    ⏳ Termina en: <span id="countdown-cuenta" data-deadline-ms="<?= (int) $raffleDeadlineMs ?>"></span>
                </div>
                <div class="precio">Precio por boleto: <span><?= number_format((int) $raffle['precio_boleto']) ?> oro</span></div>

                <?php if (empty($characters)): ?>
                    <p class="rifa-warning">No tienes personajes.</p>
                <?php else: ?>
                    <form method="post" action="/cuenta/accion" class="form account-form account-form-raffle">
                        <?= Csrf::field() ?>
                        <input type="hidden" name="action" value="buy_raffle_ticket">
                        <input type="hidden" name="_operation" value="<?= Http::escape($raffleOperationKey) ?>">

                        <label for="char_guid_rifa">Selecciona personaje</label>
                        <select id="char_guid_rifa" name="char_guid_rifa" required>
                            <option value="">-- Selecciona personaje --</option>
                            <?php foreach ($characters as $character): ?>
                                <option value="<?= (int) $character['guid'] ?>">
                                    <?= Http::escape($character['name']) ?> (<?= number_format((int) floor((int) $character['money'] / $goldPerCopper)) ?> oro)
                                </option>
                            <?php endforeach; ?>
                        </select>

                        <label for="cantidad">Cantidad de boletos</label>
                        <input type="number" id="cantidad" name="cantidad" value="1" min="1" max="100" required>

                        <button class="button button-gold" type="submit">🎟️ Comprar Boleto(s)</button>
                    </form>
                <?php endif; ?>
            </div>

            <h4 class="participantes-title">Participantes actuales</h4>
            <?php if (empty($participants)): ?>
                <p class="participantes-empty">Aún nadie ha comprado boletos. ¡Sé el primero!</p>
            <?php else: ?>
                <table class="tabla-participantes-cuenta">
                    <thead><tr><th>Nombre</th><th>Cantidad</th></tr></thead>
                    <tbody>
                        <?php foreach ($participants as $participant): ?>
                            <tr>
                                <td><strong><?= Http::escape($participant['character_name']) ?></strong></td>
                                <td><?= (int) $participant['total_boletos'] ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        <?php endif; ?>
    </section>


        </div>
    </div>
</div>

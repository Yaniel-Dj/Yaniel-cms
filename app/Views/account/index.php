<?php
use Yaniel\Core\{Csrf, Http, Translator};

$tabs = [
    'inicio' => 'Panel', 'perfil' => 'Perfil', 'seguridad' => 'Seguridad',
    'personajes' => 'Personajes', 'historial' => 'Historial',
    'canjear' => 'Canjear código', 'rifa' => 'Rifa',
];
$accountJoinedTime = $accountJoined !== '' ? strtotime($accountJoined) : false;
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
                    <?php $isActiveTab = $activeTab === $tabKey || ($tabKey === 'seguridad' && $activeTab === 'password'); ?>
                    <a href="/cuenta?tab=<?= Http::escape($tabKey) ?>" class="account-side-link<?= $isActiveTab ? ' active' : '' ?>" <?= $isActiveTab ? 'aria-current="page"' : '' ?>>
                        <span class="account-side-icon" aria-hidden="true"><?= ['inicio'=>'▦','perfil'=>'◈','seguridad'=>'♜','personajes'=>'⚔','historial'=>'▤','canjear'=>'✧','rifa'=>'🎟'][$tabKey] ?></span><span><?= Http::escape($tabLabel) ?></span>
                        <?php if ($isActiveTab): ?><span class="account-side-current"></span><?php endif; ?>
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
            <?php if ($activeTab === 'perfil'): ?>
            <section class="account-profile-hero panel" aria-label="Perfil de jugador">
                <div class="account-profile-art"><div class="account-avatar-stage"><div class="account-avatar-photo">
                    <?php if (!empty($avatarUrl)): ?><img src="<?= Http::escape($avatarUrl) ?>" alt="Tu foto de perfil"><?php else: ?><span aria-hidden="true"><?= Http::escape(mb_substr((string) $displayName, 0, 1)) ?></span><?php endif; ?>
                </div><img class="account-avatar-frame-art" src="<?= Http::escape($avatarFrameUrl) ?>" alt=""></div><span class="account-profile-status"><i></i> Cuenta activa</span></div>
                <div class="account-profile-copy"><span class="account-eyebrow">PERFIL DEL JUGADOR</span><h2><?= Http::escape($displayName) ?></h2>
                    <p>Esta es tu identidad en Yaniel. Personaliza tu retrato y el marco que verán los demás jugadores.</p>
                    <div class="account-profile-actions">
                        <form method="post" action="/cuenta/perfil" enctype="multipart/form-data" class="account-avatar-form">
                            <?= Csrf::field() ?><input type="hidden" name="avatar_action" value="upload">
                            <label class="account-file-button">Cambiar foto<input type="file" name="avatar" accept="image/jpeg,image/png,image/webp,image/gif" required></label>
                            <button class="button button-gold" type="submit">Guardar foto</button>
                        </form>
                        <?php if (!empty($avatarUrl)): ?><form method="post" action="/cuenta/perfil" class="account-avatar-delete" onsubmit="return confirm('¿Eliminar tu foto de perfil?');"><?= Csrf::field() ?><input type="hidden" name="avatar_action" value="delete"><button class="button button-danger" type="submit">Eliminar</button></form><?php endif; ?>
                    </div><small class="account-upload-hint">JPG, PNG, WEBP o GIF · Máximo 5 MB · Se guarda en tu servidor.</small>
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
                    </div><button class="button button-gold" type="submit">Aplicar marco seleccionado</button>
                </form>
            </section>
            <section class="account-profile-details panel">
                <div class="account-section-heading">
                    <div><span class="account-eyebrow">DATOS DE JUGADOR</span><h2>Información del perfil</h2><p>El nombre público es el que se mostrará en la web. Tu usuario de juego no cambia.</p></div>
                </div>
                <form method="post" action="/cuenta/datos" class="form account-details-form">
                    <?= Csrf::field() ?>
                    <label for="display_name">Nombre público</label>
                    <input type="text" id="display_name" name="display_name" value="<?= Http::escape($displayName) ?>" minlength="3" maxlength="24" autocomplete="nickname" required>
                    <label for="profile_language">Idioma</label>
                    <select id="profile_language" name="language" required>
                        <option value="es" <?= $profileLanguage === 'es' ? 'selected' : '' ?>>Español</option>
                        <option value="en" <?= $profileLanguage === 'en' ? 'selected' : '' ?>>English</option>
                    </select>
                    <div class="account-readonly-grid">
                        <div><small>Usuario de juego</small><strong><?= Http::escape(\Yaniel\Core\Auth::username()) ?></strong></div>
                        <div><small>ID de cuenta</small><strong>#<?= (int) $accountId ?></strong></div>
                        <div><small>Correo electrónico</small><strong><?= $accountEmail !== '' ? Http::escape($accountEmail) : 'Sin configurar' ?> · <a href="/cuenta?tab=seguridad">Editar</a></strong></div>
                    </div>
                    <button class="button button-gold" type="submit">Guardar datos del perfil</button>
                </form>
            </section>
            <?php endif; ?>
            <section class="seccion-cuenta<?= $activeTab === 'inicio' ? ' activa' : '' ?>" id="inicio">
                <div class="account-welcome-panel"><div><span class="account-eyebrow">PANEL DE JUGADOR</span><h2>Bienvenido, <?= Http::escape($displayName) ?></h2><p>Este es el resumen de tu cuenta de Yaniel. Desde el menú puedes administrar el perfil, la seguridad y tus personajes.</p></div><div class="account-welcome-mark">✦</div></div>
                <div class="account-overview-grid">
                    <article><small>Usuario de juego</small><strong><?= Http::escape(\Yaniel\Core\Auth::username()) ?></strong></article>
                    <article><small>ID de cuenta</small><strong>#<?= (int) $accountId ?></strong></article>
                    <article><small>Correo registrado</small><strong><?= $accountEmail !== '' ? Http::escape($accountEmail) : 'Sin configurar' ?></strong></article>
                    <article><small>Fecha de registro</small><strong><?= $accountJoinedTime !== false ? date('d/m/Y', $accountJoinedTime) : 'No disponible' ?></strong></article>
                </div>
                <div class="account-shortcuts">
                    <a href="/cuenta?tab=personajes"><strong><?= count($characters) ?></strong><span>Personajes</span></a>
                    <a href="/cuenta?tab=seguridad"><strong>♜</strong><span>Seguridad</span></a>
                    <a href="/profesiones"><strong>⚒</strong><span>Profesiones</span></a>
                    <a href="/cuenta?tab=historial"><strong><?= count($purchases) ?></strong><span>Compras recientes</span></a>
                </div>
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

    <!-- Seguridad: dirección de correo y acceso a la gestión de contraseña. -->
    <section class="seccion-cuenta<?= $activeTab === 'seguridad' ? ' activa' : '' ?>" id="seguridad">
        <div class="account-section-heading">
            <div><span class="account-eyebrow">PROTECCIÓN DE LA CUENTA</span><h2>Seguridad</h2><p>Gestiona los datos de acceso asociados a tu cuenta del reino.</p></div>
        </div>
        <article class="account-security-card">
            <div class="account-security-icon">✉</div>
            <div class="account-security-copy"><strong>Correo electrónico</strong><span>Correo actual: <?= $accountEmail !== '' ? Http::escape($accountEmail) : 'No configurado' ?></span></div>
        </article>
        <form method="post" action="/cuenta/correo" class="form account-form account-email-form">
            <?= Csrf::field() ?>
            <label for="new_email">Nuevo correo electrónico</label>
            <input type="email" id="new_email" name="new_email" value="<?= Http::escape($accountEmail) ?>" maxlength="254" autocomplete="email" required>
            <label for="current_password_email">Confirma tu contraseña actual</label>
            <input type="password" id="current_password_email" name="current_password" autocomplete="current-password" required>
            <button class="button button-gold" type="submit">Actualizar correo</button>
        </form>
        <article class="account-security-card account-security-password">
            <div class="account-security-icon">♜</div>
            <div class="account-security-copy"><strong>Contraseña de juego</strong><span>El cambio de contraseña de Yaniel mantiene el coste de 500 de oro.</span></div>
            <a class="button button-gold" href="/cuenta?tab=password">Cambiar contraseña</a>
        </article>
        <p class="account-security-note">El cambio de correo se guarda en la base de autenticación del reino y requiere verificar la contraseña actual.</p>
        <section class="account-security-activity panel">
            <div class="account-section-heading"><div><span class="account-eyebrow">SEGUIMIENTO</span><h2>Actividad de seguridad</h2><p>Últimos accesos y cambios realizados en tu cuenta.</p></div></div>
            <?php if (empty($securityLogs)): ?>
                <div class="empty">Todavía no hay actividad registrada.</div>
            <?php else: ?>
                <div class="account-security-table-wrap">
                    <table class="account-security-table">
                        <thead><tr><th>Fecha</th><th>Estado</th><th>Actividad</th><th>Dirección IP</th></tr></thead>
                        <tbody>
                        <?php foreach ($securityLogs as $securityLog): ?>
                            <?php
                                $securityDate = !empty($securityLog['created_at']) ? strtotime((string) $securityLog['created_at']) : false;
                                $securityEvents = [
                                    'login' => 'Inicio de sesión',
                                    'logout' => 'Cierre de sesión',
                                    'email_change' => 'Cambio de correo',
                                    'password_change' => 'Cambio de contraseña',
                                    'profile_update' => 'Actualización del perfil',
                                ];
                                $securityStatusOk = ($securityLog['status'] ?? '') === 'success';
                            ?>
                            <tr>
                                <td><?= $securityDate !== false ? date('d/m/Y H:i', $securityDate) : '—' ?></td>
                                <td><span class="account-log-status<?= $securityStatusOk ? ' ok' : ' failed' ?>"><?= $securityStatusOk ? 'Correcto' : 'Fallido' ?></span></td>
                                <td><strong><?= Http::escape($securityEvents[$securityLog['event'] ?? ''] ?? 'Actividad de cuenta') ?></strong><small><?= Http::escape($securityLog['message'] ?? '') ?></small></td>
                                <td><?= Http::escape($securityLog['ip'] ?? '') ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    </section>

    <!-- 2. CAMBIAR CONTRASEÑA -->
    <section class="seccion-cuenta<?= $activeTab === 'password' ? ' activa' : '' ?>" id="password">
        <div class="account-section-heading"><div><span class="account-eyebrow">SEGURIDAD DEL REINO</span><h2>Cambiar contraseña</h2><p>El coste se descuenta del personaje que elijas.</p></div></div>
        <p class="account-note">El coste para cambiar la contraseña es de <strong>500 de oro</strong> (se descuenta del personaje que elijas).</p>
        <p class="account-back-link"><a href="/cuenta?tab=seguridad">← Volver a Seguridad</a></p>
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

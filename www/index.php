<?php
require_once __DIR__ . '/lang.php';
require_once __DIR__ . '/config.php';

$mensaje = '';
$tipo = '';

$logueado = !empty($_SESSION['web_logueado']);
$es_admin = !empty($_SESSION['es_admin']);
$web_user = $_SESSION['web_username'] ?? '';
$web_id   = $_SESSION['web_user_id'] ?? 0;

// ============================================
// LOGOUT
// ============================================
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: index.php');
    exit;
}

// ============================================
// VERIFICAR SRP6
// ============================================
function verifySRP6Password($username, $password, $salt_binario, $verifier_esperado) {
    $g = gmp_init(7);
    $N = gmp_init('894B645E89E1535BBDAD5B8B290650530801B18EBFBF5E8FAB3C82872A3E9BB7', 16);

    $h1 = sha1(strtoupper($username) . ':' . strtoupper($password), true);
    $h2 = sha1($salt_binario . $h1, true);
    $h2_int = gmp_import($h2, 1, GMP_LSW_FIRST);
    $verifier_calc = gmp_powm($g, $h2_int, $N);
    $verifier_bin = gmp_export($verifier_calc, 1, GMP_LSW_FIRST);
    $verifier_bin = str_pad($verifier_bin, 32, chr(0), STR_PAD_RIGHT);

    return hash_equals($verifier_esperado, $verifier_bin);
}

// ============================================
// LOGIN WEB
// ============================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login_web'])) {
    $user = trim($_POST['login_user'] ?? '');
    $pass = $_POST['login_pass'] ?? '';
    if (empty($user) || empty($pass)) {
        $mensaje = t('login_empty'); $tipo = 'error';
    } else {
        try {
            $pdo = new PDO("mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=utf8", DB_USER, DB_PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
            $stmt = $pdo->prepare("SELECT id, salt, verifier FROM account WHERE username = ?");
            $stmt->execute([strtoupper($user)]);
            $cuenta = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($cuenta && verifySRP6Password($user, $pass, $cuenta['salt'], $cuenta['verifier'])) {
                $_SESSION['web_user_id']  = $cuenta['id'];
                $_SESSION['web_username'] = strtoupper($user);
                $_SESSION['web_logueado'] = true;
                $stmt_gm = $pdo->prepare("SELECT gmlevel FROM account_access WHERE id = ? AND RealmID IN (-1, 1) LIMIT 1");
                $stmt_gm->execute([$cuenta['id']]);
                $gm = $stmt_gm->fetch(PDO::FETCH_ASSOC);
                $_SESSION['es_admin'] = ($gm && (int)$gm['gmlevel'] >= 3);
                header('Location: index.php');
                exit;
            } else {
                $mensaje = t('login_invalid'); $tipo = 'error';
            }
        } catch (PDOException $e) {
            $mensaje = t('db_error'); $tipo = 'error';
        }
    }
}

// ============================================
// SRP6 REGISTRO
// ============================================
function calculateSRP6Verifier($username, $password) {
    $g = gmp_init(7);
    $N = gmp_init('894B645E89E1535BBDAD5B8B290650530801B18EBFBF5E8FAB3C82872A3E9BB7', 16);

    $h1 = sha1(strtoupper($username) . ':' . strtoupper($password), true);
    $salt = random_bytes(32);
    $h2 = sha1($salt . $h1, true);

    $h2_int = gmp_import($h2, 1, GMP_LSW_FIRST);
    $verifier = gmp_powm($g, $h2_int, $N);

    $verifier_bin = gmp_export($verifier, 1, GMP_LSW_FIRST);
    $verifier_bin = str_pad($verifier_bin, 32, chr(0), STR_PAD_RIGHT);

    return ['salt' => $salt, 'verifier' => $verifier_bin];
}

// ============================================
// ESTADO SERVIDOR
// ============================================
$conexion = @fsockopen(SERVER_IP, SERVER_PORT, $errno, $errstr, SERVER_TIMEOUT);
if ($conexion) {
    $server_online = true; $estado_clase = 'online'; $estado_texto = t('online');
    fclose($conexion);
} else {
    $server_online = false; $estado_clase = 'offline'; $estado_texto = t('offline');
}

// ============================================
// FACCIONES (resumen no logueado)
// ============================================
function getFactionCounts() {
    try {
        $pdo = new PDO("mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . CHAR_DB_NAME . ";charset=utf8", DB_USER, DB_PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $stmt = $pdo->query("SELECT COUNT(*) FROM characters WHERE online = 1 AND race IN (1, 3, 4, 7, 11)");
        $alianza = (int)$stmt->fetchColumn();
        $stmt = $pdo->query("SELECT COUNT(*) FROM characters WHERE online = 1 AND race IN (2, 5, 6, 8, 10)");
        $horda = (int)$stmt->fetchColumn();
        return ['alianza' => $alianza, 'horda' => $horda];
    } catch (PDOException $e) { return ['alianza' => 0, 'horda' => 0]; }
}
$facciones = getFactionCounts();

// ============================================
// UPTIME
// ============================================
function getServerUptimeSeconds() {
    try {
        $pdo = new PDO("mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=utf8", DB_USER, DB_PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $stmt = $pdo->query("SELECT starttime FROM uptime ORDER BY starttime DESC LIMIT 1");
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row && (int)$row['starttime'] > 0) {
            $diff = time() - (int)$row['starttime'];
            return $diff > 0 ? $diff : 0;
        }
        return 0;
    } catch (PDOException $e) { return 0; }
}
function formatUptime($seconds) {
    if ($seconds <= 0) return '—';
    $d = floor($seconds / 86400); $h = floor(($seconds % 86400) / 3600); $m = floor(($seconds % 3600) / 60); $s = $seconds % 60;
    if ($d > 0) return "{$d}d {$h}h {$m}m";
    if ($h > 0) return "{$h}h {$m}m";
    if ($m > 0) return "{$m}m {$s}s";
    return "{$s}s";
}
$uptime_segundos = $server_online ? getServerUptimeSeconds() : 0;
$tiempo_online   = $server_online ? formatUptime($uptime_segundos) : null;

// ============================================
// REGISTRO
// ============================================
if (!$logueado && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['usuario'])) {
    $usuario   = trim($_POST['usuario'] ?? '');
    $password  = $_POST['password'] ?? '';
    $password2 = $_POST['password2'] ?? '';
    if (empty($usuario) || empty($password)) { $mensaje = t('login_empty'); $tipo = 'error'; }
    elseif (!preg_match('/^[a-zA-Z0-9]+$/', $usuario)) { $mensaje = t('register_invalid_chars'); $tipo = 'error'; }
    elseif (strlen($usuario) < MIN_USERNAME_LENGTH || strlen($usuario) > MAX_USERNAME_LENGTH) { $mensaje = t('register_username_len') . ' ' . MIN_USERNAME_LENGTH . ' ' . t('and') . ' ' . MAX_USERNAME_LENGTH; $tipo = 'error'; }
    elseif (strlen($password) < MIN_PASSWORD_LENGTH || strlen($password) > MAX_PASSWORD_LENGTH) { $mensaje = t('register_password_len') . ' ' . MIN_PASSWORD_LENGTH . ' ' . t('and') . ' ' . MAX_PASSWORD_LENGTH; $tipo = 'error'; }
    elseif ($password !== $password2) { $mensaje = t('register_pass_mismatch'); $tipo = 'error'; }
    else {
        try {
            $pdo = new PDO("mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=utf8", DB_USER, DB_PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
            $stmt = $pdo->prepare("SELECT id FROM account WHERE username = ?");
            $stmt->execute([strtoupper($usuario)]);
            if ($stmt->fetch()) { $mensaje = t('register_taken'); $tipo = 'error'; }
            else {
                $srp = calculateSRP6Verifier($usuario, $password);
                $stmt = $pdo->prepare("INSERT INTO account (username, salt, verifier, email, reg_mail, joindate, last_ip, expansion) VALUES (?, ?, ?, '', '', NOW(), ?, ?)");
                $stmt->execute([strtoupper($usuario), $srp['salt'], $srp['verifier'], $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1', EXPANSION]);
                $mensaje = t('register_success'); $tipo = 'exito';
            }
        } catch (PDOException $e) { $mensaje = t('db_error') . ': ' . $e->getMessage(); $tipo = 'error'; }
    }
}

// ============================================
// CARGAR DATOS PARA DASHBOARD
// ============================================
$noticias_mostrar = [];
$personajes = [];

// Cargar noticias siempre (logueado o no)
$noticias_file = ($idioma === 'en') ? __DIR__ . '/noticias_en.json' : __DIR__ . '/noticias_es.json';
if (file_exists($noticias_file)) {
    $json = file_get_contents($noticias_file);
    $datos = json_decode($json, true);
    if (is_array($datos)) {
        $noticias_mostrar = $datos;
        usort($noticias_mostrar, function($a, $b) {
            return strtotime($b['fecha'] ?? '1970-01-01') - strtotime($a['fecha'] ?? '1970-01-01');
        });
    }
}

if ($logueado) {
    try {
        $pdo_char = new PDO("mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . CHAR_DB_NAME . ";charset=utf8", DB_USER, DB_PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $stmt_char = $pdo_char->prepare("SELECT guid, name, level, money FROM characters WHERE account = ? ORDER BY level DESC");
        $stmt_char->execute([$web_id]);
        $personajes = $stmt_char->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {}
}

// ============================================
// PANEL DE FACCIONES (datos)
// ============================================
$fac_ali_total = 0; $fac_ali_online = 0;
$fac_horda_total = 0; $fac_horda_online = 0;
$fac_porc_ali = 50; $fac_porc_horda = 50; $fac_total = 0;

$conn_fac = @new mysqli(DB_HOST, DB_USER, DB_PASS, CHAR_DB_NAME, (int)DB_PORT);
if (!$conn_fac->connect_error) {
    $conn_fac->set_charset("utf8");

    $fac_ali_total    = (int)$conn_fac->query("SELECT COUNT(*) AS t FROM characters WHERE race IN (1,3,4,7,11)")->fetch_assoc()['t'];
    $fac_ali_online   = (int)$conn_fac->query("SELECT COUNT(*) AS t FROM characters WHERE online=1 AND race IN (1,3,4,7,11)")->fetch_assoc()['t'];
    $fac_horda_total  = (int)$conn_fac->query("SELECT COUNT(*) AS t FROM characters WHERE race IN (2,5,6,8,10)")->fetch_assoc()['t'];
    $fac_horda_online = (int)$conn_fac->query("SELECT COUNT(*) AS t FROM characters WHERE online=1 AND race IN (2,5,6,8,10)")->fetch_assoc()['t'];

    $fac_total = $fac_ali_total + $fac_horda_total;
    $fac_porc_ali   = $fac_total > 0 ? round(($fac_ali_total / $fac_total) * 100) : 50;
    $fac_porc_horda = $fac_total > 0 ? 100 - $fac_porc_ali : 50;

    $conn_fac->close();
}

// ============================================
// RANKINGS + NUEVOS AVENTUREROS (datos)
// ============================================
$hermandades = []; $topNivel = []; $topPvP = []; $statsClases = []; $totalPersonajes = 0;
$nuevos_pjs = [];

$razas = [1=>'Humano', 2=>'Orco', 3=>'Enano', 4=>'Elfo de la Noche', 5=>'No-muerto', 6=>'Tauren', 7=>'Gnomo', 8=>'Trol', 10=>'Elfo de Sangre', 11=>'Draenei'];
$clases = [1=>'Guerrero', 2=>'Paladín', 3=>'Cazador', 4=>'Pícaro', 5=>'Sacerdote', 6=>'Caballero de la Muerte', 7=>'Chamán', 8=>'Mago', 9=>'Brujo', 11=>'Druida'];
$coloresClase = [1=>'#C79C6E', 2=>'#F58CBA', 3=>'#ABD473', 4=>'#FFF569', 5=>'#FFFFFF', 6=>'#C41F3B', 7=>'#0070DE', 8=>'#69CCF0', 9=>'#9482C9', 11=>'#FF7D0A'];

$conn_rank = @new mysqli(DB_HOST, DB_USER, DB_PASS, CHAR_DB_NAME, (int)DB_PORT);
if (!$conn_rank->connect_error) {
    $conn_rank->set_charset("utf8");

    $resH = $conn_rank->query("SELECT g.name, COUNT(gm.guid) AS miembros FROM guild g LEFT JOIN guild_member gm ON g.guildid = gm.guildid GROUP BY g.guildid ORDER BY miembros DESC LIMIT 2");
    if ($resH) { while ($row = $resH->fetch_assoc()) $hermandades[] = $row; }

    $resN = $conn_rank->query("SELECT name, race, class, level FROM characters ORDER BY level DESC LIMIT 2");
    if ($resN) { while ($row = $resN->fetch_assoc()) $topNivel[] = $row; }

    $resP = $conn_rank->query("SELECT c.name, c.race, c.class, a.matchmakerRating FROM character_arena_stats a JOIN characters c ON a.guid = c.guid WHERE a.slot = 0 ORDER BY a.matchmakerRating DESC LIMIT 2");
    if ($resP) { while ($row = $resP->fetch_assoc()) $topPvP[] = $row; }

    $resC = $conn_rank->query("SELECT class, COUNT(*) AS cantidad FROM characters GROUP BY class ORDER BY cantidad DESC");
    if ($resC) {
        while ($row = $resC->fetch_assoc()) {
            $statsClases[] = $row;
            $totalPersonajes += (int)$row['cantidad'];
        }
    }

    $resNuevos = $conn_rank->query("SELECT guid, name, race, class, level FROM characters ORDER BY creation_date DESC LIMIT 5");
    if ($resNuevos) { while ($row = $resNuevos->fetch_assoc()) $nuevos_pjs[] = $row; }

    $conn_rank->close();
}
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($idioma) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars(SERVER_NAME) ?> - <?= $logueado ? t('welcome') : t('register_btn') ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="css/base.css">
    <link rel="stylesheet" href="css/layout.css">
    <link rel="stylesheet" href="css/forms.css">
    <link rel="stylesheet" href="css/noticias.css">
    <link rel="stylesheet" href="css/tienda.css">
    <style>
        .topbar .btn-nav.btn-gm-priority {
            background: linear-gradient(135deg, rgba(240,201,74,0.25), rgba(212,175,55,0.15)) !important;
            border: 2px solid #f0c94a !important;
            color: #f0c94a !important;
            font-weight: 800 !important;
            text-shadow: 0 0 8px rgba(240,201,74,0.6) !important;
            box-shadow: 0 0 15px rgba(240,201,74,0.25) !important;
            animation: pulso-gm 2s infinite alternate;
        }
        .topbar .btn-nav.btn-gm-priority:hover {
            background: linear-gradient(135deg, #f0c94a, #d4af37) !important;
            color: #1a1200 !important;
            text-shadow: none !important;
            box-shadow: 0 0 25px rgba(240,201,74,0.6) !important;
            transform: translateY(-2px);
        }
        @keyframes pulso-gm {
            0% { box-shadow: 0 0 10px rgba(240,201,74,0.2); }
            100% { box-shadow: 0 0 20px rgba(240,201,74,0.5); }
        }

        .user-fixed-box {
            position: fixed;
            top: 15px;
            right: 20px;
            z-index: 9999;
            display: flex;
            align-items: center;
            gap: 10px;
            background: rgba(8, 18, 40, 0.85);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border: 1px solid rgba(240,201,74,0.3);
            border-radius: 30px;
            padding: 5px 6px 5px 16px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.4);
        }
        .user-fixed-name {
            color: #f0c94a;
            font-weight: 700;
            font-size: 13px;
            white-space: nowrap;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .user-fixed-name .badge-gm {
            background: rgba(240,201,74,0.2);
            border: 1px solid #f0c94a;
            color: #f0c94a;
            font-size: 9px;
            padding: 1px 5px;
            border-radius: 8px;
            font-weight: 700;
        }
        .btn-lang-fixed, .btn-logout-fixed {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 34px;
            height: 34px;
            border-radius: 50%;
            font-size: 13px;
            text-decoration: none;
            transition: all 0.25s ease;
        }
        .btn-lang-fixed {
            background: rgba(240, 201, 74, 0.15);
            border: 2px solid #f0c94a;
            color: #f0c94a;
            font-size: 11px;
            font-weight: 700;
        }
        .btn-lang-fixed:hover {
            background: #f0c94a;
            color: #1a1200;
            transform: scale(1.1);
            box-shadow: 0 0 15px rgba(240,201,74,0.6);
        }
        .btn-logout-fixed {
            background: rgba(220, 53, 69, 0.2);
            border: 2px solid #dc3545;
            color: #ff9aa4;
        }
        .btn-logout-fixed:hover {
            background: #dc3545;
            color: #fff;
            transform: scale(1.1);
            box-shadow: 0 0 15px rgba(220,53,69,0.6);
        }

        /* ============================================
           PANEL DE FACCIONES
           ============================================ */
        .panel-facciones {
            width: 100%; max-width: 850px; margin: 40px auto; background: #060b14;
            border: 2px solid #b8860b; border-radius: 6px; position: relative; padding: 30px 40px;
            box-sizing: border-box; box-shadow: inset 0 0 0 1px #2a1e00, inset 0 0 20px rgba(0,0,0,1), 0 0 0 1px #000, 0 0 25px rgba(184, 134, 11, 0.15);
            font-family: 'Segoe UI', Tahoma, sans-serif;
        }
        .panel-facciones::before, .panel-facciones::after {
            content: ''; position: absolute; width: 16px; height: 16px; border: 2px solid #d4af37; z-index: 10;
        }
        .panel-facciones::before { top: -2px; left: -2px; border-right: none; border-bottom: none; }
        .panel-facciones::after { bottom: -2px; right: -2px; border-left: none; border-top: none; }

        .fac-adorno-superior {
            position: absolute; top: -16px; left: 50%; transform: translateX(-50%);
            color: #69CCF0; font-size: 24px; text-shadow: 0 0 15px #69CCF0, 0 0 5px #fff;
            background: #060b14; padding: 0 12px; line-height: 1; z-index: 11;
        }

        .fac-cabecera { display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #2a3a52; padding-bottom: 15px; margin-bottom: 25px; }
        .fac-titulo-grupo { display: flex; align-items: center; gap: 12px; }
        .fac-icono-titulo { width: 35px; height: 35px; background: #1a1a1a; border: 1px solid #c9a227; border-radius: 4px; display: flex; align-items: center; justify-content: center; font-size: 18px; }
        .fac-cabecera h2 { font-size: 20px; font-weight: 400; letter-spacing: 2px; color: #e6e6e6; margin: 0; font-family: 'Georgia', serif; text-transform: uppercase; }
        .fac-estado { font-size: 12px; color: #888; text-transform: uppercase; letter-spacing: 1px; }

        .conteo-facciones { display: flex; justify-content: space-between; align-items: center; padding: 0 50px; margin-bottom: 30px; }
        .fac-lado { display: flex; flex-direction: column; align-items: center; width: 150px; }

        @keyframes flotar {
            0% { transform: translateY(0px); }
            50% { transform: translateY(-8px); }
            100% { transform: translateY(0px); }
        }
        .escudo-forma {
            width: 100px; height: 115px; position: relative; display: flex; align-items: center; justify-content: center;
            margin-bottom: 15px; box-sizing: border-box; animation: flotar 4s ease-in-out infinite;
            clip-path: polygon(50% 0%, 100% 15%, 100% 75%, 50% 100%, 0% 75%, 0% 15%);
            background: #d4af37; padding: 3px;
        }
        .escudo-forma.horda { animation-delay: -2s; }

        .escudo-forma .interior {
            width: 100%; height: 100%; clip-path: polygon(50% 0%, 100% 15%, 100% 75%, 50% 100%, 0% 75%, 0% 15%);
            position: relative; display: flex; align-items: center; justify-content: center; overflow: hidden;
        }
        .escudo-forma.alianza .interior { background: radial-gradient(circle at 50% 30%, #4a88d4 0%, #1a3b6e 80%, #0a1a33 100%); }
        .escudo-forma.horda .interior { background: radial-gradient(circle at 50% 30%, #d44a4a 0%, #6e1a1a 80%, #330a0a 100%); }

        .escudo-forma .interior::before {
            content: ''; position: absolute; top: -50%; left: -50%; width: 200%; height: 200%;
            background: linear-gradient(45deg, transparent 40%, rgba(255,255,255,0.15) 50%, transparent 60%);
            transform: rotate(30deg);
        }

        .escudo-forma .joya {
            width: 24px; height: 24px; background: #111; border: 2px solid #d4af37;
            border-radius: 4px; transform: rotate(45deg); box-shadow: inset 0 0 10px rgba(0,0,0,0.8), 0 0 10px rgba(0,0,0,0.5);
            z-index: 2; display: flex; align-items: center; justify-content: center;
        }
        .escudo-forma.alianza .joya { box-shadow: inset 0 0 10px rgba(0,0,0,0.8), 0 0 15px rgba(105, 204, 240, 0.6); }
        .escudo-forma.horda .joya { box-shadow: inset 0 0 10px rgba(0,0,0,0.8), 0 0 15px rgba(255, 77, 77, 0.6); }
        .joya::after { content: ''; width: 10px; height: 10px; background: rgba(255,255,255,0.8); transform: rotate(-45deg); border-radius: 2px; }

        .numero-faccion { font-size: 36px; font-weight: 300; color: #fff; font-family: 'Georgia', serif; line-height: 1; margin-bottom: 5px; }
        .nombre-faccion { font-size: 18px; letter-spacing: 2px; text-transform: uppercase; font-family: 'Georgia', serif; margin-bottom: 8px; }
        .nombre-faccion.alianza { color: #8cb4ff; text-shadow: 0 0 10px rgba(140, 180, 255, 0.3); }
        .nombre-faccion.horda { color: #ff8c8c; text-shadow: 0 0 10px rgba(255, 140, 140, 0.3); }

        .en-linea { font-size: 12px; color: #aaa; display: flex; align-items: center; gap: 6px; font-weight: 500; }
        .punto-verde { width: 8px; height: 8px; border-radius: 50%; background: #1eff00; box-shadow: 0 0 8px #1eff00; animation: latido 2s infinite; }
        .punto-rojo { width: 8px; height: 8px; border-radius: 50%; background: #ff4d4d; }

        @keyframes latido {
            0% { box-shadow: 0 0 0 0 rgba(30, 255, 0, 0.7); }
            70% { box-shadow: 0 0 0 6px rgba(30, 255, 0, 0); }
            100% { box-shadow: 0 0 0 0 rgba(30, 255, 0, 0); }
        }

        .vs-circle {
            width: 70px; height: 70px; border-radius: 50%;
            background: radial-gradient(circle at 30% 30%, #fff5cc 0%, #f0c94a 30%, #b8860b 70%, #5c4200 100%);
            display: flex; align-items: center; justify-content: center;
            font-size: 20px; font-weight: bold; color: #3e2a00; font-family: 'Georgia', serif;
            text-shadow: 0 1px 1px rgba(255,255,255,0.5);
            box-shadow: inset 0 0 15px rgba(0,0,0,0.4), inset 0 2px 5px rgba(255,255,255,0.8), 0 0 30px rgba(240, 201, 74, 0.4), 0 0 60px rgba(240, 201, 74, 0.2);
            border: 2px solid #ffdf73; z-index: 5;
        }

        .barra-progreso {
            width: 100%; height: 24px; background: #111; border-radius: 12px; overflow: hidden; display: flex;
            position: relative; border: 1px solid #000; box-shadow: inset 0 2px 5px rgba(0,0,0,0.8); margin-bottom: 15px;
        }
        .barra-porcion { height: 100%; display: flex; align-items: center; transition: width 0.8s ease-in-out; position: relative; }
        .barra-azul { background: linear-gradient(to right, #3b78c4, #24508a); justify-content: flex-start; padding-left: 10px; }
        .barra-roja { background: linear-gradient(to right, #b73d3d, #7a2222); justify-content: flex-end; padding-right: 10px; }

        .texto-barra { font-size: 12px; font-weight: bold; color: #fff; text-shadow: 1px 1px 2px #000; white-space: nowrap; }
        .texto-inferior { text-align: center; font-size: 13px; color: #888; }
        .texto-inferior span { color: #d4af37; font-weight: bold; }

        @media (max-width: 768px) {
            .conteo-facciones { flex-direction: column; gap: 20px; padding: 0; }
            .vs-circle { transform: rotate(90deg); }
        }

        /* ============================================
           RANKINGS
           ============================================ */
        .rank-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 30px; width: 100%; max-width: 1000px; margin: 40px auto; font-family: 'Segoe UI', Tahoma, sans-serif; }
        @media (max-width: 768px) { .rank-grid { grid-template-columns: 1fr; } }

        .rank-panel { background: #060b14; border: 2px solid #b8860b; border-radius: 6px; position: relative; padding: 25px; box-sizing: border-box; box-shadow: inset 0 0 0 1px #2a1e00, inset 0 0 20px rgba(0,0,0,1), 0 0 0 1px #000, 0 0 25px rgba(184, 134, 11, 0.2); min-height: 280px; display: flex; flex-direction: column; }
        .rank-panel::before, .rank-panel::after { content: ''; position: absolute; width: 16px; height: 16px; border: 2px solid #d4af37; z-index: 10; }
        .rank-panel::before { top: -2px; left: -2px; border-right: none; border-bottom: none; }
        .rank-panel::after { bottom: -2px; right: -2px; border-left: none; border-top: none; }

        .rank-adorno { position: absolute; top: -16px; left: 50%; transform: translateX(-50%); color: #69CCF0; font-size: 24px; text-shadow: 0 0 15px #69CCF0, 0 0 5px #fff; background: #060b14; padding: 0 12px; line-height: 1; z-index: 11; }

        .rank-cabecera { display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #2a3a52; padding-bottom: 12px; margin-bottom: 15px; }
        .rank-titulo-grupo { display: flex; align-items: center; gap: 12px; }
        .rank-icono { width: 32px; height: 32px; background: #c9a227; border-radius: 4px; display: flex; align-items: center; justify-content: center; font-size: 16px; color: #000; box-shadow: 0 0 10px rgba(201, 162, 39, 0.4); }
        .rank-panel h2 { font-size: 18px; font-weight: 400; letter-spacing: 1px; color: #e6e6e6; margin: 0; font-family: 'Georgia', serif; text-transform: uppercase; }

        .rank-vacio { display: flex; flex-direction: column; align-items: center; justify-content: center; flex-grow: 1; color: #888; text-align: center; font-size: 14px; line-height: 1.6; }
        .rank-vacio-icono { font-size: 24px; margin-bottom: 10px; color: #444; }

        .rank-lista { display: flex; flex-direction: column; gap: 8px; }
        .rank-item { display: flex; align-items: center; background: #0d1525; border-radius: 4px; padding: 8px 12px; }
        .rank-num { width: 24px; height: 24px; border-radius: 50%; background: #1f2937; color: #fff; font-size: 12px; font-weight: bold; display: flex; align-items: center; justify-content: center; margin-right: 10px; }
        .rank-info { flex-grow: 1; }
        .rank-nombre { font-size: 14px; font-weight: bold; color: #fff; }
        .rank-sub { font-size: 11px; color: #888; }
        .rank-valor { text-align: right; }
        .rank-valor-num { font-size: 16px; font-weight: bold; color: #fff; }
        .rank-valor-txt { font-size: 9px; color: #888; text-transform: uppercase; }

        .clases-lista { display: flex; flex-direction: column; gap: 10px; flex-grow: 1; justify-content: center; }
        .clase-item { display: flex; align-items: center; gap: 10px; }
        .clase-icono { width: 24px; height: 24px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 10px; font-weight: bold; }
        .clase-nombre { width: 90px; font-size: 13px; color: #ccc; }
        .clase-barra-fondo { flex-grow: 1; height: 8px; background: #1f2937; border-radius: 4px; overflow: hidden; }
        .clase-barra-relleno { height: 100%; border-radius: 4px; transition: width 1s ease-out; }
        .clase-cantidad { width: 20px; text-align: right; font-size: 13px; color: #888; font-weight: bold; }

        /* ============================================
           NUEVOS AVENTUREROS
           ============================================ */
        .panel-nuevos-aventureros {
            width: 100%; max-width: 850px; margin: 40px auto;
            background: #060b14; border: 3px solid #b8860b; border-radius: 4px;
            position: relative; padding: 35px; box-sizing: border-box;
            box-shadow: inset 0 0 0 1px #2a1e00, inset 0 0 20px rgba(0,0,0,1), 0 0 0 1px #000, 0 0 30px rgba(184, 134, 11, 0.3);
        }
        .panel-nuevos-aventureros::before,
        .panel-nuevos-aventureros::after {
            content: ''; position: absolute; width: 20px; height: 20px;
            border: 2px solid #d4af37; z-index: 10;
        }
        .panel-nuevos-aventureros::before { top: -3px; left: -3px; border-right: none; border-bottom: none; }
        .panel-nuevos-aventureros::after { bottom: -3px; right: -3px; border-left: none; border-top: none; }

        .pna-adorno-superior {
            position: absolute; top: -20px; left: 50%; transform: translateX(-50%);
            color: #69CCF0; font-size: 30px; text-shadow: 0 0 20px #69CCF0, 0 0 10px #fff;
            background: #060b14; padding: 0 15px; line-height: 1; z-index: 11;
        }

        .pna-cabecera {
            display: flex; justify-content: space-between; align-items: center;
            border-bottom: 1px solid #2a3a52; padding-bottom: 15px; margin-bottom: 20px;
        }
        .pna-cabecera h2 {
            font-size: 24px; font-weight: 400; letter-spacing: 2px; color: #e6e6e6;
            margin: 0; font-family: 'Georgia', serif; text-shadow: 1px 1px 4px rgba(0,0,0,0.8);
        }
        .pna-cabecera .pna-unete { font-size: 13px; color: #999; text-transform: uppercase; letter-spacing: 1px; }

        .pna-lista { display: flex; flex-direction: column; gap: 12px; }

        .pna-fila {
            display: flex; align-items: center; background: #0a101d;
            border: 1px solid #1c2638; border-radius: 4px; padding: 12px 20px;
            transition: all 0.2s ease; text-decoration: none; color: inherit;
            box-shadow: inset 0 2px 5px rgba(0,0,0,0.8);
        }
        .pna-fila:hover {
            border-color: #b8860b;
            box-shadow: inset 0 2px 5px rgba(0,0,0,0.8), 0 0 10px rgba(184, 134, 11, 0.2);
            background: #0d1525;
        }

        .pna-avatar {
            width: 46px; height: 46px; border-radius: 50%; background: #000;
            margin-right: 20px; display: flex; align-items: center; justify-content: center;
            font-size: 16px; font-weight: 600; flex-shrink: 0; border: 2px solid;
            box-shadow: inset 0 0 10px rgba(0,0,0,1); text-shadow: 1px 1px 2px #000;
        }

        .pna-info { flex-grow: 1; }
        .pna-nombre { font-size: 18px; font-weight: 500; color: #fff; margin-bottom: 2px; text-shadow: 1px 1px 2px #000; }
        .pna-detalles { font-size: 13px; color: #7a8596; }
        .pna-nivel { font-size: 15px; color: #a0aab8; font-weight: 500; }

        /* =========================================
           ANIMACIONES CALAVERA + CADENA (para noticias)
           ========================================= */
        @keyframes pendulo-perfecto {
            0% { transform: rotate(0deg); }
            25% { transform: rotate(1.5deg); }
            75% { transform: rotate(-1.5deg); }
            100% { transform: rotate(0deg); }
        }

        @keyframes flotar-calavera {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-5px); }
        }

        .bloque-animado {
            width: 100%;
            display: flex;
            flex-direction: column;
            align-items: center;
            transform-origin: top center;
            position: relative;
            margin-bottom: 40px;
        }

        .bloque-1 { animation: pendulo-perfecto 8s linear infinite; }
        .bloque-1 .skull-img { animation: flotar-calavera 4s ease-in-out infinite; }

        .bloque-2 {
            animation: pendulo-perfecto 8s linear infinite;
            animation-delay: -4s;
            animation-direction: reverse;
        }
        .bloque-2 .skull-img { animation: flotar-calavera 4s ease-in-out infinite; }

        .chain-wrapper {
            display: flex;
            flex-direction: column;
            align-items: center;
            position: relative;
            margin-bottom: -15px;
            z-index: 20;
        }

        .skull-img {
            width: 90px;
            height: auto;
            filter: drop-shadow(0 0 15px #588cb8) drop-shadow(0 0 30px #2a4b6b);
            z-index: 25;
        }

        .chain-img {
            width: 40px;
            height: auto;
            margin-top: -15px;
            filter: drop-shadow(0 0 10px rgba(88, 140, 184, 0.6));
            object-fit: contain;
            z-index: 15;
        }

        .bloque-animado .noticia {
            position: relative;
            z-index: 10;
            margin-top: 0;
            width: 100%;
        }
    </style>
</head>
<body>

<?php if ($logueado): ?>
    <div class="user-fixed-box">
        <span class="user-fixed-name">
            <i class="fa-solid fa-user" style="color:#9db4d8;"></i>
            <?= htmlspecialchars($web_user) ?>
            <?php if ($es_admin): ?><span class="badge-gm">GM</span><?php endif; ?>
        </span>
        <a href="?lang=es" class="btn-lang-fixed" title="Español" style="<?= $idioma === 'es' ? 'background:#f0c94a;color:#1a1200;' : '' ?>">ES</a>
        <a href="?lang=en" class="btn-lang-fixed" title="English" style="<?= $idioma === 'en' ? 'background:#f0c94a;color:#1a1200;' : '' ?>">EN</a>
        <a href="index.php?logout=1" class="btn-logout-fixed" title="<?= t('logout') ?>">
            <i class="fa-solid fa-right-from-bracket"></i>
        </a>
    </div>
<?php else: ?>
    <div class="user-fixed-box">
        <a href="?lang=es" class="btn-lang-fixed" title="Español" style="<?= $idioma === 'es' ? 'background:#f0c94a;color:#1a1200;' : '' ?>">ES</a>
        <a href="?lang=en" class="btn-lang-fixed" title="English" style="<?= $idioma === 'en' ? 'background:#f0c94a;color:#1a1200;' : '' ?>">EN</a>
    </div>
<?php endif; ?>

<!-- ============================================
     SIDEBAR VERTICAL
     ============================================ -->
<div class="topbar">
    <nav class="nav nav-vertical">
        <div class="brand-group">
            <a href="index.php" class="brand"><?= htmlspecialchars(SERVER_NAME) ?></a>
        </div>
        <div class="menu menu-vertical">
            <?php if ($logueado): ?>
                <?php if ($es_admin): ?>
                    <a href="admin/index.php" class="btn-nav btn-gm-priority"><span class="ico">👑</span> <?= t('gm_panel') ?></a>
                <?php endif; ?>
                <a href="cuenta.php" class="btn-nav"><span class="ico">👤</span> <?= t('my_account') ?></a>
                <a href="tienda.php" class="btn-nav"><span class="ico">🛒</span> <?= t('shop') ?></a>
                <a href="armeria.php" class="btn-nav"><span class="ico">⚔️</span> Armería</a>
                <a href="noticias.php" class="btn-nav"><span class="ico">📰</span> <?= t('news_titulo') ?></a>
                <a href="guias.php" class="btn-nav"><span class="ico">📖</span> <?= t('guias_titulo') ?></a>
                <a href="reglas.php" class="btn-nav"><span class="ico">📜</span> <?= t('rules') ?></a>
                <a href="sanciones.php" class="btn-nav"><span class="ico">🚫</span> <?= t('sanctions_title') ?></a>
                <a href="ranking.php" class="btn-nav"><span class="ico">🏆</span> Ranking</a>
            <?php else: ?>
                <a href="reglas.php" class="btn-nav"><span class="ico">📜</span> <?= t('rules') ?></a>
                <a href="sanciones.php" class="btn-nav"><span class="ico">🚫</span> <?= t('sanctions_title') ?></a>
                <a href="armeria.php" class="btn-nav"><span class="ico">⚔️</span> Armería</a>
                <a href="ranking.php" class="btn-nav"><span class="ico">🏆</span> Ranking</a>
                <a href="#" class="btn-nav outline" onclick="cambiarTab('login', this); return false;">→ <?= t('login_tab') ?></a>
                <a href="#" class="btn-nav primary" onclick="cambiarTab('registro', this); return false;">+ <?= t('register_tab') ?></a>
            <?php endif; ?>
        </div>
    </nav>
</div>

<!-- ============================================
     CONTENIDO
     ============================================ -->
<div class="contenedor">
    <div class="caja <?= $logueado ? 'caja-logueado' : '' ?>">

        <?php if ($logueado): ?>
            <div class="bienvenida">
                <?= t('welcome') ?>, <strong><?= htmlspecialchars($web_user) ?></strong>
            </div>

            <?php if (!empty($personajes)): ?>
                <div class="oro-badge">
                    <div class="oro-titulo">💰 <?= t('your_gold') ?></div>
                    <ul class="oro-lista">
                        <?php foreach ($personajes as $pj): ?>
                            <li>
                                <span class="oro-pj"><?= htmlspecialchars($pj['name']) ?></span>
                                <span class="oro-cantidad"><?= number_format(floor($pj['money'] / COBRE_POR_ORO)) ?> <?= t('gold') ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <?php if ($mensaje): ?>
                <div class="alerta <?= $tipo ?>"><?= htmlspecialchars($mensaje) ?></div>
            <?php endif; ?>

        <?php else: ?>
            <p class="subtitulo"><?= t('tagline') ?></p>
            <div class="server-status <?= $estado_clase ?>">
                <span class="status-text"><?= $estado_texto ?></span>
                <?php if ($server_online && $tiempo_online !== null && $tiempo_online !== '—'): ?>
                    <span class="uptime-text" id="uptime-display" data-segundos="<?= (int)$uptime_segundos ?>">⏱️ <?= $tiempo_online ?></span>
                <?php endif; ?>
            </div>
            <div class="faction-counts">
                <div class="faction alliance"><span class="faction-circle blue"></span><span class="faction-name"><?= t('alliance') ?></span><span class="faction-number"><?= $facciones['alianza'] ?></span></div>
                <div class="faction horde"><span class="faction-circle red"></span><span class="faction-name"><?= t('horde') ?></span><span class="faction-number"><?= $facciones['horda'] ?></span></div>
            </div>
            <?php if ($mensaje): ?>
                <div class="alerta <?= $tipo ?>"><?= htmlspecialchars($mensaje) ?></div>
            <?php endif; ?>

            <div id="tab-login" class="tab-content activo">
                <form method="POST">
                    <label for="login_user"><?= t('username') ?></label>
                    <input type="text" id="login_user" name="login_user" placeholder="<?= t('login_user_ph') ?>" required>
                    <label for="login_pass"><?= t('password') ?></label>
                    <input type="password" id="login_pass" name="login_pass" placeholder="<?= t('login_pass_ph') ?>" required>
                    <button type="submit" name="login_web"><?= t('login_btn') ?></button>
                </form>
            </div>

            <div id="tab-registro" class="tab-content">
                <form method="POST">
                    <label for="usuario"><?= t('username') ?></label>
                    <input type="text" id="usuario" name="usuario" placeholder="<?= t('username_ph') ?>" required minlength="<?= MIN_USERNAME_LENGTH ?>" maxlength="<?= MAX_USERNAME_LENGTH ?>" value="<?= htmlspecialchars($_POST['usuario'] ?? '') ?>">
                    <label for="password"><?= t('password') ?></label>
                    <input type="password" id="password" name="password" placeholder="<?= t('password_ph') ?>" required minlength="<?= MIN_PASSWORD_LENGTH ?>" maxlength="<?= MAX_PASSWORD_LENGTH ?>">
                    <label for="password2"><?= t('password2') ?></label>
                    <input type="password" id="password2" name="password2" placeholder="<?= t('password2_ph') ?>" required minlength="<?= MIN_PASSWORD_LENGTH ?>" maxlength="<?= MAX_PASSWORD_LENGTH ?>">
                    <button type="submit"><?= t('register_btn') ?></button>
                </form>
            </div>
            <p class="info"><?= t('info_register') ?></p>

            <!-- ============================================
                 NOTICIAS CON CALAVERAS (debajo del login)
                 ============================================ -->
            <div id="seccion-noticias" style="margin-top: 35px; margin-bottom: 25px;">
                <h3 style="color:#f0c94a; font-size:16px; margin-bottom:15px; text-align:center;"><?= t('news_titulo') ?></h3>
                
                <?php if (empty($noticias_mostrar)): ?>
                    <div class="vacio"><span class="icono">📭</span><?= t('no_news') ?></div>
                <?php else: ?>
                    <?php 
                    $contador = 1;
                    foreach (array_slice($noticias_mostrar, 0, 3) as $n): 
                        $clase_bloque = ($contador % 2 == 0) ? 'bloque-2' : 'bloque-1';
                    ?>
                        <div class="bloque-animado <?= $clase_bloque ?>">
                            <div class="chain-wrapper">
                                <img src="Img/IMG_3627.webp" alt="Calavera" class="skull-img">
                                <img src="Img/IMG_3628.webp" alt="Cadena" class="chain-img">
                            </div>

                            <article class="noticia">
                                <h2 class="noticia-titulo"><?= htmlspecialchars($n['titulo'] ?? t('news_sin_titulo')) ?></h2>
                                <div class="noticia-meta">
                                    <?php if (!empty($n['fecha'])): ?>
                                        <span class="meta-fecha"><?= htmlspecialchars(fechaBonita($n['fecha'])) ?></span>
                                    <?php endif; ?>
                                    <?php if (!empty($n['autor'])): ?>
                                        <span class="meta-autor"><?= htmlspecialchars($n['autor']) ?></span>
                                    <?php endif; ?>
                                </div>
                                <div class="noticia-contenido"><?= htmlspecialchars($n['contenido'] ?? '') ?></div>
                            </article>
                        </div>
                    <?php 
                    $contador++;
                    endforeach; 
                    ?>
                    <div style="text-align:center; margin-top:20px;">
                        <a href="noticias.php" class="btn-nav"><?= t('news_recargar') ?> →</a>
                    </div>
                <?php endif; ?>
            </div>

        <?php endif; ?>
    </div>
</div>

<!-- ============================================
     PANEL DE FACCIONES
     ============================================ -->
<div class="panel-facciones">
    <div class="fac-adorno-superior">◆</div>

    <div class="fac-cabecera">
        <div class="fac-titulo-grupo">
            <div class="fac-icono-titulo">⚔️</div>
            <h2>Alianza vs Horda</h2>
        </div>
        <span class="fac-estado">Estado del Reino 🔒</span>
    </div>

    <div class="conteo-facciones">
        <div class="fac-lado">
            <div class="escudo-forma alianza"><div class="interior"><div class="joya"></div></div></div>
            <div class="numero-faccion"><?= $fac_ali_total ?></div>
            <div class="nombre-faccion alianza">Alianza</div>
            <div class="en-linea">
                <?php if ($fac_ali_online > 0): ?><div class="punto-verde"></div><?php else: ?><div class="punto-rojo"></div><?php endif; ?>
                <?= $fac_ali_online ?> en línea
            </div>
        </div>

        <div class="vs-circle">VS</div>

        <div class="fac-lado">
            <div class="escudo-forma horda"><div class="interior"><div class="joya"></div></div></div>
            <div class="numero-faccion"><?= $fac_horda_total ?></div>
            <div class="nombre-faccion horda">Horda</div>
            <div class="en-linea">
                <?php if ($fac_horda_online > 0): ?><div class="punto-verde"></div><?php else: ?><div class="punto-rojo"></div><?php endif; ?>
                <?= $fac_horda_online ?> en línea
            </div>
        </div>
    </div>

    <div class="barra-progreso">
        <div class="barra-porcion barra-azul" style="width: <?= $fac_porc_ali ?>%;"><span class="texto-barra"><?= $fac_porc_ali ?> %</span></div>
        <div class="barra-porcion barra-roja" style="width: <?= $fac_porc_horda ?>%;"><span class="texto-barra"><?= $fac_porc_horda ?> %</span></div>
    </div>

    <div class="texto-inferior">
        <span><?= $fac_total ?></span> personajes creados en el reino. ¿De qué lado estás tú?
    </div>
</div>

<!-- ============================================
     RANKINGS
     ============================================ -->
<div class="rank-grid">

    <div class="rank-panel">
        <div class="rank-adorno">◆</div>
        <div class="rank-cabecera">
            <div class="rank-titulo-grupo"><div class="rank-icono">🛡️</div><h2>Top Hermandades</h2></div>
        </div>
        <?php if (empty($hermandades)): ?>
            <div class="rank-vacio"><div class="rank-vacio-icono">⚔️</div><p>Todavía no hay hermandades. Funda la<br>primera y aparecerá aquí.</p></div>
        <?php else: ?>
            <div class="rank-lista">
                <?php $i=1; foreach($hermandades as $h): ?>
                    <div class="rank-item" style="border-left: 3px solid #c9a227;">
                        <div class="rank-num"><?= $i++ ?></div>
                        <div class="rank-info">
                            <div class="rank-nombre"><?= htmlspecialchars($h['name']) ?></div>
                            <div class="rank-sub">Miembros</div>
                        </div>
                        <div class="rank-valor">
                            <div class="rank-valor-num"><?= (int)$h['miembros'] ?></div>
                            <div class="rank-valor-txt">Pjs</div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="rank-panel">
        <div class="rank-adorno">◆</div>
        <div class="rank-cabecera">
            <div class="rank-titulo-grupo"><div class="rank-icono">👑</div><h2>Mayor Nivel</h2></div>
        </div>
        <?php if (empty($topNivel)): ?>
            <div class="rank-vacio"><div class="rank-vacio-icono">⚔️</div><p>No hay personajes.</p></div>
        <?php else: ?>
            <div class="rank-lista">
                <?php $i=1; foreach($topNivel as $p):
                    $raza = $razas[$p['race']] ?? 'Desc'; $clase = $clases[$p['class']] ?? 'Desc';
                    $color = $coloresClase[$p['class']] ?? '#555';
                ?>
                    <div class="rank-item" style="border-left: 3px solid <?= $color ?>;">
                        <div class="rank-num"><?= $i++ ?></div>
                        <div class="rank-info">
                            <div class="rank-nombre"><?= htmlspecialchars($p['name']) ?></div>
                            <div class="rank-sub"><?= $raza ?> · <?= $clase ?></div>
                        </div>
                        <div class="rank-valor">
                            <div class="rank-valor-num"><?= (int)$p['level'] ?></div>
                            <div class="rank-valor-txt">Nivel</div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="rank-panel">
        <div class="rank-adorno">◆</div>
        <div class="rank-cabecera">
            <div class="rank-titulo-grupo"><div class="rank-icono">⚔️</div><h2>Top JcJ</h2></div>
        </div>
        <?php if (empty($topPvP)): ?>
            <div class="rank-vacio"><div class="rank-vacio-icono">🏆</div><p>Aún no hay combates JcJ. La primera<br>victoria honorable te pondrá aquí.</p></div>
        <?php else: ?>
            <div class="rank-lista">
                <?php $i=1; foreach($topPvP as $p):
                    $raza = $razas[$p['race']] ?? 'Desc'; $clase = $clases[$p['class']] ?? 'Desc';
                    $color = $coloresClase[$p['class']] ?? '#555';
                ?>
                    <div class="rank-item" style="border-left: 3px solid <?= $color ?>;">
                        <div class="rank-num"><?= $i++ ?></div>
                        <div class="rank-info">
                            <div class="rank-nombre"><?= htmlspecialchars($p['name']) ?></div>
                            <div class="rank-sub"><?= $raza ?> · <?= $clase ?></div>
                        </div>
                        <div class="rank-valor">
                            <div class="rank-valor-num"><?= (int)$p['matchmakerRating'] ?></div>
                            <div class="rank-valor-txt">MMR</div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="rank-panel">
        <div class="rank-adorno">◆</div>
        <div class="rank-cabecera">
            <div class="rank-titulo-grupo"><div class="rank-icono">📊</div><h2>Clases más jugadas</h2></div>
        </div>
        <?php if (empty($statsClases)): ?>
            <div class="rank-vacio"><div class="rank-vacio-icono">📊</div><p>No hay datos suficientes.</p></div>
        <?php else: ?>
            <div class="clases-lista">
                <?php
                $topClases = array_slice($statsClases, 0, 5);
                foreach($topClases as $c):
                    $nombreClase = $clases[$c['class']] ?? 'Desconocida';
                    $color = $coloresClase[$c['class']] ?? '#555';
                    $porcentaje = $totalPersonajes > 0 ? round(($c['cantidad'] / $totalPersonajes) * 100) : 0;
                    $porcentajeVisual = max(5, $porcentaje);
                ?>
                    <div class="clase-item">
                        <div class="clase-icono" style="color: <?= $color ?>; border: 1px solid <?= $color ?>;"><?= substr($nombreClase, 0, 1) ?></div>
                        <div class="clase-nombre"><?= $nombreClase ?></div>
                        <div class="clase-barra-fondo">
                            <div class="clase-barra-relleno" style="width: <?= $porcentajeVisual ?>%; background: <?= $color ?>;"></div>
                        </div>
                        <div class="clase-cantidad"><?= (int)$c['cantidad'] ?></div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

</div>

<!-- ============================================
     NUEVOS AVENTUREROS
     ============================================ -->
<div class="panel-nuevos-aventureros">
    <div class="pna-adorno-superior">◆</div>

    <div class="pna-cabecera">
        <h2>Nuevos Aventureros</h2>
        <span class="pna-unete">Únete 🔒</span>
    </div>

    <div class="pna-lista">
        <?php if (!empty($nuevos_pjs)): ?>
            <?php foreach ($nuevos_pjs as $p):
                $raza  = $razas[$p['race']] ?? 'Raza Desconocida';
                $clase = $clases[$p['class']] ?? 'Clase Desconocida';
                $color = $coloresClase[$p['class']] ?? '#555';
                $inicial = substr($p['name'], 0, 1);
            ?>
                <a href="armeria.php?guid=<?= (int)$p['guid'] ?>" class="pna-fila">
                    <div class="pna-avatar" style="border-color: <?= $color ?>; color: <?= $color ?>;">
                        <?= htmlspecialchars($inicial) ?>
                    </div>
                    <div class="pna-info">
                        <div class="pna-nombre"><?= htmlspecialchars($p['name']) ?></div>
                        <div class="pna-detalles"><?= $raza ?> · <?= $clase ?></div>
                    </div>
                    <div class="pna-nivel">Nv. <?= (int)$p['level'] ?></div>
                </a>
            <?php endforeach; ?>
        <?php else: ?>
            <p style="text-align:center; color:#666; padding: 20px;">Aún no hay personajes creados en el servidor.</p>
        <?php endif; ?>
    </div>
</div>

<footer>
    <p>&copy; <?= date('Y') ?> <?= htmlspecialchars(SERVER_NAME) ?> · <?= t('copyright') ?></p>
</footer>

<script src="js/tabs.js"></script>
<script src="js/uptime.js"></script>
</body>
</html>
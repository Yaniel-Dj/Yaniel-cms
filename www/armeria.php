<?php
error_reporting(E_ALL);
ini_set('display_errors', '1');
require_once __DIR__ . '/config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$logueado_armeria = !empty($_SESSION['web_logueado']);
$web_user_armeria = $_SESSION['web_username'] ?? '';
$es_admin_armeria = !empty($_SESSION['es_admin']);
$idioma_armeria   = $_GET['lang'] ?? ($_SESSION['idioma'] ?? 'es');

// ==========================================
// CARGAR FACCIONES DESDE PHP (INFALIBLE)
// ==========================================
require_once __DIR__ . '/facciones.php';

// ==========================================
// BÚSQUEDA / LISTADO POR GET
// ==========================================
$search = trim($_GET['search'] ?? '');
$personajes = [];
$error = '';

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, CHAR_DB_NAME, (int)DB_PORT);
if ($conn->connect_error) {
    $error = 'DB: ' . $conn->connect_error;
} else {
    $conn->set_charset("utf8mb4");
    
    if ($search !== '') {
        $searchLimpio = mb_strtolower(trim($search), 'UTF-8');
        $param = '%' . $searchLimpio . '%';
        $stmt = $conn->prepare("SELECT guid, name, class, race, gender, level FROM characters WHERE LOWER(name) LIKE ? ORDER BY level DESC, name ASC LIMIT 100");
        $stmt->bind_param("s", $param);
    } else {
        $stmt = $conn->prepare("SELECT guid, name, class, race, gender, level FROM characters ORDER BY level DESC, name ASC LIMIT 100");
    }
    
    $stmt->execute();
    $res = $stmt->get_result();
    while ($row = $res->fetch_assoc()) {
        $esHorda = in_array((int)$row['race'], [2, 5, 6, 8, 10]);
        $row['faction'] = $esHorda ? '2' : '1';
        $personajes[] = $row;
    }
    $stmt->close();
    $conn->close();
}

// ==========================================
// EQUIPO, STATS, REPUTACIÓN Y TÍTULO
// ==========================================
$equipo = [];
$personajeSel = null;
$esHordaSel = false;
$hermandad = null;
$statsPersonaje = [];
$reputaciones = [];
$tituloNombre = '';

$tab_actual = $_GET['tab'] ?? 'equipo';
if (!in_array($tab_actual, ['equipo', 'stats', 'reputacion'], true)) $tab_actual = 'equipo';

if (isset($_GET['guid']) && (int)$_GET['guid'] > 0) {
    $guid = (int)$_GET['guid'];
    $conn      = new mysqli(DB_HOST, DB_USER, DB_PASS, CHAR_DB_NAME, (int)DB_PORT);
    $worldConn = new mysqli(DB_HOST, DB_USER, DB_PASS, WORLD_DB_NAME, (int)DB_PORT);

    if (!$conn->connect_error && !$worldConn->connect_error) {
        $conn->set_charset("utf8mb4");
        $worldConn->set_charset("utf8mb4");

        // --- Datos base + estadísticas + título ---
        $stmt = $conn->prepare("
            SELECT name, class, race, gender, level, chosenTitle,
                   totalKills, totalHonorPoints, arenaPoints, money, totaltime, online
            FROM characters
            WHERE guid = ?
        ");
        $stmt->bind_param("i", $guid);
        $stmt->execute();
        $personajeSel = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($personajeSel) {
            $esHordaSel = in_array((int)$personajeSel['race'], [2, 5, 6, 8, 10]);

            // --- Título (mapeo manual LK) ---
            $titulosLK = [
                46 => 'Scarab Lord', 47 => 'Conqueror', 48 => 'Justicar',
                53 => 'Champion of the Naaru', 63 => 'of the Shattered Sun',
                64 => "Hand of A'dal", 72 => 'Battlemaster', 74 => 'Elder',
                75 => 'Flame Warden', 76 => 'Flame Keeper', 77 => 'the Exalted',
                78 => 'the Explorer', 79 => 'the Diplomat', 81 => 'the Seeker',
                82 => 'Arena Master', 83 => 'Salty', 84 => 'Chef',
                85 => 'the Supreme', 92 => 'of the Ebon Blade', 93 => 'Archmage',
                94 => 'Warbringer', 95 => 'Assassin', 96 => 'Grand Master Alchemist',
                97 => 'Grand Master Blacksmith', 98 => 'Iron Chef', 99 => 'Grand Master Enchanter',
                100 => 'Grand Master Engineer', 101 => 'Doctor', 102 => 'Grand Master Herbalist',
                103 => 'Grand Master Inscription', 104 => 'Grand Master Jewelcrafter',
                105 => 'Grand Master Leatherworker', 106 => 'Grand Master Miner',
                107 => 'Grand Master Skinner', 108 => 'Grand Master Tailor',
                123 => 'the Argent Champion', 124 => 'the Love Fool',
                125 => 'the Hallowed', 126 => 'Merrymaker', 127 => 'the Noble',
                128 => 'the Pilgrim', 129 => 'Matron', 130 => 'Patron',
                131 => 'the Beloved', 132 => 'the Patient', 133 => 'the Insane',
                134 => 'of the Nightfall', 135 => 'Twilight Vanquisher',
                136 => 'the Kingslayer', 137 => 'the Magic Seeker',
                138 => 'Obsidian Slayer', 139 => 'Conqueror of Naxxramas',
                140 => 'the Undying', 141 => 'the Immortal',
            ];
            if (!empty($personajeSel['chosenTitle'])) {
                $idTitulo = (int)$personajeSel['chosenTitle'];
                $tituloNombre = $titulosLK[$idTitulo] ?? '';
            }

            // --- Hermandad ---
            $stmtG = $conn->prepare("
                SELECT g.guildid, g.name AS guild_name
                FROM guild_member gm
                JOIN guild g ON g.guildid = gm.guildid
                WHERE gm.guid = ?
                LIMIT 1
            ");
            $stmtG->bind_param("i", $guid);
            $stmtG->execute();
            $hermandad = $stmtG->get_result()->fetch_assoc();
            $stmtG->close();

            // --- Equipo ---
            $stmtEq = $conn->prepare("SELECT ci.slot, ii.itemEntry FROM character_inventory ci JOIN item_instance ii ON ci.item = ii.guid WHERE ci.guid = ? AND ci.bag = 0 AND ci.slot BETWEEN 0 AND 18");
            $stmtEq->bind_param("i", $guid);
            $stmtEq->execute();
            $resEq = $stmtEq->get_result();
            $items = [];
            while ($row = $resEq->fetch_assoc()) {
                $items[(int)$row['slot']] = (int)$row['itemEntry'];
            }
            $stmtEq->close();

            if (!empty($items)) {
                $ids = implode(',', array_map('intval', array_unique(array_values($items))));
                $resItems = $worldConn->query("SELECT entry, name, Quality, ItemLevel, RequiredLevel, armor, dmg_min1, dmg_max1, delay, stat_type1, stat_value1, stat_type2, stat_value2, stat_type3, stat_value3, description FROM item_template WHERE entry IN ($ids)");
                if (!$resItems) {
                    $resItems = $worldConn->query("SELECT entry, name, Quality, ItemLevel, RequiredLevel, armor, dmg_min1, dmg_max1, delay, stat_type1, stat_value1, stat_type2, stat_value2, stat_type3, stat_value3, Description as description FROM item_template WHERE entry IN ($ids)");
                }
                if (!$resItems) {
                    $resItems = $worldConn->query("SELECT entry, name, Quality, ItemLevel, RequiredLevel, armor, dmg_min1, dmg_max1, delay, stat_type1, stat_value1, stat_type2, stat_value2, stat_type3, stat_value3 FROM item_template WHERE entry IN ($ids)");
                }
                if ($resItems) {
                    while ($item = $resItems->fetch_assoc()) {
                        foreach ($items as $slot => $id) {
                            if ($id == $item['entry']) $equipo[$slot] = $item;
                        }
                    }
                }
            }

            if (!empty($equipo)) {
                $sumIlvl = 0; $countIlvl = 0;
                foreach ($equipo as $it) {
                    if (!empty($it['ItemLevel'])) { $sumIlvl += (int)$it['ItemLevel']; $countIlvl++; }
                }
                $statsPersonaje['avg_ilvl'] = $countIlvl > 0 ? round($sumIlvl / $countIlvl) : 0;
            }

            // --- REPUTACIÓN (Usando el array de PHP) ---
            try {
                $sql = "
                    SELECT faction, standing
                    FROM character_reputation
                    WHERE guid = $guid AND flags & 1 = 1 AND standing != 0
                    ORDER BY standing DESC
                    LIMIT 20
                ";
                $resRep = $conn->query($sql);
                if ($resRep && $resRep->num_rows > 0) {
                    while ($row = $resRep->fetch_assoc()) {
                        $idFac = (int)$row['faction'];
                        // Usamos el array de facciones.php
                        $row['name'] = $facciones_array[$idFac] ?? 'Facción #' . $idFac;
                        $reputaciones[] = $row;
                    }
                }
            } catch (Exception $e) {}
        }
        $conn->close();
        $worldConn->close();
    }
}

// ==========================================
// Helpers
// ==========================================
function getClassColor($c) {
    $colors = [1=>'#C79C6E',2=>'#F58CBA',3=>'#ABD473',4=>'#FFF569',5=>'#FFFFFF',6=>'#C41F3B',7=>'#0070DE',8=>'#69CCF0',9=>'#9482C9',11=>'#FF7D0A'];
    return $colors[$c] ?? '#fff';
}
function calidadClase($q) {
    $map = [0=>'q-pobre',1=>'q-comun',2=>'q-bueno',3=>'q-raro',4=>'q-epico',5=>'q-legendario'];
    return $map[$q] ?? '';
}
function getQualityColor($q) {
    $map = [0=>'#9d9d9d',1=>'#ffffff',2=>'#1eff00',3=>'#0070dd',4=>'#a335ee',5=>'#ff8000'];
    return $map[$q] ?? '#ffffff';
}
function getAvatar($race, $gender) {
    $avatarPath = '/Img/armeria/avatares/' . $race . '-' . $gender . '.png';
    if (file_exists($_SERVER['DOCUMENT_ROOT'] . $avatarPath)) return $avatarPath;
    return null;
}
function getClassIcon($class) {
    $iconPath = '/Img/armeria/clases/' . $class . '.png';
    if (file_exists($_SERVER['DOCUMENT_ROOT'] . $iconPath)) return $iconPath;
    return '/Img/armeria/clases/1.png';
}
function avatarSvg() {
    $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="64" height="64"><rect width="64" height="64" fill="#1a1f2b"/><circle cx="32" cy="24" r="10" fill="#444b5c"/><path d="M12 60 Q32 40 52 60 Z" fill="#444b5c"/></svg>';
    return 'data:image/svg+xml;utf8,' . rawurlencode($svg);
}
function findImage($basePath) {
    foreach (['gif','png','jpg','jpeg','webp'] as $ext) {
        $fullPath = $basePath . '.' . $ext;
        if (file_exists($_SERVER['DOCUMENT_ROOT'] . $fullPath)) return $fullPath;
    }
    return null;
}
function slotSvg($label, $color = '#4a5570') {
    $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="52" height="52"><rect width="52" height="52" fill="#0f1420"/><text x="26" y="33" font-size="22" text-anchor="middle" fill="' . $color . '">' . $label . '</text></svg>';
    return 'data:image/svg+xml;utf8,' . rawurlencode($svg);
}
function procesarDescripcion($desc, $item) {
    if (empty($desc)) return '';
    $desc = str_replace('$s1', $item['stat_value1'] ?? '', $desc);
    $desc = str_replace('$s2', $item['stat_value2'] ?? '', $desc);
    $desc = str_replace('$s3', $item['stat_value3'] ?? '', $desc);
    return strip_tags($desc);
}
function formatTiempo($segundos) {
    $segundos = (int)$segundos;
    $d = floor($segundos / 86400); $h = floor(($segundos % 86400) / 3600); $m = floor(($segundos % 3600) / 60);
    if ($d > 0) return "{$d}d {$h}h";
    if ($h > 0) return "{$h}h {$m}m";
    if ($m > 0) return "{$m}m";
    return "{$segundos}s";
}
function reputacionRango($standing) {
    if ($standing >= 42000) return ['Exaltado', '#00ff00'];
    if ($standing >= 21000) return ['Reverenciado', '#00ccff'];
    if ($standing >= 9000) return ['Honorable', '#00ff88'];
    if ($standing >= 3000) return ['Amistoso', '#88ff00'];
    if ($standing >= 0) return ['Neutral', '#ffff00'];
    if ($standing >= -3000) return ['Inamistoso', '#ff8800'];
    if ($standing >= -6000) return ['Hostil', '#ff4400'];
    return ['Odiado', '#ff0000'];
}

$slotFiles = [0=>'head',1=>'neck',2=>'shoulders',14=>'body',4=>'chest',3=>'body',18=>'tabard',8=>'wrists',9=>'hands',5=>'waist',6=>'legs',7=>'feet',10=>'finger',11=>'finger',12=>'trinket',13=>'trinket',15=>'mainhand',16=>'offhand',17=>'ranged'];
$slotLabels = [0=>'C',1=>'N',2=>'H',14=>'E',4=>'P',3=>'S',18=>'T',8=>'M',9=>'M',5=>'Z',6=>'L',7=>'F',10=>'A',11=>'A',12=>'R',13=>'R',15=>'⚔',16=>'🛡',17=>'🏹'];

function renderSlot($slotNum, $item, $slotFiles, $slotLabels) {
    $cal = $item ? calidadClase($item['Quality']) : '';
    $file = $slotFiles[$slotNum] ?? '';
    $label = $slotLabels[$slotNum] ?? '?';
    $realPath = $file ? findImage('/Img/armeria/slots/' . $file) : null;
    $placeholder = slotSvg($label, $item ? '#d4af37' : '#4a5570');

    echo '<div class="gear-slot ' . $cal . '">';
    echo $realPath
        ? '<img src="' . $realPath . '" class="slot-icon" alt="' . $label . '" onerror="this.onerror=null;this.src=\'' . $placeholder . '\';">'
        : '<img src="' . $placeholder . '" class="slot-icon" alt="' . $label . '">';

    if ($item) {
        $qColor = getQualityColor($item['Quality']);
        echo '<div class="tooltip">';
        echo '<div class="tt-name" style="color:'.$qColor.';">' . htmlspecialchars($item['name']) . '</div>';
        if ($item['ItemLevel'] > 0) echo '<div class="tt-ilvl">Nivel de objeto ' . (int)$item['ItemLevel'] . '</div>';
        if ($item['armor'] > 0) echo '<div class="tt-stat">' . (int)$item['armor'] . ' Armadura</div>';
        if ($item['dmg_min1'] > 0) {
            $dps = round((($item['dmg_min1'] + $item['dmg_max1']) / 2) / ($item['delay'] / 1000), 1);
            echo '<div class="tt-stat">' . (int)$item['dmg_min1'] . ' - ' . (int)$item['dmg_max1'] . ' Daño &nbsp; Vel ' . ($item['delay']/1000) . '</div>';
            echo '<div class="tt-stat">(' . $dps . ' dps)</div>';
        }
        $statNames = [3=>'Agilidad',4=>'Fuerza',5=>'Intelecto',6=>'Espíritu',7=>'Aguante'];
        for ($i=1;$i<=3;$i++) {
            $type=$item['stat_type'.$i]; $val=$item['stat_value'.$i];
            if ($val>0 && isset($statNames[$type])) echo '<div class="tt-stat">+' . (int)$val . ' ' . $statNames[$type] . '</div>';
        }
        $desc = procesarDescripcion($item['description'] ?? '', $item);
        if (!empty($desc)) echo '<div class="tt-desc">"'.$desc.'"</div>';
        if ($item['RequiredLevel'] > 1) echo '<div class="tt-req">Requiere nivel ' . (int)$item['RequiredLevel'] . '</div>';
        echo '</div>';
    }
    echo '</div>';
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Armería - Buscador</title>
<!-- ESTA LÍNEA ES LA QUE HACE QUE SALGA LA FLECHA -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link rel="stylesheet" href="css/base.css">
<style>
.armeria-wrap { padding-top: 90px; padding-bottom: 50px; display: flex; justify-content: center; width: 100%; }
.armeria-container { width: 1000px; max-width: 95%; background: rgba(11, 15, 23, 0.85); border: 1px solid rgba(212, 175, 55, 0.3); border-radius: 12px; padding: 30px; box-shadow: 0 10px 30px rgba(0,0,0,0.6); margin: 0 auto; }
.input-group{display:flex;gap:8px;margin-bottom:20px;}
.input-group input{flex:1;padding:10px 14px;background:#151a24;border:1px solid #2a3142;border-radius:6px;color:#fff;font-size:15px;}
.input-group input:focus{outline:none;border-color:#d4af37;}
.nice_button{padding:10px 22px;background:#d4af37;color:#000;border:none;border-radius:6px;font-weight:bold;cursor:pointer;font-size:15px;text-decoration:none;display:inline-block;}
.nice_button:hover{background:#e5c158;}
.info-msg { background: rgba(21, 26, 36, 0.9); border: 1px solid #2a3142; color: #aaa; padding: 10px 15px; border-radius: 6px; margin-bottom: 15px; font-size: 14px; }
.nice_table{width:100%;border-collapse:collapse;background: rgba(11, 15, 23, 0.9); border:1px solid #2a3142;border-radius:6px;overflow:hidden;margin-bottom:20px;}
.nice_table thead th{background:#151a24;color:#d4af37;padding:12px;text-align:left;border-bottom:1px solid #2a3142;font-size:14px;}
.nice_table tbody td{padding:10px 12px;border-bottom:1px solid #1a2030;color:#ccc;vertical-align:middle;}
.nice_table tbody tr:hover{background:#151a24;}
.nice_table .no-results{text-align:center;color:#888;padding:20px;}
.faction-1,.faction-2{display:inline-block;width:32px;height:32px;background-size:contain;background-repeat:no-repeat;background-position:center;}
.faction-1{background-image:url('/Img/armeria/facciones/1 2.png');}
.faction-2{background-image:url('/Img/armeria/facciones/2 2.png');}
.char-header{display:flex;align-items:center;gap:15px;padding:15px;background:linear-gradient(90deg,rgba(21, 26, 36, 0.9),rgba(11, 15, 23, 0.9));border:1px solid #2a3142;border-radius:8px;margin-bottom:15px;}
.char-avatar{width:64px;height:64px;border-radius:6px;border:2px solid #d4af37;object-fit:cover;background:#222;}
.char-title{margin:0;font-size:22px; display:flex; align-items:center; gap:10px;}
.char-title img{width:30px; height:30px; border-radius:4px; border:1px solid #d4af37;}
.char-subtitle{color:#999;font-size:13px;margin-top:2px;}
.char-guild{display:inline-flex;align-items:center;gap:6px;margin-top:4px;padding:3px 10px;background:rgba(212,175,55,0.12);border:1px solid rgba(212,175,55,0.4);border-radius:12px;color:#f0c94a;font-size:12px;text-decoration:none;transition:background 0.2s ease;}
.char-guild:hover{background:rgba(212,175,55,0.25);color:#fff;}
.equipment-wrapper{padding: 30px 0; width: 600px; max-width: 100%; margin: 0 auto; position: relative; background: rgba(11, 15, 23, 0.4); border-radius: 8px; overflow: visible; border: 1px solid rgba(212, 175, 55, 0.2); }
.equipment-grid{display: flex;justify-content: space-between;position: relative;z-index: 2;padding: 0 40px;}
.gear-column{display:flex;flex-direction:column;gap:8px;}
.gear-center-spacer{width: 180px; height: 400px; position: relative;}
.gear-slot{ position:relative; width:46px; height:46px; border:2px solid #3a4152; border-radius:4px; background: rgba(19, 25, 35, 0.95); display:flex; align-items:center; justify-content:center; transition:transform .15s,border-color .15s; box-shadow: 0 0 5px rgba(0,0,0,0.8); }
.gear-slot:hover{transform:scale(1.1);border-color:#d4af37;z-index:50;}
.gear-slot .slot-icon{width:100%;height:100%;object-fit:contain;border-radius:2px;}
.gear-slot.q-pobre{border-color:#9d9d9d;}
.gear-slot.q-comun{border-color:#fff;}
.gear-slot.q-bueno{border-color:#1eff00;}
.gear-slot.q-raro{border-color:#0070dd;}
.gear-slot.q-epico{border-color:#a335ee;}
.gear-slot.q-legendario{border-color:#ff8000;box-shadow:0 0 8px rgba(255,128,0,.6);}
.tooltip { position: absolute; bottom: 110%; left: 50%; transform: translateX(-50%); width: 220px; background: rgba(0, 0, 0, 0.95); border: 1px solid #4a4a4a; border-radius: 4px; padding: 10px; display: none; z-index: 9999; pointer-events: none; box-shadow: 0 0 10px rgba(0,0,0,0.8); font-size: 13px; line-height: 1.4; text-shadow: 1px 1px 0 #000; }
.gear-slot:hover .tooltip { display: block; }
.tt-name { font-weight: bold; font-size: 14px; margin-bottom: 4px; }
.tt-ilvl { color: #ffff00; margin-bottom: 4px; }
.tt-stat { color: #ffffff; }
.tt-desc { color: #ffd100; font-style: italic; margin-top: 6px; }
.tt-req { color: #ff0000; margin-top: 6px; }
.bottom-slots{display:flex;justify-content:center;gap:15px;margin-top:20px;padding-top:20px;border-top:1px solid rgba(42,49,66,0.5);position: relative;z-index: 2;}

/* Pestañas estilo Blizzard */
.char-tabs { display: flex; gap: 4px; margin-bottom: 20px; border-bottom: 1px solid rgba(212,175,55,0.2); padding-bottom: 0; }
.char-tab { padding: 8px 16px; background: rgba(0,0,0,0.3); border: 1px solid rgba(212,175,55,0.2); border-bottom: none; border-radius: 6px 6px 0 0; color: #9db4d8; text-decoration: none; font-size: 13px; font-weight: 600; transition: 0.2s; }
.char-tab:hover { background: rgba(212,175,55,0.1); color: #f0c94a; }
.char-tab.active { background: rgba(212,175,55,0.2); color: #f0c94a; border-color: #f0c94a; border-bottom: 2px solid #f0c94a; }

/* Stats Blizzard */
.stats-blizzard { width: 100%; max-width: 600px; margin: 10px auto; padding: 15px 20px; background: rgba(5, 10, 20, 0.85); border: 1px solid #2a3142; border-radius: 6px; box-shadow: inset 0 0 20px rgba(0,0,0,0.8); }
.stats-blizzard-titulo { color: #d4af37; font-size: 12px; text-transform: uppercase; letter-spacing: 1px; border-bottom: 1px solid #2a3142; padding-bottom: 8px; margin-bottom: 12px; text-align: center; font-weight: bold; }
.stats-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 15px; }
.stat-block { display: flex; flex-direction: column; align-items: center; text-align: center; }
.stat-label { color: #888; font-size: 11px; text-transform: uppercase; margin-bottom: 2px; }
.stat-value { color: #f0c94a; font-size: 18px; font-weight: bold; text-shadow: 1px 1px 2px #000; }
.stat-subtext { color: #5ac86b; font-size: 10px; }
@media (max-width: 600px) { .stats-grid { grid-template-columns: repeat(2, 1fr); } }

/* Reputación */
.rep-lista { max-width: 600px; margin: 0 auto; }
.rep-item { margin-bottom: 12px; }
.rep-nombre { display: flex; justify-content: space-between; color: #c9d8f0; font-size: 13px; margin-bottom: 3px; }
.rep-barra-fondo { height: 8px; background: #1f2937; border-radius: 4px; overflow: hidden; }
.rep-barra-relleno { height: 100%; border-radius: 4px; transition: width 0.5s; }
.rep-rango { font-size: 11px; font-weight: 600; }

@keyframes spinnerSpin { to { transform: rotate(360deg); } }
.spinner-3d { position: absolute; inset: 0; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 12px; color: #69CCF0; font-size: 12px; }
.spinner-3d .ring { width: 42px; height: 42px; border: 3px solid #d4af37; border-top-color: transparent; border-radius: 50%; animation: spinnerSpin 0.8s linear infinite; }

.user-fixed-box { position: fixed; top: 15px; right: 20px; z-index: 9999; display: flex; align-items: center; gap: 8px; background: rgba(8, 18, 40, 0.85); backdrop-filter: blur(10px); border: 1px solid rgba(240,201,74,0.3); border-radius: 30px; padding: 5px 6px 5px 14px; box-shadow: 0 4px 15px rgba(0,0,0,0.4); }
.user-fixed-name { color: #f0c94a; font-weight: 700; font-size: 13px; white-space: nowrap; display: flex; align-items: center; gap: 6px; }
.user-fixed-name .badge-gm { background: rgba(240,201,74,0.2); border: 1px solid #f0c94a; color: #f0c94a; font-size: 9px; padding: 1px 5px; border-radius: 8px; font-weight: 700; }
.btn-lang-fixed, .btn-logout-fixed, .btn-back-fixed { display: inline-flex; align-items: center; justify-content: center; width: 34px; height: 34px; border-radius: 50%; font-size: 13px; text-decoration: none; transition: all 0.25s ease; }
.btn-lang-fixed { background: rgba(240, 201, 74, 0.15); border: 2px solid #f0c94a; color: #f0c94a; font-size: 11px; font-weight: 700; }
.btn-lang-fixed:hover { background: #f0c94a; color: #1a1200; transform: scale(1.1); }
.btn-logout-fixed { background: rgba(220, 53, 69, 0.2); border: 2px solid #dc3545; color: #ff9aa4; }
.btn-logout-fixed:hover { background: #dc3545; color: #fff; transform: scale(1.1); }
.btn-back-fixed { background: rgba(105, 204, 240, 0.15); border: 2px solid #69CCF0; color: #69CCF0; }
.btn-back-fixed:hover { background: #69CCF0; color: #0a1a3c; transform: scale(1.1); }
</style>
</head>
<body>

<div class="user-fixed-box">
    <?php if ($logueado_armeria): ?>
        <span class="user-fixed-name">
            <i class="fa-solid fa-user" style="color:#9db4d8;"></i>
            <?= htmlspecialchars($web_user_armeria) ?>
            <?php if ($es_admin_armeria): ?><span class="badge-gm">GM</span><?php endif; ?>
        </span>
    <?php endif; ?>
    <a href="?lang=es" class="btn-lang-fixed" style="<?= $idioma_armeria === 'es' ? 'background:#f0c94a;color:#1a1200;' : '' ?>">ES</a>
    <a href="?lang=en" class="btn-lang-fixed" style="<?= $idioma_armeria === 'en' ? 'background:#f0c94a;color:#1a1200;' : '' ?>">EN</a>
    
    <!-- BOTÓN DE VOLVER CON RESPALDO DE TEXTO -->
    <a href="index.php" class="btn-back-fixed" title="Volver al inicio">
        <i class="fa-solid fa-arrow-left"></i> &#8592;
    </a>
</div>

<div class="armeria-wrap">
    <div class="armeria-container">
        <form method="GET" action="armeria.php">
            <div class="input-group">
                <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Escribe un nombre para buscar..." autocomplete="off">
                <button type="submit" class="nice_button">Buscar</button>
            </div>
        </form>

        <?php if ($error): ?><p style="color:#ff6b6b;"><?= htmlspecialchars($error) ?></p><?php endif; ?>

        <?php if (!$personajeSel): ?>
            <?php if ($search === ''): ?>
                <div class="info-msg">Mostrando los <strong>primeros 100 personajes</strong>.</div>
            <?php else: ?>
                <div class="info-msg">Resultados para: <strong>"<?= htmlspecialchars($search) ?>"</strong></div>
            <?php endif; ?>
            <table class="nice_table">
                <thead><tr><th>Avatar</th><th>Nombre</th><th>Nivel</th><th>Faccción</th><th>Acción</th></tr></thead>
                <tbody>
                    <?php if (empty($personajes)): ?>
                        <tr><td colspan="5" class="no-results">No se encontraron personajes</td></tr>
                    <?php else: foreach ($personajes as $p): ?>
                        <?php $avatarPath = getAvatar($p['race'], $p['gender']); $classIcon = getClassIcon($p['class']); ?>
                        <tr>
                            <td><?php if ($avatarPath): ?><img src="<?= $avatarPath ?>" class="char-avatar" style="width:40px; height:40px; border-width:1px;"><?php else: ?><img src="<?= avatarSvg() ?>" class="char-avatar" style="width:40px; height:40px; border-width:1px; opacity:0.5;"><?php endif; ?></td>
                            <td><div style="display:flex; align-items:center; gap:8px;"><?php if ($classIcon): ?><img src="<?= $classIcon ?>" style="width:24px; height:24px; border-radius:4px; border:1px solid #d4af37;"><?php endif; ?><span style="color:<?= getClassColor($p['class']) ?>;font-weight:bold;"><?= htmlspecialchars($p['name']) ?></span></div></td>
                            <td><?= (int)$p['level'] ?></td>
                            <td><span class="faction-<?= $p['faction'] ?>"></span></td>
                            <td><a href="armeria.php?search=<?= urlencode($search) ?>&guid=<?= (int)$p['guid'] ?>" class="nice_button" style="padding:5px 10px;font-size:12px;text-decoration:none;display:inline-block;">Ver Equipo</a></td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        <?php else: ?>
            <?php
            $avatarReal = getAvatar($personajeSel['race'], $personajeSel['gender']);
            $classIcon = getClassIcon($personajeSel['class']);
            $avatarSvg  = avatarSvg();
            ?>
            <div class="char-header">
                <?php if ($avatarReal): ?>
                    <img src="<?= $avatarReal ?>" class="char-avatar" alt="avatar" onerror="this.onerror=null;this.src='<?= $avatarSvg ?>';">
                <?php else: ?>
                    <img src="<?= $avatarSvg ?>" class="char-avatar" alt="avatar">
                <?php endif; ?>
                <div>
                    <h2 class="char-title" style="color:<?= getClassColor($personajeSel['class']) ?>;">
                        <?php if ($classIcon): ?><img src="<?= $classIcon ?>" alt="clase"><?php endif; ?>
                        <?= htmlspecialchars($personajeSel['name']) ?>
                        <?php if (!empty($tituloNombre)): ?>
                            <span style="font-size:14px; color:#f0c94a; font-weight:normal; margin-left:5px;"><?= htmlspecialchars($tituloNombre) ?></span>
                        <?php endif; ?>
                    </h2>
                    <div class="char-subtitle">
                        Nivel <?= (int)$personajeSel['level'] ?>
                        <?php if (!empty($personajeSel['online'])): ?>
                            <span style="color:#5ac86b;">● Online</span>
                        <?php else: ?>
                            <span style="color:#7a8590;">● Offline</span>
                        <?php endif; ?>
                    </div>
                    <?php if ($hermandad): ?>
                        <a href="ranking.php?tipo=nivel" class="char-guild"><i class="fa-solid fa-shield-halved"></i> &lt;<?= htmlspecialchars($hermandad['guild_name']) ?>&gt;</a>
                    <?php endif; ?>
                </div>
                <div style="margin-left:auto; display:flex; gap:15px; align-items:center;">
                    <span class="faction-<?= $esHordaSel ? '2' : '1' ?>"></span>
                    <a href="armeria.php<?= $search !== '' ? '?search=' . urlencode($search) : '' ?>" class="nice_button" style="padding: 6px 12px; font-size: 13px; text-decoration: none;"><i class="fa-solid fa-arrow-left"></i> Volver</a>
                </div>
            </div>

            <!-- Pestañas -->
            <div class="char-tabs">
                <a href="?guid=<?= (int)$_GET['guid'] ?>&tab=equipo<?= $search !== '' ? '&search=' . urlencode($search) : '' ?>" class="char-tab <?= $tab_actual === 'equipo' ? 'active' : '' ?>">Equipo</a>
                <a href="?guid=<?= (int)$_GET['guid'] ?>&tab=stats<?= $search !== '' ? '&search=' . urlencode($search) : '' ?>" class="char-tab <?= $tab_actual === 'stats' ? 'active' : '' ?>">Estadísticas</a>
                <a href="?guid=<?= (int)$_GET['guid'] ?>&tab=reputacion<?= $search !== '' ? '&search=' . urlencode($search) : '' ?>" class="char-tab <?= $tab_actual === 'reputacion' ? 'active' : '' ?>">Reputación</a>
            </div>

            <?php if ($tab_actual === 'equipo'): ?>
                <div class="equipment-wrapper">
                    <div class="equipment-grid">
                        <div class="gear-column left">
                            <?php foreach ([0,1,2,14,4,3,18,8] as $slot) renderSlot($slot, $equipo[$slot] ?? null, $slotFiles, $slotLabels); ?>
                        </div>
                        <div class="gear-center-spacer" id="contenedor-3d">
                            <div class="spinner-3d" id="loader-3d"><div class="ring"></div><span>Cargando modelo 3D…</span></div>
                        </div>
                        <div class="gear-column right">
                            <?php foreach ([9,5,6,7,10,11,12,13] as $slot) renderSlot($slot, $equipo[$slot] ?? null, $slotFiles, $slotLabels); ?>
                        </div>
                    </div>
                    <div class="bottom-slots">
                        <?php foreach ([15,16,17] as $slot) renderSlot($slot, $equipo[$slot] ?? null, $slotFiles, $slotLabels); ?>
                    </div>
                </div>

            <?php elseif ($tab_actual === 'stats'): ?>
                <div class="stats-blizzard">
                    <div class="stats-blizzard-titulo">Estadísticas del Personaje</div>
                    <div class="stats-grid">
                        <div class="stat-block"><span class="stat-label">Honor Kills</span><span class="stat-value"><?= number_format((int)($personajeSel['totalKills'] ?? 0)) ?></span><span class="stat-subtext">asesinatos</span></div>
                        <div class="stat-block"><span class="stat-label">Puntos Arena</span><span class="stat-value"><?= number_format((int)($personajeSel['arenaPoints'] ?? 0)) ?></span><span class="stat-subtext">disponibles</span></div>
                        <div class="stat-block"><span class="stat-label">Puntos Honor</span><span class="stat-value"><?= number_format((int)($personajeSel['totalHonorPoints'] ?? 0)) ?></span><span class="stat-subtext">acumulados</span></div>
                        <div class="stat-block"><span class="stat-label">Oro Actual</span><span class="stat-value"><?= number_format(floor(((int)($personajeSel['money'] ?? 0)) / COBRE_POR_ORO)) ?></span><span class="stat-subtext">piezas de oro</span></div>
                        <div class="stat-block"><span class="stat-label">Tiempo Jugado</span><span class="stat-value"><?= formatTiempo((int)($personajeSel['totaltime'] ?? 0)) ?></span><span class="stat-subtext">en el servidor</span></div>
                        <?php if (!empty($statsPersonaje['avg_ilvl'])): ?>
                        <div class="stat-block"><span class="stat-label">Item Level</span><span class="stat-value"><?= (int)$statsPersonaje['avg_ilvl'] ?></span><span class="stat-subtext">promedio equipado</span></div>
                        <?php endif; ?>
                    </div>
                </div>

            <?php elseif ($tab_actual === 'reputacion'): ?>
                <?php if (empty($reputaciones)): ?>
                    <div class="vacio-msg">Este personaje no tiene reputación registrada.</div>
                <?php else: ?>
                    <div class="rep-lista">
                        <?php foreach ($reputaciones as $r): 
                            $rango = reputacionRango((int)$r['standing']);
                            $pct = min(100, max(0, (($r['standing'] + 42000) / 84000) * 100));
                        ?>
                            <div class="rep-item">
                                <div class="rep-nombre">
                                    <span><?= htmlspecialchars($r['name']) ?></span>
                                    <span class="rep-rango" style="color:<?= $rango[1] ?>;"><?= $rango[0] ?></span>
                                </div>
                                <div class="rep-barra-fondo">
                                    <div class="rep-barra-relleno" style="width:<?= $pct ?>%; background:<?= $rango[1] ?>;"></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>

        <?php endif; ?>
    </div>
</div>

<?php if ($personajeSel && $tab_actual === 'equipo'): ?>
<script src="/js/three.min.js"></script>
<script src="/js/GLTFLoader.js"></script>
<script src="/js/OrbitControls.js"></script>
<script>
    const contenedor = document.getElementById('contenedor-3d');
    if (contenedor && typeof THREE !== 'undefined') {
        const width = contenedor.clientWidth || 180;
        const height = contenedor.clientHeight || 400;
        const scene = new THREE.Scene();
        const camera = new THREE.PerspectiveCamera(45, width / height, 0.1, 100);
        camera.position.set(0, 1.5, 5);
        const renderer = new THREE.WebGLRenderer({ alpha: true, antialias: true, preserveDrawingBuffer: true });
        renderer.setSize(width, height);
        renderer.setPixelRatio(window.devicePixelRatio);
        contenedor.appendChild(renderer.domElement);
        const keyLight = new THREE.DirectionalLight(0xffffff, 2); keyLight.position.set(5, 10, 7); scene.add(keyLight);
        const fillLight = new THREE.DirectionalLight(0x8888ff, 0.8); fillLight.position.set(-5, 5, 5); scene.add(fillLight);
        const rimLight = new THREE.DirectionalLight(0xffffff, 1.2); rimLight.position.set(0, 5, -8); scene.add(rimLight);
        scene.add(new THREE.AmbientLight(0xffffff, 0.6));
        const controls = new THREE.OrbitControls(camera, renderer.domElement);
        controls.enableDamping = true; controls.dampingFactor = 0.08; controls.enablePan = false; controls.minDistance = 3; controls.maxDistance = 8; controls.target.set(0, 1.5, 0);
        const loader = new THREE.GLTFLoader();
        loader.manager.setURLModifier(function(url) {
            if (url.indexOf('eyereflect') !== -1 || url.indexOf('hd_eye') !== -1) return 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=';
            return url;
        });
        const razas = {1:'Human',2:'Orc',3:'Dwarf',4:'NightElf',5:'Undead',6:'Tauren',7:'Gnome',8:'Troll',10:'BloodElf',11:'Draenei'};
        const generos = {0:'Male',1:'Female'};
        const raza = razas[<?= (int)$personajeSel['race'] ?>] || 'Human';
        const genero = generos[<?= (int)$personajeSel['gender'] ?>] || 'Male';
        const rutaModelo = '/Img/armeria/3dmodels/character/' + raza + '/' + genero + '/' + raza.toLowerCase() + '.gltf';
        let modelo3D = null, mixer = null, reloj = new THREE.Clock();
        loader.load(rutaModelo, function (gltf) {
            const loaderEl = document.getElementById('loader-3d'); if (loaderEl) loaderEl.remove();
            modelo3D = gltf.scene; modelo3D.scale.set(1,1,1); modelo3D.position.y = 0.5; scene.add(modelo3D);
            if (gltf.animations && gltf.animations.length > 0) {
                mixer = new THREE.AnimationMixer(modelo3D);
                gltf.animations.forEach(function(clip) { mixer.clipAction(clip).play(); });
            }
            let rotando = true, velocidadRotacion = 0.005;
            contenedor.addEventListener('mouseenter', function() { rotando = false; });
            contenedor.addEventListener('mouseleave', function() { rotando = true; });
            function animate() {
                requestAnimationFrame(animate);
                if (modelo3D && rotando && !controls.enabled) modelo3D.rotation.y += velocidadRotacion;
                if (mixer) mixer.update(reloj.getDelta());
                controls.update(); renderer.render(scene, camera);
            }
            animate();
        }, undefined, function (error) {
            console.error('Error cargando el modelo 3D:', error);
            const loaderEl = document.getElementById('loader-3d');
            if (loaderEl) loaderEl.innerHTML = '<p style="color:#666;text-align:center;font-size:12px;padding:10px;">Modelo 3D no encontrado</p>';
        });
        const btnCaptura = document.createElement('button');
        btnCaptura.textContent = '📸 Descargar captura';
        btnCaptura.style.cssText = 'position:absolute;bottom:8px;left:50%;transform:translateX(-50%);background:#d4af37;color:#000;border:none;border-radius:4px;padding:5px 10px;font-size:11px;font-weight:bold;cursor:pointer;z-index:10;';
        btnCaptura.onclick = function() {
            renderer.render(scene, camera);
            const a = document.createElement('a'); a.href = renderer.domElement.toDataURL('image/png');
            a.download = 'personaje-<?= htmlspecialchars($personajeSel['name']) ?>.png'; a.click();
        };
        contenedor.style.position = 'relative'; contenedor.appendChild(btnCaptura);
    } else if (contenedor) {
        contenedor.innerHTML = '<p style="color:#666;text-align:center;margin-top:50px;font-size:12px;">Three.js no cargado</p>';
    }
</script>
<?php endif; ?>

</body>
</html>
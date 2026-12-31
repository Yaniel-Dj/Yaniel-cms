<?php
declare(strict_types=1);
require_once __DIR__ . '/app/bootstrap.php';
require_once __DIR__ . '/app/Support/ruleta_config.php';

use Yaniel\Core\{Auth, Flash, Guard, Http, View};

Guard::login();
if (!Auth::isAdmin()) {
    http_response_code(403);
    exit('Acceso solo para GM.');
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    Guard::post();
    $costo = (int) ($_POST['costo'] ?? 0);
    $premios = [];
    $errors = [];
    $normal = false;
    foreach (array_slice((array)($_POST['p'] ?? []), 0, 50) as $row) {
        $nombre = trim((string) ($row['nombre'] ?? ''));
        if ($nombre === '') continue; // nombre vacío = borrar
        $tipo = (string) ($row['tipo'] ?? 'nada');
        $valor = (int) ($row['valor'] ?? 0);
        $cant = (int) ($row['cant'] ?? 1);
        $peso = (int) ($row['peso'] ?? 0);
        $max = ['nada' => 0, 'oro' => 200000, 'item' => 16777215, 'nivel' => 80][$tipo] ?? null;
        if ($max === null || $peso < 0 || $peso > 1000000 || ($tipo !== 'nada' && ($valor < 1 || $valor > $max)) || ($tipo === 'item' && ($cant < 1 || $cant > 1000))) {
            $errors[] = $nombre;
            continue;
        }
        if ($tipo !== 'nivel' && $peso > 0) $normal = true;
        $premios[] = ['nombre' => mb_substr($nombre, 0, 60), 'tipo' => $tipo, 'valor' => $tipo === 'nada' ? 0 : $valor, 'cant' => max(1, $cant), 'peso' => $peso];
    }
    $totalPeso = array_sum(array_column($premios, 'peso'));
    if ($costo < 1 || $costo > 200000 || $errors || !$normal || $totalPeso < 1 || $totalPeso > 10000000) {
        Flash::set('error', $errors ? 'Revisa estos premios: ' . implode(', ', $errors) : 'Pon un precio válido y al menos un premio (que no sea de nivel) con peso mayor que 0.');
    } else {
        $json = json_encode(['activa' => isset($_POST['activa']), 'costo' => $costo, 'premios' => $premios], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        $directory = __DIR__ . '/storage';
        if (!is_dir($directory)) @mkdir($directory, 0770, true);
        $temporary = $directory . '/ruleta.json.tmp';
        $ok = $json !== false && is_dir($directory) && is_writable($directory)
            && file_put_contents($temporary, $json, LOCK_EX) !== false
            && @rename($temporary, $directory . '/ruleta.json');
        if (!$ok && is_file($temporary)) @unlink($temporary);
        Flash::set($ok ? 'success' : 'error', $ok ? 'Ruleta guardada.' : 'No se pudo guardar. Revisa los permisos de storage/.');
    }
    Http::redirect('/ruleta-admin');
}

View::render('roulette/admin', ['pageTitle' => 'Configurar ruleta', 'config' => ruleta_config(), 'flash' => Flash::take()]);

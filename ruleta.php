<?php
declare(strict_types=1);
require_once __DIR__ . '/app/bootstrap.php';

use Yaniel\Core\{Auth, Flash, Guard, Http, View};
use Yaniel\Models\CharacterRepository;
use Yaniel\Services\{OperationLedger, SoapService};

// La configuración de GM se administra desde /admin?tab=ruleta.
require_once __DIR__ . '/app/Support/ruleta_config.php';
$config = ruleta_config();
$costo = (int) $config['costo'] * 10000;
$premios = array_map(static function (array $p): array {
    if ($p['tipo'] === 'oro') $p['valor'] *= 10000;
    return $p;
}, $config['premios']);

Guard::login();
$account = (int) Auth::id();
$repo = new CharacterRepository();

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    Guard::post();
    $isAjaxRequest = strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest';
    $guid = (int) ($_POST['character_guid'] ?? 0);
    $key = (string) ($_POST['_operation'] ?? '');
    $ledger = new OperationLedger();
    $pool = [];
    $paid = false;
    $sending = false;
    $reserved = false;
    $type = 'error';
    $message = 'No se pudo completar el giro.';
    $prize = null;
    $winningIndex = null;
    $retryable = false;

    try {
        $char = $repo->owned($guid, $account);
        $pool = $char ? array_values(array_filter($premios, static fn(array $candidate): bool => (int) $candidate['peso'] > 0 && ($candidate['tipo'] !== 'nivel' || (int) $char['level'] < (int) $candidate['valor']))) : [];

        if (!$config['activa']) {
            $retryable = true;
            $message = 'La ruleta está desactivada. No se cobró nada.';
        } elseif (!$char || (int) $char['online'] !== 0) {
            $retryable = true;
            $message = 'Elige un personaje tuyo que esté desconectado.';
        } elseif (!preg_match('/^[A-Za-z][A-Za-z\-\']{1,11}$/', (string) $char['name'])) {
            $retryable = true;
            $message = 'El nombre de ese personaje no admite envíos.';
        } elseif (!class_exists(\SoapClient::class)) {
            $retryable = true;
            $message = 'La ruleta no está disponible ahora. No se cobró nada.';
        } elseif (!$pool || array_sum(array_column($pool, 'peso')) <= 0) {
            $retryable = true;
            $message = 'No hay premios disponibles para ese personaje. No se cobró nada.';
        } elseif (!($reserved = $ledger->reserve($account, 'roulette_spin', $key, 'Giro; personaje ' . $guid))) {
            $message = 'Este giro ya fue procesado. Actualiza la página antes de volver a intentarlo.';
        } elseif (!($paid = $repo->debit($guid, $account, $costo))) {
            $ledger->finish($account, $key, 'rejected', 'Saldo insuficiente.');
            $retryable = true;
            $message = 'No tienes suficiente oro.';
        } else {
            // El premio lo decide el servidor y el pool se validó antes del cobro.
            $roll = random_int(1, array_sum(array_column($pool, 'peso')));
            foreach ($pool as $index => $candidate) {
                if (($roll -= (int) $candidate['peso']) <= 0) {
                    $prize = $candidate;
                    $winningIndex = (int) $index;
                    break;
                }
            }
            if (!is_array($prize) || $winningIndex === null) {
                throw new RuntimeException('No se pudo seleccionar un premio válido.');
            }

            $detail = 'Personaje ' . $guid . '; premio ' . $prize['nombre'] . '; pagado ' . $costo;
            $ledger->finish($account, $key, 'processing', $detail);
            $soap = new SoapService();
            $name = (string) $char['name'];
            $sending = true;
            if ($prize['tipo'] === 'oro') {
                $soap->execute(sprintf('.send money %s "Ruleta" "Premio" %d', $name, $prize['valor']));
            } elseif ($prize['tipo'] === 'item') {
                $soap->sendItem($name, $prize['valor'], $prize['cant'], 'Ruleta');
            } elseif ($prize['tipo'] === 'nivel') {
                $soap->execute(sprintf('.character level %s %d', $name, $prize['valor']));
            }
            $sending = false;
            $paid = false;
            $type = 'success';
            $message = $prize['tipo'] === 'nada'
                ? 'La ruleta paró en: Sin premio. ¡Suerte la próxima!'
                : '¡Ganaste ' . $prize['nombre'] . '!' . ($prize['tipo'] === 'nivel' ? '' : ' Revisa el correo del juego.');
            $ledger->finish($account, $key, 'completed', $detail);
        }
    } catch (Throwable $error) {
        $type = 'error';
        error_log('[roulette] ' . $error->getMessage());
        $message = 'No se pudo completar el giro.';
        $state = $paid ? 'pending' : 'failed';
        try {
            if ($paid && (!$sending || SoapService::wasNotDelivered($error)) && $repo->refund($guid, $costo, $account)) {
                $message .= ' Se devolvió tu oro.';
                $state = 'refunded';
            } elseif ($paid) {
                $message .= ' No repitas: contacta con un GM.';
            }
            if ($reserved) {
                $ledger->finish($account, $key, $state, 'Ruleta: ' . $state . '; personaje ' . $guid . '; importe ' . $costo);
            }
        } catch (Throwable $secondError) {
            error_log('[roulette:recovery] ' . $secondError->getMessage());
            $message = 'No se pudo completar el giro. No repitas: contacta con un GM.';
        }
    }

    if ($isAjaxRequest) {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: private, no-store, no-cache, must-revalidate, max-age=0');
        $response = [
            'ok' => $type === 'success',
            'message' => $message,
            'retryable' => $retryable,
        ];
        if ($type === 'success' && is_array($prize) && $winningIndex !== null) {
            $response['segments'] = array_map(static fn(array $candidate): array => [
                'name' => (string) $candidate['nombre'],
                'weight' => (int) $candidate['peso'],
            ], $pool);
            $response['winningIndex'] = $winningIndex;
            $response['prizeName'] = (string) $prize['nombre'];
        }
        echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
        exit;
    }

    Flash::set($type, $message);
    Http::redirect('/ruleta');
}

$characters = [];
try {
    $characters = $repo->forAccount($account);
} catch (Throwable $error) {
    error_log('[roulette] ' . $error->getMessage());
}

View::render('roulette/index', [
    'pageTitle' => 'Ruleta',
    'pageStylesheets' => ['/assets/css/roulette.css'],
    'pageScripts' => ['/assets/js/roulette.js'],
    'characters' => $characters,
    'premios' => $premios,
    'configActive' => (bool) $config['activa'],
    'costo' => $costo,
    'flash' => Flash::take(),
    'operationKey' => bin2hex(random_bytes(24)),
]);

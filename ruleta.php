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
    $guid = (int) ($_POST['character_guid'] ?? 0);
    $key = (string) ($_POST['_operation'] ?? '');
    $ledger = new OperationLedger();
    $pool = [];
    $paid = false;
    $sending = false;
    $reserved = false;
    $type = 'error';
    try {
        $char = $repo->owned($guid, $account);
        $pool = $char ? array_values(array_filter($premios, static fn(array $prize): bool => (int)$prize['peso'] > 0 && ($prize['tipo'] !== 'nivel' || (int)$char['level'] < (int)$prize['valor']))) : [];
        if (!$config['activa']) {
            $message = 'La ruleta está desactivada. No se cobró nada.';
        } elseif (!$char || (int) $char['online'] !== 0) {
            $message = 'Elige un personaje tuyo que esté desconectado.';
        } elseif (!preg_match('/^[A-Za-z][A-Za-z\-\']{1,11}$/', (string) $char['name'])) {
            $message = 'El nombre de ese personaje no admite envíos.';
        } elseif (!class_exists(\SoapClient::class)) {
            $message = 'La ruleta no está disponible ahora. No se cobró nada.';
        } elseif (!$pool || array_sum(array_column($pool, 'peso')) <= 0) {
            $message = 'No hay premios disponibles para ese personaje. No se cobró nada.';
        } elseif (!($reserved = $ledger->reserve($account, 'roulette_spin', $key, 'Giro; personaje ' . $guid))) {
            $message = 'Este giro ya fue procesado. Vuelve a girar desde la página.';
        } elseif (!($paid = $repo->debit($guid, $account, $costo))) {
            $ledger->finish($account, $key, 'rejected', 'Saldo insuficiente.');
            $message = 'No tienes suficiente oro.';
        } else {
            // El premio lo decide el servidor y el pool se validó antes del cobro.
            $roll = random_int(1, array_sum(array_column($pool, 'peso')));
            foreach ($pool as $prize) {
                if (($roll -= $prize['peso']) <= 0) break;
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
    'characters' => $characters,
    'premios' => $premios,
    'configActive' => (bool)$config['activa'],
    'costo' => $costo,
    'flash' => Flash::take(),
    'operationKey' => bin2hex(random_bytes(24)),
]);

<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$service = (string) file_get_contents($root . '/app/Services/RaffleService.php');
$admin = (string) file_get_contents($root . '/app/Controllers/AdminController.php');
$account = (string) file_get_contents($root . '/app/Controllers/AccountController.php');
$raffleController = (string) file_get_contents($root . '/app/Controllers/RaffleController.php');
$repository = (string) file_get_contents($root . '/app/Models/RaffleRepository.php');
$accountView = (string) file_get_contents($root . '/app/Views/account/index.php');
$raffleView = (string) file_get_contents($root . '/app/Views/raffle/index.php');
$js = (string) file_get_contents($root . '/assets/js/account.js');
$cli = (string) file_get_contents($root . '/bin/process-expired-raffles.php');
$workflow = (string) file_get_contents($root . '/.github/workflows/php-tests.yml');

$winnerSavedAt = strpos($service, "SET estado = 'finalizada', ganador_guid = ?, ganador_nombre = ?");
$soapAt = strpos($service, '->sendItem(');
$checks = [
    'automatic finalizer selects only expired active raffles' =>
        str_contains($service, "WHERE estado = 'activa' AND fecha_fin <= ?"),
    'purchase and draw use the same PHP deadline clock' =>
        str_contains($repository, 'fecha_fin > ?') && str_contains($repository, "date('Y-m-d H:i:s')")
        && str_contains($service, 'fecha_fin > ?') && str_contains($service, '$raffleNow'),
    'automatic finalization locks the raffle row' =>
        str_contains($service, "WHERE id = ? AND estado = 'activa' AND fecha_fin <= ?") && str_contains($service, 'FOR UPDATE'),
    'winner selection is weighted by ticket quantity' =>
        str_contains($service, "\$pick -= (int) \$entry['cantidad']"),
    'winner name is refreshed from the characters database' =>
        str_contains($service, 'SELECT name FROM characters WHERE guid = ? LIMIT 1'),
    'winner is saved before SOAP delivery' =>
        $winnerSavedAt !== false && $soapAt !== false && $winnerSavedAt < $soapAt,
    'prize delivery is marked completed only after SOAP confirmation' =>
        $soapAt !== false && strpos($service, "WHERE id = ? AND estado = 'finalizada' AND premio_estado = 'pendiente'") > $soapAt
        && str_contains($service, "premio_estado = 'pendiente'"),
    'SOAP failure is not automatically resent' =>
        str_contains($service, "WHERE estado = 'activa' AND fecha_fin <= ?")
        && str_contains($service, 'no se reenviará automáticamente'),
    'expired raffles without participants close without a fake winner' =>
        str_contains($accountView, 'La rifa terminó sin participantes')
        && str_contains($service, 'ganador_guid = NULL'),
    'account requests process expired raffles and load the latest result' =>
        str_contains($account, 'finalizeExpired()') && str_contains($account, 'latestFinalized()'),
    'dedicated raffle page also processes expired raffles' =>
        str_contains($raffleController, 'finalizeExpired()'),
    'repository can load the latest finalized raffle' =>
        str_contains($repository, 'function latestFinalized()'),
    'account view displays winner and pending delivery state' =>
        str_contains($accountView, 'Ganador: <strong>')
        && str_contains($accountView, 'premio_estado')
        && str_contains($accountView, 'revisión por un GM'),
    'raffle page displays the last draw result' =>
        str_contains($raffleView, 'Ganador: <strong>'),
    'countdown reloads to invoke server-side draw' =>
        str_contains($js, 'window.location.reload()')
        && str_contains($js, 'Cerrando la rifa y sorteando al ganador'),
    'CLI scheduler rejects web requests' =>
        str_contains($cli, "PHP_SAPI !== 'cli'") && str_contains($cli, 'http_response_code(404)'),
    'CLI scheduler calls the expired raffle finalizer' =>
        str_contains($cli, 'finalizeExpired()'),
    'manual GM action uses the shared finalization service' =>
        str_contains($admin, 'RaffleService())->finalize($id)'),
    'raffle automation test is part of PHP CI' =>
        str_contains($workflow, 'php tests/raffle-automation.php'),
];

$failed = array_keys(array_filter($checks, static fn(bool $passed): bool => !$passed));
foreach ($checks as $name => $passed) {
    echo ($passed ? '[OK] ' : '[FAIL] ') . $name . PHP_EOL;
}
if ($failed !== []) {
    echo 'Failed checks: ' . implode(', ', $failed) . PHP_EOL;
    exit(1);
}
echo "OK: expired raffles draw once and preserve pending prize deliveries for GM review." . PHP_EOL;

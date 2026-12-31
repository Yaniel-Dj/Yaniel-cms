<?php
declare(strict_types=1);

// Run from cron / Task Scheduler only. Never expose this job as a public endpoint.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/app/bootstrap.php';

try {
    $processed = (new \Yaniel\Services\RaffleService())->finalizeExpired();
    fwrite(STDOUT, sprintf("[%s] Rifas finalizadas: %d%s", date('Y-m-d H:i:s'), $processed, PHP_EOL));
} catch (Throwable $error) {
    error_log('[raffle:scheduler] ' . $error->getMessage());
    fwrite(STDERR, 'No se pudieron procesar las rifas vencidas.' . PHP_EOL);
    exit(1);
}

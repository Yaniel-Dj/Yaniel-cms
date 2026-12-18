<?php
declare(strict_types=1);
namespace Yaniel\Services;
use Yaniel\Core\Env;
final class GameStatusService
{
    public function online(): bool
    {
        $host = Env::get('GAME_HOST', '127.0.0.1') ?? '127.0.0.1';
        $port = (int) Env::get('GAME_PORT', '8085');
        $timeout = max(1, min(3, (int) Env::get('GAME_TIMEOUT', '1')));
        $socket = @fsockopen($host, $port, $errno, $error, $timeout);
        if (!$socket) return false;
        fclose($socket);
        return true;
    }

    public function uptimeSeconds(): int
    {
        try {
            $row = \Yaniel\Core\Database::connection('auth')->query('SELECT starttime FROM uptime ORDER BY starttime DESC LIMIT 1')->fetch();
            if (!$row || (int) $row['starttime'] <= 0) return 0;
            return max(0, time() - (int) $row['starttime']);
        } catch (\Throwable $exception) { error_log('[uptime] ' . $exception->getMessage()); return 0; }
    }

    /**
     * Conserva una fecha límite compartida para que recargar la web no reinicie
     * el contador. En los esquemas WotLK compatibles, el worldstate 3801 vale 0 durante la batalla.
     */
    public function wintergraspStatus(): ?array
    {
        try {
            $statement = \Yaniel\Core\Database::connection('characters')->prepare(
                'SELECT entry, value FROM worldstates WHERE entry IN (?, ?)'
            );
            $statement->execute([3781, 3801]);
            $states = [];
            foreach ($statement->fetchAll() as $row) $states[(int) $row['entry']] = (int) $row['value'];
            if (!array_key_exists(3781, $states)) return null;

            $now = time();
            $rawSeconds = max(0, (int) ceil(max(0, $states[3781]) / 1000));
            $inBattle = ((int) ($states[3801] ?? 1)) === 0;
            $phase = $inBattle ? 1 : 0;

            $directory = dirname(__DIR__, 2) . '/storage/cache';
            if (!is_dir($directory)) @mkdir($directory, 0775, true);
            $cacheFile = $directory . '/wintergrasp-clock.json';
            $lock = @fopen($cacheFile . '.lock', 'c');
            if (!$lock) return ['available'=>true,'remainingSeconds'=>$rawSeconds,'inBattle'=>$inBattle,'observedAt'=>$now];

            try {
                if (!flock($lock, LOCK_EX)) return ['available'=>true,'remainingSeconds'=>$rawSeconds,'inBattle'=>$inBattle,'observedAt'=>$now];
                $cached = json_decode((string) @file_get_contents($cacheFile), true);
                $valid = is_array($cached) && isset($cached['phase'], $cached['deadline'])
                    && (int) $cached['phase'] === $phase && is_numeric($cached['deadline']);

                if (!$valid) {
                    $deadline = $now + $rawSeconds;
                } else {
                    $deadline = (int) $cached['deadline'];
                    $cachedRemaining = max(0, $deadline - $now);
                    // worldstates puede conservar el último valor guardado por el core.
                    // No se reinicia el reloj al recargar: solo se resincroniza ante un
                    // cambio claro del valor persistido o un cambio de fase.
                    if ($deadline > $now && $rawSeconds > 0
                        && ($rawSeconds < $cachedRemaining - 30 || $rawSeconds > $cachedRemaining + 300)) {
                        $deadline = $now + $rawSeconds;
                    }
                }

                $payload = json_encode(['phase'=>$phase,'deadline'=>$deadline,'updatedAt'=>$now], JSON_UNESCAPED_SLASHES);
                if ($payload !== false) @file_put_contents($cacheFile, $payload, LOCK_EX);
                return ['available'=>true,'remainingSeconds'=>max(0, $deadline - $now),'inBattle'=>$inBattle,'observedAt'=>$now];
            } finally {
                flock($lock, LOCK_UN);
                fclose($lock);
            }
        } catch (\Throwable $exception) {
            error_log('[wintergrasp] ' . $exception->getMessage());
            return null;
        }
    }
}

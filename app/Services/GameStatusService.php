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

        if (!$socket) {
            return false;
        }

        fclose($socket);
        return true;
    }

    public function uptimeSeconds(): int
    {
        try {
            $row = \Yaniel\Core\Database::connection('auth')
                ->query('SELECT starttime FROM uptime ORDER BY starttime DESC LIMIT 1')
                ->fetch();

            if (!$row || (int) $row['starttime'] <= 0) {
                return 0;
            }

            return max(0, time() - (int) $row['starttime']);
        } catch (\Throwable $exception) {
            error_log('[uptime] ' . $exception->getMessage());
            return 0;
        }
    }

    /**
     * Returns Wintergrasp's current phase and remaining time from AzerothCore.
     * WORLD_STATE_BATTLEFIELD_WG_CLOCK (3781) is stored in milliseconds;
     * WORLD_STATE_BATTLEFIELD_WG_ACTIVE (3801) indicates whether the battle is running.
     */
    public function wintergraspStatus(): ?array
    {
        try {
            $statement = \Yaniel\Core\Database::connection('world')->prepare(
                'SELECT entry, value FROM worldstates WHERE entry IN (?, ?)'
            );
            $statement->execute([3781, 3801]);

            $states = [];
            foreach ($statement->fetchAll() as $row) {
                $states[(int) $row['entry']] = (int) $row['value'];
            }

            // The timer may be absent before the core initializes Wintergrasp.
            if (!array_key_exists(3781, $states)) {
                return null;
            }

            return [
                'available' => true,
                'remainingSeconds' => max(0, (int) ceil(max(0, $states[3781]) / 1000)),
                'inBattle' => ((int) ($states[3801] ?? 0)) === 1,
                'observedAt' => time(),
            ];
        } catch (\Throwable $exception) {
            error_log('[wintergrasp] ' . $exception->getMessage());
            return null;
        }
    }
}

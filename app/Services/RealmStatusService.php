<?php
declare(strict_types=1);

namespace Yaniel\\Services;

use Yaniel\\Core\\Env;

/**
 * Persists lightweight realm population samples outside the public web root.
 * Peaks are measured from the first recorded sample (trackingSince).
 */
final class RealmStatusService
{
    public function record(array $factions, bool $online, ?string $realmName = null): array
    {
        $alliance = $online ? max(0, (int)($factions['alliance_online'] ?? 0)) : 0;
        $horde = $online ? max(0, (int)($factions['horde_online'] ?? 0)) : 0;
        $total = $alliance + $horde;
        $now = time();
        $path = dirname(__DIR__, 2) . '/storage/cache/realm-status.json';
        $directory = dirname($path);
        if (!is_dir($directory)) @mkdir($directory, 0775, true);

        $trackingSince = $now;
        $peak24h = $total;
        $allTimePeak = $total;
        $lock = @fopen($path . '.lock', 'c');

        if ($lock) {
            try {
                if (flock($lock, LOCK_EX)) {
                    $data = json_decode((string)@file_get_contents($path), true);
                    if (!is_array($data)) $data = [];
                    $trackingSince = max(1, (int)($data['trackingSince'] ?? $now));
                    $allTimePeak = max($total, (int)($data['allTimePeak'] ?? 0));
                    $samples = is_array($data['samples'] ?? null) ? $data['samples'] : [];
                    $samples[] = ['at' => $now, 'total' => $total];
                    $cutoff = $now - 86400;
                    $samples = array_values(array_filter($samples, static function ($sample) use ($cutoff): bool {
                        return is_array($sample)
                            && (int)($sample['at'] ?? 0) >= $cutoff
                            && (int)($sample['total'] ?? 0) >= 0;
                    }));
                    foreach ($samples as $sample) {
                        $peak24h = max($peak24h, (int)$sample['total']);
                    }
                    $payload = json_encode([
                        'trackingSince' => $trackingSince,
                        'allTimePeak' => $allTimePeak,
                        'samples' => $samples,
                    ], JSON_UNESCAPED_SLASHES);
                    if ($payload !== false) {
                        @file_put_contents($path, $payload, LOCK_EX);
                    }
                }
            } finally {
                flock($lock, LOCK_UN);
                fclose($lock);
            }
        }

        $sum = $alliance + $horde;
        // Keep a perfectly balanced bar when the realm has no online players.
        $alliancePercent = $sum > 0 ? ($alliance / $sum) * 100 : 50.0;
        $hordePercent = 100.0 - $alliancePercent;

        return [
            'realmName' => trim($realmName ?? '') !== '' ? trim($realmName) : 'EverDawn',
            'online' => $online,
            'total' => $total,
            'alliance' => $alliance,
            'horde' => $horde,
            'alliancePercent' => $alliancePercent,
            'hordePercent' => $hordePercent,
            'peak24h' => $peak24h,
            'allTimePeak' => $allTimePeak,
            'trackingSince' => date('M j, Y', $trackingSince),
        ];
    }
}

<?php
declare(strict_types=1);

namespace Yaniel\Services;

use Throwable;
use Yaniel\Core\Database;
use Yaniel\Models\AccountRepository;

/**
 * GM ranks are detected from the emulator. Normal accounts default to Player;
 * only a level-4 GM can manually assign VIP or UltraVIP in the GM panel.
 */
final class SocialRank
{
    private const IMAGES = [
        'administrator' => '/assets/images/social-ranks/administrador-brillos.gif',
        'gm-1' => '/assets/images/social-ranks/gm-nivel-1-brillos.gif',
        'gm-2' => '/assets/images/social-ranks/gm-nivel-2-brillos.gif',
        'gm-3' => '/assets/images/social-ranks/gm-nivel-3-brillos.gif',
        'player' => '/assets/images/social-ranks/jugador-brillos.gif',
        'vip' => '/assets/images/social-ranks/vip-brillos.gif',
        'ultravip' => '/assets/images/social-ranks/ultravip-brillos.gif',
    ];

    public static function forAccount(int $id): array
    {
        $gmLevel = 0;
        try {
            $gmLevel = (new AccountRepository())->gmLevel($id);
        } catch (Throwable $error) {
            error_log('[social-rank:gm] ' . $error->getMessage());
        }

        return self::fromResolvedData($gmLevel, self::storedKey($id));
    }

    /**
     * Resolve rank presentation from already-loaded account data.
     * Used by forum pages to avoid querying auth/shop once per author.
     */
    public static function fromResolvedData(int $gmLevel, string $storedKey): array
    {
        if ($gmLevel >= 4) return self::make('administrator', 'ADMINISTRADOR');
        if ($gmLevel === 3) return self::make('gm-3', 'GM NIVEL 3');
        if ($gmLevel === 2) return self::make('gm-2', 'GM NIVEL 2');
        if ($gmLevel === 1) return self::make('gm-1', 'GM NIVEL 1');

        $key = in_array($storedKey, ['player', 'vip', 'ultravip'], true) ? $storedKey : 'player';
        return self::make($key, match ($key) {
            'vip' => 'VIP',
            'ultravip' => 'ULTRAVIP',
            default => 'JUGADOR',
        });
    }

    /** Load manually assigned ranks for a set of accounts with one shop query. */
    public static function storedKeysFor(array $accountIds): array
    {
        $ids = array_values(array_unique(array_filter(
            array_map('intval', $accountIds),
            static fn(int $id): bool => $id > 0
        )));
        if ($ids === []) return [];

        try {
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $query = Database::connection('shop')->prepare(
                'SELECT account_id, rank_key FROM web_account_social_profiles WHERE account_id IN (' . $placeholders . ')'
            );
            $query->execute($ids);
            $result = [];
            foreach ($query->fetchAll() as $row) {
                $key = (string) ($row['rank_key'] ?? 'player');
                $result[(int) $row['account_id']] = in_array($key, ['player', 'vip', 'ultravip'], true) ? $key : 'player';
            }
            return $result;
        } catch (Throwable $error) {
            error_log('[social-rank:profiles-bulk] ' . $error->getMessage());
            return [];
        }
    }

    /** Returns the manually assigned social rank; unknown/missing values default to Player. */
    public static function storedKey(int $id): string
    {
        if ($id <= 0) return 'player';
        try {
            $query = Database::connection('shop')->prepare(
                'SELECT rank_key FROM web_account_social_profiles WHERE account_id = ? LIMIT 1'
            );
            $query->execute([$id]);
            $key = (string) ($query->fetchColumn() ?: 'player');
            return in_array($key, ['player', 'vip', 'ultravip'], true) ? $key : 'player';
        } catch (Throwable $error) {
            error_log('[social-rank:profile] ' . $error->getMessage());
            return 'player';
        }
    }

    /** Only called from the GM panel, which is protected by Guard::admin() (GM level 4). */
    public static function assign(int $accountId, string $key): void
    {
        if ($accountId <= 0 || !in_array($key, ['player', 'vip', 'ultravip'], true)) {
            throw new \InvalidArgumentException('El rango social seleccionado no es válido.');
        }

        $account = Database::connection('auth')->prepare('SELECT id FROM account WHERE id = ? LIMIT 1');
        $account->execute([$accountId]);
        if (!$account->fetchColumn()) {
            throw new \RuntimeException('La cuenta seleccionada no existe.');
        }

        $query = Database::connection('shop')->prepare(
            'INSERT INTO web_account_social_profiles (account_id, rank_key) VALUES (?, ?)
             ON DUPLICATE KEY UPDATE rank_key = VALUES(rank_key)'
        );
        $query->execute([$accountId, $key]);
    }

    private static function make(string $key, string $label): array
    {
        return [
            'key' => $key,
            'label' => $label,
            'class' => 'yaniel-rank yaniel-rank--' . $key,
            'image' => self::IMAGES[$key] ?? self::IMAGES['player'],
        ];
    }
}

<?php
declare(strict_types=1);

namespace Yaniel\\Services;

use Throwable;
use Yaniel\\Core\\Database;
use Yaniel\\Models\\AccountRepository;

/**
 * Resolves the visible community badge for an account.
 * GM permissions always take precedence over shop/social ranks.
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

        // AzerothCore administrator is GM level 4. Do not lower this threshold.
        if ($gmLevel >= 4) {
            return self::make('administrator', 'ADMINISTRADOR');
        }
        if ($gmLevel === 3) {
            return self::make('gm-3', 'GM NIVEL 3');
        }
        if ($gmLevel === 2) {
            return self::make('gm-2', 'GM NIVEL 2');
        }
        if ($gmLevel === 1) {
            return self::make('gm-1', 'GM NIVEL 1');
        }

        try {
            $query = Database::connection('shop')->prepare(
                'SELECT rank_key FROM web_account_social_profiles WHERE account_id = ? LIMIT 1'
            );
            $query->execute([$id]);
            $key = (string) ($query->fetchColumn() ?: 'player');

            if ($key === 'vip') {
                return self::make('vip', 'VIP');
            }
            if ($key === 'ultravip') {
                return self::make('ultravip', 'ULTRAVIP');
            }
        } catch (Throwable $error) {
            error_log('[social-rank:profile] ' . $error->getMessage());
        }

        return self::make('player', 'JUGADOR');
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

<?php
declare(strict_types=1);
namespace Yaniel\Controllers;

use Throwable;
use Yaniel\Core\{Flash,JsonCache,View};
use Yaniel\Models\{CharacterRepository,ContentRepository};
use Yaniel\Services\GameStatusService;

final class HomeController
{
    public function index(): void
    {
        // The home page is shared by all visitors. Cache its public data briefly
        // so each request does not repeat character, uptime, worldstate and socket checks.
        $homeData = JsonCache::remember('homepage-v1-es', 10, static function (): array {
            $factions = ['alliance_total'=>0,'horde_total'=>0,'alliance_online'=>0,'horde_online'=>0];
            $load = static function (string $context, callable $callback, mixed $fallback): mixed {
                try {
                    return $callback();
                } catch (Throwable $error) {
                    error_log('[home:' . $context . '] ' . $error->getMessage());
                    return $fallback;
                }
            };

            $repo = new CharacterRepository();
            $botAccountIds = array_values(array_filter(
                array_map('intval', preg_split('/\s*,\s*/', (string) \Yaniel\Core\Env::get('GAME_BOT_ACCOUNT_IDS', '')) ?: []),
                static fn(int $id): bool => $id > 0
            ));
            $factions = $load('factions', static fn() => $repo->factionCounts($botAccountIds), $factions);
            $newest = $load('newest', static fn() => $repo->newest(8), []);
            $news = $load('news', static fn() => (new ContentRepository())->all('noticias', 'es'), []);

            $gameStatus = new GameStatusService();
            $uptime = $gameStatus->uptimeSeconds();
            $wintergrasp = $gameStatus->wintergraspStatus();
            $online = $gameStatus->online();
            $realmStatus = (new \Yaniel\Services\RealmStatusService())->record(
                $factions,
                $online,
                (string) \Yaniel\Core\Env::get('REALM_NAME', 'EverDawn')
            );

            return [
                'factions' => $factions,
                'newest' => $newest,
                'news' => $news,
                'uptime' => $uptime,
                'wintergrasp' => $wintergrasp,
                'online' => $online,
                'realmStatus' => $realmStatus,
                'cachedAt' => time(),
            ];
        });

        $factions = is_array($homeData['factions'] ?? null)
            ? $homeData['factions']
            : ['alliance_total'=>0,'horde_total'=>0,'alliance_online'=>0,'horde_online'=>0];
        $newest = is_array($homeData['newest'] ?? null) ? $homeData['newest'] : [];
        $news = is_array($homeData['news'] ?? null) ? $homeData['news'] : [];
        $uptime = max(0, (int) ($homeData['uptime'] ?? 0));
        $online = (bool) ($homeData['online'] ?? false);
        $wintergrasp = is_array($homeData['wintergrasp'] ?? null) ? $homeData['wintergrasp'] : null;
        $realmStatus = is_array($homeData['realmStatus'] ?? null) ? $homeData['realmStatus'] : [];

        // Keep the countdown moving while the shared snapshot is reused.
        if ($wintergrasp !== null) {
            $snapshotAge = max(0, time() - (int) ($homeData['cachedAt'] ?? time()));
            $wintergrasp['remainingSeconds'] = max(0, (int) ($wintergrasp['remainingSeconds'] ?? 0) - $snapshotAge);
            $wintergrasp['observedAt'] = time();
        }

        View::render('home/index', [
            'pageTitle' => 'Inicio',
            'pageStylesheets' => ['/assets/css/home-dashboard.css'],
            'factions' => $factions,
            'newest' => $newest,
            'news' => array_slice($news, 0, 3),
            'serverOnline' => $online,
            'realmStatus' => $realmStatus,
            'uptime' => $uptime,
            'wintergrasp' => $wintergrasp,
            'flash' => Flash::take(),
            'lang' => 'es',
        ]);
    }
}

<?php
declare(strict_types=1);

namespace Yaniel\Controllers;

use Throwable;
use Yaniel\Core\View;
use Yaniel\Models\AchievementsRepository;
use Yaniel\Support\ArmoryPresenter;

final class AchievementsController
{
    private const PER_PAGE = 25;
    private const DETAIL_PER_PAGE = 50;

    public function index(): void
    {
        $repository = new AchievementsRepository();
        $source = $repository->sourceInfo();
        $guid = max(0, (int) ($_GET['guid'] ?? 0));
        $page = max(1, (int) ($_GET['page'] ?? 1));

        if ($guid > 0) {
            $this->showCharacterAchievements($repository, $source, $guid, $page);
            return;
        }

        $search = trim((string) ($_GET['search'] ?? ''));
        $search = function_exists('mb_substr') ? mb_substr($search, 0, 60, 'UTF-8') : substr($search, 0, 60);
        $class = max(0, (int) ($_GET['class'] ?? 0));
        if (!in_array($class, [0, 1, 2, 3, 4, 5, 6, 7, 8, 9, 11], true)) {
            $class = 0;
        }
        $faction = (string) ($_GET['faction'] ?? '');
        if (!in_array($faction, ['', 'alliance', 'horde'], true)) {
            $faction = '';
        }

        $summary = ['characters' => 0, 'points' => 0, 'completions' => 0];
        $rows = [];
        $top = [];
        $total = 0;
        $pages = 1;
        $error = '';

        if (!empty($source['available'])) {
            try {
                $summary = $repository->summary();
                $total = $repository->countLeaderboard($search, $class, $faction);
                $pages = max(1, (int) ceil($total / self::PER_PAGE));
                $page = min($page, $pages);
                $rows = $repository->leaderboard($search, $class, $faction, self::PER_PAGE, ($page - 1) * self::PER_PAGE);
                $top = $repository->leaderboard('', 0, '', 3, 0);
            } catch (Throwable $exception) {
                error_log('[achievements] ' . $exception->getMessage());
                $error = 'No se pudo consultar el ranking. Revisa los permisos de lectura de characters y world y la estructura de las tablas de logros.';
                $summary = ['characters' => 0, 'points' => 0, 'completions' => 0];
                $rows = [];
                $top = [];
                $total = 0;
                $pages = 1;
                $page = 1;
            }
        } else {
            $error = (string) ($source['message'] ?? 'No se encontró una fuente de puntos de logros.');
        }

        $query = [];
        if ($search !== '') {
            $query['search'] = $search;
        }
        if ($class > 0) {
            $query['class'] = $class;
        }
        if ($faction !== '') {
            $query['faction'] = $faction;
        }

        $classes = [];
        foreach ([1, 2, 3, 4, 5, 6, 7, 8, 9, 11] as $id) {
            $classes[$id] = ArmoryPresenter::className($id);
        }

        View::render('achievements/index', [
            'pageTitle' => 'Logros del reino',
            'pageStylesheets' => ['/assets/css/achievements.css'],
            'summary' => $summary,
            'characters' => $rows,
            'topCharacters' => $top,
            'search' => $search,
            'classFilter' => $class,
            'factionFilter' => $faction,
            'currentPage' => $page,
            'totalPages' => $pages,
            'totalCharacters' => $total,
            'query' => $query,
            'sourceInfo' => $source,
            'error' => $error,
            'classes' => $classes,
            'selectedCharacter' => null,
            'earnedAchievements' => [],
            'detailSummary' => [],
            'detailCurrentPage' => 1,
            'detailTotalPages' => 1,
            'detailTotal' => 0,
            'missingAchievementNames' => 0,
        ]);
    }

    private function showCharacterAchievements(AchievementsRepository $repository, array $source, int $guid, int $page): void
    {
        $selectedCharacter = null;
        $earnedAchievements = [];
        $detailSummary = ['achievement_count' => 0, 'mapped_achievement_count' => 0, 'total_points' => 0];
        $detailTotal = 0;
        $detailPages = 1;
        $missingAchievementNames = 0;
        $error = '';

        try {
            $selectedCharacter = $repository->findCharacter($guid);
            if ($selectedCharacter === null) {
                $error = 'No se encontró ese personaje en la base de datos del reino.';
            } elseif (empty($source['available'])) {
                $error = (string) ($source['message'] ?? 'No se pudo localizar el catálogo de puntos de logros.');
            } else {
                $detailSummary = $repository->characterSummary($guid);
                $detailTotal = $repository->characterAchievementCount($guid);
                $detailPages = max(1, (int) ceil($detailTotal / self::DETAIL_PER_PAGE));
                $page = min($page, $detailPages);
                $earnedAchievements = $repository->characterAchievements(
                    $guid,
                    self::DETAIL_PER_PAGE,
                    ($page - 1) * self::DETAIL_PER_PAGE
                );
                foreach ($earnedAchievements as $achievement) {
                    if (empty($achievement['name_available'])) {
                        $missingAchievementNames++;
                    }
                }
            }
        } catch (Throwable $exception) {
            error_log('[achievements:character] ' . $exception->getMessage());
            $error = 'No se pudieron consultar los logros de este personaje. Revisa las conexiones y las tablas character_achievement y achievement.';
            $earnedAchievements = [];
        }

        View::render('achievements/index', [
            'pageTitle' => $selectedCharacter !== null ? 'Logros de ' . (string) $selectedCharacter['name'] : 'Logros del personaje',
            'pageStylesheets' => ['/assets/css/achievements.css'],
            'summary' => ['characters' => 0, 'points' => 0, 'completions' => 0],
            'characters' => [],
            'topCharacters' => [],
            'search' => '',
            'classFilter' => 0,
            'factionFilter' => '',
            'currentPage' => 1,
            'totalPages' => 1,
            'totalCharacters' => 0,
            'query' => [],
            'sourceInfo' => $source,
            'error' => $error,
            'classes' => [],
            'selectedCharacter' => $selectedCharacter,
            'earnedAchievements' => $earnedAchievements,
            'detailSummary' => $detailSummary,
            'detailCurrentPage' => $page,
            'detailTotalPages' => $detailPages,
            'detailTotal' => $detailTotal,
            'missingAchievementNames' => $missingAchievementNames,
        ]);
    }
}

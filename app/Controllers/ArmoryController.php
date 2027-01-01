<?php
declare(strict_types=1);

namespace Yaniel\Controllers;

use Throwable;
use Yaniel\Core\Database;
use Yaniel\Core\View;
use Yaniel\Models\ArmoryRepository;
use Yaniel\Support\ArmoryTalentPresenter;

/** HTTP/controller layer for the public character armory. */
final class ArmoryController
{
    public function index(): void
    {
        $search = trim((string) ($_GET['search'] ?? ''));
        if (function_exists('mb_substr')) {
            $search = mb_substr($search, 0, 60, 'UTF-8');
        } else {
            $search = substr($search, 0, 60);
        }

        $guid = max(0, (int) ($_GET['guid'] ?? 0));
        $tab = (string) ($_GET['tab'] ?? 'equipo');
        if (!in_array($tab, ['equipo', 'stats', 'reputacion', 'talentos', 'monturas', 'mascotas'], true)) {
            $tab = 'equipo';
        }

        $repository = new ArmoryRepository();
        $results = [];
        $character = null;
        $error = '';
        $mountCollection = ['items' => [], 'counts' => ['total' => 0, 'owned' => 0, 'missing' => 0, 'percent' => 0]];
        $mountError = '';
        $characterStats = null;
        $statsError = '';
        $petCollection = ['items' => [], 'counts' => ['total' => 0, 'owned' => 0, 'missing' => 0, 'percent' => 0]];
        $petError = '';
        $talentBuilds = ArmoryTalentPresenter::empty();
        $talentError = '';

        try {
            // Search results are needed only on the directory view. Re-querying the
            // directory while a character is selected adds load and can fail even
            // though the requested character record is available.
            if ($guid <= 0) {
                $results = $this->withConnectionRetry(fn(): array => $repository->searchPublic($search, 100));
            }
            if ($guid > 0) {
                $character = $this->withConnectionRetry(fn(): ?array => $repository->findPublicByGuid($guid, $tab === 'equipo', $tab === 'reputacion'));
                if ($character === null) {
                    $error = 'No se encontró el personaje solicitado.';
                } elseif ($tab === 'talentos') {
                    try {
                        $talentBuilds = $this->withConnectionRetry(fn(): array => $repository->findTalentBuilds($guid, (int) $character['class']));
                    } catch (Throwable $talentException) {
                        error_log('[armory:talents] ' . $talentException->getMessage());
                        if (Database::isConnectionFailure($talentException)) {
                            throw $talentException;
                        }
                        $talentError = 'No se pudieron cargar los talentos. Inténtalo de nuevo.';
                    }
                } elseif ($tab === 'stats') {
                    try {
                        $characterStats = $this->withConnectionRetry(fn(): ?array => $repository->findCharacterStats($guid));
                    } catch (Throwable $statsException) {
                        error_log('[armory:stats] ' . $statsException->getMessage());
                        if (Database::isConnectionFailure($statsException)) {
                            throw $statsException;
                        }
                        $statsError = 'No se pudieron cargar las estadísticas. Inténtalo de nuevo.';
                    }
                } elseif ($tab === 'monturas') {
                    try {
                        $mountCollection = $this->withConnectionRetry(fn(): array => $repository->findMountCollection($guid));
                    } catch (Throwable $mountException) {
                        error_log('[armory:mounts] ' . $mountException->getMessage());
                        if (Database::isConnectionFailure($mountException)) {
                            throw $mountException;
                        }
                        $mountError = 'No se pudieron cargar las monturas. Inténtalo de nuevo.';
                    }
                } elseif ($tab === 'mascotas') {
                    try {
                        $petCollection = $this->withConnectionRetry(fn(): array => $repository->findPetCollection($guid));
                    } catch (Throwable $petException) {
                        error_log('[armory:pets] ' . $petException->getMessage());
                        if (Database::isConnectionFailure($petException)) {
                            throw $petException;
                        }
                        $petError = 'No se pudieron cargar las mascotas. Inténtalo de nuevo.';
                    }
                }
            }
        } catch (Throwable $exception) {
            error_log('[armory] ' . $exception->getMessage());
            if (Database::isConnectionFailure($exception)) {
                throw $exception;
            }
            $error = 'No se pudieron cargar los datos de la armería. Inténtalo de nuevo.';
        }

        $pageScripts = [];
        if ($character !== null && in_array($tab, ['monturas', 'mascotas'], true)) {
            $pageScripts = ['/assets/js/armory-mounts.js'];
        } elseif ($character !== null && $tab === 'equipo') {
            $pageScripts = [
                '/js/three.min.js',
                '/js/GLTFLoader.js',
                '/js/OrbitControls.js',
                '/assets/js/armory-viewer.js',
            ];
        } elseif ($character !== null && $tab === 'talentos') {
            $pageScripts = ['/assets/js/armory-interactions.js'];
        }

        $pageStylesheets = ['/assets/css/armory.css'];
        if (in_array($tab, ['monturas', 'mascotas'], true)) {
            $pageStylesheets[] = '/assets/css/armory-mounts.css';
        }

        View::render('armory/index', [
            'pageTitle' => 'Armería',
            'pageStylesheets' => $pageStylesheets,
            'pageScripts' => $pageScripts,
            'character' => $character,
            'results' => $results,
            'search' => $search,
            'characterGuid' => $guid,
            'tab' => $tab,
            'error' => $error,
            'mountCollection' => $mountCollection,
            'characterStats' => $characterStats,
            'statsError' => $statsError,
            'mountError' => $mountError,
            'petCollection' => $petCollection,
            'petError' => $petError,
            'talentBuilds' => $talentBuilds,
            'talentError' => $talentError,
        ]);
    }

    /**
     * Retry one time only when MySQL reports a connection-level failure.
     * Reopen all database handles because a character lookup may already have
     * opened both the characters and world connections in this request.
     */
    private function withConnectionRetry(callable $operation): mixed
    {
        try {
            return $operation();
        } catch (Throwable $exception) {
            if (!Database::isConnectionFailure($exception)) {
                throw $exception;
            }

            error_log('[armory:db-retry] Conexión temporal perdida; se reinician las conexiones y se reintenta una vez. ' . $exception->getMessage());
            Database::closeAll();

            return $operation();
        }
    }

}

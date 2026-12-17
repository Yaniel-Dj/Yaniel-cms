<?php
declare(strict_types=1);

namespace Yaniel\Controllers;

use Throwable;
use Yaniel\Core\View;
use Yaniel\Models\ArmoryRepository;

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
        if (!in_array($tab, ['equipo', 'stats', 'reputacion'], true)) {
            $tab = 'equipo';
        }

        $repository = new ArmoryRepository();
        $results = [];
        $character = null;
        $error = '';

        try {
            // Keep the search/list query independent from the selected character query.
            $results = $repository->searchPublic($search, 100);
            if ($guid > 0) {
                $character = $repository->findPublicByGuid($guid);
                if ($character === null) {
                    $error = 'No se encontró el personaje solicitado.';
                }
            }
        } catch (Throwable $exception) {
            error_log('[armory] ' . $exception->getMessage());
            $error = 'No se pudo consultar la armería. Comprueba las conexiones de personajes y mundo.';
        }

        $pageScripts = [];
        if ($character !== null && $tab === 'equipo') {
            $pageScripts = [
                '/js/three.min.js',
                '/js/GLTFLoader.js',
                '/js/OrbitControls.js',
                '/assets/js/armory-viewer.js',
            ];
        }

        View::render('armory/index', [
            'pageTitle' => 'Armería',
            'pageStylesheets' => ['/assets/css/armory.css'],
            'pageScripts' => $pageScripts,
            'character' => $character,
            'results' => $results,
            'search' => $search,
            'characterGuid' => $guid,
            'tab' => $tab,
            'error' => $error,
        ]);
    }
}

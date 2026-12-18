<?php
declare(strict_types=1);

namespace Yaniel\Controllers;

use Throwable;
use Yaniel\Core\{Flash, Translator, View};
use Yaniel\Models\ProfessionRepository;

final class ProfessionsController
{
    public function index(): void
    {
        $lang = Translator::lang();
        $isEnglish = $lang === 'en';
        $catalog = ProfessionRepository::catalog($lang);
        $repository = new ProfessionRepository();

        $professionId = isset($_GET['profesion']) && ctype_digit((string) $_GET['profesion'])
            ? (int) $_GET['profesion']
            : null;
        if ($professionId !== null && !isset($catalog[$professionId])) $professionId = null;

        $type = (string) ($_GET['tipo'] ?? '');
        if (!in_array($type, ['', 'primary', 'secondary'], true)) $type = '';
        if ($professionId !== null && $type !== '' && $catalog[$professionId]['type'] !== $type) {
            $type = $catalog[$professionId]['type'];
        }

        $search = trim((string) ($_GET['buscar'] ?? ''));
        $search = function_exists('mb_substr') ? mb_substr($search, 0, 40, 'UTF-8') : substr($search, 0, 40);
        $page = max(1, (int) ($_GET['pagina'] ?? 1));
        $selectedGuid = max(0, (int) ($_GET['guid'] ?? 0));
        $perPage = 30;

        $overview = ['entries' => 0, 'characters' => 0, 'professions' => 0];
        $counts = [];
        $characters = [];
        $selectedCharacter = null;
        $characterSkills = [];
        $totalCharacters = 0;
        $totalPages = 1;
        $databaseError = false;
        $characterNotFound = false;

        try {
            $overview = $repository->overview();
            $counts = $repository->countsByProfession();

            if ($selectedGuid > 0) {
                $selectedCharacter = $repository->findCharacter($selectedGuid);
                if ($selectedCharacter === null) {
                    $characterNotFound = true;
                } else {
                    // This query deliberately ignores the directory's filters: the
                    // character sheet always shows all learned professions.
                    $characterSkills = $repository->skillsForCharacter($selectedGuid);
                }
            } else {
                $totalCharacters = $repository->countCharacters($professionId, $type, $search);
                $totalPages = max(1, (int) ceil($totalCharacters / $perPage));
                $page = min($page, $totalPages);
                $characters = $repository->searchCharacters(
                    $professionId,
                    $type,
                    $search,
                    $perPage,
                    ($page - 1) * $perPage
                );
            }
        } catch (Throwable $error) {
            $databaseError = true;
            error_log('[professions] ' . $error->getMessage());
        }

        $backQuery = array_filter([
            'buscar' => $search,
            'profesion' => $professionId,
            'tipo' => $type,
            'pagina' => $page > 1 ? $page : '',
        ], static fn($value): bool => $value !== '' && $value !== null);
        $backUrl = '/profesiones' . ($backQuery ? '?' . http_build_query($backQuery) : '');

        View::render('professions/index', [
            'pageTitle' => $selectedCharacter !== null
                ? (($isEnglish ? 'Professions - ' : 'Profesiones - ') . $selectedCharacter['name'])
                : ($isEnglish ? 'Character professions' : 'Profesiones de personajes'),
            'pageStylesheets' => ['/assets/css/armory.css', '/assets/css/professions.css'],
            'professionCatalog' => $catalog,
            'professionCounts' => $counts,
            'professionCharacters' => $characters,
            'professionOverview' => $overview,
            'professionTotalCharacters' => $totalCharacters,
            'professionPage' => $page,
            'professionTotalPages' => $totalPages,
            'selectedProfession' => $professionId,
            'selectedType' => $type,
            'professionSearch' => $search,
            'selectedCharacter' => $selectedCharacter,
            'characterSkills' => $characterSkills,
            'characterNotFound' => $characterNotFound,
            'professionBackUrl' => $backUrl,
            'professionDatabaseError' => $databaseError,
            'flash' => Flash::take(),
            'lang' => $lang,
        ]);
    }
}

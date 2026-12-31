<?php
declare(strict_types=1);

namespace Yaniel\Controllers;

use Yaniel\Core\{Flash, Guard, Http, View};
use Yaniel\Services\TalentBuildRepository;
use RuntimeException;

final class TalentBuildController
{
    private function repository(): TalentBuildRepository { return new TalentBuildRepository(); }

    public function index(): void
    {
        $builds = $this->repository()->all();
        $classes = [];
        $categories = ['pve' => 'PvE', 'pvp' => 'PvP', 'leveling' => 'Leveo'];
        foreach ($builds as $build) $classes[$build['class']] = $build['class_label'];
        View::render('talents/popular', [
            'pageTitle' => 'Builds de talentos · YanielCMS',
            'pageStylesheets' => [$this->stylesheetUrl()],
            'builds' => $builds, 'classes' => $classes, 'categories' => $categories,
        ]);
    }

    public function detail(): void
    {
        $id = trim((string)($_GET['id'] ?? ''));
        $build = $id !== '' ? $this->repository()->find($id) : null;
        if (!$build) { http_response_code(404); View::render('errors/404', ['pageTitle' => 'Build no encontrada']); return; }
        $data = json_decode((string)file_get_contents(YANIEL_ROOT . '/assets/data/wotlk-talent-data.json'), true);
        $class = $data['classes'][$build['class']] ?? null;
        $selected = [];
        $treeTotals = [0, 0, 0];
        if ($class) foreach ($class['talents'] as $talent) {
            $rank = (int)($build['ranks'][(string)$talent['id']] ?? 0);
            if ($rank <= 0) continue;
            $talent['tree_key'] = (string)($class['trees'][(int)$talent['tree']]['key'] ?? '');
            $treeTotals[(int)$talent['tree']] += min($rank, (int)$talent['max']);
            $selected[] = ['talent' => $talent, 'rank' => min($rank, (int)$talent['max'])];
        }
        $level = max(10, min(80, (int)($build['level'] ?? 80)));
        $specIndex = in_array((int)($build['glyph_spec_index'] ?? 0), [0, 1], true) ? (int)($build['glyph_spec_index'] ?? 0) : 0;
        $glyphIds = $this->emptyGlyphSpec();
        $glyphEntries = [];
        try {
            $glyphCatalog = $this->loadGlyphCatalog();
            $normalizedGlyphs = $this->normalizeGlyphSpec(
                is_array($build['glyph_ids'] ?? null) ? $build['glyph_ids'] : [],
                (string)$build['class'],
                $level,
                $glyphCatalog
            );
            $glyphIds = $normalizedGlyphs['ids'];
            $glyphEntries = $normalizedGlyphs['entries'];
        } catch (RuntimeException $e) {
            error_log('[talent-build:glyphs] ' . $e->getMessage());
        }
        $encoded = $this->calculatorToken((string)$build['class'], $level, $build['ranks'], $specIndex, $glyphIds);
        View::render('talents/build', [
            'pageTitle' => $build['title'] . ' · Builds de talentos',
            'pageStylesheets' => ['/assets/css/talent-builds.css'],
            'build' => $build, 'selectedTalents' => $selected, 'talentTrees' => $class['trees'] ?? [], 'treeTotals' => $treeTotals,
            'glyphEntries' => $glyphEntries,
            'calculatorUrl' => '/calculador-talentos?build=' . rawurlencode($encoded),
        ]);
    }

    public function admin(): void
    {
        Guard::admin();
        $builds = $this->repository()->all(false);
        $selected = null;
        foreach ($builds as $row) {
            if (($row['id'] ?? '') === (string)($_GET['id'] ?? '')) { $selected = $row; break; }
        }
        $buildUrl = '';
        if ($selected) {
            $level = max(10, min(80, (int)($selected['level'] ?? 80)));
            $specIndex = in_array((int)($selected['glyph_spec_index'] ?? 0), [0, 1], true) ? (int)($selected['glyph_spec_index'] ?? 0) : 0;
            $glyphIds = $this->emptyGlyphSpec();
            try {
                $glyphCatalog = $this->loadGlyphCatalog();
                $normalizedGlyphs = $this->normalizeGlyphSpec(
                    is_array($selected['glyph_ids'] ?? null) ? $selected['glyph_ids'] : [],
                    (string)$selected['class'],
                    $level,
                    $glyphCatalog
                );
                $glyphIds = $normalizedGlyphs['ids'];
            } catch (RuntimeException $e) {
                error_log('[talent-build:admin-glyphs] ' . $e->getMessage());
            }
            $token = $this->calculatorToken((string)$selected['class'], $level, $selected['ranks'], $specIndex, $glyphIds);
            $scheme = (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off') ? 'https' : 'http';
            $host = (string)($_SERVER['HTTP_HOST'] ?? 'localhost');
            if (preg_match('/^(?:[a-z0-9.-]+|\\[[a-f0-9:]+\\])(?::\\d{1,5})?$/iD', $host) !== 1) $host = 'localhost';
            $buildUrl = $scheme . '://' . $host . '/calculador-talentos?build=' . $token;
        }
        View::render('talents/build-admin', [
            'pageTitle' => 'Administrar builds',
            'pageStylesheets' => ['/assets/css/talent-builds.css'],
            'builds' => $builds, 'selected' => $selected, 'buildUrl' => $buildUrl,
            'flash' => Flash::take(),
        ]);
    }

    public function save(): void
    {
        Guard::admin(); Guard::post();
        try {
            $title = trim((string)($_POST['title'] ?? ''));
            $class = (string)($_POST['class'] ?? '');
            $category = (string)($_POST['category'] ?? '');
            $role = trim((string)($_POST['role'] ?? ''));
            $summary = trim((string)($_POST['summary'] ?? ''));
            $source = trim((string)($_POST['build_url'] ?? ''));
            if ($title === '' || mb_strlen($title) > 100 || !in_array($category, ['pve','pvp','leveling'], true)) throw new RuntimeException('Completa el título y selecciona una categoría válida.');
            $data = json_decode((string)file_get_contents(YANIEL_ROOT . '/assets/data/wotlk-talent-data.json'), true);
            if (!isset($data['classes'][$class])) throw new RuntimeException('La clase seleccionada no existe en los datos WotLK.');
            $query = [];
            $urlQuery = parse_url($source, PHP_URL_QUERY);
            if (is_string($urlQuery)) parse_str($urlQuery, $query);
            $sourceHost = strtolower((string)(parse_url($source, PHP_URL_HOST) ?? ''));
            $sourceGameBuild = trim((string)($query['gamebuild'] ?? ''));
            $isWowcalcSource = $sourceHost === 'wowcalc.net' || str_ends_with($sourceHost, '.wowcalc.net');
            if ($sourceGameBuild !== '' && !str_starts_with($sourceGameBuild, '3.3.5')) {
                throw new RuntimeException('El enlace pertenece al cliente ' . $sourceGameBuild . ', no a WotLK 3.3.5a. No se importó para evitar talentos incompatibles.');
            }
            if ($isWowcalcSource && $sourceGameBuild === '') {
                throw new RuntimeException('No se pudo verificar la versión del enlace de WowCalc. Solo se admiten fuentes WotLK 3.3.5a verificadas.');
            }
            $encoded = (string)($query['build'] ?? $source);
            $encoded = strtr($encoded, '-_', '+/');
            $encoded .= str_repeat('=', (4 - strlen($encoded) % 4) % 4);
            $payload = json_decode((string)base64_decode($encoded, true), true);
            if (!is_array($payload) || ($payload['c'] ?? '') !== $class || !is_array($payload['r'] ?? null)) throw new RuntimeException('El enlace no usa el formato compartido de YanielCMS 3.3.5a. No se reconstruyen talentos de otras calculadoras de forma aproximada.');
            $ranks = [];
            $validIds = [];
            foreach ($data['classes'][$class]['talents'] as $talent) $validIds[(string)$talent['id']] = (int)$talent['max'];
            foreach ($payload['r'] as $talentId => $rank) {
                $talentId = (string)$talentId; $rank = (int)$rank;
                if (!isset($validIds[$talentId]) || $rank < 1 || $rank > $validIds[$talentId]) throw new RuntimeException('La build contiene puntos de talento no válidos.');
                $ranks[$talentId] = $rank;
            }
            if (array_sum($ranks) > 71) throw new RuntimeException('Una build WotLK no puede superar 71 puntos.');
            $level = max(10, min(80, (int)($payload['l'] ?? 80)));
            $specIndex = (int)($payload['s'] ?? 0);
            if (!in_array($specIndex, [0, 1], true)) throw new RuntimeException('La especialización de la build no es válida.');
            $rawGlyphSpecs = is_array($payload['g'] ?? null) ? $payload['g'] : [];
            $rawGlyphSpec = is_array($rawGlyphSpecs[$specIndex] ?? null) ? $rawGlyphSpecs[$specIndex] : [];
            $glyphCatalog = $this->loadGlyphCatalog();
            $normalizedGlyphs = $this->normalizeGlyphSpec($rawGlyphSpec, $class, $level, $glyphCatalog);
            $manualGlyphs = array_values(array_filter(array_map('trim', preg_split('/[\r\n,]+/', (string)($_POST['glyphs'] ?? '')) ?: [])));
            $glyphs = $normalizedGlyphs['labels'] !== [] ? $normalizedGlyphs['labels'] : $manualGlyphs;
            $order = array_values(array_filter(array_map('trim', preg_split('/[\r\n]+/', (string)($_POST['talent_order'] ?? '')) ?: [])));
            $levelingPath = array_values(array_filter(array_map('trim', preg_split('/[\r\n]+/', (string)($_POST['leveling_path'] ?? '')) ?: [])));
            $keyTalents = array_values(array_filter(array_map('trim', preg_split('/[\r\n,]+/', (string)($_POST['key_talents'] ?? '')) ?: [])));
            $repo = $this->repository();
            $id = trim((string)($_POST['id'] ?? ''));
            $repo->save([
                'id'=>$id, 'title'=>$title, 'class'=>$class,
                'class_label'=>(string)$data['classes'][$class]['label'],
                'specialization'=>trim((string)($_POST['specialization'] ?? '')),
                'category'=>$category, 'role'=>$role, 'summary'=>$summary,
                'level'=>$level,
                'ranks'=>$ranks, 'glyphs'=>$glyphs, 'glyph_ids'=>$normalizedGlyphs['ids'], 'glyph_spec_index'=>$specIndex, 'talent_order'=>$order, 'leveling_path'=>$levelingPath, 'key_talents'=>$keyTalents,
                'published'=>isset($_POST['published']),
            ]);
            Flash::set('success', 'La build se guardó correctamente.');
        } catch (\Throwable $e) {
            error_log('[talent-build:save] ' . $e->getMessage());
            Flash::set('error', $e instanceof RuntimeException && !$e instanceof \PDOException ? $e->getMessage() : 'No se pudo guardar la build.');
        }
        Http::redirect('/admin/builds');
    }

    private function stylesheetUrl(): string
    {
        $path = YANIEL_ROOT . '/assets/css/talent-builds.css';
        $version = is_file($path) ? (string)filemtime($path) : '1';
        return '/assets/css/talent-builds.css?v=' . rawurlencode($version);
    }

    private function loadGlyphCatalog(): array
    {
        $path = YANIEL_ROOT . '/assets/data/wotlk-glyph-data-335a-es.json';
        $catalog = is_file($path) ? json_decode((string)file_get_contents($path), true) : null;
        if (!is_array($catalog) || ($catalog['version'] ?? '') !== '3.3.5a') {
            throw new RuntimeException('No está disponible el catálogo local de glifos WotLK 3.3.5a.');
        }
        return $catalog;
    }

    private function emptyGlyphSpec(): array
    {
        return ['major' => [null, null, null], 'minor' => [null, null, null]];
    }

    private function normalizeGlyphSpec(array $raw, string $class, int $level, array $catalog): array
    {
        $groups = $catalog['classes'][$class] ?? null;
        if (!is_array($groups)) throw new RuntimeException('No hay glifos registrados para la clase seleccionada.');
        $iconManifestPath = YANIEL_ROOT . '/assets/data/wotlk-glyph-class-icons.json';
        $iconManifestRaw = is_file($iconManifestPath) ? file_get_contents($iconManifestPath) : false;
        $iconManifest = json_decode($iconManifestRaw === false ? '[]' : $iconManifestRaw, true);
        $classGlyphIcons = $iconManifest['classes'][$class] ?? null;
        if (!is_array($classGlyphIcons)) throw new RuntimeException('No hay emblemas locales de glifos para la clase seleccionada.');

        $ids = $this->emptyGlyphSpec();
        $entries = [];
        $labels = [];
        $seen = [];
        $unlocks = ['major' => [15, 30, 80], 'minor' => [15, 50, 70]];

        foreach (['major', 'minor'] as $type) {
            $submitted = $raw[$type] ?? [];
            if (!is_array($submitted) || count($submitted) > 3) {
                throw new RuntimeException('La build contiene ranuras de glifos no válidas.');
            }
            $available = [];
            foreach (($groups[$type] ?? []) as $glyph) {
                if (isset($glyph['id'])) $available[(string)$glyph['id']] = $glyph;
            }
            for ($slot = 0; $slot < 3; $slot++) {
                $value = $submitted[$slot] ?? null;
                if ($value === null || $value === '') continue;
                $id = (string)$value;
                if (!isset($available[$id]) || isset($seen[$id])) {
                    throw new RuntimeException('La build contiene un glifo duplicado o que no corresponde a la clase.');
                }
                if ($level < $unlocks[$type][$slot]) {
                    throw new RuntimeException('La build contiene un glifo bloqueado para el nivel indicado.');
                }
                $seen[$id] = true;
                $glyph = $available[$id];
                $iconFile = (string)($classGlyphIcons[$type === 'major' ? 'majorIcon' : 'minorIcon'] ?? '');
                if (!preg_match('/^glifo-(?:mayor|menor)-[a-z]{1,2}\.webp$/D', $iconFile)
                    || !is_file(YANIEL_ROOT . '/assets/img/calculador-talentos/shared/global/glyphs/' . $iconFile)) {
                    throw new RuntimeException('No está disponible el emblema local de glifos para esta clase.');
                }
                $glyphIconPath = '/assets/img/calculador-talentos/shared/global/glyphs/' . $iconFile;
                $ids[$type][$slot] = $id;
                $entries[] = [
                    'type' => $type, 'slot' => $slot,
                    'nameEs' => (string)($glyph['nameEs'] ?? ''),
                    'effectEs' => (string)($glyph['effectEs'] ?? ''),
                    'iconId' => (int)($glyph['iconId'] ?? 0),
                    'icon' => $glyphIconPath,
                ];
                $labels[] = ($type === 'major' ? 'Sublime' : 'Menor') . ' — '
                    . (string)($glyph['nameEs'] ?? '') . ': ' . (string)($glyph['effectEs'] ?? '');
            }
        }
        return ['ids' => $ids, 'entries' => $entries, 'labels' => $labels];
    }

    private function calculatorToken(string $class, int $level, array $ranks, int $specIndex, array $glyphIds): string
    {
        $specs = [$this->emptyGlyphSpec(), $this->emptyGlyphSpec()];
        $specs[$specIndex] = $glyphIds;
        $firstRanks = $specIndex === 0 ? $ranks : [];
        $secondRanks = $specIndex === 1 ? $ranks : [];
        $payload = [
            'c' => $class, 'l' => $level, 's' => $specIndex,
            'r' => $ranks, 'p' => $firstRanks, 'q' => $secondRanks, 'g' => $specs,
        ];
        return rtrim(strtr(base64_encode((string)json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)), '+/', '-_'), '=');
    }

    public function delete(): void
    {
        Guard::admin(); Guard::post();
        $id = trim((string)($_POST['id'] ?? ''));
        if ($id !== '') $this->repository()->delete($id);
        Flash::set('success', 'Build eliminada.');
        Http::redirect('/admin/builds');
    }
}

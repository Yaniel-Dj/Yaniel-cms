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
            'pageStylesheets' => ['/assets/css/talent-builds.css'],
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
        $encoded = rtrim(strtr(base64_encode(json_encode(['c'=>$build['class'],'l'=>(int)$build['level'],'r'=>$build['ranks']], JSON_UNESCAPED_UNICODE)), '+/', '-_'), '=');
        View::render('talents/build', [
            'pageTitle' => $build['title'] . ' · Builds de talentos',
            'pageStylesheets' => ['/assets/css/talent-builds.css'],
            'build' => $build, 'selectedTalents' => $selected, 'talentTrees' => $class['trees'] ?? [], 'treeTotals' => $treeTotals,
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
            $token = rtrim(strtr(base64_encode(json_encode(['c'=>$selected['class'],'l'=>$selected['level'],'r'=>$selected['ranks']], JSON_UNESCAPED_UNICODE)), '+/', '-_'), '=');
            $buildUrl = 'https://' . (string)($_SERVER['HTTP_HOST'] ?? 'localhost') . '/calculador-talentos?build=' . $token;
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
            $encoded = (string)($query['build'] ?? $source);
            $encoded = strtr($encoded, '-_', '+/');
            $encoded .= str_repeat('=', (4 - strlen($encoded) % 4) % 4);
            $payload = json_decode((string)base64_decode($encoded, true), true);
            if (!is_array($payload) || ($payload['c'] ?? '') !== $class || !is_array($payload['r'] ?? null)) throw new RuntimeException('Pega el enlace compartido del calculador correspondiente a esa clase.');
            $ranks = [];
            $validIds = [];
            foreach ($data['classes'][$class]['talents'] as $talent) $validIds[(string)$talent['id']] = (int)$talent['max'];
            foreach ($payload['r'] as $talentId => $rank) {
                $talentId = (string)$talentId; $rank = (int)$rank;
                if (!isset($validIds[$talentId]) || $rank < 1 || $rank > $validIds[$talentId]) throw new RuntimeException('La build contiene puntos de talento no válidos.');
                $ranks[$talentId] = $rank;
            }
            if (array_sum($ranks) > 71) throw new RuntimeException('Una build WotLK no puede superar 71 puntos.');
            $glyphs = array_values(array_filter(array_map('trim', preg_split('/[\r\n,]+/', (string)($_POST['glyphs'] ?? '')) ?: [])));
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
                'level'=>max(10,min(80,(int)($payload['l'] ?? 80))),
                'ranks'=>$ranks, 'glyphs'=>$glyphs, 'talent_order'=>$order, 'leveling_path'=>$levelingPath, 'key_talents'=>$keyTalents,
                'published'=>isset($_POST['published']),
            ]);
            Flash::set('success', 'La build se guardó correctamente.');
        } catch (\Throwable $e) {
            error_log('[talent-build:save] ' . $e->getMessage());
            Flash::set('error', $e instanceof RuntimeException ? $e->getMessage() : 'No se pudo guardar la build.');
        }
        Http::redirect('/admin/builds');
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

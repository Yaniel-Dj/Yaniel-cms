<?php
declare(strict_types=1);

require dirname(__DIR__) . '/app/Services/ContentSeedService.php';

$root = sys_get_temp_dir() . '/yaniel_seed_test_' . bin2hex(random_bytes(5));
$seedDir = $root . '/database/seeds';
$contentDir = $root . '/storage/content';
mkdir($seedDir, 0770, true);
mkdir($contentDir, 0770, true);

try {
    file_put_contents($seedDir . '/guias_es.json', '[{"slug":"mineria"}]');
    file_put_contents($seedDir . '/guias_en.json', '[{"slug":"mining"}]');
    file_put_contents($seedDir . '/noticias_es.json', '[{"id":1,"titulo":"Seed"}]');
    file_put_contents($contentDir . '/guias_es.json', '[]');
    file_put_contents($contentDir . '/noticias_es.json', '[{"id":9,"titulo":"Contenido GM"}]');

    \Yaniel\Services\ContentSeedService::ensure($root);
    $guides = json_decode((string) file_get_contents($contentDir . '/guias_es.json'), true, 512, JSON_THROW_ON_ERROR);
    $news = json_decode((string) file_get_contents($contentDir . '/noticias_es.json'), true, 512, JSON_THROW_ON_ERROR);
    $guidesEn = json_decode((string) file_get_contents($contentDir . '/guias_en.json'), true, 512, JSON_THROW_ON_ERROR);
    if (($guides[0]['slug'] ?? '') !== 'mineria' || ($guidesEn[0]['slug'] ?? '') !== 'mining') throw new RuntimeException('No repuso los archivos vacíos o ausentes.');
    if (($news[0]['titulo'] ?? '') !== 'Contenido GM') throw new RuntimeException('Sobrescribió el contenido personalizado.');

    file_put_contents($contentDir . '/guias_es.json', '[{"slug":"guia-personalizada"}]');
    \Yaniel\Services\ContentSeedService::ensure($root);
    $guides = json_decode((string) file_get_contents($contentDir . '/guias_es.json'), true, 512, JSON_THROW_ON_ERROR);
    if (($guides[0]['slug'] ?? '') !== 'guia-personalizada') throw new RuntimeException('Volvió a reemplazar contenido tras la inicialización.');

    echo "[OK] semillas restauran archivos vacíos, crean ausentes y conservan contenido GM\n";
} finally {
    foreach (glob($contentDir . '/*') ?: [] as $file) if (is_file($file)) unlink($file);
    foreach (glob($contentDir . '/.*') ?: [] as $file) if (is_file($file)) unlink($file);
    @rmdir($contentDir);
    @rmdir($contentDir . '/..');
    @rmdir($root . '/storage/content');
    @rmdir($root . '/storage');
    @rmdir($seedDir);
    @rmdir($root . '/database/seeds');
    @rmdir($root . '/database');
    @rmdir($root);
}

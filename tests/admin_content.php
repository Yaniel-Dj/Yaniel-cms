<?php
declare(strict_types=1);

// This test uses a temporary JSON content directory; it never edits the site's content.
if (!function_exists('mb_strlen')) {
    function mb_strlen(string $value, ?string $encoding = null): int { return strlen($value); }
}
if (!function_exists('mb_substr')) {
    function mb_substr(string $value, int $start, ?int $length = null, ?string $encoding = null): string
    { return $length === null ? substr($value, $start) : substr($value, $start, $length); }
}

$directory = sys_get_temp_dir() . '/yaniel_admin_content_' . bin2hex(random_bytes(5));
if (!mkdir($directory, 0770, true)) throw new RuntimeException('No se pudo crear el directorio temporal.');
putenv('CONTENT_DIRECTORY=' . $directory);
require dirname(__DIR__) . '/app/bootstrap.php';

use Yaniel\Core\Auth;
use Yaniel\Controllers\AdminController;

try {
    Auth::login(900001, 'TESTGM', true);
    $controller = new AdminController();
    $class = new ReflectionClass($controller);

    $_POST = ['title_es'=>'Noticia de prueba','body_es'=>'Contenido ES','title_en'=>'Test news','body_en'=>'Content EN','date'=>'2026-12-16'];
    $create = $class->getMethod('saveContent');
    $create->setAccessible(true);
    $create->invoke($controller, 'noticias', null);

    $esFile = $directory . '/noticias_es.json';
    $enFile = $directory . '/noticias_en.json';
    $es = json_decode((string) file_get_contents($esFile), true, 512, JSON_THROW_ON_ERROR);
    $en = json_decode((string) file_get_contents($enFile), true, 512, JSON_THROW_ON_ERROR);
    if (count($es) !== 1 || count($en) !== 1 || (int)$es[0]['id'] !== 1 || (int)$en[0]['id'] !== 1) throw new RuntimeException('Falló la creación bilingüe.');

    $_POST = ['title_es'=>'Noticia editada','body_es'=>'Contenido actualizado ES','title_en'=>'Edited news','body_en'=>'Updated content EN','date'=>'2026-12-16'];
    $create->invoke($controller, 'noticias', 0);
    $es = json_decode((string) file_get_contents($esFile), true, 512, JSON_THROW_ON_ERROR);
    $en = json_decode((string) file_get_contents($enFile), true, 512, JSON_THROW_ON_ERROR);
    if ($es[0]['titulo'] !== 'Noticia editada' || $en[0]['titulo'] !== 'Edited news' || (int)$es[0]['id'] !== 1) throw new RuntimeException('Falló la edición bilingüe o cambió el ID.');

    $delete = $class->getMethod('deleteContent');
    $delete->setAccessible(true);
    $delete->invoke($controller, 'noticias', 0);
    $es = json_decode((string) file_get_contents($esFile), true, 512, JSON_THROW_ON_ERROR);
    $en = json_decode((string) file_get_contents($enFile), true, 512, JSON_THROW_ON_ERROR);
    if ($es !== [] || $en !== []) throw new RuntimeException('Falló la eliminación bilingüe.');

    echo "[OK] panel GM: alta, edición y eliminación de noticias en ES/EN\n";
} finally {
    foreach (glob($directory . '/*') ?: [] as $file) if (is_file($file)) unlink($file);
    foreach (glob($directory . '/.*') ?: [] as $file) if (is_file($file)) unlink($file);
    @rmdir($directory);
}

<?php
declare(strict_types=1);

namespace Yaniel\Core;

use RuntimeException;

final class View
{
    public static function render(string $view, array $data = [], string $layout = 'layouts/main'): void
    {
        $base = realpath(dirname(__DIR__) . '/Views');
        if ($base === false) throw new RuntimeException('Directorio de vistas no disponible.');
        $file = realpath($base . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $view) . '.php');
        if ($file === false || !str_starts_with($file, $base . DIRECTORY_SEPARATOR) || !is_file($file)) {
            throw new RuntimeException('Vista no encontrada: ' . $view);
        }
        extract($data, EXTR_SKIP);
        ob_start();
        require $file;
        $content = (string) ob_get_clean();
        if ($layout === '') { echo $content; return; }
        $layoutFile = realpath($base . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $layout) . '.php');
        if ($layoutFile === false || !str_starts_with($layoutFile, $base . DIRECTORY_SEPARATOR) || !is_file($layoutFile)) {
            throw new RuntimeException('Layout no encontrado.');
        }
        require $layoutFile;
    }
}

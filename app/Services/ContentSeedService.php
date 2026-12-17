<?php
declare(strict_types=1);
namespace Yaniel\Services;

final class ContentSeedService
{
    public static function ensure(string $root): void
    {
        $seedDirectory = rtrim($root, '/\\') . '/database/seeds';
        $contentDirectory = rtrim($root, '/\\') . '/storage/content';
        if (!is_dir($seedDirectory) || !is_dir($contentDirectory) || !is_writable($contentDirectory)) return;

        // Run compatibility seeds once. Previous MVC packages shipped empty [] files.
        $marker = $contentDirectory . '/.seeds_initialized';
        if (is_file($marker)) return;

        $completed = true;
        foreach (['noticias_es.json','noticias_en.json','reglas_es.json','reglas_en.json','guias_es.json','guias_en.json'] as $filename) {
            $source = $seedDirectory . '/' . $filename;
            $destination = $contentDirectory . '/' . $filename;
            $needsSeed = !is_file($destination);
            if (!$needsSeed && filesize($destination) <= 3) {
                $current = trim((string) @file_get_contents($destination));
                $needsSeed = $current === '' || $current === '[]';
            }
            if ($needsSeed) {
                if (!is_file($source) || !@copy($source, $destination)) $completed = false;
            }
        }

        if ($completed) {
            @file_put_contents($marker, 'initialized=' . date(DATE_ATOM) . "\n", LOCK_EX);
            @chmod($marker, 0640);
        }
    }
}

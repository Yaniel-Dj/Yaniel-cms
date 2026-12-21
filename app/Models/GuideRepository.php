<?php
declare(strict_types=1);

namespace Yaniel\Models;

use Yaniel\Core\Env;
use Yaniel\Core\JsonStore;

final class GuideRepository
{
    public function all(): array
    {
        $directory = rtrim(Env::get('CONTENT_DIRECTORY', dirname(__DIR__, 2) . '/storage/content'), '/\\');
        $guides = JsonStore::read($directory . DIRECTORY_SEPARATOR . 'guias_es.json');

        return array_values(array_filter(
            $guides,
            static fn ($guide): bool => is_array($guide) && !empty($guide['slug']) && !empty($guide['niveles'])
        ));
    }
}

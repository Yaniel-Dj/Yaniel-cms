<?php
declare(strict_types=1);

namespace Yaniel\Models;

use Yaniel\Core\JsonStore;

final class MacroRepository
{
    public function all(): array
    {
        $file = dirname(__DIR__, 2) . '/database/seeds/macros_wotlk.json';
        $macros = JsonStore::read($file);

        return array_values(array_filter(
            $macros,
            static fn ($macro): bool =>
                is_array($macro)
                && !empty($macro['id'])
                && !empty($macro['name'])
                && !empty($macro['code'])
        ));
    }
}

<?php
declare(strict_types=1);

namespace Yaniel\Services;

/**
 * Local BlizzCMS-style artwork used by the community forum.
 * The icon names are allow-listed; database values never become file paths.
 */
final class ForumVisuals
{
    private const DIRECTORY = '/assets/images/forums/forums/';

    private const CATEGORY_ICONS = [
        'comunidad' => 'forum_010.png',
        'world-of-warcraft' => 'forum_017.png',
        'anuncios-del-reino' => 'forum_005.png',
    ];

    private const SECTION_ICONS = [
        'presentaciones' => 'forum_017.png',
        'conversacion-general' => 'forum_010.png',
        'sugerencias' => 'forum_002.png',
        'ayuda-en-el-juego' => 'forum_018.png',
        'clases-y-especializaciones' => 'forum_003.png',
        'mazmorras-y-bandas' => 'forum_001.png',
        'anuncios-oficiales' => 'forum_007.png',
    ];

    public static function categoryIcon(string $slug): string
    {
        return self::DIRECTORY . (self::CATEGORY_ICONS[$slug] ?? 'forum_017.png');
    }

    public static function sectionIcon(string $slug): string
    {
        return self::DIRECTORY . (self::SECTION_ICONS[$slug] ?? 'forum_018.png');
    }
}

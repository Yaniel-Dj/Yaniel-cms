<?php
declare(strict_types=1);

namespace Yaniel\Services;

use RuntimeException;

/**
 * Allow-list of bundled profile avatars that regular players may select.
 * Values are repository-owned files; clients never submit arbitrary paths.
 */
final class ProfileAvatarCatalog
{
    public const DEFAULT_FILENAME = 'default.png';

    private const PRESETS = [
        'Gallywix.png' => 'Gallywix',
        'Guldan.png' => "Gul'dan",
        'Volvar.png' => "Vol'var",
        'alexstrasza.png' => 'Alexstrasza',
        'arthas.png' => 'Arthas',
        'deathwing.png' => 'Alamuerte',
        'default.png' => 'Predeterminado',
        'garrosh.png' => 'Garrosh',
        'ghoul.png' => 'Necrófago',
        'hogger.png' => 'Hogger',
        'illidan.png' => 'Illidan',
        'imp.png' => 'Diablillo',
        'jaina.png' => 'Jaina',
        'kelthuzad.png' => "Kel'Thuzad",
        'kiljeaden.png' => "Kil'jaeden",
        'liadrin.png' => 'Liadrin',
        'lorthemar.png' => "Lor'themar",
        'lurker.png' => 'Acechador',
        'maiev.png' => 'Maiev',
        'malfurion.png' => 'Malfurion',
        'melanablanca.png' => 'Melena Blanca',
        'neptulon.png' => 'Neptulon',
        'nerzhul.png' => "Ner'zhul",
        'sylvanas.png' => 'Sylvanas',
        'thrall.png' => 'Thrall',
        'tyrandel.png' => 'Tyrande',
        'valeera.png' => 'Valeera',
        'varian.png' => 'Varian',
        'vault_guardian.png' => 'Guardián de la bóveda',
        'velen.png' => 'Velen',
        'voljin.png' => "Vol'jin",
        'worgen.png' => 'Huargen',
    ];

    /** @return array<string,string> Filename => display name. */
    public static function all(): array
    {
        return self::PRESETS;
    }

    public static function isPresetFilename(string $filename): bool
    {
        return isset(self::PRESETS[$filename]);
    }

    public static function storageValue(string $filename): string
    {
        if (!self::isPresetFilename($filename)) {
            throw new RuntimeException('Selecciona un avatar de la galería.');
        }

        return 'preset:' . $filename;
    }

    public static function filenameFromStored(?string $stored): ?string
    {
        if (!is_string($stored) || !str_starts_with($stored, 'preset:')) {
            return null;
        }

        $filename = substr($stored, 7);
        return self::isPresetFilename($filename) ? $filename : null;
    }

    public static function isUploadedFilename(?string $filename): bool
    {
        return is_string($filename)
            && preg_match('/^avatar_[a-f0-9]{32}\.(?:jpg|gif|webp)$/D', $filename) === 1;
    }
}

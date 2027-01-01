<?php
declare(strict_types=1);

namespace Yaniel\Support;

/** Original public race, class and faction artwork used by www/armeria.php. */
final class CharacterIcons
{
    private const RACE_NAMES = [
        1=>'Humano',2=>'Orco',3=>'Enano',4=>'Elfo de la noche',5=>'No-muerto',
        6=>'Tauren',7=>'Gnomo',8=>'Trol',10=>'Elfo de sangre',11=>'Draenei',
    ];
    private const CLASS_NAMES = [
        1=>'Guerrero',2=>'Paladín',3=>'Cazador',4=>'Pícaro',5=>'Sacerdote',
        6=>'Caballero de la Muerte',7=>'Chamán',8=>'Mago',9=>'Brujo',11=>'Druida',
    ];

    /** @var array<string, ?string> Resolved image paths for this request. */
    private static array $imageLookupCache = [];

    /** Search both the public document root and the installed CMS root. */
    private static function existingImage(string $relative, array $extensions = []): ?string
    {
        $relative = ltrim(str_replace('\\', '/', $relative), '/');
        $base = preg_replace('/\.[a-z0-9]+$/i', '', $relative) ?? $relative;
        $candidates = $extensions ? array_map(static fn(string $ext): string => $base . '.' . $ext, $extensions) : [$relative];

        $roots = [];
        $documentRoot = rtrim((string) ($_SERVER['DOCUMENT_ROOT'] ?? ''), '/\\');
        if ($documentRoot !== '') $roots[] = $documentRoot;
        $projectRoot = defined('YANIEL_ROOT') ? (string) YANIEL_ROOT : dirname(__DIR__, 2);
        $projectRoot = rtrim($projectRoot, '/\\');
        $roots[] = $projectRoot;
        $roots = array_values(array_unique(array_filter($roots, static fn(string $root): bool => $root !== '')));

        $cacheKey = implode("\0", [$documentRoot, $projectRoot, $relative, implode(',', $extensions)]);
        if (array_key_exists($cacheKey, self::$imageLookupCache)) {
            return self::$imageLookupCache[$cacheKey];
        }

        foreach ($roots as $root) {
            foreach ($candidates as $candidate) {
                $filesystemPath = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $candidate);
                if (is_file($filesystemPath) && is_readable($filesystemPath)) {
                    return self::$imageLookupCache[$cacheKey] = $candidate;
                }
            }
        }
        return self::$imageLookupCache[$cacheKey] = null;
    }

    private static function publicUrl(string $relative): string
    {
        return '/' . implode('/', array_map('rawurlencode', explode('/', ltrim($relative, '/'))));
    }

    private static function imageTag(string $relative, string $alt, string $class, string $loading = 'lazy', bool $highPriority = false): string
    {
        $loading = $loading === 'eager' ? 'eager' : 'lazy';
        $priority = $highPriority ? ' fetchpriority="high"' : '';
        return '<img class="' . htmlspecialchars($class, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '" src="'
            . htmlspecialchars(self::publicUrl($relative), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
            . '" alt="' . htmlspecialchars($alt, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
            . '" loading="' . $loading . '" decoding="async"' . $priority . '>';
    }

    private static function avatarFallback(string $class, string $alt): string
    {
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="64" height="64" viewBox="0 0 64 64">'
            . '<rect width="64" height="64" rx="5" fill="#1a1f2b"/>'
            . '<circle cx="32" cy="23" r="11" fill="#444b5c"/>'
            . '<path d="M10 61 Q12 40 32 40 Q52 40 54 61 Z" fill="#444b5c"/>'
            . '</svg>';
        return '<img class="' . htmlspecialchars($class, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
            . '" src="data:image/svg+xml;utf8,' . rawurlencode($svg)
            . '" alt="' . htmlspecialchars($alt, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '">';
    }

    /** Exact original path: /Img/armeria/avatares/{race}-{gender}.png. */
    public static function avatar(int $race, int $gender, string $class = 'char-avatar-img', string $loading = 'eager'): string
    {
        $name = self::RACE_NAMES[$race] ?? 'Personaje';
        $relative = 'Img/armeria/avatares/' . $race . '-' . $gender . '.png';
        $found = self::existingImage($relative);
        return $found !== null
            ? self::imageTag($found, $name, $class, $loading, $loading === 'eager')
            : self::avatarFallback($class, $name);
    }

    public static function raceOnly(int $race, int $gender = 0, string $size = 'sm', string $loading = 'lazy'): string
    {
        $name = self::RACE_NAMES[$race] ?? 'Raza desconocida';
        return '<span class="character-icon race-icon ' . htmlspecialchars($size, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
            . '" title="' . htmlspecialchars($name, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
            . '" aria-label="' . htmlspecialchars($name, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '">'
            . self::avatar($race, $gender, 'character-icon-img race-icon-img', $loading)
            . '</span>';
    }

    /** Exact original path: /Img/armeria/clases/{classId}.png. Never substitute Warrior for another class. */
    public static function classOnly(int $class, string $size = 'sm', string $loading = 'lazy'): string
    {
        $name = self::CLASS_NAMES[$class] ?? null;
        if ($name === null) return '';

        $classImages = [
            1=>'warrior', 2=>'paladin', 3=>'hunter', 4=>'rogue', 5=>'priest',
            6=>'deathknight', 7=>'shaman', 8=>'mage', 9=>'warlock', 11=>'druid',
        ];
        $imageKey = $classImages[$class] ?? null;
        if ($imageKey === null) return '';

        // Use the same local PNG artwork as the talent calculator (includes Rogue).
        $relative = 'assets/img/calculador-talentos/class-images/' . $imageKey . '.png';
        $found = self::existingImage($relative);
        if ($found === null) return '';

        return '<span class="character-icon class-icon ' . htmlspecialchars($size, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
            . '" title="' . htmlspecialchars($name, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
            . '" aria-label="' . htmlspecialchars($name, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '">'
            . self::imageTag($found, $name, 'character-icon-img class-icon-img', $loading)
            . '</span>';
    }

    public static function faction(int $race, string $size = 'sm', string $loading = 'lazy'): string
    {
        $horde = in_array($race, [2,5,6,8,10], true);
        $name = $horde ? 'Horda' : 'Alianza';
        $relative = 'Img/armeria/facciones/' . ($horde ? '2 2.png' : '1 2.png');
        $found = self::existingImage($relative);
        $content = $found !== null
            ? self::imageTag($found, $name, 'character-icon-img faction-icon-img', $loading)
            : '<span class="character-icon-fallback faction-fallback" aria-hidden="true">' . ($horde ? 'H' : 'A') . '</span>';

        return '<span class="character-icon faction-icon ' . htmlspecialchars($size, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
            . '" title="' . $name . '" aria-label="' . $name . '">' . $content . '</span>';
    }

    /**
     * Original findImage() behavior: look up the slot artwork in GIF, PNG, JPG,
     * JPEG and WebP order. The fallback is only decorative; it is not an item icon.
     */
    public static function slot(int $slot, string $loading = 'lazy'): string
    {
        $files = [
            0=>'head',1=>'neck',2=>'shoulders',3=>'body',4=>'chest',5=>'waist',
            6=>'legs',7=>'feet',8=>'wrists',9=>'hands',10=>'finger',11=>'finger',
            12=>'trinket',13=>'trinket',14=>'body',15=>'mainhand',16=>'offhand',
            17=>'ranged',18=>'tabard',
        ];
        $labels = [0=>'C',1=>'N',2=>'H',3=>'S',4=>'P',5=>'Z',6=>'L',7=>'P',8=>'M',
            9=>'M',10=>'A',11=>'A',12=>'R',13=>'R',14=>'E',15=>'⚔',16=>'🛡',17=>'🏹',18=>'T'];
        $base = $files[$slot] ?? 'body';
        $label = $labels[$slot] ?? '?';
        $found = self::existingImage('Img/armeria/slots/' . $base . '.gif', ['gif','png','jpg','jpeg','webp']);

        if ($found !== null) {
            return self::imageTag($found, 'Ranura ' . $label, 'slot-icon', $loading);
        }

        $safeLabel = htmlspecialchars($label, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="52" height="52" viewBox="0 0 52 52">'
            . '<rect width="52" height="52" rx="3" fill="#0f1420"/>'
            . '<text x="26" y="33" font-size="21" text-anchor="middle" fill="#68748b">' . $safeLabel . '</text></svg>';
        return '<img src="data:image/svg+xml;utf8,' . rawurlencode($svg) . '" class="slot-icon" alt="' . $safeLabel . '">';
    }

    public static function identity(int $race, int $gender, int $class, string $size = 'sm'): string
    {
        return '<span class="character-icons ' . htmlspecialchars($size, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '">'
            . self::raceOnly($race, $gender, $size)
            . self::classOnly($class, $size)
            . self::faction($race, $size)
            . '</span>';
    }
}

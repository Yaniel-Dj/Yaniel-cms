<?php
declare(strict_types=1);

namespace Yaniel\Controllers;

use Yaniel\Core\View;

final class TalentCalculatorController
{
    public function index(): void
    {
        $projectRoot = dirname(__DIR__, 2);
        $assetVersion = static function (string $relativePath) use ($projectRoot): string {
            $absolutePath = $projectRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativePath);
            return is_file($absolutePath) ? (string) filemtime($absolutePath) : '1';
        };

        View::render('talents/index', [
            'pageTitle' => 'Calculador de talentos WotLK 3.3.5a',
            'pageStylesheets' => [
                '/assets/css/talent-calculator.css?v=' . rawurlencode($assetVersion('assets/css/talent-calculator.css')),
            ],
            'pageScripts' => [
                '/assets/js/talent-calculator-i18n-es.js?v=' . rawurlencode($assetVersion('assets/js/talent-calculator-i18n-es.js')),
                '/assets/js/talent-calculator.js?v=' . rawurlencode($assetVersion('assets/js/talent-calculator.js')),
            ],
            'talentDataUrl' => '/assets/data/wotlk-talent-data.json?v=' . rawurlencode($assetVersion('assets/data/wotlk-talent-data.json')),
            'glyphDataUrl' => '/assets/data/wotlk-glyph-data-335a-es.json?v=' . rawurlencode($assetVersion('assets/data/wotlk-glyph-data-335a-es.json')),
            'glyphClassIconsUrl' => '/assets/data/wotlk-glyph-class-icons.json?v=' . rawurlencode($assetVersion('assets/data/wotlk-glyph-class-icons.json')),
            'characterDataUrl' => '/assets/data/wotlk-character-data-335a.json?v=' . rawurlencode($assetVersion('assets/data/wotlk-character-data-335a.json')),
        ]);
    }
}

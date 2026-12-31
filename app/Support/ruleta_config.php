<?php
declare(strict_types=1);

/** Configuración validada de la ruleta. Los importes de oro se guardan en oro entero. */
function ruleta_config(): array
{
    $default = [
        'activa' => true,
        'costo' => 100,
        'premios' => [
            ['nombre' => 'Sin premio', 'tipo' => 'nada', 'valor' => 0, 'cant' => 1, 'peso' => 45],
            ['nombre' => '50 de oro', 'tipo' => 'oro', 'valor' => 50, 'cant' => 1, 'peso' => 30],
            ['nombre' => '200 de oro', 'tipo' => 'oro', 'valor' => 200, 'cant' => 1, 'peso' => 10],
            ['nombre' => 'Bolsa de tejido de escarcha', 'tipo' => 'item', 'valor' => 41599, 'cant' => 1, 'peso' => 10],
            ['nombre' => '5 Emblemas de Escarcha', 'tipo' => 'item', 'valor' => 49426, 'cant' => 5, 'peso' => 4],
            ['nombre' => 'Subida a nivel 80', 'tipo' => 'nivel', 'valor' => 80, 'cant' => 1, 'peso' => 1],
        ],
    ];

    $file = dirname(__DIR__, 2) . '/storage/ruleta.json';
    if (!is_file($file)) return $default;

    $raw = file_get_contents($file);
    $data = is_string($raw) ? json_decode($raw, true) : null;
    if (!is_array($data) || !isset($data['activa'], $data['costo'], $data['premios'])
        || !is_bool($data['activa']) || !is_numeric($data['costo'])
        || (int)$data['costo'] < 1 || (int)$data['costo'] > 200000
        || !is_array($data['premios']) || count($data['premios']) > 50) {
        error_log('[roulette] Configuración inválida; se usan valores seguros y ruleta desactivada.');
        $default['activa'] = false;
        return $default;
    }

    $premios = [];
    $totalPeso = 0;
    $hayPremioNoNivel = false;
    foreach ($data['premios'] as $prize) {
        if (!is_array($prize)) continue;
        $name = trim((string)($prize['nombre'] ?? ''));
        $type = (string)($prize['tipo'] ?? '');
        $value = filter_var($prize['valor'] ?? null, FILTER_VALIDATE_INT);
        $count = filter_var($prize['cant'] ?? 1, FILTER_VALIDATE_INT);
        $weight = filter_var($prize['peso'] ?? null, FILTER_VALIDATE_INT);
        $limits = ['nada' => 0, 'oro' => 200000, 'item' => 16777215, 'nivel' => 80];
        if ($name === '' || !array_key_exists($type, $limits) || $value === false
            || $count === false || $weight === false || $weight < 0 || $weight > 1000000
            || ($type !== 'nada' && ($value < 1 || $value > $limits[$type]))
            || ($type === 'item' && ($count < 1 || $count > 1000))) {
            continue;
        }
        $totalPeso += $weight;
        if ($totalPeso > 10000000) {
            error_log('[roulette] Suma de pesos fuera de rango.');
            $default['activa'] = false;
            return $default;
        }
        if ($type !== 'nivel' && $weight > 0) $hayPremioNoNivel = true;
        $premios[] = [
            'nombre' => mb_substr($name, 0, 60),
            'tipo' => $type,
            'valor' => $type === 'nada' ? 0 : (int)$value,
            'cant' => max(1, (int)$count),
            'peso' => (int)$weight,
        ];
    }

    if (!$premios || !$hayPremioNoNivel || $totalPeso <= 0) {
        error_log('[roulette] No hay premios válidos con peso.');
        $default['activa'] = false;
        return $default;
    }

    return ['activa' => $data['activa'], 'costo' => (int)$data['costo'], 'premios' => $premios];
}

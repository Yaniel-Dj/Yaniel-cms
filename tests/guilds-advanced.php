<?php
declare(strict_types=1);
$root = dirname(__DIR__);
$repository = (string) file_get_contents($root . '/app/Models/CharacterRepository.php');
$view = (string) file_get_contents($root . '/app/Views/guilds/show.php');
$checks = [
 'guild_detail_loads_motd_and_info_when_schema_has_columns' => str_contains($repository, 'guild_info') && str_contains($repository, 'guild_motd'),
 'guild_detail_reads_creation_date_when_available' => str_contains($repository, 'created_at') && str_contains($view, "date('d/m/Y'"),
 'guild_roster_resolves_real_rank_names_when_guild_rank_exists' => str_contains($repository, 'guild_rank gr') && str_contains($repository, 'gr.rname'),
 'guild_roster_has_fallback_rank_labels' => str_contains($repository, 'CASE gm.rank WHEN 0 THEN'),
 'guild_detail_displays_rank_column' => str_contains($view, 'guild_rank_name') && str_contains($view, '<th>Rango</th>'),
 'guild_profile_displays_motd_and_information' => str_contains($view, 'MENSAJE DEL DÍA') && str_contains($view, 'INFORMACIÓN'),
];
$failed = array_keys(array_filter($checks, static fn(bool $ok): bool => !$ok));
foreach ($checks as $name => $ok) echo ($ok ? '[OK] ' : '[FAIL] ') . $name . PHP_EOL;
if ($failed) { fwrite(STDERR, 'Failed: ' . implode(', ', $failed) . PHP_EOL); exit(1); }
echo "OK: advanced guild profile checks passed." . PHP_EOL;

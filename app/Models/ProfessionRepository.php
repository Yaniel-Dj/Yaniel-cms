<?php
declare(strict_types=1);

namespace Yaniel\Models;

use Yaniel\Core\Database;

/**
 * Read-only local profession data for AzerothCore and TrinityCore LK / WotLK 3.3.5a.
 * The catalogue is bundled with the CMS; no external APIs or DBC downloads are used.
 */
final class ProfessionRepository
{
    private const CATALOG = [
        171 => ['es' => 'Alquimia',          'en' => 'Alchemy',          'type' => 'primary'],
        164 => ['es' => 'Herrería',          'en' => 'Blacksmithing',    'type' => 'primary'],
        165 => ['es' => 'Peletería',         'en' => 'Leatherworking',   'type' => 'primary'],
        202 => ['es' => 'Ingeniería',        'en' => 'Engineering',     'type' => 'primary'],
        197 => ['es' => 'Sastrería',         'en' => 'Tailoring',        'type' => 'primary'],
        333 => ['es' => 'Encantamiento',     'en' => 'Enchanting',       'type' => 'primary'],
        755 => ['es' => 'Joyería',           'en' => 'Jewelcrafting',    'type' => 'primary'],
        773 => ['es' => 'Inscripción',       'en' => 'Inscription',      'type' => 'primary'],
        182 => ['es' => 'Herboristería',     'en' => 'Herbalism',        'type' => 'primary'],
        186 => ['es' => 'Minería',           'en' => 'Mining',           'type' => 'primary'],
        393 => ['es' => 'Desuello',          'en' => 'Skinning',         'type' => 'primary'],
        185 => ['es' => 'Cocina',            'en' => 'Cooking',          'type' => 'secondary'],
        356 => ['es' => 'Pesca',             'en' => 'Fishing',          'type' => 'secondary'],
        129 => ['es' => 'Primeros auxilios', 'en' => 'First Aid',        'type' => 'secondary'],
    ];

    public static function catalog(string $language = 'es'): array
    {
        $language = $language === 'en' ? 'en' : 'es';
        $catalog = [];
        foreach (self::CATALOG as $id => $profession) {
            $catalog[$id] = [
                'id' => $id,
                'name' => $profession[$language],
                'type' => $profession['type'],
            ];
        }
        uasort($catalog, static fn(array $a, array $b): int => strcasecmp($a['name'], $b['name']));
        return $catalog;
    }

    public function overview(): array
    {
        $ids = array_keys(self::CATALOG);
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = Database::connection('characters')->prepare(
            "SELECT COUNT(*) AS entries,
                    COUNT(DISTINCT cs.guid) AS characters,
                    COUNT(DISTINCT cs.skill) AS professions
             FROM character_skills cs
             INNER JOIN characters c ON c.guid = cs.guid
             WHERE cs.skill IN ({$placeholders}) AND cs.value > 0"
        );
        $stmt->execute($ids);
        $row = $stmt->fetch() ?: [];

        return [
            'entries' => (int) ($row['entries'] ?? 0),
            'characters' => (int) ($row['characters'] ?? 0),
            'professions' => (int) ($row['professions'] ?? 0),
        ];
    }

    public function countsByProfession(): array
    {
        $ids = array_keys(self::CATALOG);
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = Database::connection('characters')->prepare(
            "SELECT cs.skill, COUNT(DISTINCT cs.guid) AS characters
             FROM character_skills cs
             INNER JOIN characters c ON c.guid = cs.guid
             WHERE cs.skill IN ({$placeholders}) AND cs.value > 0
             GROUP BY cs.skill"
        );
        $stmt->execute($ids);
        $counts = [];
        foreach ($stmt->fetchAll() as $row) {
            $counts[(int) $row['skill']] = (int) $row['characters'];
        }
        return $counts;
    }

    /** Count unique characters, not skill rows, so the directory stays compact. */
    public function countCharacters(?int $professionId, string $type, string $search): int
    {
        [$where, $params] = $this->filters($professionId, $type, $search);
        $stmt = Database::connection('characters')->prepare(
            "SELECT COUNT(DISTINCT c.guid)
             FROM characters c
             INNER JOIN character_skills cs ON cs.guid = c.guid
             WHERE {$where}"
        );
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    /** One row per character, with a compact list of their learned professions. */
    public function searchCharacters(
        ?int $professionId,
        string $type,
        string $search,
        int $limit = 30,
        int $offset = 0
    ): array {
        [$where, $params] = $this->filters($professionId, $type, $search);
        $limit = max(1, min(60, $limit));
        $offset = max(0, $offset);

        $stmt = Database::connection('characters')->prepare(
            "SELECT c.guid, c.name, c.race, c.class, c.gender, c.level, c.online,
                    COUNT(DISTINCT cs.skill) AS profession_count,
                    GROUP_CONCAT(DISTINCT cs.skill ORDER BY cs.skill SEPARATOR ',') AS profession_ids
             FROM characters c
             INNER JOIN character_skills cs ON cs.guid = c.guid
             WHERE {$where}
             GROUP BY c.guid, c.name, c.race, c.class, c.gender, c.level, c.online
             ORDER BY c.level DESC, c.name ASC
             LIMIT {$limit} OFFSET {$offset}"
        );
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /** Fetch the selected character and guild for its profession profile. */
    public function findCharacter(int $guid): ?array
    {
        if ($guid <= 0) return null;

        $stmt = Database::connection('characters')->prepare(
            "SELECT c.guid, c.name, c.race, c.class, c.gender, c.level, c.online,
                    COALESCE(g.name, '') AS guild_name
             FROM characters c
             LEFT JOIN guild_member gm ON gm.guid = c.guid
             LEFT JOIN guild g ON g.guildid = gm.guildid
             WHERE c.guid = ?
             LIMIT 1"
        );
        $stmt->execute([$guid]);
        return $stmt->fetch() ?: null;
    }

    /** Return every learned profession for the selected character, regardless of list filters. */
    public function skillsForCharacter(int $guid): array
    {
        $ids = array_keys(self::CATALOG);
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = Database::connection('characters')->prepare(
            "SELECT skill, value AS skill_value, `max` AS skill_max
             FROM character_skills
             WHERE guid = ? AND skill IN ({$placeholders}) AND value > 0
             ORDER BY skill ASC"
        );
        $stmt->execute(array_merge([$guid], $ids));
        return $stmt->fetchAll();
    }

    /** @return array{0:string,1:array<int,mixed>} */
    private function filters(?int $professionId, string $type, string $search): array
    {
        $catalog = self::CATALOG;
        if ($type === 'primary' || $type === 'secondary') {
            $catalog = array_filter($catalog, static fn(array $item): bool => $item['type'] === $type);
        }
        $ids = array_keys($catalog);
        if ($professionId !== null && isset($catalog[$professionId])) {
            $ids = [$professionId];
        }
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $where = "cs.skill IN ({$placeholders}) AND cs.value > 0";
        $params = array_values($ids);
        if ($search !== '') {
            $where .= ' AND c.name LIKE ?';
            $params[] = '%' . $search . '%';
        }
        return [$where, $params];
    }
}

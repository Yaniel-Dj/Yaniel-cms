<?php
declare(strict_types=1);

namespace Yaniel\Models;

use PDO;
use RuntimeException;
use Yaniel\Core\Database;
use Yaniel\Core\Env;
use Yaniel\Core\GameCoreSchema;

final class AchievementsRepository
{
    private ?array $source = null;
    private ?string $rankedSql = null;

    public function sourceInfo(): array
    {
        try {
            $source = $this->resolveSource();
            return [
                'available' => true,
                'table' => $source['table'],
                'complete' => $source['complete'],
                'message' => $source['complete']
                    ? 'Puntos leídos desde world.achievement.'
                    : 'Aviso: world.achievement_dbc puede contener solo logros añadidos o sobrescritos; el ranking podría no incluir todos los puntos del DBC oficial.',
            ];
        } catch (RuntimeException $exception) {
            return ['available' => false, 'table' => null, 'complete' => false, 'message' => $exception->getMessage()];
        }
    }

    public function summary(): array
    {
        $sql = 'SELECT COUNT(*) AS characters, COALESCE(SUM(total_points),0) AS points, COALESCE(SUM(achievement_count),0) AS completions FROM (' . $this->rankedSql() . ') ranked';
        $row = Database::connection('characters')->query($sql)->fetch() ?: [];
        return [
            'characters' => (int) ($row['characters'] ?? 0),
            'points' => (int) ($row['points'] ?? 0),
            'completions' => (int) ($row['completions'] ?? 0),
        ];
    }

    public function countLeaderboard(string $search = '', int $class = 0, string $faction = ''): int
    {
        [$where, $params] = $this->filters($search, $class, $faction);
        $statement = Database::connection('characters')->prepare('SELECT COUNT(*) FROM (' . $this->rankedSql() . ') ranked' . $where);
        $statement->execute($params);
        return (int) $statement->fetchColumn();
    }

    public function leaderboard(string $search = '', int $class = 0, string $faction = '', int $limit = 25, int $offset = 0): array
    {
        [$where, $params] = $this->filters($search, $class, $faction);
        $limit = max(1, min(100, $limit));
        $offset = max(0, $offset);
        $sql = 'SELECT ranked.guid, ranked.name, ranked.race, ranked.class, ranked.gender, ranked.level, ranked.online, ranked.achievement_count, ranked.mapped_achievement_count, ranked.total_points FROM (' . $this->rankedSql() . ') ranked' . $where . ' ORDER BY ranked.total_points DESC, ranked.achievement_count DESC, ranked.name ASC LIMIT ? OFFSET ?';
        $statement = Database::connection('characters')->prepare($sql);
        $position = 1;
        foreach ($params as $value) {
            $statement->bindValue($position++, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $statement->bindValue($position++, $limit, PDO::PARAM_INT);
        $statement->bindValue($position, $offset, PDO::PARAM_INT);
        $statement->execute();
        return $statement->fetchAll();
    }

    /**
     * Find a character independently of the leaderboard so characters with zero-point
     * achievements can still have their achievement history opened.
     */
    public function findCharacter(int $guid): ?array
    {
        if ($guid <= 0) {
            return null;
        }

        $db = Database::connection('characters');
        $columns = GameCoreSchema::tableColumns($db, 'characters');
        foreach (['guid', 'name', 'race', 'class', 'level'] as $required) {
            if (!isset($columns[$required])) {
                throw new RuntimeException('La tabla characters no contiene las columnas necesarias para consultar los logros del personaje.');
            }
        }

        $quote = static fn(string $identifier): string => chr(96) . $identifier . chr(96);
        $gender = isset($columns['gender']) ? $quote($columns['gender']) : '0';
        $online = isset($columns['online']) ? $quote($columns['online']) : '0';
        $sql = 'SELECT ' . $quote($columns['guid']) . ' AS guid, ' . $quote($columns['name']) . ' AS name, '
            . $quote($columns['race']) . ' AS race, ' . $quote($columns['class']) . ' AS class, '
            . $quote($columns['level']) . ' AS level, ' . $gender . ' AS gender, ' . $online . ' AS online '
            . 'FROM characters WHERE ' . $quote($columns['guid']) . ' = ? LIMIT 1';
        $statement = $db->prepare($sql);
        $statement->execute([$guid]);
        $character = $statement->fetch();
        return is_array($character) ? $character : null;
    }

    /**
     * Return earned achievement details. character_achievement.date is a Unix timestamp
     * in both supported WotLK cores.
     *
     * @return list<array{achievement_id:int,earned_at:int,name:string,name_available:bool,points:int}>
     */
    public function characterAchievements(int $guid, int $limit = 50, int $offset = 0): array
    {
        if ($guid <= 0) {
            return [];
        }

        $db = Database::connection('characters');
        $columns = GameCoreSchema::tableColumns($db, 'character_achievement');
        foreach (['guid', 'achievement', 'date'] as $required) {
            if (!isset($columns[$required])) {
                throw new RuntimeException('La tabla character_achievement no contiene guid, achievement y date.');
            }
        }

        $quote = static fn(string $identifier): string => chr(96) . $identifier . chr(96);
        $limit = max(1, min(100, $limit));
        $offset = max(0, $offset);
        $sql = 'SELECT ' . $quote($columns['achievement']) . ' AS achievement_id, '
            . $quote($columns['date']) . ' AS earned_at FROM character_achievement WHERE '
            . $quote($columns['guid']) . ' = ? ORDER BY ' . $quote($columns['date']) . ' DESC, '
            . $quote($columns['achievement']) . ' ASC LIMIT ? OFFSET ?';
        $statement = $db->prepare($sql);
        $statement->bindValue(1, $guid, PDO::PARAM_INT);
        $statement->bindValue(2, $limit, PDO::PARAM_INT);
        $statement->bindValue(3, $offset, PDO::PARAM_INT);
        $statement->execute();
        $rows = $statement->fetchAll();
        if ($rows === []) {
            return [];
        }

        $ids = array_values(array_unique(array_map(static fn(array $row): int => (int) $row['achievement_id'], $rows)));
        $catalog = $this->achievementCatalog($ids);
        $result = [];
        foreach ($rows as $row) {
            $id = (int) ($row['achievement_id'] ?? 0);
            $entry = $catalog[$id] ?? [];
            $name = trim((string) ($entry['name'] ?? ''));
            $result[] = [
                'achievement_id' => $id,
                'earned_at' => (int) ($row['earned_at'] ?? 0),
                'name' => $name,
                'name_available' => $name !== '',
                'points' => (int) ($entry['points'] ?? 0),
            ];
        }

        return $result;
    }

    public function characterAchievementCount(int $guid): int
    {
        if ($guid <= 0) {
            return 0;
        }

        $db = Database::connection('characters');
        $columns = GameCoreSchema::tableColumns($db, 'character_achievement');
        if (!isset($columns['guid'])) {
            throw new RuntimeException('La tabla character_achievement no contiene la columna guid.');
        }
        $quote = static fn(string $identifier): string => chr(96) . $identifier . chr(96);
        $statement = $db->prepare('SELECT COUNT(*) FROM character_achievement WHERE ' . $quote($columns['guid']) . ' = ?');
        $statement->execute([$guid]);
        return (int) $statement->fetchColumn();
    }

    /**
     * @return array{achievement_count:int,mapped_achievement_count:int,total_points:int}
     */
    public function characterSummary(int $guid): array
    {
        if ($guid <= 0) {
            return ['achievement_count' => 0, 'mapped_achievement_count' => 0, 'total_points' => 0];
        }

        $source = $this->resolveSource();
        $worldDatabase = Env::required('DB_WORLD_DATABASE');
        if (!preg_match('/^[A-Za-z0-9_]+$/', $worldDatabase)) {
            throw new RuntimeException('El nombre de la base world no es válido en la configuración del CMS.');
        }

        $db = Database::connection('characters');
        $columns = GameCoreSchema::tableColumns($db, 'character_achievement');
        foreach (['guid', 'achievement'] as $required) {
            if (!isset($columns[$required])) {
                throw new RuntimeException('La tabla character_achievement no coincide con el esquema WotLK esperado.');
            }
        }

        $quote = static fn(string $identifier): string => chr(96) . $identifier . chr(96);
        $id = $quote($source['id_column']);
        $points = $quote($source['points_column']);
        $table = $quote($worldDatabase) . '.' . $quote($source['table']);
        $sql = 'SELECT COUNT(ca.' . $quote($columns['achievement']) . ') AS achievement_count, '
            . 'COUNT(ap.' . $id . ') AS mapped_achievement_count, COALESCE(SUM(ap.' . $points . '),0) AS total_points '
            . 'FROM character_achievement ca LEFT JOIN ' . $table . ' ap ON ap.' . $id
            . ' = ca.' . $quote($columns['achievement']) . ' WHERE ca.' . $quote($columns['guid']) . ' = ?';
        $statement = $db->prepare($sql);
        $statement->execute([$guid]);
        $row = $statement->fetch() ?: [];
        return [
            'achievement_count' => (int) ($row['achievement_count'] ?? 0),
            'mapped_achievement_count' => (int) ($row['mapped_achievement_count'] ?? 0),
            'total_points' => (int) ($row['total_points'] ?? 0),
        ];
    }

    private function rankedSql(): string
    {
        if ($this->rankedSql !== null) {
            return $this->rankedSql;
        }

        $source = $this->resolveSource();
        $db = Database::connection('characters');
        $characterColumns = GameCoreSchema::tableColumns($db, 'characters');
        $achievementColumns = GameCoreSchema::tableColumns($db, 'character_achievement');
        foreach (['guid', 'name', 'race', 'class', 'level'] as $required) {
            if (!isset($characterColumns[$required])) {
                throw new RuntimeException('La tabla characters no contiene las columnas necesarias para mostrar el ranking de logros.');
            }
        }
        foreach (['guid', 'achievement'] as $required) {
            if (!isset($achievementColumns[$required])) {
                throw new RuntimeException('La tabla character_achievement no coincide con el esquema WotLK esperado.');
            }
        }

        $worldDatabase = Env::required('DB_WORLD_DATABASE');
        if (!preg_match('/^[A-Za-z0-9_]+$/', $worldDatabase)) {
            throw new RuntimeException('El nombre de la base world no es válido en la configuración del CMS.');
        }

        $quote = static fn(string $identifier): string => chr(96) . $identifier . chr(96);
        $character = static fn(string $column): string => 'c.' . $quote($column);
        $earned = static fn(string $column): string => 'ca.' . $quote($column);
        $catalog = static fn(string $column): string => 'ap.' . $quote($column);
        $gender = isset($characterColumns['gender']) ? $character($characterColumns['gender']) : '0';
        $online = isset($characterColumns['online']) ? $character($characterColumns['online']) : '0';
        $optional = '';
        if (isset($characterColumns['gender'])) {
            $optional .= ', ' . $character($characterColumns['gender']);
        }
        if (isset($characterColumns['online'])) {
            $optional .= ', ' . $character($characterColumns['online']);
        }

        $id = $source['id_column'];
        $points = $source['points_column'];
        $table = $source['table'];
        $worldTable = $quote($worldDatabase) . '.' . $quote($table);
        $this->rankedSql = 'SELECT ' . $character($characterColumns['guid']) . ' AS guid, '
            . $character($characterColumns['name']) . ' AS name, ' . $character($characterColumns['race']) . ' AS race, '
            . $character($characterColumns['class']) . ' AS class, ' . $gender . ' AS gender, '
            . $character($characterColumns['level']) . ' AS level, ' . $online . ' AS online, '
            . 'COUNT(' . $earned($achievementColumns['achievement']) . ') AS achievement_count, '
            . 'COUNT(' . $catalog($id) . ') AS mapped_achievement_count, COALESCE(SUM(' . $catalog($points) . '),0) AS total_points '
            . 'FROM characters c INNER JOIN character_achievement ca ON '
            . $earned($achievementColumns['guid']) . ' = ' . $character($characterColumns['guid'])
            . ' LEFT JOIN ' . $worldTable . ' ap ON ' . $catalog($id) . ' = ' . $earned($achievementColumns['achievement'])
            . ' GROUP BY ' . $character($characterColumns['guid']) . ', ' . $character($characterColumns['name']) . ', '
            . $character($characterColumns['race']) . ', ' . $character($characterColumns['class']) . ', '
            . $character($characterColumns['level']) . $optional
            . ' HAVING COALESCE(SUM(' . $catalog($points) . '),0) > 0';

        return $this->rankedSql;
    }

    /**
     * Merge names and point values from both supported world catalog tables.
     * achievement_dbc contains localized Title_Lang fields when the core imported
     * its DBC overrides; the local Achievement.dbc fills in the base game entries.
     *
     * @param list<int> $ids
     * @return array<int,array{name:string,points:int}>
     */
    private function achievementCatalog(array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids), static fn(int $id): bool => $id > 0)));
        if ($ids === []) {
            return [];
        }

        $catalog = [];
        $world = Database::connection('world');
        $quote = static fn(string $identifier): string => chr(96) . $identifier . chr(96);
        $titleCandidates = [
            'title_lang_eses', 'title_lang_esmx', 'name_lang_eses', 'name_lang_esmx',
            'name', 'title', 'achievement_name',
            'title_lang_enus', 'title_lang_engb', 'name_lang_enus', 'name_lang_engb',
            'title_lang', 'name_lang',
        ];

        foreach (['achievement_dbc', 'achievement'] as $table) {
            if (!GameCoreSchema::hasTable($world, $table)) {
                continue;
            }

            $columns = GameCoreSchema::tableColumns($world, $table);
            $idColumn = $columns['id'] ?? null;
            if ($idColumn === null) {
                continue;
            }

            $pointsColumn = $columns['points'] ?? null;
            $nameExpressions = [];
            foreach ($titleCandidates as $candidate) {
                $column = $columns[$candidate] ?? null;
                if ($column !== null && preg_match('/^[A-Za-z0-9_]+$/', $column)) {
                    $nameExpressions[] = 'NULLIF(TRIM(' . $quote($column) . "), '')";
                }
            }

            if ($pointsColumn === null && $nameExpressions === []) {
                continue;
            }

            $nameExpression = $nameExpressions === [] ? 'NULL' : 'COALESCE(' . implode(', ', $nameExpressions) . ')';
            $pointsExpression = $pointsColumn === null ? 'NULL' : $quote($pointsColumn);
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $sql = 'SELECT ' . $quote($idColumn) . ' AS achievement_id, ' . $pointsExpression . ' AS points, '
                . $nameExpression . ' AS achievement_name FROM ' . $quote($table)
                . ' WHERE ' . $quote($idColumn) . ' IN (' . $placeholders . ')';
            $statement = $world->prepare($sql);
            $statement->execute($ids);

            foreach ($statement->fetchAll() as $row) {
                $id = (int) ($row['achievement_id'] ?? 0);
                if ($id <= 0) {
                    continue;
                }
                $catalog[$id] ??= ['name' => '', 'points' => 0];
                $name = trim((string) ($row['achievement_name'] ?? ''));
                if ($catalog[$id]['name'] === '' && $name !== '') {
                    $catalog[$id]['name'] = $name;
                }
                if ($catalog[$id]['points'] === 0 && $row['points'] !== null) {
                    $catalog[$id]['points'] = (int) $row['points'];
                }
            }
        }

        foreach ($this->readLocalAchievementNames($ids) as $id => $name) {
            $catalog[$id] ??= ['name' => '', 'points' => 0];
            if ($catalog[$id]['name'] === '' && $name !== '') {
                $catalog[$id]['name'] = $name;
            }
        }

        foreach ($ids as $id) {
            $catalog[$id] ??= ['name' => '', 'points' => 0];
        }

        return $catalog;
    }

    /**
     * Read the 3.3.5a Achievement.dbc from the CMS assets folder.
     * DBC name fields 4-19 contain locale strings; esES and esMX are fields 10 and 11.
     *
     * @param list<int> $ids
     * @return array<int,string>
     */
    private function readLocalAchievementNames(array $ids): array
    {
        static $names = null;
        if ($names === null) {
            $names = [];
            $root = defined('YANIEL_ROOT') ? YANIEL_ROOT : dirname(__DIR__, 2);
            $paths = [
                $root . '/assets/data/achievements/Achievement.dbc',
                $root . '/assets/data/world-map/dbc/Achievement.dbc',
            ];
            $bytes = false;
            foreach ($paths as $path) {
                if (is_file($path) && is_readable($path)) {
                    $bytes = file_get_contents($path);
                    if (is_string($bytes)) {
                        break;
                    }
                }
            }

            if (!is_string($bytes) || strlen($bytes) < 20 || substr($bytes, 0, 4) !== 'WDBC') {
                return [];
            }

            $header = unpack('Vrecords/Vfields/VrecordSize/VstringSize', substr($bytes, 4, 16));
            if (!is_array($header)
                || (int) $header['records'] < 1
                || (int) $header['records'] > 20000
                || (int) $header['fields'] !== 62
                || (int) $header['recordSize'] !== 248
            ) {
                error_log('[achievements] Achievement.dbc has an unexpected WotLK 3.3.5a schema.');
                return [];
            }

            $recordCount = (int) $header['records'];
            $recordSize = (int) $header['recordSize'];
            $stringSize = (int) $header['stringSize'];
            $stringStart = 20 + ($recordCount * $recordSize);
            if ($stringSize < 1 || $stringStart + $stringSize > strlen($bytes)) {
                error_log('[achievements] Achievement.dbc is truncated.');
                return [];
            }

            $nameFields = [10, 11, 4, 5, 6, 7, 8, 9, 12, 13, 14, 15, 16, 17, 18, 19];
            for ($index = 0; $index < $recordCount; $index++) {
                $record = substr($bytes, 20 + ($index * $recordSize), $recordSize);
                $idValue = unpack('Vvalue', substr($record, 0, 4));
                $id = (int) ($idValue['value'] ?? 0);
                if ($id <= 0) {
                    continue;
                }

                foreach ($nameFields as $field) {
                    $offsetValue = unpack('Vvalue', substr($record, $field * 4, 4));
                    $offset = (int) ($offsetValue['value'] ?? 0);
                    if ($offset >= $stringSize) {
                        continue;
                    }
                    $start = $stringStart + $offset;
                    $end = strpos($bytes, "\0", $start);
                    if ($end === false) {
                        $end = $stringStart + $stringSize;
                    }
                    $name = trim(substr($bytes, $start, $end - $start));
                    if ($name !== '' && preg_match('//u', $name) === 1) {
                        $names[$id] = $name;
                        break;
                    }
                }
            }
        }

        $requested = array_fill_keys(array_map('intval', $ids), true);
        return array_intersect_key($names, $requested);
    }

    private function resolveSource(): array
    {
        if ($this->source !== null) {
            return $this->source;
        }

        $characters = Database::connection('characters');
        if (!GameCoreSchema::hasTable($characters, 'character_achievement')) {
            throw new RuntimeException('No se encontró characters.character_achievement. Comprueba que el reino tenga habilitado el sistema de logros WotLK.');
        }

        $world = Database::connection('world');
        foreach (['achievement', 'achievement_dbc'] as $table) {
            if (!GameCoreSchema::hasTable($world, $table)) {
                continue;
            }
            $columns = GameCoreSchema::tableColumns($world, $table);
            $id = $columns['id'] ?? null;
            $points = $columns['points'] ?? null;
            if ($id === null || $points === null) {
                continue;
            }
            $this->source = [
                'table' => $table,
                'id_column' => $id,
                'points_column' => $points,
                'complete' => $table === 'achievement',
            ];
            return $this->source;
        }

        throw new RuntimeException('No se encontró una tabla de puntos compatible en world. El módulo original utiliza world.achievement con las columnas id y points. Para calcular el ranking completo también se puede preparar un catálogo local a partir de Achievement.dbc; no se modificarán las bases del emulador.');
    }

    private function filters(string $search, int $class, string $faction): array
    {
        $where = [];
        $params = [];
        $search = trim($search);
        if ($search !== '') {
            $where[] = 'ranked.name LIKE ?';
            $params[] = '%' . $search . '%';
        }
        if (in_array($class, [1, 2, 3, 4, 5, 6, 7, 8, 9, 11], true)) {
            $where[] = 'ranked.class = ?';
            $params[] = $class;
        }
        if ($faction === 'alliance') {
            $where[] = 'ranked.race IN (1,3,4,7,11)';
        } elseif ($faction === 'horde') {
            $where[] = 'ranked.race IN (2,5,6,8,10)';
        }
        return [$where !== [] ? ' WHERE ' . implode(' AND ', $where) : '', $params];
    }
}

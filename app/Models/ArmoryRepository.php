<?php
declare(strict_types=1);

namespace Yaniel\Models;

use Throwable;
use Yaniel\Core\Database;

/**
 * Read-only data access for the public WoW 3.3.5 character armory.
 * Character data comes from the characters database; item definitions come from world.
 */
final class ArmoryRepository
{
    public function searchPublic(string $search = '', int $limit = 100): array
    {
        $pdo = Database::connection('characters');
        $limit = max(1, min(100, $limit));

        if ($search !== '') {
            $needle = function_exists('mb_strtolower')
                ? mb_strtolower($search, 'UTF-8')
                : strtolower($search);
            $stmt = $pdo->prepare(
                'SELECT guid,name,race,class,gender,level,online
                 FROM characters
                 WHERE LOWER(name) LIKE ?
                 ORDER BY level DESC,name ASC
                 LIMIT ' . $limit
            );
            $stmt->execute(['%' . $needle . '%']);
        } else {
            $stmt = $pdo->query(
                'SELECT guid,name,race,class,gender,level,online
                 FROM characters
                 ORDER BY level DESC,name ASC
                 LIMIT ' . $limit
            );
        }

        return $stmt->fetchAll();
    }

    /** Return the full public character sheet or null when the GUID does not exist. */
    public function findPublicByGuid(int $guid): ?array
    {
        if ($guid <= 0) {
            return null;
        }

        $characters = Database::connection('characters');
        $stmt = $characters->prepare(
            'SELECT guid,name,race,class,gender,level,chosenTitle,totalKills,
                    totalHonorPoints,arenaPoints,money,totaltime,online
             FROM characters
             WHERE guid = ?
             LIMIT 1'
        );
        $stmt->execute([$guid]);
        $character = $stmt->fetch();
        if (!$character) {
            return null;
        }

        $character['guild'] = $this->findGuild($characters, $guid);
        $character['equipment'] = $this->findEquipment($characters, $guid);
        $character['avg_ilvl'] = $this->averageItemLevel($character['equipment']);
        $character['title_name'] = self::titleName((int) ($character['chosenTitle'] ?? 0));
        $character['reputations'] = $this->findReputations($characters, $guid);

        return $character;
    }


    /**
     * Build a character-bound WotLK mount collection from learned character spells.
     * A mount with alternative spell IDs is counted once when any variant is known.
     */
    public function findMountCollection(int $guid): array
    {
        if ($guid <= 0) {
            return ['items' => [], 'counts' => ['total' => 0, 'owned' => 0, 'missing' => 0, 'percent' => 0]];
        }

        $mounts = MountCatalog::all();
        try {
            $mounts = ArmoryCollectionMetadata::enrichMounts(Database::connection('world'), $mounts);
        } catch (Throwable $exception) {
            error_log('[armory:mount-metadata] ' . $exception->getMessage());
        }
        $spellIdMap = [];
        foreach ($mounts as $mount) {
            foreach ((array) ($mount['spell_ids'] ?? []) as $spellId) {
                $spellId = (int) $spellId;
                if ($spellId > 0) $spellIdMap[$spellId] = $spellId;
            }
        }
        $spellIds = array_values($spellIdMap);
        if (!$mounts || !$spellIds) {
            return ['items' => [], 'counts' => ['total' => 0, 'owned' => 0, 'missing' => 0, 'percent' => 0]];
        }

        $placeholders = implode(',', array_fill(0, count($spellIds), '?'));
        $charactersDb = Database::connection('characters');
        $hasSpecMask = (bool) $charactersDb->query("SHOW COLUMNS FROM character_spell LIKE 'specMask'")->fetchColumn();
        if ($hasSpecMask) {
            $spellSql = "SELECT spell FROM character_spell WHERE guid = ? AND specMask > 0 AND spell IN ({$placeholders})";
        } else {
            // TrinityCore LK stores learned spells with active/disabled flags and has no specMask column.
            $spellSql = "SELECT spell FROM character_spell WHERE guid = ? AND disabled = 0 AND spell IN ({$placeholders})";
        }
        $stmt = $charactersDb->prepare($spellSql);
        $stmt->execute(array_merge([$guid], $spellIds));
        $knownSpells = [];
        foreach ($stmt->fetchAll() as $row) {
            $knownSpells[(int) $row['spell']] = true;
        }

        $ownedCount = 0;
        foreach ($mounts as &$mount) {
            $ownedSpellIds = [];
            foreach ($mount['spell_ids'] as $spellId) {
                if (isset($knownSpells[$spellId])) $ownedSpellIds[] = $spellId;
            }
            $mount['owned'] = $ownedSpellIds !== [];
            $mount['owned_spell_ids'] = $ownedSpellIds;
            if ($mount['owned']) $ownedCount++;
        }
        unset($mount);

        $total = count($mounts);
        $missing = max(0, $total - $ownedCount);

        return [
            'items' => $mounts,
            'counts' => [
                'total' => $total,
                'owned' => $ownedCount,
                'missing' => $missing,
                'percent' => $total > 0 ? (int) round(($ownedCount / $total) * 100) : 0,
            ],
        ];
    }


    /**
     * Build a WotLK non-combat companion collection from learned character spells.
     * Hunter and warlock combat pets are intentionally excluded.
     */
    public function findPetCollection(int $guid): array
    {
        if ($guid <= 0) return ['items' => [], 'counts' => ['total' => 0, 'owned' => 0, 'missing' => 0, 'percent' => 0]];
        $pets = PetCatalog::all();
        try {
            $pets = ArmoryCollectionMetadata::discoverPets(Database::connection('world'), $pets);
        } catch (Throwable $exception) {
            error_log('[armory:pet-metadata] ' . $exception->getMessage());
        }
        $spellIdMap = [];
        foreach ($pets as $pet) {
            foreach ((array) ($pet['spell_ids'] ?? []) as $spellId) {
                $spellId = (int) $spellId;
                if ($spellId > 0) $spellIdMap[$spellId] = $spellId;
            }
        }
        $spellIds = array_values($spellIdMap);
        if (!$pets || !$spellIds) return ['items' => [], 'counts' => ['total' => count($pets), 'owned' => 0, 'missing' => count($pets), 'percent' => 0]];

        $placeholders = implode(',', array_fill(0, count($spellIds), '?'));
        $db = Database::connection('characters');
        $hasSpecMask = (bool) $db->query("SHOW COLUMNS FROM character_spell LIKE 'specMask'")->fetchColumn();
        $sql = $hasSpecMask
            ? "SELECT spell FROM character_spell WHERE guid = ? AND specMask > 0 AND spell IN ({$placeholders})"
            : "SELECT spell FROM character_spell WHERE guid = ? AND disabled = 0 AND spell IN ({$placeholders})";
        $stmt = $db->prepare($sql);
        $stmt->execute(array_merge([$guid], $spellIds));
        $known = [];
        foreach ($stmt->fetchAll() as $row) $known[(int) $row['spell']] = true;

        $owned = 0;
        foreach ($pets as &$pet) {
            $pet['owned_spell_ids'] = array_values(array_filter($pet['spell_ids'], static fn(int $id): bool => isset($known[$id])));
            $pet['owned'] = $pet['owned_spell_ids'] !== [];
            if ($pet['owned']) $owned++;
        }
        unset($pet);
        $total = count($pets);
        return ['items' => $pets, 'counts' => [
            'total' => $total, 'owned' => $owned, 'missing' => max(0, $total - $owned),
            'percent' => $total > 0 ? (int) round($owned / $total * 100) : 0,
        ]];
    }

    private function findGuild(\PDO $characters, int $guid): ?array
    {
        try {
            $stmt = $characters->prepare(
                'SELECT g.guildid,g.name AS guild_name
                 FROM guild_member gm
                 JOIN guild g ON g.guildid = gm.guildid
                 WHERE gm.guid = ?
                 LIMIT 1'
            );
            $stmt->execute([$guid]);
            return $stmt->fetch() ?: null;
        } catch (Throwable $exception) {
            error_log('[armory:guild] ' . $exception->getMessage());
            return null;
        }
    }

    private function findEquipment(\PDO $characters, int $guid): array
    {
        $stmt = $characters->prepare(
            'SELECT ci.slot,ii.itemEntry
             FROM character_inventory ci
             JOIN item_instance ii ON ci.item = ii.guid
             WHERE ci.guid = ? AND ci.bag = 0 AND ci.slot BETWEEN 0 AND 18'
        );
        $stmt->execute([$guid]);

        $entriesBySlot = [];
        foreach ($stmt->fetchAll() as $row) {
            $slot = (int) $row['slot'];
            $entry = (int) $row['itemEntry'];
            if ($entry > 0) {
                $entriesBySlot[$slot] = $entry;
            }
        }
        if (!$entriesBySlot) {
            return [];
        }

        $world = Database::connection('world');
        $entries = array_values(array_unique($entriesBySlot));
        $placeholders = implode(',', array_fill(0, count($entries), '?'));
        $queries = [
            "SELECT entry,name,Quality,ItemLevel,RequiredLevel,armor,dmg_min1,dmg_max1,delay,
                    stat_type1,stat_value1,stat_type2,stat_value2,stat_type3,stat_value3,description
             FROM item_template WHERE entry IN ({$placeholders})",
            "SELECT entry,name,Quality,ItemLevel,RequiredLevel,armor,dmg_min1,dmg_max1,delay,
                    stat_type1,stat_value1,stat_type2,stat_value2,stat_type3,stat_value3,Description AS description
             FROM item_template WHERE entry IN ({$placeholders})",
            "SELECT entry,name,Quality,ItemLevel,RequiredLevel,armor,dmg_min1,dmg_max1,delay,
                    stat_type1,stat_value1,stat_type2,stat_value2,stat_type3,stat_value3
             FROM item_template WHERE entry IN ({$placeholders})",
            "SELECT entry,name,Quality,ItemLevel,RequiredLevel,armor,dmg_min1,dmg_max1,delay
             FROM item_template WHERE entry IN ({$placeholders})",
        ];

        $itemsByEntry = [];
        $lastException = null;
        foreach ($queries as $sql) {
            try {
                $itemsStmt = $world->prepare($sql);
                $itemsStmt->execute($entries);
                foreach ($itemsStmt->fetchAll() as $item) {
                    $itemsByEntry[(int) $item['entry']] = $item;
                }
                $lastException = null;
                break;
            } catch (Throwable $exception) {
                $lastException = $exception;
            }
        }
        if ($lastException !== null) {
            throw $lastException;
        }

        $equipment = [];
        foreach ($entriesBySlot as $slot => $entry) {
            if (isset($itemsByEntry[$entry])) {
                $equipment[$slot] = $itemsByEntry[$entry];
            }
        }
        ksort($equipment);
        return $equipment;
    }

    private function averageItemLevel(array $equipment): int
    {
        $total = 0;
        $count = 0;
        // Match the original armeria.php: average all equipped entries that expose ItemLevel.
        foreach ($equipment as $item) {
            $itemLevel = (int) ($item['ItemLevel'] ?? 0);
            if ($itemLevel > 0) {
                $total += $itemLevel;
                $count++;
            }
        }
        return $count > 0 ? (int) round($total / $count) : 0;
    }

    private function findReputations(\PDO $characters, int $guid): array
    {
        try {
            $stmt = $characters->prepare(
                'SELECT faction,standing
                 FROM character_reputation
                 WHERE guid = ? AND (flags & 1) = 1
                 ORDER BY standing DESC,faction ASC'
            );
            $stmt->execute([$guid]);
            $rows = $stmt->fetchAll();
            foreach ($rows as &$row) {
                $factionId = (int) $row['faction'];
                $row['faction_name'] = self::factionName($factionId);
            }
            unset($row);
            return $rows;
        } catch (Throwable $exception) {
            error_log('[armory:reputations] ' . $exception->getMessage());
            return [];
        }
    }

    private static function titleName(int $id): string
    {
        $titles = [
            46=>'Scarab Lord',47=>'Conqueror',48=>'Justicar',53=>'Champion of the Naaru',
            63=>'of the Shattered Sun',64=>"Hand of A'dal",72=>'Battlemaster',74=>'Elder',
            75=>'Flame Warden',76=>'Flame Keeper',77=>'the Exalted',78=>'the Explorer',
            79=>'the Diplomat',81=>'the Seeker',82=>'Arena Master',83=>'Salty',84=>'Chef',
            85=>'the Supreme',92=>'of the Ebon Blade',93=>'Archmage',94=>'Warbringer',
            95=>'Assassin',96=>'Grand Master Alchemist',97=>'Grand Master Blacksmith',
            98=>'Iron Chef',99=>'Grand Master Enchanter',100=>'Grand Master Engineer',
            101=>'Doctor',102=>'Grand Master Herbalist',103=>'Grand Master Inscription',
            104=>'Grand Master Jewelcrafter',105=>'Grand Master Leatherworker',
            106=>'Grand Master Miner',107=>'Grand Master Skinner',108=>'Grand Master Tailor',
            123=>'the Argent Champion',124=>'the Love Fool',125=>'the Hallowed',126=>'Merrymaker',
            127=>'the Noble',128=>'the Pilgrim',129=>'Matron',130=>'Patron',131=>'the Beloved',
            132=>'the Patient',133=>'the Insane',134=>'of the Nightfall',135=>'Twilight Vanquisher',
            136=>'the Kingslayer',137=>'the Magic Seeker',138=>'Obsidian Slayer',
            139=>'Conqueror of Naxxramas',140=>'the Undying',141=>'the Immortal',
        ];
        return $titles[$id] ?? '';
    }

    public static function factionName(int $factionId): string
    {
        return self::FACTIONS[$factionId] ?? ('Facción #' . $factionId);
    }

    /** Common WotLK reputation names used by the original facciones.php page. */
    private const FACTIONS = [
        21=>'Bahía del Botín',47=>'Forjaz',48=>'Enanos Hierro Negro',56=>'Cruzada Escarlata',
        59=>'Hermandad del Torio',61=>'Dalaran',69=>'Darnassus',72=>'Ventormenta',76=>'Orgrimmar',
        81=>'Tribu Zandalar',87=>'Bucaneros Velasangre',92=>'Cártel Bonvapor',529=>'El Alba Argenta',
        530=>'Trols Lanza Negra',609=>'Círculo Cenarion',689=>'Vuelo Negro',730=>'Guardia Pico Tormenta',
        749=>'Señores del Agua de Hydraxis',809=>"Shen'dralar",889=>'Escoltas Grito de Guerra',
        909=>'Feria de la Luna Negra',930=>'El Exodar',932=>'Los Aldor',933=>'El Consorcio',
        934=>'Los Arúspices',935=>"Los Sha'tar",941=>"Los Mag'har",942=>'Expedición Cenarion',
        967=>'El Ojo Violeta',1037=>'Vanguardia de la Alianza',1038=>"Ogri'la",1045=>'Vrykul',
        1050=>'Expedición de Denuedo',1052=>'Expedición de la Horda',1064=>'Los Taunka',
        1067=>'La Mano de la Venganza',1068=>'Liga de Expedicionarios',1073=>"Los Kalu'ak",
        1085=>'Ofensiva Grito de Guerra',
        1090=>'Kirin Tor',1091=>'El Acuerdo del Reposo del Dragón',1094=>'El Pacto de Plata',
        1098=>'Caballeros de la Espada de Ébano',1104=>'Tribu Corazón Frenético',1105=>'Los Oráculos',
        1106=>'Cruzada Argenta',1117=>'Cuenca de Sholazar',1119=>'Los Hijos de Hodir',
        1124=>'Los Atracasol',1126=>'Los Natoescarcha',1156=>'El Veredicto Cinéreo',
    ];
}

<?php
declare(strict_types=1);

namespace Yaniel\Services;

use RuntimeException;

final class TalentBuildRepository
{
    private string $file;

    public function __construct()
    {
        $this->file = YANIEL_ROOT . '/storage/talent-builds.json';
    }

    /** @return array<int,array<string,mixed>> */
    public function all(bool $publishedOnly = true): array
    {
        if (!is_file($this->file)) return [];
        $raw = file_get_contents($this->file);
        $rows = json_decode($raw === false ? '[]' : $raw, true);
        if (!is_array($rows)) return [];
        return array_values(array_filter($rows, static fn($row) =>
            is_array($row) && (!$publishedOnly || !empty($row['published']))
        ));
    }

    public function find(string $id): ?array
    {
        foreach ($this->all(false) as $row) if (($row['id'] ?? '') === $id && !empty($row['published'])) return $row;
        return null;
    }

    public function save(array $record): string
    {
        $rows = $this->all(false);
        $id = (string)($record['id'] ?? '');
        if ($id === '') {
            $base = strtolower(trim((string)$record['title']));
            $slug = trim((string)preg_replace('/[^a-z0-9]+/i', '-', iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $base) ?: $base), '-');
            $id = ($slug !== '' ? $slug : 'build') . '-' . bin2hex(random_bytes(3));
        }
        $record['id'] = $id;
        $record['updated_at'] = date('c');
        $found = false;
        foreach ($rows as $index => $row) {
            if (($row['id'] ?? '') === $id) { $rows[$index] = $record; $found = true; break; }
        }
        if (!$found) { $record['created_at'] = date('c'); $rows[] = $record; }
        $this->write($rows);
        return $id;
    }

    public function delete(string $id): void
    {
        $rows = array_values(array_filter($this->all(false), static fn($row) => ($row['id'] ?? '') !== $id));
        $this->write($rows);
    }

    private function write(array $rows): void
    {
        $directory = dirname($this->file);
        if (!is_dir($directory) || !is_writable($directory)) throw new RuntimeException('La carpeta storage debe permitir escritura para guardar builds.');
        $json = json_encode($rows, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($json === false) throw new RuntimeException('No se pudieron serializar las builds.');
        $lock = fopen($this->file . '.lock', 'c');
        if ($lock === false || !flock($lock, LOCK_EX)) throw new RuntimeException('No se pudo bloquear el catálogo de builds.');
        try {
            $temporary = $this->file . '.tmp';
            if (file_put_contents($temporary, $json . PHP_EOL, LOCK_EX) === false || !rename($temporary, $this->file)) {
                @unlink($temporary);
                throw new RuntimeException('No se pudo guardar el catálogo de builds.');
            }
            @chmod($this->file, 0640);
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }
}

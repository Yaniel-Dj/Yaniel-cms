<?php
declare(strict_types=1);
namespace Yaniel\Models;
use Yaniel\Core\Env;
use Yaniel\Core\JsonStore;
final class ContentRepository
{
    private function path(string $name, string $language): string
    {
        $safe = in_array($language,['en','es'],true) ? $language : 'es';
        return rtrim(Env::get('CONTENT_DIRECTORY', dirname(__DIR__,2).'/storage/content'),'/\\') . DIRECTORY_SEPARATOR . $name . '_' . $safe . '.json';
    }
    public function all(string $name, string $language): array
    {
        $rows=JsonStore::read($this->path($name,$language));
        return $rows;
    }
    public function save(string $name, string $language, array $rows): void { JsonStore::write($this->path($name,$language),$rows); }
}

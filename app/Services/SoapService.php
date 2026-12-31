<?php
declare(strict_types=1);
namespace Yaniel\Services;
use Yaniel\Core\Env;
use RuntimeException;
use SoapFault;
use Throwable;
final class SoapService
{
    public function execute(string $command): string
    {
        if (!class_exists(\SoapClient::class)) throw new RuntimeException('La extensión SOAP no está habilitada.');
        if (strlen($command) > 500 || preg_match('/[\r\n\x00]/', $command)) throw new RuntimeException('Comando SOAP no válido.');
        $host = Env::required('SOAP_HOST');
        $port = (int) Env::get('SOAP_PORT', '7878');
        $defaultUri = \Yaniel\Core\GameCoreSchema::name() === 'trinitycore' ? 'urn:TC' : 'urn:AC';
        $client = new \SoapClient(null, [
            'location' => sprintf('http://%s:%d/', $host, $port),
            'uri' => Env::get('SOAP_URI', $defaultUri),
            'style' => SOAP_RPC,
            'login' => Env::required('SOAP_USERNAME'),
            'password' => Env::required('SOAP_PASSWORD'),
            'connection_timeout' => 5,
            'exceptions' => true,
            'trace' => false,
            'cache_wsdl' => WSDL_CACHE_NONE,
        ]);
        $result = $client->executeCommand(new \SoapParam($command, 'command'));
        return (string) $result;
    }

    public static function wasNotDelivered(Throwable $error): bool
    {
        if ($error instanceof RuntimeException) return true;
        if (!$error instanceof SoapFault) return false;
        $message = strtolower(trim($error->getMessage()));
        return in_array($message, ['could not connect to host', 'connection refused', 'connection timed out', 'failed to connect to host'], true);
    }

    public function sendItem(string $characterName, int $itemEntry, int $count = 1, string $source = 'Tienda'): string
    {
        $this->assertCharacterName($characterName);
        if ($itemEntry <= 0 || $count < 1 || $count > 10000) throw new RuntimeException('Artículo o cantidad no válidos.');
        $source = preg_replace('/[^A-Za-z0-9 _-]/', '', $source) ?: 'Tienda';
        return $this->execute(sprintf('.send items %s "%s" "Gracias" %d:%d', $characterName, $source, $itemEntry, $count));
    }

    private function assertCharacterName(string $name): void
    {
        if ($name === '' || !preg_match('/^[A-Za-z][A-Za-z\-\']{1,11}$/', $name)) throw new RuntimeException('Nombre de personaje no válido para el envío.');
    }
}

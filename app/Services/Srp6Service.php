<?php
declare(strict_types=1);
namespace Yaniel\Services;
use RuntimeException;
final class Srp6Service
{
    private const GENERATOR = 7;
    private const MODULUS = '894B645E89E1535BBDAD5B8B290650530801B18EBFBF5E8FAB3C82872A3E9BB7';

    public function available(): bool { return extension_loaded('gmp'); }

    /** WotLK SRP6 verifier format shared by AzerothCore and TrinityCore LK: 32-byte little-endian values. */
    public function createVerifier(string $username, string $password): array
    {
        $this->assertGmp();
        $salt = random_bytes(32);
        $inner = sha1(strtoupper($username) . ':' . strtoupper($password), true);
        $xHash = sha1($salt . $inner, true);
        $x = gmp_import($xHash, 1, GMP_LSW_FIRST);
        $v = gmp_powm(gmp_init(self::GENERATOR), $x, gmp_init(self::MODULUS, 16));
        $verifier = str_pad(gmp_export($v, 1, GMP_LSW_FIRST), 32, "\0", STR_PAD_RIGHT);
        if (strlen($verifier) !== 32) throw new RuntimeException('No se pudo generar el verificador SRP6.');
        return ['salt' => $salt, 'verifier' => $verifier];
    }

    public function verify(string $username, string $password, string $salt, string $expectedVerifier): bool
    {
        $this->assertGmp();
        if (strlen($salt) !== 32 || strlen($expectedVerifier) !== 32) return false;
        $inner = sha1(strtoupper($username) . ':' . strtoupper($password), true);
        $xHash = sha1($salt . $inner, true);
        $x = gmp_import($xHash, 1, GMP_LSW_FIRST);
        $v = gmp_powm(gmp_init(self::GENERATOR), $x, gmp_init(self::MODULUS, 16));
        $actual = str_pad(gmp_export($v, 1, GMP_LSW_FIRST), 32, "\0", STR_PAD_RIGHT);
        return hash_equals($expectedVerifier, $actual);
    }

    private function assertGmp(): void
    {
        if (!$this->available()) throw new RuntimeException('La extensión GMP no está habilitada en PHP.');
    }
}

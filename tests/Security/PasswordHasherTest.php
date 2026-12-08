<?php

declare(strict_types=1);

namespace App\Tests\Security;

use App\Security\PasswordHasher;
use PHPUnit\Framework\TestCase;

final class PasswordHasherTest extends TestCase
{
    public function testHashesWithArgon2idAndVerifiesTheRightPassword(): void
    {
        $hasher = new PasswordHasher();
        $hash = $hasher->hash('un mot de passe assez long');

        self::assertSame('argon2id', password_get_info($hash)['algoName']);
        self::assertTrue($hasher->verify('un mot de passe assez long', $hash));
        self::assertFalse($hasher->verify('un mot de passe assez lonG', $hash));
    }

    public function testSamePasswordGivesDifferentHashes(): void
    {
        $hasher = new PasswordHasher();

        // Sel aléatoire : deux comptes au même mot de passe n'ont jamais le même hachage.
        self::assertNotSame($hasher->hash('identique'), $hasher->hash('identique'));
    }

    public function testDummyHashMatchesTheSettingsOfRealHashes(): void
    {
        // Le hachage factice égalise le temps de réponse quand l'email est inconnu : s'il n'avait pas
        // les mêmes réglages Argon2id que les vrais comptes, la durée trahirait l'existence d'un compte.
        $real = password_get_info((new PasswordHasher())->hash('x'));
        $dummy = password_get_info(PasswordHasher::DUMMY_HASH);

        self::assertSame($real['algoName'], $dummy['algoName']);
        self::assertSame($real['options'], $dummy['options']);
        self::assertFalse((new PasswordHasher())->verify('', PasswordHasher::DUMMY_HASH));
    }
}

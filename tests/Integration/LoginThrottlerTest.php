<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\Config\Database;
use App\Security\LoginThrottler;
use App\Security\RateLimiter;
use Dotenv\Dotenv;
use PDO;
use PHPUnit\Framework\TestCase;

// Test d'intégration : vraie base MySQL (fenêtres de temps calculées par MySQL). Lancé par la CI après les migrations.
final class LoginThrottlerTest extends TestCase
{
    private static PDO $pdo;

    public static function setUpBeforeClass(): void
    {
        Dotenv::createImmutable(__DIR__ . '/../..')->load();
        self::$pdo = Database::connect();
    }

    public function testBlocksAfterFiveFailuresOnTheSameEmail(): void
    {
        $throttler = $this->throttler(self::newIp());
        $this->failLogins($throttler, 'tatoueur@exemple.ca', 4);
        self::assertFalse($throttler->isBlocked('tatoueur@exemple.ca'));

        $this->failLogins($throttler, 'tatoueur@exemple.ca', 1);
        self::assertTrue($throttler->isBlocked('tatoueur@exemple.ca'));
    }

    public function testOnlyTheAttackerIpIsBlocked(): void
    {
        // Un inconnu qui s'acharne sur l'email du tatoueur ne doit pas l'empêcher, lui, de se connecter.
        $this->failLogins($this->throttler(self::newIp()), 'tatoueur@exemple.ca', 5);

        self::assertFalse($this->throttler(self::newIp())->isBlocked('tatoueur@exemple.ca'));
    }

    public function testEmailCaseAndSpacesDoNotBypassTheLimit(): void
    {
        $throttler = $this->throttler(self::newIp());
        $this->failLogins($throttler, ' Tatoueur@Exemple.CA ', 5);

        self::assertTrue($throttler->isBlocked('tatoueur@exemple.ca'));
    }

    public function testASuccessfulLoginResetsTheCounter(): void
    {
        $throttler = $this->throttler(self::newIp());
        $this->failLogins($throttler, 'tatoueur@exemple.ca', 4);
        $throttler->registerSuccess('tatoueur@exemple.ca');
        $this->failLogins($throttler, 'tatoueur@exemple.ca', 4);

        self::assertFalse($throttler->isBlocked('tatoueur@exemple.ca'));
    }

    public function testCapsFailuresSpreadOverManyEmails(): void
    {
        // Essayer un email différent à chaque fois ne contourne pas le plafond de 20 échecs par IP.
        $throttler = $this->throttler(self::newIp());
        for ($i = 1; $i <= 19; $i++) {
            $this->failLogins($throttler, "essai{$i}@exemple.ca", 1);
        }
        self::assertFalse($throttler->isBlocked('autre@exemple.ca'));

        $this->failLogins($throttler, 'essai20@exemple.ca', 1);
        self::assertTrue($throttler->isBlocked('autre@exemple.ca'));
    }

    // Une empreinte d'IP neuve par test : les tests ne partagent aucun compteur, rien à nettoyer.
    private static function newIp(): string
    {
        return hash('sha256', random_bytes(16));
    }

    private function throttler(string $ipHash): LoginThrottler
    {
        return new LoginThrottler(new RateLimiter(self::$pdo), $ipHash);
    }

    private function failLogins(LoginThrottler $throttler, string $email, int $times): void
    {
        for ($i = 0; $i < $times; $i++) {
            $throttler->registerFailure($email);
        }
    }
}

<?php

declare(strict_types=1);

namespace App\Security;

/**
 * Limite les essais de connexion par adresse IP, jamais par compte seul : un inconnu qui connaît l'email du tatoueur
 * ne bloque que lui-même. Traitement identique que l'email existe ou non : le blocage ne révèle aucun compte.
 */
final class LoginThrottler
{
    // [échecs tolérés, fenêtre en secondes] : deux paliers par email et IP (blocage progressif), un plafond par IP.
    private const EMAIL_SHORT = [5, 900];
    private const EMAIL_LONG = [10, 86_400];
    private const IP_ANY_EMAIL = [20, 3_600];

    private const IP_ACTION = 'login';

    public function __construct(
        private readonly RateLimiter $rateLimiter,
        private readonly string $ipHash,
    ) {
    }

    public function isBlocked(string $email): bool
    {
        $emailAction = self::emailAction($email);

        return $this->rateLimiter->tooManyAttempts($this->ipHash, $emailAction, ...self::EMAIL_SHORT)
            || $this->rateLimiter->tooManyAttempts($this->ipHash, $emailAction, ...self::EMAIL_LONG)
            || $this->rateLimiter->tooManyAttempts($this->ipHash, self::IP_ACTION, ...self::IP_ANY_EMAIL);
    }

    public function registerFailure(string $email): void
    {
        $this->rateLimiter->recordAttempt($this->ipHash, self::emailAction($email));
        $this->rateLimiter->recordAttempt($this->ipHash, self::IP_ACTION);
    }

    public function registerSuccess(string $email): void
    {
        $this->rateLimiter->clear($this->ipHash, self::emailAction($email));
    }

    // Email haché avec le poivre secret : aucun email en clair dans la table anti-abus. 46 caractères (colonne : 50).
    private static function emailAction(string $email): string
    {
        $pepper = $_ENV['IP_HASH_PEPPER'] ?? '';

        return 'login:' . substr(hash_hmac('sha256', mb_strtolower(trim($email)), is_string($pepper) ? $pepper : ''), 0, 40);
    }
}

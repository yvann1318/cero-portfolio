<?php

declare(strict_types=1);

namespace App\Security;

use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManager;
use Symfony\Component\Security\Csrf\TokenStorage\NativeSessionTokenStorage;

final class CsrfProtection
{
    private CsrfTokenManager $manager;

    public function __construct()
    {
        $this->manager = new CsrfTokenManager(null, new NativeSessionTokenStorage());
    }

    public function generateToken(string $intent): string
    {
        return $this->manager->getToken($intent)->getValue();
    }

    public function isTokenValid(string $intent, string $token): bool
    {
        return $this->manager->isTokenValid(new CsrfToken($intent, $token));
    }
}

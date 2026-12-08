<?php

declare(strict_types=1);

namespace App\Security;

final class PasswordHasher
{
    /**
     * Hachage d'un mot de passe aléatoire jeté, aux mêmes réglages Argon2id que les vrais comptes.
     * Vérifié quand l'email est inconnu : le temps de réponse ne révèle pas si un compte existe.
     */
    public const DUMMY_HASH = '$argon2id$v=19$m=65536,t=4,p=1$NDNhT25WbDlyblJhRnF4cA$RU/VxlxxTw1uEDdb7XG1bmbB5r9eXxd1YswCByoOBrM';

    public function hash(string $plainPassword): string
    {
        return password_hash($plainPassword, PASSWORD_ARGON2ID);
    }

    public function verify(string $plainPassword, string $hash): bool
    {
        return password_verify($plainPassword, $hash);
    }
}

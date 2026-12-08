<?php

declare(strict_types=1);

namespace App\Repository;

use App\Domain\Auth\User;
use PDO;

final class UserRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function findByEmail(string $email): ?User
    {
        $statement = $this->pdo->prepare('SELECT id, email, password_hash FROM users WHERE email = :email');
        $statement->execute(['email' => $email]);

        $row = $statement->fetch();
        if ($row === false) {
            return null;
        }

        return new User(
            id: (int) $row['id'],
            email: (string) $row['email'],
            passwordHash: (string) $row['password_hash'],
        );
    }

    public function create(string $email, string $passwordHash): void
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO users (email, password_hash) VALUES (:email, :password_hash)'
        );
        $statement->execute(['email' => $email, 'password_hash' => $passwordHash]);
    }

    public function recordSuccessfulLogin(int $userId): void
    {
        $statement = $this->pdo->prepare('UPDATE users SET last_login_at = NOW() WHERE id = :id');
        $statement->execute(['id' => $userId]);
    }
}

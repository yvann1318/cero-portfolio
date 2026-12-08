<?php

declare(strict_types=1);

namespace App\Repository;

use DateTimeImmutable;
use PDO;

final class ContactMessageRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function create(string $name, string $email, ?string $phone, string $message): void
    {
        $now = new DateTimeImmutable();
        $deleteAfter = $now->modify("+1 year");

        $statement = $this->pdo->prepare(
            "INSERT INTO contact_messages (name, email, phone, message, consent_at, delete_after) "
                . "VALUES (:name, :email, :phone, :message, :consent_at, :delete_after)"
        );
        $statement->execute([
            "name" => $name,
            "email" => $email,
            "phone" => $phone,
            "message" => $message,
            "consent_at" => $now->format("Y-m-d H:i:s"),
            "delete_after" => $deleteAfter->format("Y-m-d H:i:s"),
        ]);
    }
}

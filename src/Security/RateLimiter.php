<?php

declare(strict_types=1);

namespace App\Security;

use PDO;

final class RateLimiter
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public static function hashIp(string $ip): string
    {
        $pepper = $_ENV["IP_HASH_PEPPER"] ?? "";

        return hash("sha256", $ip . $pepper);
    }

    public function tooManyAttempts(string $ipHash, string $action, int $maxAttempts, int $windowSeconds): bool
    {
        // Fenêtre calculée par MySQL, qui date aussi created_at : aucun décalage de fuseau horaire possible avec PHP.
        $statement = $this->pdo->prepare(
            "SELECT COUNT(*) FROM rate_limits WHERE ip_hash = :ip_hash AND action = :action "
                . "AND created_at > NOW() - INTERVAL :seconds SECOND"
        );
        $statement->bindValue("ip_hash", $ipHash);
        $statement->bindValue("action", $action);
        $statement->bindValue("seconds", $windowSeconds, PDO::PARAM_INT);
        $statement->execute();

        return ((int) $statement->fetchColumn()) >= $maxAttempts;
    }

    public function recordAttempt(string $ipHash, string $action): void
    {
        $statement = $this->pdo->prepare("INSERT INTO rate_limits (ip_hash, action) VALUES (:ip_hash, :action)");
        $statement->execute(["ip_hash" => $ipHash, "action" => $action]);
    }

    public function clear(string $ipHash, string $action): void
    {
        $statement = $this->pdo->prepare("DELETE FROM rate_limits WHERE ip_hash = :ip_hash AND action = :action");
        $statement->execute(["ip_hash" => $ipHash, "action" => $action]);
    }
}

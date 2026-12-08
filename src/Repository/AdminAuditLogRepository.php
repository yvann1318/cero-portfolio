<?php

declare(strict_types=1);

namespace App\Repository;

use PDO;

final class AdminAuditLogRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function log(int $userId, string $action): void
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO admin_audit_log (user_id, action) VALUES (:user_id, :action)'
        );
        $statement->execute(['user_id' => $userId, 'action' => $action]);
    }
}

<?php

declare(strict_types=1);

namespace App\Security;

final class AdminGuard
{
    public function isAuthenticated(): bool
    {
        return isset($_SESSION['admin_user_id']) && is_int($_SESSION['admin_user_id']);
    }

    public function currentUserId(): ?int
    {
        return $this->isAuthenticated() ? $_SESSION['admin_user_id'] : null;
    }
}

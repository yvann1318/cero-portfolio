<?php

declare(strict_types=1);

namespace App\Privacy;

use PDO;
use RuntimeException;

/**
 * Ménage manuel de la boîte Gmail du tatoueur, que le site ne peut pas faire lui-même.
 * Ménage tous les 3 mois des messages de plus de 9 mois : aucun ne dépasse 1 an (politique de confidentialité, EFVP).
 * Chaque ménage déclaré est conservé : c'est la preuve qu'il est fait.
 */
final class MailboxCleanup
{
    public const INTERVAL_MONTHS = 3;
    public const MAX_AGE_MONTHS = 9;

    public function __construct(private readonly PDO $pdo)
    {
    }

    public function isDue(): bool
    {
        $statement = $this->pdo->query(
            "SELECT COUNT(*) FROM mailbox_cleanups WHERE done_at > NOW() - INTERVAL " . self::INTERVAL_MONTHS . " MONTH"
        );
        if ($statement === false) {
            throw new RuntimeException("Impossible de lire l'historique des ménages de la boîte courriel.");
        }

        return (int) $statement->fetchColumn() === 0;
    }

    public function record(): void
    {
        $this->pdo->exec("INSERT INTO mailbox_cleanups () VALUES ()");
    }
}

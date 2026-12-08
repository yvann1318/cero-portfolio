<?php

declare(strict_types=1);

namespace App\Privacy;

use PDO;

/**
 * Applique les durées de conservation annoncées dans la politique de confidentialité (Loi 25 : destruction
 * une fois la finalité atteinte). Toute modification d'une durée ici doit être reportée dans la politique.
 */
final class DataRetention
{
    public const RATE_LIMIT_DAYS = 31;
    public const REJECTED_REVIEW_DAYS = 30;
    public const PENDING_REVIEW_DAYS = 90;
    public const AUDIT_LOG_DAYS = 365;

    private const RUN_INTERVAL_SECONDS = 86_400;

    public function __construct(private readonly PDO $pdo)
    {
    }

    /** @return array<string, int> nombre de lignes supprimées par catégorie */
    public function purgeExpired(): array
    {
        return [
            // delete_after est fixé à la réception (1 an), voir ContactMessageRepository::create().
            'messages de contact' => $this->delete("DELETE FROM contact_messages WHERE delete_after < NOW()"),
            'empreintes IP anti-spam' => $this->delete(
                "DELETE FROM rate_limits WHERE created_at < NOW() - INTERVAL " . self::RATE_LIMIT_DAYS . " DAY"
            ),
            'avis refusés' => $this->delete(
                "DELETE FROM reviews WHERE status = 'rejected' AND moderated_at < NOW() - INTERVAL "
                    . self::REJECTED_REVIEW_DAYS . " DAY"
            ),
            'avis jamais modérés' => $this->delete(
                "DELETE FROM reviews WHERE status = 'pending' AND submitted_at < NOW() - INTERVAL "
                    . self::PENDING_REVIEW_DAYS . " DAY"
            ),
            'journal des actions admin' => $this->delete(
                "DELETE FROM admin_audit_log WHERE created_at < NOW() - INTERVAL " . self::AUDIT_LOG_DAYS . " DAY"
            ),
        ];
    }

    /**
     * Purge au plus une fois par jour, déclenchée par les visites : pas besoin de tâche cron sur l'hébergement.
     * Le fichier témoin vit dans var/, hors de la racine web.
     */
    public function runIfDue(string $markerFile): void
    {
        $lastRun = is_file($markerFile) ? filemtime($markerFile) : false;
        if ($lastRun !== false && time() - $lastRun < self::RUN_INTERVAL_SECONDS) {
            return;
        }

        // Le témoin est posé avant la purge : deux visites simultanées ne la lancent pas deux fois.
        touch($markerFile);
        $this->purgeExpired();
    }

    private function delete(string $sql): int
    {
        $affected = $this->pdo->exec($sql);

        return $affected === false ? 0 : $affected;
    }
}

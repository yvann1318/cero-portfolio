<?php

declare(strict_types=1);

namespace App\Mailer;

use DateTimeImmutable;
use DateTimeZone;
use RuntimeException;
use Symfony\Component\Mailer\Mailer;
use Symfony\Component\Mailer\Transport;
use Symfony\Component\Mime\Email;

final class ContactNotifier
{
    public function notify(string $name, string $visitorEmail, ?string $phone, string $message): void
    {
        $mailer = new Mailer(Transport::fromDsn(self::requiredEnv("MAILER_DSN")));

        $body = "Nouveau message reçu depuis le formulaire de contact du site.\n\n"
            . "Nom : {$name}\n"
            . "Courriel : {$visitorEmail}\n"
            . "Téléphone : " . ($phone ?? "non fourni") . "\n\n"
            . "Message :\n{$message}\n\n"
            . "Pour répondre, cliquez sur « Répondre » : votre réponse partira directement à {$visitorEmail}.\n";

        $mail = (new Email())
            ->from(self::requiredEnv("MAILER_FROM"))
            ->to(self::requiredEnv("CONTACT_NOTIFICATION_EMAIL"))
            ->replyTo($visitorEmail)
            ->subject(self::subject($name, new DateTimeImmutable('now', new DateTimeZone('America/Toronto'))))
            ->text($body);

        $mailer->send($mail);
    }

    // Sujet unique (nom + date, heure de Montréal) : Gmail n'empile plus les messages dans une seule conversation.
    // Le nom vient du visiteur : ses caractères de contrôle (retours à la ligne compris) sont retirés, rien ne peut
    // donc s'ajouter aux en-têtes du courriel.
    public static function subject(string $name, DateTimeImmutable $receivedAt): string
    {
        $safeName = trim((string) preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $name));

        return 'Nouveau message de ' . $safeName . ' — ' . $receivedAt->format('d/m/Y H:i');
    }

    private static function requiredEnv(string $key): string
    {
        $value = $_ENV[$key] ?? "";
        if (!is_string($value) || $value === "") {
            throw new RuntimeException("Variable d'environnement {$key} manquante dans le .env.");
        }

        return $value;
    }
}

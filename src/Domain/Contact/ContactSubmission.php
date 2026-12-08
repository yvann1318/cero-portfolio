<?php

declare(strict_types=1);

namespace App\Domain\Contact;

/**
 * Règles du formulaire de contact, vérifiées côté serveur (les contrôles du navigateur se contournent).
 * fromPost() renvoie le message nettoyé, ou null s'il est invalide : la route décide de la suite (enregistrement, email).
 */
final readonly class ContactSubmission
{
    private function __construct(
        public string $name,
        public string $email,
        public ?string $phone,
        public string $message,
    ) {
    }

    /** @param array<mixed> $post */
    public static function fromPost(array $post): ?self
    {
        // Texte qui n'est pas de l'UTF-8 (requête fabriquée à la main) : refusé ici, sinon MySQL le rejette en erreur 500.
        foreach (['name', 'email', 'phone_number', 'message'] as $field) {
            if (is_string($post[$field] ?? null) && !mb_check_encoding($post[$field], 'UTF-8')) {
                return null;
            }
        }

        $name = self::text($post, 'name');
        $email = self::text($post, 'email');
        $phoneNumber = self::text($post, 'phone_number');
        $message = self::text($post, 'message');

        // Indicatif hors de la liste du formulaire : on retombe sur celui du Canada plutôt que d'enregistrer n'importe quoi.
        $countryCode = $post['phone_country_code'] ?? null;
        if (!is_string($countryCode) || !in_array($countryCode, CountryCodeList::validCodes(), true)) {
            $countryCode = '+1';
        }

        $valid = $name !== '' && mb_strlen($name) <= 100
            && $message !== '' && mb_strlen($message) <= 5000
            // Consentement exigé par la Loi 25 : la case obligatoire du navigateur ne suffit pas.
            && isset($post['consent'])
            // L'adresse part dans l'en-tête « Répondre à » : une adresse invalide (retour à la ligne compris) est refusée.
            && filter_var($email, FILTER_VALIDATE_EMAIL) !== false
            && ($phoneNumber === '' || preg_match('/^\d{6,15}$/', $phoneNumber) === 1);

        return $valid
            ? new self($name, $email, $phoneNumber !== '' ? $countryCode . $phoneNumber : null, $message)
            : null;
    }

    /** @param array<mixed> $post */
    private static function text(array $post, string $field): string
    {
        $value = $post[$field] ?? null;

        return is_string($value) ? trim($value) : '';
    }
}

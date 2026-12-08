<?php

declare(strict_types=1);

namespace App\Tests\Domain\Contact;

use App\Domain\Contact\ContactSubmission;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ContactSubmissionTest extends TestCase
{
    /** @var array<string, string> Envoi valide de référence : chaque cas invalide n'en change qu'un champ. */
    private const VALID = [
        'name' => 'Alex',
        'email' => 'alex@exemple.ca',
        'phone_number' => '',
        'phone_country_code' => '+1',
        'message' => 'Un projet de crâne au dotwork sur l’avant-bras.',
        'consent' => 'on',
    ];

    public function testAcceptsAValidMessageAndTrimsSpaces(): void
    {
        $submission = ContactSubmission::fromPost(['name' => '  Alex  ', 'email' => ' alex@exemple.ca '] + self::VALID);

        self::assertNotNull($submission);
        self::assertSame('Alex', $submission->name);
        self::assertSame('alex@exemple.ca', $submission->email);
        self::assertNull($submission->phone);
    }

    public function testJoinsTheCountryCodeToThePhone(): void
    {
        $submission = ContactSubmission::fromPost(['phone_number' => '612345678', 'phone_country_code' => '+33'] + self::VALID);

        self::assertSame('+33612345678', $submission?->phone);
    }

    public function testFallsBackToCanadaForAnUnknownCountryCode(): void
    {
        $submission = ContactSubmission::fromPost(['phone_number' => '5145550100', 'phone_country_code' => '+999'] + self::VALID);

        self::assertSame('+15145550100', $submission?->phone);
    }

    public function testAcceptsANameOfExactly100Characters(): void
    {
        self::assertNotNull(ContactSubmission::fromPost(['name' => str_repeat('a', 100)] + self::VALID));
    }

    /** @param array<string, mixed> $change */
    #[DataProvider('invalidSubmissions')]
    public function testRejectsInvalidSubmissions(array $change): void
    {
        $post = $change + self::VALID;
        if (array_key_exists('consent', $change) && $change['consent'] === null) {
            unset($post['consent']);
        }

        self::assertNull(ContactSubmission::fromPost($post));
    }

    /** @return array<string, array{array<string, mixed>}> */
    public static function invalidSubmissions(): array
    {
        return [
            'sans consentement (Loi 25)' => [['consent' => null]],
            'nom vide' => [['name' => '   ']],
            'nom trop long' => [['name' => str_repeat('a', 101)]],
            'message vide' => [['message' => '']],
            'message trop long' => [['message' => str_repeat('a', 5001)]],
            'courriel invalide' => [['email' => 'pas-un-courriel']],
            // Injection d'en-tête : un retour à la ligne glisserait un en-tête « Bcc » dans le courriel de notification.
            'injection d’en-tête (\n)' => [['email' => "alex@exemple.ca\nBcc: cible@exemple.com"]],
            'injection d’en-tête (\r\n)' => [['email' => "alex@exemple.ca\r\nBcc: cible@exemple.com"]],
            'téléphone avec des lettres' => [['phone_number' => '06abc1234']],
            'téléphone trop court' => [['phone_number' => '12345']],
            'champ trafiqué en tableau' => [['name' => ['Alex']]],
            'texte qui n’est pas de l’UTF-8' => [['message' => "V\xE9rification"]],
        ];
    }
}

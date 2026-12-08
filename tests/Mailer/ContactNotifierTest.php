<?php

declare(strict_types=1);

namespace App\Tests\Mailer;

use App\Mailer\ContactNotifier;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

final class ContactNotifierTest extends TestCase
{
    public function testSubjectNamesTheVisitorAndTheTime(): void
    {
        $subject = ContactNotifier::subject('Roro', new DateTimeImmutable('2026-12-02 16:03'));

        self::assertSame('Nouveau message de Roro — 02/12/2026 16:03', $subject);
    }

    public function testSubjectCannotCarryAnExtraEmailHeader(): void
    {
        // Un retour à la ligne dans le nom ajouterait un en-tête (copie cachée…) : il est remplacé par une espace.
        $subject = ContactNotifier::subject("Roro\r\nBcc: cible@exemple.com", new DateTimeImmutable('2026-12-02 16:03'));

        self::assertStringNotContainsString("\r", $subject);
        self::assertStringNotContainsString("\n", $subject);
    }
}

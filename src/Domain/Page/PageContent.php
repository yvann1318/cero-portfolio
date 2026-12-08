<?php

declare(strict_types=1);

namespace App\Domain\Page;

use DateTimeImmutable;

final readonly class PageContent
{
    public function __construct(
        public int $id,
        public string $slug,
        public string $title,
        public string $contentHtml,
        public DateTimeImmutable $updatedAt,
        public bool $hasPreviousVersion,
    ) {
    }

    // Même page avec un autre texte : version traduite pour l'affichage, sans toucher à la base.
    public function withText(string $title, string $contentHtml): self
    {
        return new self($this->id, $this->slug, $title, $contentHtml, $this->updatedAt, $this->hasPreviousVersion);
    }
}

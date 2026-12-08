<?php

declare(strict_types=1);

namespace App\Domain\Gallery;

use DateTimeImmutable;

final readonly class GalleryImage
{
    public string $altText;

    public function __construct(
        public int $id,
        public ?string $categoryName,
        public ?string $styleSlug,
        public ?string $styleName,
        public string $filename,
        public DateTimeImmutable $createdAt,
    ) {
        $this->altText = $categoryName !== null && $styleName !== null ? $categoryName . ' – ' . $styleName : 'Réalisation';
    }

    public function thumbFilename(): string
    {
        return preg_replace('/\.webp$/', '-thumb.webp', $this->filename) ?? $this->filename;
    }
}

<?php

declare(strict_types=1);

namespace App\Domain\Review;

use DateTimeImmutable;

final readonly class Review
{
    public function __construct(
        public int $id,
        public string $authorName,
        public string $body,
        public string $status,
        public DateTimeImmutable $submittedAt,
    ) {
    }
}

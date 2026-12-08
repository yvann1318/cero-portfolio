<?php

declare(strict_types=1);

namespace App\Domain\Gallery;

final readonly class GalleryPage
{
    public ?string $styleSlug;

    /** @param GalleryImage[] $images */
    public function __construct(
        public array $images,
        private GalleryQuery $query,
        public int $total,
    ) {
        $this->styleSlug = $query->styleSlug;
    }

    public function shown(): int
    {
        return min($this->total, $this->query->shownUpToPage());
    }

    public function remaining(): int
    {
        return $this->total - $this->shown();
    }

    public function hasMore(): bool
    {
        return $this->remaining() > 0 && $this->query->page < GalleryQuery::MAX_PAGE;
    }

    public function nextQuery(): string
    {
        return http_build_query(
            array_filter(
                ['style' => $this->styleSlug, 'page' => $this->query->page + 1],
                static fn (string|int|null $value): bool => $value !== null,
            ),
            '',
            '&',
            PHP_QUERY_RFC3986,
        );
    }
}

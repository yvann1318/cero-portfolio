<?php

declare(strict_types=1);

namespace App\Domain\Gallery;

final readonly class GalleryQuery
{
    public const PER_PAGE = 12;

    // Plafond : sans JS, la page N affiche N lots cumulés ; on borne la requête SQL.
    public const MAX_PAGE = 50;

    private function __construct(
        public ?string $styleSlug,
        public int $page,
    ) {
    }

    /**
     * @param array<mixed> $params
     * @param string[]     $knownStyleSlugs
     */
    public static function fromRequest(array $params, array $knownStyleSlugs): self
    {
        $style = $params['style'] ?? null;
        $styleSlug = is_string($style) && in_array($style, $knownStyleSlugs, true) ? $style : null;

        $rawPage = $params['page'] ?? null;
        $page = is_string($rawPage) && ctype_digit($rawPage) ? (int) $rawPage : 1;

        return new self($styleSlug, max(1, min($page, self::MAX_PAGE)));
    }

    public function offset(): int
    {
        return ($this->page - 1) * self::PER_PAGE;
    }

    public function shownUpToPage(): int
    {
        return $this->page * self::PER_PAGE;
    }
}

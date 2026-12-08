<?php

declare(strict_types=1);

namespace App\Repository;

use App\Domain\Page\PageContent;
use DateTimeImmutable;
use PDO;

final class PageContentRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function findBySlug(string $slug): ?PageContent
    {
        $statement = $this->pdo->prepare(
            'SELECT id, slug, title, content_html, updated_at, previous_content_html IS NOT NULL AS has_previous '
                . 'FROM pages_content WHERE slug = :slug'
        );
        $statement->execute(['slug' => $slug]);

        $row = $statement->fetch();
        if ($row === false) {
            return null;
        }

        return new PageContent(
            id: (int) $row['id'],
            slug: (string) $row['slug'],
            title: (string) $row['title'],
            contentHtml: (string) $row['content_html'],
            updatedAt: new DateTimeImmutable((string) $row['updated_at']),
            hasPreviousVersion: (bool) $row['has_previous'],
        );
    }

    public function update(string $slug, string $title, string $contentHtml): void
    {
        $statement = $this->pdo->prepare(
            'UPDATE pages_content SET title = :title, previous_content_html = content_html, '
                . 'content_html = :content_html WHERE slug = :slug'
        );
        $statement->execute(['title' => $title, 'content_html' => $contentHtml, 'slug' => $slug]);
    }

    public function undo(string $slug): void
    {
        $statement = $this->pdo->prepare(
            'UPDATE pages_content SET content_html = previous_content_html, previous_content_html = NULL '
                . 'WHERE slug = :slug AND previous_content_html IS NOT NULL'
        );
        $statement->execute(['slug' => $slug]);
    }
}

<?php

declare(strict_types=1);

namespace App\Repository;

use App\Domain\Gallery\Style;
use PDO;
use RuntimeException;

final class StyleRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    /** @return Style[] */
    public function findAll(): array
    {
        $statement = $this->pdo->query('SELECT id, category, name, slug FROM styles ORDER BY category, id');
        if ($statement === false) {
            throw new RuntimeException('Impossible de lire les styles.');
        }

        $styles = [];
        foreach ($statement->fetchAll() as $row) {
            $styles[] = new Style(
                id: (int) $row['id'],
                category: (string) $row['category'],
                name: (string) $row['name'],
                slug: (string) $row['slug'],
            );
        }

        return $styles;
    }

    public function findById(int $id): ?Style
    {
        $statement = $this->pdo->prepare('SELECT id, category, name, slug FROM styles WHERE id = :id');
        $statement->execute(['id' => $id]);

        $row = $statement->fetch();
        if ($row === false) {
            return null;
        }

        return new Style(
            id: (int) $row['id'],
            category: (string) $row['category'],
            name: (string) $row['name'],
            slug: (string) $row['slug'],
        );
    }
}

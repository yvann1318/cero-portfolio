<?php

declare(strict_types=1);

namespace App\Repository;

use App\Domain\Gallery\GalleryImage;
use App\Domain\Gallery\Style;
use DateTimeImmutable;
use PDO;
use RuntimeException;

final class GalleryImageRepository
{
    private const SELECT = "SELECT gi.id, s.category AS style_category, s.slug AS style_slug, s.name AS style_name, gi.filename, gi.created_at "
        . "FROM gallery_images gi "
        . "LEFT JOIN styles s ON s.id = gi.style_id ";

    public function __construct(private readonly PDO $pdo)
    {
    }

    /** @return GalleryImage[] */
    public function findPublished(): array
    {
        return $this->query("WHERE gi.trashed_at IS NULL ORDER BY gi.position");
    }

    /** @return GalleryImage[] */
    public function findTrashed(): array
    {
        return $this->query("WHERE gi.trashed_at IS NOT NULL ORDER BY gi.trashed_at DESC");
    }

    /** @return GalleryImage[] */
    public function findPublishedPage(?string $styleSlug, int $limit, int $offset): array
    {
        $statement = $this->pdo->prepare(
            self::SELECT
                . "WHERE gi.trashed_at IS NULL"
                . ($styleSlug !== null ? " AND (s.slug = :style OR s.category = :category)" : "")
                . " ORDER BY gi.position, gi.id LIMIT :limit OFFSET :offset"
        );
        if ($styleSlug !== null) {
            $statement->bindValue("style", $styleSlug);
            $statement->bindValue("category", $styleSlug);
        }
        $statement->bindValue("limit", $limit, PDO::PARAM_INT);
        $statement->bindValue("offset", $offset, PDO::PARAM_INT);
        $statement->execute();

        return $this->hydrate($statement->fetchAll());
    }

    public function findPublishedById(int $id): ?GalleryImage
    {
        $statement = $this->pdo->prepare(self::SELECT . "WHERE gi.trashed_at IS NULL AND gi.id = :id");
        $statement->execute(["id" => $id]);

        return $this->hydrate($statement->fetchAll())[0] ?? null;
    }

    public function countPublished(?string $styleSlug): int
    {
        $statement = $this->pdo->prepare(
            "SELECT COUNT(*) FROM gallery_images gi "
                . "LEFT JOIN styles s ON s.id = gi.style_id "
                . "WHERE gi.trashed_at IS NULL"
                . ($styleSlug !== null ? " AND (s.slug = :style OR s.category = :category)" : "")
        );
        $statement->execute($styleSlug !== null ? ["style" => $styleSlug, "category" => $styleSlug] : []);

        return (int) $statement->fetchColumn();
    }

    /** @return array<string, int> nombre d'images publiées par slug de style */
    public function countPublishedByStyle(): array
    {
        $statement = $this->pdo->query(
            "SELECT s.slug, COUNT(*) AS total FROM gallery_images gi "
                . "INNER JOIN styles s ON s.id = gi.style_id "
                . "WHERE gi.trashed_at IS NULL GROUP BY s.slug"
        );
        if ($statement === false) {
            throw new RuntimeException("Impossible de compter les images par style.");
        }

        $counts = [];
        foreach ($statement->fetchAll() as $row) {
            $counts[(string) $row["slug"]] = (int) $row["total"];
        }

        return $counts;
    }

    public function create(?int $styleId, string $filename): void
    {
        // Devant toutes les autres : le travail le plus récent s'affiche en premier.
        $positionStatement = $this->pdo->query("SELECT COALESCE(MIN(position), 1) - 1 FROM gallery_images");
        if ($positionStatement === false) {
            throw new RuntimeException("Impossible de determiner la position.");
        }
        $position = (int) $positionStatement->fetchColumn();

        $statement = $this->pdo->prepare(
            "INSERT INTO gallery_images (style_id, filename, position) "
                . "VALUES (:style_id, :filename, :position)"
        );
        $statement->execute([
            "style_id" => $styleId,
            "filename" => $filename,
            "position" => $position,
        ]);
    }

    public function trash(int $id): void
    {
        $statement = $this->pdo->prepare("UPDATE gallery_images SET trashed_at = NOW() WHERE id = :id");
        $statement->execute(["id" => $id]);
    }

    public function updateStyle(int $id, int $styleId): void
    {
        $statement = $this->pdo->prepare("UPDATE gallery_images SET style_id = :style_id WHERE id = :id");
        $statement->execute(["style_id" => $styleId, "id" => $id]);
    }

    public function restore(int $id): void
    {
        $statement = $this->pdo->prepare("UPDATE gallery_images SET trashed_at = NULL WHERE id = :id");
        $statement->execute(["id" => $id]);
    }

    /** @param int[] $orderedIds */
    public function reorder(array $orderedIds): void
    {
        $statement = $this->pdo->prepare("UPDATE gallery_images SET position = :position WHERE id = :id");
        foreach ($orderedIds as $index => $id) {
            $statement->execute(["position" => $index, "id" => $id]);
        }
    }

    /** @return GalleryImage[] */
    private function query(string $whereAndOrder): array
    {
        $statement = $this->pdo->query(self::SELECT . $whereAndOrder);
        if ($statement === false) {
            throw new RuntimeException("Impossible de lire la galerie.");
        }

        return $this->hydrate($statement->fetchAll());
    }

    /**
     * @param array<int, array<string, mixed>> $rows
     *
     * @return GalleryImage[]
     */
    private function hydrate(array $rows): array
    {
        $images = [];
        foreach ($rows as $row) {
            $images[] = new GalleryImage(
                id: (int) $row["id"],
                categoryName: Style::CATEGORY_LABELS[(string) ($row["style_category"] ?? "")] ?? null,
                styleSlug: $row["style_slug"] !== null ? (string) $row["style_slug"] : null,
                styleName: $row["style_name"] !== null ? (string) $row["style_name"] : null,
                filename: (string) $row["filename"],
                createdAt: new DateTimeImmutable((string) $row["created_at"]),
            );
        }

        return $images;
    }
}

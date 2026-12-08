<?php

declare(strict_types=1);

namespace App\Repository;

use App\Domain\Review\Review;
use DateTimeImmutable;
use PDO;
use RuntimeException;

final class ReviewRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    /** @return Review[] */
    public function findApproved(): array
    {
        return $this->query("WHERE status = 'approved' ORDER BY submitted_at DESC");
    }

    /** @return Review[] */
    public function findPending(): array
    {
        return $this->query("WHERE status = 'pending' ORDER BY submitted_at ASC");
    }

    /** @return Review[] */
    public function findModerated(): array
    {
        return $this->query("WHERE status IN ('approved', 'rejected') ORDER BY moderated_at DESC");
    }

    public function countPending(): int
    {
        $statement = $this->pdo->query("SELECT COUNT(*) FROM reviews WHERE status = 'pending'");

        return $statement === false ? 0 : (int) $statement->fetchColumn();
    }

    public function create(string $authorName, string $body): void
    {
        $statement = $this->pdo->prepare(
            "INSERT INTO reviews (author_name, body, status) VALUES (:author_name, :body, 'pending')"
        );
        $statement->execute(["author_name" => $authorName, "body" => $body]);
    }

    public function approve(int $id): void
    {
        $statement = $this->pdo->prepare(
            "UPDATE reviews SET status = 'approved', moderated_at = NOW() WHERE id = :id"
        );
        $statement->execute(["id" => $id]);
    }

    public function reject(int $id): void
    {
        $statement = $this->pdo->prepare(
            "UPDATE reviews SET status = 'rejected', moderated_at = NOW() WHERE id = :id"
        );
        $statement->execute(["id" => $id]);
    }

    public function delete(int $id): void
    {
        $statement = $this->pdo->prepare("DELETE FROM reviews WHERE id = :id");
        $statement->execute(["id" => $id]);
    }

    /** @return Review[] */
    private function query(string $whereAndOrder): array
    {
        $statement = $this->pdo->query(
            "SELECT id, author_name, body, status, submitted_at FROM reviews " . $whereAndOrder
        );
        if ($statement === false) {
            throw new RuntimeException("Impossible de lire les avis.");
        }

        $reviews = [];
        foreach ($statement->fetchAll() as $row) {
            $reviews[] = new Review(
                id: (int) $row["id"],
                authorName: (string) $row["author_name"],
                body: (string) $row["body"],
                status: (string) $row["status"],
                submittedAt: new DateTimeImmutable((string) $row["submitted_at"]),
            );
        }

        return $reviews;
    }
}

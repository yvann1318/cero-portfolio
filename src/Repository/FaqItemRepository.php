<?php

declare(strict_types=1);

namespace App\Repository;

use App\Domain\Faq\FaqItem;
use PDO;
use RuntimeException;

final class FaqItemRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    /** @return list<FaqItem> */
    public function findAll(): array
    {
        $statement = $this->pdo->query("SELECT id, question, answer FROM faq_items ORDER BY position, id");
        if ($statement === false) {
            throw new RuntimeException("Impossible de lire la FAQ.");
        }

        $items = [];
        foreach ($statement->fetchAll() as $row) {
            $items[] = new FaqItem(
                id: (int) $row["id"],
                question: (string) $row["question"],
                answer: (string) $row["answer"],
            );
        }

        return $items;
    }

    public function create(string $question, string $answer): void
    {
        $statement = $this->pdo->prepare(
            "INSERT INTO faq_items (question, answer, position) "
                . "SELECT :question, :answer, COALESCE(MAX(position), -1) + 1 FROM faq_items"
        );
        $statement->execute(["question" => $question, "answer" => $answer]);
    }

    public function update(int $id, string $question, string $answer): void
    {
        $statement = $this->pdo->prepare("UPDATE faq_items SET question = :question, answer = :answer WHERE id = :id");
        $statement->execute(["question" => $question, "answer" => $answer, "id" => $id]);
    }

    public function delete(int $id): void
    {
        $statement = $this->pdo->prepare("DELETE FROM faq_items WHERE id = :id");
        $statement->execute(["id" => $id]);
    }

    // Échange avec la voisine puis renumérote tout : quelques questions seulement, et les positions restent continues.
    public function move(int $id, bool $up): void
    {
        $ids = array_map(static fn (FaqItem $item): int => $item->id, $this->findAll());
        $index = array_search($id, $ids, true);
        if ($index === false) {
            return;
        }

        $target = $up ? $index - 1 : $index + 1;
        if (!isset($ids[$target])) {
            return;
        }
        [$ids[$index], $ids[$target]] = [$ids[$target], $ids[$index]];

        $statement = $this->pdo->prepare("UPDATE faq_items SET position = :position WHERE id = :id");
        $this->pdo->beginTransaction();
        foreach ($ids as $position => $itemId) {
            $statement->execute(["position" => $position, "id" => $itemId]);
        }
        $this->pdo->commit();
    }
}

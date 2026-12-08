<?php

declare(strict_types=1);

namespace App\Domain\Faq;

final readonly class FaqItem
{
    public const QUESTION_MAX_LENGTH = 255;
    public const ANSWER_MAX_LENGTH = 5000;

    public function __construct(
        public int $id,
        public string $question,
        public string $answer,
    ) {
    }
}

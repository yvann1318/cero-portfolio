<?php

declare(strict_types=1);

namespace App\Domain\Gallery;

// Sous-catégorie de la galerie (table styles), rattachée à sa catégorie : tatouage ou dessin.
final readonly class Style
{
    /** Valeurs de la colonne ENUM styles.category => libellé français (traduit sur /en/). */
    public const CATEGORY_LABELS = [
        'tatouage' => 'Tatouage',
        'dessin' => 'Dessin',
    ];

    public function __construct(
        public int $id,
        public string $category,
        public string $name,
        public string $slug,
    ) {
    }
}

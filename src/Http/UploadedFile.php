<?php

declare(strict_types=1);

namespace App\Http;

final readonly class UploadedFile
{
    public function __construct(
        public string $name,
        public string $tmpName,
        public int $size,
        public int $error,
    ) {
    }

    /**
     * Un champ « images[] » arrive rangé par propriété (name[], tmp_name[]…) : on le remet par fichier.
     * Les entrées vides (aucun fichier choisi) sont ignorées.
     *
     * @return list<self>
     */
    public static function listFrom(mixed $field): array
    {
        if (!is_array($field) || !is_array($field['name'] ?? null)) {
            return [];
        }

        $tmpNames = is_array($field['tmp_name'] ?? null) ? $field['tmp_name'] : [];
        $sizes = is_array($field['size'] ?? null) ? $field['size'] : [];
        $errors = is_array($field['error'] ?? null) ? $field['error'] : [];

        $files = [];
        foreach ($field['name'] as $key => $name) {
            $error = is_numeric($errors[$key] ?? null) ? (int) $errors[$key] : UPLOAD_ERR_NO_FILE;
            if ($error === UPLOAD_ERR_NO_FILE) {
                continue;
            }

            $files[] = new self(
                name: is_string($name) ? $name : '',
                tmpName: is_string($tmpNames[$key] ?? null) ? $tmpNames[$key] : '',
                size: is_numeric($sizes[$key] ?? null) ? (int) $sizes[$key] : 0,
                error: $error,
            );
        }

        return $files;
    }

    // Nom fourni par le navigateur : sans chemin et tronqué ; l'échappement HTML reste le travail de Twig.
    public function displayName(): string
    {
        $base = basename(str_replace('\\', '/', $this->name));
        if ($base === '') {
            return 'Fichier sans nom';
        }

        return mb_strlen($base) > 60 ? mb_substr($base, 0, 57) . '…' : $base;
    }
}

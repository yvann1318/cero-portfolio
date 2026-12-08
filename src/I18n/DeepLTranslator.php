<?php

declare(strict_types=1);

namespace App\I18n;

use RuntimeException;

// Seuls des textes publics du tatoueur (présentation, FAQ) sont envoyés : jamais d'avis ni de renseignement personnel.
final class DeepLTranslator implements MachineTranslator
{
    private const TARGET_LANG = 'EN-US';

    public function __construct(private readonly string $apiKey)
    {
    }

    public function translate(array $texts, bool $isHtml): array
    {
        // Les clés gratuites (suffixe :fx) ont leur propre adresse.
        $host = str_ends_with($this->apiKey, ':fx') ? 'https://api-free.deepl.com' : 'https://api.deepl.com';
        $body = ['text' => $texts, 'source_lang' => 'FR', 'target_lang' => self::TARGET_LANG];
        if ($isHtml) {
            $body['tag_handling'] = 'html';
        }

        $curl = curl_init($host . '/v2/translate');
        curl_setopt_array($curl, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($body, JSON_THROW_ON_ERROR),
            CURLOPT_HTTPHEADER => ['Authorization: DeepL-Auth-Key ' . $this->apiKey, 'Content-Type: application/json'],
            CURLOPT_RETURNTRANSFER => true,
            // Court : en cas de panne, la page s'affiche en français au lieu de faire attendre le visiteur.
            CURLOPT_CONNECTTIMEOUT => 2,
            CURLOPT_TIMEOUT => 4,
        ]);
        $response = curl_exec($curl);
        $status = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);

        if (!is_string($response) || $status !== 200) {
            $reason = $status === 456 ? 'quota mensuel atteint' : 'HTTP ' . $status . ' ' . curl_error($curl);
            throw new RuntimeException('DeepL : ' . $reason);
        }

        $data = json_decode($response, true);
        $translations = is_array($data) ? ($data['translations'] ?? null) : null;
        if (!is_array($translations) || count($translations) !== count($texts)) {
            throw new RuntimeException('DeepL : réponse inattendue.');
        }

        $result = [];
        foreach ($translations as $translation) {
            if (!is_array($translation) || !is_string($translation['text'] ?? null)) {
                throw new RuntimeException('DeepL : réponse inattendue.');
            }
            $result[] = $translation['text'];
        }

        return $result;
    }
}

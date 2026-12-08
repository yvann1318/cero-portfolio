<?php

declare(strict_types=1);

namespace App\I18n;

use App\Domain\Faq\FaqItem;
use App\Domain\Page\PageContent;
use App\Security\HtmlSanitizer;
use PDO;
use RuntimeException;

/**
 * Traduction automatique du contenu saisi en français dans l'admin, mise en cache par empreinte du texte :
 * un texte modifié a une nouvelle empreinte, donc il est retraduit tout seul. En cas d'échec, le français s'affiche.
 */
final class ContentTranslator
{
    public function __construct(
        private readonly PDO $pdo,
        private readonly ?MachineTranslator $machine,
        private readonly HtmlSanitizer $sanitizer,
    ) {
    }

    // Sans clé DeepL dans le .env : aucune traduction automatique, le français s'affiche (et c'est journalisé).
    public static function fromEnvironment(PDO $pdo): self
    {
        $apiKey = $_ENV['DEEPL_API_KEY'] ?? '';
        $apiKey = is_string($apiKey) ? trim($apiKey) : '';

        return new self($pdo, $apiKey !== '' ? new DeepLTranslator($apiKey) : null, new HtmlSanitizer());
    }

    /**
     * Contenu de l'accueil en anglais : 2 appels au plus (HTML d'un côté, texte simple de l'autre), et seulement
     * pour les textes jamais traduits. Les avis ne passent pas ici : ils restent tels qu'écrits par leur auteur.
     *
     * @param list<FaqItem> $faqItems
     *
     * @return array{0: ?PageContent, 1: ?PageContent, 2: list<FaqItem>}
     */
    public function englishHome(?PageContent $accueil, ?PageContent $presentation, array $faqItems): array
    {
        [$accueilHtml, $presentationHtml] = $this->toEnglish([$accueil->contentHtml ?? '', $presentation->contentHtml ?? ''], true);

        $questions = array_map(static fn (FaqItem $item): string => $item->question, $faqItems);
        $answers = array_map(static fn (FaqItem $item): string => $item->answer, $faqItems);
        $plain = $this->toEnglish([$presentation->title ?? '', ...$questions, ...$answers], false);

        $count = count($faqItems);
        $translatedFaq = [];
        foreach ($faqItems as $index => $item) {
            $translatedFaq[] = new FaqItem($item->id, $plain[1 + $index], $plain[1 + $count + $index]);
        }

        return [
            $accueil?->withText($accueil->title, $accueilHtml),
            $presentation?->withText($plain[0], $presentationHtml),
            $translatedFaq,
        ];
    }

    /**
     * @param list<string> $texts
     *
     * @return list<string> même ordre ; texte français conservé quand la traduction est indisponible
     */
    public function toEnglish(array $texts, bool $isHtml): array
    {
        $hashes = array_map(static fn (string $text): string => hash('sha256', 'en|' . ($isHtml ? 'html' : 'text') . '|' . $text), $texts);
        $known = $this->cached($hashes);

        $missing = [];
        foreach ($texts as $index => $text) {
            if (trim($text) !== '' && !isset($known[$hashes[$index]])) {
                $missing[$hashes[$index]] = $text;
            }
        }

        if ($missing !== []) {
            $known += $this->translateAndStore($missing, $isHtml);
        }

        $result = [];
        foreach ($texts as $index => $text) {
            $result[] = $known[$hashes[$index]] ?? $text;
        }

        return $result;
    }

    /**
     * @param array<string, string> $missing empreinte => texte français
     *
     * @return array<string, string> empreinte => traduction
     */
    private function translateAndStore(array $missing, bool $isHtml): array
    {
        if ($this->machine === null) {
            error_log('DEEPL_API_KEY absente du .env : contenu de la version anglaise affiché en français.');

            return [];
        }

        try {
            $translations = $this->machine->translate(array_values($missing), $isHtml);
        } catch (RuntimeException $exception) {
            error_log('Traduction automatique indisponible, contenu affiché en français : ' . $exception->getMessage());

            return [];
        }

        // Réponse d'un service externe : filtrée comme une saisie, avant d'être affichée ou mémorisée.
        $stored = [];
        $insert = $this->pdo->prepare('INSERT IGNORE INTO machine_translations (source_hash, translated_text) VALUES (:hash, :text)');
        foreach (array_keys($missing) as $position => $hash) {
            $clean = $isHtml ? $this->sanitizer->sanitize($translations[$position]) : strip_tags($translations[$position]);
            $insert->execute(['hash' => $hash, 'text' => $clean]);
            $stored[$hash] = $clean;
        }

        return $stored;
    }

    /**
     * @param list<string> $hashes
     *
     * @return array<string, string>
     */
    private function cached(array $hashes): array
    {
        $unique = array_values(array_unique($hashes));
        if ($unique === []) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($unique), '?'));
        $statement = $this->pdo->prepare("SELECT source_hash, translated_text FROM machine_translations WHERE source_hash IN ($placeholders)");
        $statement->execute($unique);

        $known = [];
        foreach ($statement->fetchAll() as $row) {
            $known[(string) $row['source_hash']] = (string) $row['translated_text'];
        }

        return $known;
    }
}

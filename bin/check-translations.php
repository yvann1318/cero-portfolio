<?php

declare(strict_types=1);

// Vérifie que chaque texte marqué |t dans les templates a sa traduction dans translations/en.php.
// Usage : php bin/check-translations.php (code de sortie 1 s'il manque des traductions).

$catalog = require __DIR__ . '/../translations/en.php';

// Textes identiques en anglais : volontairement absents du catalogue.
$sameInEnglish = ['FAQ', 'Contact', 'Menu', 'Portfolio', 'Blackwork', 'Dotwork', 'Canada', 'France', 'Portugal'];

// Textes traduits mais venant de la base ou du code PHP, invisibles dans les templates.
$dynamic = [
    'Gothique', 'Horreur', 'États-Unis', 'Belgique', 'Suisse', 'Haïti', 'Mexique', 'Royaume-Uni', 'Allemagne',
    'Italie', 'Espagne', 'Maroc', 'Algérie', 'Tunisie',
];

// Expressions sans barre oblique inverse : elles survivent à n'importe quel copier-coller ou shell.
$twigBlock = '/[{][{](.*?)[}][}]|[{]%(.*?)%[}]/s';
$quoted = '(?:\'([^\']*)\'|"([^"]*)")';
$filter = '[[:space:]]*[)]?[[:space:]]*[|]t(?![[:alnum:]_])';
$direct = '/' . $quoted . $filter . '/u';
$ternaryFirst = '/' . $quoted . '[[:space:]]*:[[:space:]]*(?:\'[^\']*\'|"[^"]*")[[:space:]]*[)][[:space:]]*[|]t(?![[:alnum:]_])/u';

$used = [];
$files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(__DIR__ . '/../templates', FilesystemIterator::SKIP_DOTS));
foreach ($files as $file) {
    if (!$file instanceof SplFileInfo || !str_ends_with($file->getFilename(), '.twig')) {
        continue;
    }
    preg_match_all($twigBlock, (string) file_get_contents($file->getPathname()), $blocks, PREG_SET_ORDER);
    foreach ($blocks as $block) {
        $code = ($block[1] ?? '') . ($block[2] ?? '');
        foreach ([$direct, $ternaryFirst] as $pattern) {
            preg_match_all($pattern, $code, $found, PREG_SET_ORDER);
            foreach ($found as $match) {
                $used[($match[1] ?? '') !== '' ? $match[1] : ($match[2] ?? '')] = $file->getFilename();
            }
        }
    }
}
// Textes traduits dans le code PHP : Translator::translate("…") ou ('…').
$phpFiles = [__DIR__ . '/../www/index.php'];
foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(__DIR__ . '/../src', FilesystemIterator::SKIP_DOTS)) as $file) {
    if ($file instanceof SplFileInfo && str_ends_with($file->getFilename(), '.php')) {
        $phpFiles[] = $file->getPathname();
    }
}
foreach ($phpFiles as $phpFile) {
    preg_match_all('/Translator::translate[(]' . $quoted . '/u', (string) file_get_contents($phpFile), $found, PREG_SET_ORDER);
    foreach ($found as $match) {
        $used[($match[1] ?? '') !== '' ? $match[1] : ($match[2] ?? '')] = basename($phpFile);
    }
}

foreach ($dynamic as $text) {
    $used[$text] ??= '(base ou code PHP)';
}

$missing = array_diff(array_keys($used), array_keys($catalog), $sameInEnglish);
$unused = array_diff(array_keys($catalog), array_keys($used));

printf("%d textes à traduire, %d traductions dans translations/en.php\n", count($used), count($catalog));
foreach ($missing as $text) {
    printf("  MANQUANT : \"%s\" (%s)\n", $text, $used[$text]);
}
foreach ($unused as $text) {
    printf("  inutilisé : \"%s\"\n", $text);
}
echo $missing === [] ? "OK : aucune traduction manquante.\n" : '';

exit($missing === [] ? 0 : 1);

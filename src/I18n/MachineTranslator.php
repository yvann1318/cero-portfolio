<?php

declare(strict_types=1);

namespace App\I18n;

use RuntimeException;

interface MachineTranslator
{
    /**
     * Traduit du français vers l'anglais, dans le même ordre.
     *
     * @param list<string> $texts
     *
     * @return list<string>
     *
     * @throws RuntimeException service injoignable, clé refusée ou quota atteint
     */
    public function translate(array $texts, bool $isHtml): array;
}

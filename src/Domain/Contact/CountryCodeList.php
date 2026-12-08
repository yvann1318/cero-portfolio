<?php

declare(strict_types=1);

namespace App\Domain\Contact;

final class CountryCodeList
{
    /** @return array<int, array{code: string, name: string, flag: string}> */
    public static function all(): array
    {
        return [
            ["code" => "+1", "name" => "Canada", "flag" => "ca"],
            ["code" => "+1", "name" => "États-Unis", "flag" => "us"],
            ["code" => "+33", "name" => "France", "flag" => "fr"],
            ["code" => "+32", "name" => "Belgique", "flag" => "be"],
            ["code" => "+41", "name" => "Suisse", "flag" => "ch"],
            ["code" => "+509", "name" => "Haïti", "flag" => "ht"],
            ["code" => "+52", "name" => "Mexique", "flag" => "mx"],
            ["code" => "+44", "name" => "Royaume-Uni", "flag" => "gb"],
            ["code" => "+49", "name" => "Allemagne", "flag" => "de"],
            ["code" => "+39", "name" => "Italie", "flag" => "it"],
            ["code" => "+34", "name" => "Espagne", "flag" => "es"],
            ["code" => "+351", "name" => "Portugal", "flag" => "pt"],
            ["code" => "+212", "name" => "Maroc", "flag" => "ma"],
            ["code" => "+213", "name" => "Algérie", "flag" => "dz"],
            ["code" => "+216", "name" => "Tunisie", "flag" => "tn"],
        ];
    }

    /** @return string[] */
    public static function validCodes(): array
    {
        return array_values(array_unique(array_column(self::all(), "code")));
    }
}

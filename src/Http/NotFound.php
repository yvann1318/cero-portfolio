<?php

declare(strict_types=1);

namespace App\Http;

// Réponse unique pour « page introuvable » : une page admin vue sans session doit être indiscernable d'une page inexistante.
final class NotFound
{
    public static function send(): never
    {
        http_response_code(404);
        echo '404 Not Found';
        exit;
    }
}

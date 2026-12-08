<?php

declare(strict_types=1);

namespace App\Security;

final class SecurityHeaders
{
    public static function apply(): void
    {
        header("X-Content-Type-Options: nosniff");
        header("X-Frame-Options: DENY");
        // Fonctions du navigateur dont le site n'a pas besoin : coupées, même pour un script injecté.
        header("Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=(), usb=()");
        header("Referrer-Policy: strict-origin-when-cross-origin");
        header(
            "Content-Security-Policy: "
                . "default-src 'self'; "
                . "script-src 'self'; "
                . "style-src 'self' 'unsafe-inline'; "
                . "img-src 'self' blob:; "
                . "font-src 'self'; "
                . "connect-src 'self'; "
                . "form-action 'self'; "
                . "frame-ancestors 'none'; "
                . "base-uri 'self'; "
                . "object-src 'none';"
        );

        if (($_ENV["APP_ENV"] ?? "production") !== "local") {
            header("Strict-Transport-Security: max-age=31536000; includeSubDomains");
        }
    }
}

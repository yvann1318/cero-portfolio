<?php

declare(strict_types=1);

namespace App\Config;

use Throwable;

/**
 * Aucune trace technique ne doit atteindre un visiteur : erreurs masquées par défaut, journalisées, et page d'erreur
 * sobre à la place. Les détails ne s'affichent qu'en local, une fois le .env lu (APP_ENV=local).
 */
final class ErrorHandling
{
    private const FATAL_TYPES = [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR];

    private static bool $showDetails = false;

    // Appelé avant la lecture du .env : un .env illisible ou une base injoignable ne doivent rien afficher.
    public static function install(): void
    {
        error_reporting(E_ALL);
        ini_set('log_errors', '1');

        // En ligne de commande (bin/), les erreurs restent affichées dans le terminal.
        if (PHP_SAPI === 'cli') {
            return;
        }

        ini_set('display_errors', '0');
        set_exception_handler([self::class, 'handleException']);
        register_shutdown_function([self::class, 'handleShutdown']);
    }

    public static function showDetails(): void
    {
        self::$showDetails = true;
        ini_set('display_errors', '1');
        restore_exception_handler();
    }

    public static function handleException(Throwable $exception): void
    {
        error_log('Exception non rattrapée : ' . $exception);
        self::renderErrorPage();
    }

    // Erreurs fatales (mémoire épuisée…) : non rattrapables, déjà journalisées par PHP ; on remplace seulement la page.
    public static function handleShutdown(): void
    {
        $error = error_get_last();
        if (self::$showDetails || $error === null || !in_array($error['type'], self::FATAL_TYPES, true)) {
            return;
        }

        self::renderErrorPage();
    }

    private static function renderErrorPage(): void
    {
        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        if (!headers_sent()) {
            http_response_code(500);
            header('Content-Type: text/html; charset=UTF-8');
            header('Cache-Control: no-store');
        }

        // Page autonome, sans Twig ni base de données : elle doit s'afficher même si ce sont eux qui ont planté.
        echo <<<'HTML'
            <!DOCTYPE html>
            <html lang="fr-CA">
            <head>
                <meta charset="UTF-8">
                <meta name="viewport" content="width=device-width, initial-scale=1">
                <meta name="robots" content="noindex">
                <title>Erreur momentanée · Temporary error</title>
                <style>
                    body { margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 1rem;
                        background: #0a0a0a; color: #e8e2d6; font-family: system-ui, sans-serif; text-align: center; }
                    h1, h2 { font-size: 1.5rem; margin: 0 0 0.75rem; }
                    hr { border: 0; border-top: 1px solid #2a2826; margin: 2rem 0; }
                    p { color: #a8a196; margin: 0 0 1.5rem; line-height: 1.5; }
                    a { color: #e8e2d6; }
                </style>
            </head>
            <body>
                <main>
                    <h1>Une erreur est survenue</h1>
                    <p>Le site rencontre un problème momentané.<br>Veuillez réessayer dans quelques instants.</p>
                    <a href="/">Retour à l'accueil</a>
                    <hr>
                    <h2 lang="en">Something went wrong</h2>
                    <p lang="en">The site is having a temporary problem.<br>Please try again in a few moments.</p>
                    <a href="/en/" lang="en">Back to home</a>
                </main>
            </body>
            </html>
            HTML;
    }
}

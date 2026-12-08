<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/bootstrap.php';

use App\Security\SecurityHeaders;

use App\Domain\Contact\ContactSubmission;
use App\Domain\Contact\CountryCodeList;
use App\Domain\Faq\FaqItem;
use App\Domain\Gallery\GalleryPage;
use App\Domain\Gallery\GalleryQuery;
use App\Domain\Gallery\Style;
use App\Config\AdminLogin;
use App\Config\Database;
use App\Config\Site;
use App\Config\View;
use App\Http\Flash;
use App\I18n\ContentTranslator;
use App\I18n\EnglishLegalPages;
use App\I18n\Locale;
use App\I18n\Translator;
use App\Http\NotFound;
use App\Http\Router;
use App\Http\UploadedFile;
use App\Http\UploadReport;
use App\Image\ImageProcessor;
use App\Mailer\ContactNotifier;
use App\Privacy\DataRetention;
use App\Privacy\MailboxCleanup;
use App\Repository\ContactMessageRepository;
use App\Repository\AdminAuditLogRepository;
use App\Repository\FaqItemRepository;
use App\Repository\GalleryImageRepository;
use App\Repository\PageContentRepository;
use App\Repository\ReviewRepository;
use App\Repository\StyleRepository;
use App\Repository\UserRepository;
use App\Security\AdminGuard;
use App\Security\CsrfProtection;
use App\Security\HtmlSanitizer;
use App\Security\LoginThrottler;
use App\Security\PasswordHasher;
use App\Security\SessionManager;
use App\Security\RateLimiter;
use App\Security\UploadValidator;

SecurityHeaders::apply();

$loginPath = AdminLogin::path();
if ($loginPath === null && str_starts_with((string) parse_url($_SERVER["REQUEST_URI"] ?? "/", PHP_URL_PATH), "/admin")) {
    error_log("ADMIN_LOGIN_PATH absente ou invalide dans le .env : la connexion a l administration est desactivee.");
}

// Sans session valide, l'admin répond comme une page inexistante (même 404, aucun cookie créé) : rien ne trahit son existence.
function requireAdmin(): AdminGuard
{
    if (!isset($_COOKIE[SessionManager::COOKIE_NAME])) {
        NotFound::send();
    }

    (new SessionManager())->start();
    $guard = new AdminGuard();
    if (!$guard->isAuthenticated()) {
        NotFound::send();
    }

    header("X-Robots-Tag: noindex, nofollow");

    return $guard;
}

$pdo = Database::connect();

// Durées de conservation de la politique de confidentialité, appliquées au plus une fois par jour.
try {
    (new DataRetention($pdo))->runIfDue(__DIR__ . "/../var/retention-last-run");
} catch (Throwable $e) {
    error_log("Purge de conservation échouée (" . $e::class . ") : " . $e->getMessage());
}
$pageContentRepository = new PageContentRepository($pdo);
$styleRepository = new StyleRepository($pdo);
$galleryImageRepository = new GalleryImageRepository($pdo);
$reviewRepository = new ReviewRepository($pdo);
$faqItemRepository = new FaqItemRepository($pdo);

$galleryQueryFromRequest = function () use ($styleRepository): GalleryQuery {
    // Filtre ?style= : une sous-catégorie (slug) ou une catégorie entière (clé de Style::CATEGORY_LABELS).
    $knownSlugs = [
        ...array_map(static fn(Style $style): string => $style->slug, $styleRepository->findAll()),
        ...array_keys(Style::CATEGORY_LABELS),
    ];

    return GalleryQuery::fromRequest($_GET, $knownSlugs);
};

// Sans JS, la page N réaffiche les N premiers lots ; le fragment (JS) ne renvoie que le lot N.
$loadGallery = function (GalleryQuery $query, bool $cumulative) use ($galleryImageRepository): GalleryPage {
    return new GalleryPage(
        images: $galleryImageRepository->findPublishedPage(
            $query->styleSlug,
            $cumulative ? $query->shownUpToPage() : GalleryQuery::PER_PAGE,
            $cumulative ? 0 : $query->offset(),
        ),
        query: $query,
        total: $galleryImageRepository->countPublished($query->styleSlug),
    );
};

// Contexte commun aux pages admin : onglet actif, pastille des avis en attente, déconnexion, message de confirmation.
/** @param array<string, mixed> $context */
$renderAdmin = function (string $template, string $section, array $context = []) use ($reviewRepository): string {
    return View::render($template, [
        "adminSection" => $section,
        "pendingReviewsCount" => $reviewRepository->countPending(),
        "logoutCsrfToken" => (new CsrfProtection())->generateToken("logout"),
        "flash" => Flash::pull(),
        ...$context,
    ]);
};

$router = new Router();

$router->get("/", function () use (
    $pdo,
    $pageContentRepository,
    $styleRepository,
    $galleryImageRepository,
    $reviewRepository,
    $faqItemRepository,
    $galleryQueryFromRequest,
    $loadGallery,
): string {
    (new SessionManager())->start();

    $contactStatus = is_string($_GET["contact"] ?? null) ? (string) $_GET["contact"] : null;

    $siteUrl = Site::url();
    $coverImage = $galleryImageRepository->findPublishedPage(null, 1, 0)[0] ?? null;

    // Lien partageable ?photo=id : la visionneuse s'ouvre sur cette pièce et l'aperçu social la montre.
    $rawPhoto = $_GET["photo"] ?? null;
    $sharedPhoto = is_string($rawPhoto) && ctype_digit($rawPhoto) && strlen($rawPhoto) <= 10
        ? $galleryImageRepository->findPublishedById((int) $rawPhoto)
        : null;

    $ogSource = $sharedPhoto ?? $coverImage;
    $ogImage = $ogSource !== null ? "/uploads/" . $ogSource->filename : null;

    $styles = $styleRepository->findAll();
    $schemaOrg = [
        "@context" => "https://schema.org",
        "@type" => "TattooParlor",
        "@id" => $siteUrl . "/#salon",
        "name" => Site::BRAND,
        "description" => Translator::translate("Tatoueur gothique et horreur à %region% : pièces dark, blackwork et grand format sur rendez-vous.", ["%region%" => Site::REGION]),
        "url" => $siteUrl . "/",
        // La ville seulement, jamais de rue : aucune adresse personnelle publiée.
        "address" => [
            "@type" => "PostalAddress",
            "addressLocality" => Site::REGION,
            "addressRegion" => "QC",
            "addressCountry" => "CA",
        ],
        "areaServed" => [
            ["@type" => "City", "name" => Site::REGION],
        ],
        "knowsAbout" => array_values(array_unique(array_map(static fn (Style $style): string => Translator::translate($style->name), $styles))),
        "sameAs" => [Site::INSTAGRAM_URL],
    ];
    if ($coverImage !== null) {
        $schemaOrg["image"] = $siteUrl . "/uploads/" . $coverImage->filename;
    }

    $accueil = $pageContentRepository->findBySlug("accueil");
    $presentation = $pageContentRepository->findBySlug("presentation");
    $faqItems = $faqItemRepository->findAll();
    // Version anglaise : le contenu saisi en français dans l'admin est traduit automatiquement (avis exclus).
    if (Locale::current() === Locale::EN) {
        [$accueil, $presentation, $faqItems] = ContentTranslator::fromEnvironment($pdo)->englishHome($accueil, $presentation, $faqItems);
    }

    return View::render("public/home.html.twig", [
        "accueil" => $accueil,
        "presentation" => $presentation,
        "faqItems" => $faqItems,
        "styles" => $styles,
        "categories" => Style::CATEGORY_LABELS,
        "gallery" => $loadGallery($galleryQueryFromRequest(), true),
        "galleryTotal" => $galleryImageRepository->countPublished(null),
        "styleCounts" => $galleryImageRepository->countPublishedByStyle(),
        "coverImage" => $coverImage,
        "sharedPhoto" => $sharedPhoto,
        "reviews" => $reviewRepository->findApproved(),
        "contactCsrfToken" => (new CsrfProtection())->generateToken("contact"),
        "countryCodes" => CountryCodeList::all(),
        "contactStatus" => $contactStatus,
        "ogImage" => $ogImage,
        // JSON_HEX_TAG : un « </script> » dans une valeur ne peut pas fermer la balise JSON-LD.
        "schemaOrgJson" => json_encode($schemaOrg, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG),
    ]);
});

$router->get("/galerie/pieces", function () use ($galleryQueryFromRequest, $loadGallery): string {
    header("Cache-Control: no-cache");
    header("X-Robots-Tag: noindex");

    return View::render("public/gallery/fragment.html.twig", [
        "gallery" => $loadGallery($galleryQueryFromRequest(), false),
    ]);
});

$router->get("/avis", function (): string {
    (new SessionManager())->start();

    $avisStatus = is_string($_GET["statut"] ?? null) ? (string) $_GET["statut"] : null;

    return View::render("public/review-form.html.twig", [
        "avisCsrfToken" => (new CsrfProtection())->generateToken("avis"),
        "avisStatus" => $avisStatus,
    ]);
});

$router->get("/mentions-legales", function () use ($pageContentRepository): string {
    return View::render("public/legal.html.twig", [
        "page" => Locale::current() === Locale::EN
            ? EnglishLegalPages::apply($pageContentRepository->findBySlug("mentions-legales"))
            : $pageContentRepository->findBySlug("mentions-legales"),
        "canonicalPath" => "/mentions-legales",
        "metaDescription" => Translator::translate("Informations légales sur le site de %brand%, tatoueur à %region%.", ["%brand%" => Site::BRAND, "%region%" => Site::REGION]),
    ]);
});

$router->get("/politique-de-confidentialite", function () use ($pageContentRepository): string {
    return View::render("public/legal.html.twig", [
        "page" => Locale::current() === Locale::EN
            ? EnglishLegalPages::apply($pageContentRepository->findBySlug("politique-de-confidentialite"))
            : $pageContentRepository->findBySlug("politique-de-confidentialite"),
        "canonicalPath" => "/politique-de-confidentialite",
        "metaDescription" => Translator::translate("Comment %brand% recueille, utilise et protège vos renseignements personnels, conformément à la Loi 25 du Québec.", ["%brand%" => Site::BRAND]),
    ]);
});

$router->get("/sitemap.xml", function () use ($galleryImageRepository): string {
    header("Content-Type: application/xml; charset=UTF-8");

    return View::render("seo/sitemap.xml.twig", ["images" => $galleryImageRepository->findPublished()]);
});

// Aucune mention de l'admin : son adresse secrète ne doit apparaître dans aucun fichier public.
$router->get("/robots.txt", function (): string {
    header("Content-Type: text/plain; charset=UTF-8");

    return "User-agent: *\nAllow: /\n\nSitemap: " . Site::url() . "/sitemap.xml\n";
});

if ($loginPath !== null) {
    $router->get($loginPath, function () use ($loginPath): string {
        header("X-Robots-Tag: noindex, nofollow");
        (new SessionManager())->start();

        $error = $_SESSION["login_error"] ?? null;
        unset($_SESSION["login_error"]);

        return View::render("admin/login.html.twig", [
            "csrfToken" => (new CsrfProtection())->generateToken("login"),
            "error" => $error,
            "loginPath" => $loginPath,
        ]);
    });
}

$router->get("/admin", function () use ($pdo, $renderAdmin, $galleryImageRepository, $pageContentRepository): string {
    requireAdmin();

    return $renderAdmin("admin/dashboard.html.twig", "accueil", [
        "galleryCount" => $galleryImageRepository->countPublished(null),
        "trashedCount" => count($galleryImageRepository->findTrashed()),
        "presentation" => $pageContentRepository->findBySlug("presentation"),
        "mailboxCleanupDue" => (new MailboxCleanup($pdo))->isDue(),
        "mailboxCleanupSender" => is_string($_ENV["MAILER_FROM"] ?? null) ? $_ENV["MAILER_FROM"] : "",
        "mailboxCleanupMaxAge" => MailboxCleanup::MAX_AGE_MONTHS,
        "mailboxCleanupInterval" => MailboxCleanup::INTERVAL_MONTHS,
        "csrfToken" => (new CsrfProtection())->generateToken("mailbox-cleanup"),
    ]);
});

$router->post("/admin/menage-courriel", function () use ($pdo): string {
    $guard = requireAdmin();

    $token = $_POST["csrf_token"] ?? "";
    if (!is_string($token) || !(new CsrfProtection())->isTokenValid("mailbox-cleanup", $token)) {
        http_response_code(403);
        return "Jeton CSRF invalide.";
    }

    (new MailboxCleanup($pdo))->record();
    Flash::set("Merci ! Prochain rappel dans " . MailboxCleanup::INTERVAL_MONTHS . " mois.");

    $userId = $guard->currentUserId();
    if ($userId !== null) {
        (new AdminAuditLogRepository($pdo))->log($userId, "Menage de la boite courriel declare");
    }

    header("Location: /admin");
    return "";
});

$router->get("/admin/presentation", function () use ($renderAdmin, $pageContentRepository): string {
    requireAdmin();

    return $renderAdmin("admin/presentation.html.twig", "presentation", [
        "page" => $pageContentRepository->findBySlug("presentation"),
        "csrfToken" => (new CsrfProtection())->generateToken("edit-presentation"),
    ]);
});

$router->post("/admin/presentation", function () use ($pdo, $pageContentRepository): string {
    $guard = requireAdmin();

    $csrf = new CsrfProtection();
    $token = $_POST["csrf_token"] ?? "";
    if (!is_string($token) || !$csrf->isTokenValid("edit-presentation", $token)) {
        http_response_code(403);
        return "Jeton CSRF invalide.";
    }

    $rawHtml = is_string($_POST["content"] ?? null) ? (string) $_POST["content"] : "";
    $cleanHtml = (new HtmlSanitizer())->sanitize($rawHtml);

    $pageContentRepository->update("presentation", "Présentation", $cleanHtml);

    $userId = $guard->currentUserId();
    if ($userId !== null) {
        (new AdminAuditLogRepository($pdo))->log($userId, "Modification de la page Presentation");
    }

    header("Location: /admin/presentation");
    return "";
});

$router->post("/admin/presentation/annuler", function () use ($pdo, $pageContentRepository): string {
    $guard = requireAdmin();

    $csrf = new CsrfProtection();
    $token = $_POST["csrf_token"] ?? "";
    if (!is_string($token) || !$csrf->isTokenValid("edit-presentation", $token)) {
        http_response_code(403);
        return "Jeton CSRF invalide.";
    }

    $pageContentRepository->undo("presentation");
    Flash::set("La version précédente de la présentation est rétablie.");

    $userId = $guard->currentUserId();
    if ($userId !== null) {
        (new AdminAuditLogRepository($pdo))->log($userId, "Annulation de la derniere modification de Presentation");
    }

    header("Location: /admin/presentation");
    return "";
});

$router->get("/admin/galerie", function () use ($renderAdmin, $galleryImageRepository, $styleRepository): string {
    requireAdmin();

    return $renderAdmin("admin/galerie.html.twig", "galerie", [
        "uploadReport" => UploadReport::pull(),
        "styles" => $styleRepository->findAll(),
        "categories" => Style::CATEGORY_LABELS,
        "activeImages" => $galleryImageRepository->findPublished(),
        "trashedImages" => $galleryImageRepository->findTrashed(),
        "csrfToken" => (new CsrfProtection())->generateToken("galerie"),
    ]);
});

$router->post("/admin/galerie/upload", function () use ($pdo, $galleryImageRepository, $styleRepository): string {
    $guard = requireAdmin();
    $wantsJson = str_contains((string) ($_SERVER["HTTP_ACCEPT"] ?? ""), "application/json");

    // Variadique : PHP garantit lui-même que $errors est une liste de textes.
    $respond = static function (int $added, string ...$errors) use ($wantsJson): string {
        $errors = array_values($errors);
        UploadReport::record($added, $errors);
        if ($wantsJson) {
            header("Content-Type: application/json; charset=utf-8");

            return (string) json_encode(["added" => $added, "errors" => $errors], JSON_UNESCAPED_UNICODE);
        }
        header("Location: /admin/galerie");

        return "";
    };

    // Au-delà de post_max_size, PHP vide $_POST et $_FILES : le jeton CSRF disparaît, on l'explique plutôt qu'un 403.
    if ($_POST === [] && $_FILES === [] && (int) ($_SERVER["CONTENT_LENGTH"] ?? 0) > 0) {
        return $respond(0, "Envoi trop volumineux : ajoutez moins d'images à la fois.");
    }

    $csrf = new CsrfProtection();
    $token = $_POST["csrf_token"] ?? "";
    if (!is_string($token) || !$csrf->isTokenValid("galerie", $token)) {
        http_response_code(403);
        return "Jeton CSRF invalide.";
    }

    // Catégorie obligatoire : une sous-catégorie existante (style_id), qui porte aussi sa catégorie.
    $styleId = is_string($_POST["style_id"] ?? null) ? (int) $_POST["style_id"] : 0;
    $style = $styleId > 0 ? $styleRepository->findById($styleId) : null;
    $category = $_POST["category"] ?? null;
    // Catégorie cochée (envoi sans JavaScript) : la sous-catégorie doit lui appartenir.
    if ($style === null || (is_string($category) && $category !== $style->category)) {
        return $respond(0, "Choisissez une catégorie pour ces photos.");
    }

    $files = UploadedFile::listFrom($_FILES["images"] ?? null);
    if ($files === []) {
        return $respond(0, "Choisissez au moins une image.");
    }

    // Chaque fichier est traité indépendamment : une image refusée n'empêche pas l'ajout des autres.
    $validator = new UploadValidator();
    $processor = new ImageProcessor(__DIR__ . "/uploads");
    $added = 0;
    $errors = [];

    foreach ($files as $file) {
        try {
            $tmpName = $validator->validate($file->tmpName, $file->size, $file->error);
            $filename = $processor->process($tmpName);
        } catch (RuntimeException $e) {
            $reason = $e->getMessage() !== "" ? $e->getMessage() : "impossible de traiter cette image.";
            $errors[] = $file->displayName() . " : " . $reason;
            continue;
        }

        $galleryImageRepository->create($style->id, $filename);
        $added++;
    }

    $userId = $guard->currentUserId();
    if ($added > 0 && $userId !== null) {
        (new AdminAuditLogRepository($pdo))->log($userId, "Ajout de " . $added . " image(s) de galerie");
    }

    return $respond($added, ...$errors);
});

$router->post("/admin/galerie/supprimer", function () use ($pdo, $galleryImageRepository): string {
    $guard = requireAdmin();

    $csrf = new CsrfProtection();
    $token = $_POST["csrf_token"] ?? "";
    if (!is_string($token) || !$csrf->isTokenValid("galerie", $token)) {
        http_response_code(403);
        return "Jeton CSRF invalide.";
    }

    $id = is_string($_POST["id"] ?? null) ? (int) $_POST["id"] : 0;
    if ($id > 0) {
        $galleryImageRepository->trash($id);

        $userId = $guard->currentUserId();
        if ($userId !== null) {
            (new AdminAuditLogRepository($pdo))->log($userId, "Suppression de image numero " . $id);
        }
    }

    header("Location: /admin/galerie");
    return "";
});

// Changement de catégorie d'une photo en ligne (îlot React de la galerie) : 204 si enregistré, 422 si la catégorie est inconnue.
$router->post("/admin/galerie/categorie", function () use ($pdo, $galleryImageRepository, $styleRepository): string {
    $guard = requireAdmin();

    $csrf = new CsrfProtection();
    $token = $_POST["csrf_token"] ?? "";
    if (!is_string($token) || !$csrf->isTokenValid("galerie", $token)) {
        http_response_code(403);
        return "Jeton CSRF invalide.";
    }

    $id = is_string($_POST["id"] ?? null) ? (int) $_POST["id"] : 0;
    $styleId = is_string($_POST["style_id"] ?? null) ? (int) $_POST["style_id"] : 0;
    $style = $styleId > 0 ? $styleRepository->findById($styleId) : null;
    if ($id <= 0 || $style === null) {
        http_response_code(422);
        return "Catégorie inconnue.";
    }

    $galleryImageRepository->updateStyle($id, $style->id);

    $userId = $guard->currentUserId();
    if ($userId !== null) {
        (new AdminAuditLogRepository($pdo))->log($userId, "Categorie de image numero " . $id . " : " . $style->slug);
    }

    http_response_code(204);
    return "";
});

$router->post("/admin/galerie/restaurer", function () use ($pdo, $galleryImageRepository): string {
    $guard = requireAdmin();

    $csrf = new CsrfProtection();
    $token = $_POST["csrf_token"] ?? "";
    if (!is_string($token) || !$csrf->isTokenValid("galerie", $token)) {
        http_response_code(403);
        return "Jeton CSRF invalide.";
    }

    $id = is_string($_POST["id"] ?? null) ? (int) $_POST["id"] : 0;
    if ($id > 0) {
        $galleryImageRepository->restore($id);

        $userId = $guard->currentUserId();
        if ($userId !== null) {
            (new AdminAuditLogRepository($pdo))->log($userId, "Restauration de image numero " . $id);
        }
    }

    header("Location: /admin/galerie");
    return "";
});

$router->post("/admin/galerie/reordonner", function () use ($pdo, $galleryImageRepository): string {
    $guard = requireAdmin();

    $csrf = new CsrfProtection();
    $token = $_POST["csrf_token"] ?? "";
    if (!is_string($token) || !$csrf->isTokenValid("galerie", $token)) {
        http_response_code(403);
        return "Jeton CSRF invalide.";
    }

    $orderRaw = is_string($_POST["order"] ?? null) ? (string) $_POST["order"] : "";
    $ids = array_values(array_filter(array_map("intval", explode(",", $orderRaw))));

    if ($ids !== []) {
        $galleryImageRepository->reorder($ids);

        $userId = $guard->currentUserId();
        if ($userId !== null) {
            (new AdminAuditLogRepository($pdo))->log($userId, "Reordonnancement de la galerie");
        }
    }

    http_response_code(204);
    return "";
});

$router->get("/admin/avis", function () use ($renderAdmin, $reviewRepository): string {
    requireAdmin();

    $tab = is_string($_GET["onglet"] ?? null) && in_array($_GET["onglet"], ["attente", "publies", "refuses"], true)
        ? $_GET["onglet"]
        : "attente";

    return $renderAdmin("admin/avis.html.twig", "avis", [
        "tab" => $tab,
        "pendingReviews" => $reviewRepository->findPending(),
        "moderatedReviews" => $reviewRepository->findModerated(),
        "csrfToken" => (new CsrfProtection())->generateToken("moderation-avis"),
    ]);
});

$router->post("/admin/avis/approuver", function () use ($pdo, $reviewRepository): string {
    $guard = requireAdmin();

    $csrf = new CsrfProtection();
    $token = $_POST["csrf_token"] ?? "";
    if (!is_string($token) || !$csrf->isTokenValid("moderation-avis", $token)) {
        http_response_code(403);
        return "Jeton CSRF invalide.";
    }

    $id = is_string($_POST["id"] ?? null) ? (int) $_POST["id"] : 0;
    if ($id > 0) {
        $reviewRepository->approve($id);
        Flash::set("Avis publié sur le site.");

        $userId = $guard->currentUserId();
        if ($userId !== null) {
            (new AdminAuditLogRepository($pdo))->log($userId, "Approbation de l avis numero " . $id);
        }
    }

    $from = is_string($_POST["onglet"] ?? null) && in_array($_POST["onglet"], ["attente", "publies", "refuses"], true)
        ? $_POST["onglet"]
        : "attente";
    header("Location: /admin/avis?onglet=" . $from);
    return "";
});

$router->post("/admin/avis/refuser", function () use ($pdo, $reviewRepository): string {
    $guard = requireAdmin();

    $csrf = new CsrfProtection();
    $token = $_POST["csrf_token"] ?? "";
    if (!is_string($token) || !$csrf->isTokenValid("moderation-avis", $token)) {
        http_response_code(403);
        return "Jeton CSRF invalide.";
    }

    $id = is_string($_POST["id"] ?? null) ? (int) $_POST["id"] : 0;
    if ($id > 0) {
        $reviewRepository->reject($id);
        Flash::set("Avis refusé : il sera supprimé automatiquement dans 30 jours.");

        $userId = $guard->currentUserId();
        if ($userId !== null) {
            (new AdminAuditLogRepository($pdo))->log($userId, "Refus de l avis numero " . $id);
        }
    }

    $from = is_string($_POST["onglet"] ?? null) && in_array($_POST["onglet"], ["attente", "publies", "refuses"], true)
        ? $_POST["onglet"]
        : "attente";
    header("Location: /admin/avis?onglet=" . $from);
    return "";
});

$router->post("/admin/avis/supprimer", function () use ($pdo, $reviewRepository): string {
    $guard = requireAdmin();

    $csrf = new CsrfProtection();
    $token = $_POST["csrf_token"] ?? "";
    if (!is_string($token) || !$csrf->isTokenValid("moderation-avis", $token)) {
        http_response_code(403);
        return "Jeton CSRF invalide.";
    }

    $id = is_string($_POST["id"] ?? null) ? (int) $_POST["id"] : 0;
    if ($id > 0) {
        $reviewRepository->delete($id);
        Flash::set("Avis supprimé définitivement.");

        $userId = $guard->currentUserId();
        if ($userId !== null) {
            (new AdminAuditLogRepository($pdo))->log($userId, "Suppression de l avis numero " . $id);
        }
    }

    $from = is_string($_POST["onglet"] ?? null) && in_array($_POST["onglet"], ["attente", "publies", "refuses"], true)
        ? $_POST["onglet"]
        : "attente";
    header("Location: /admin/avis?onglet=" . $from);
    return "";
});

$router->get("/admin/faq", function () use ($renderAdmin, $faqItemRepository): string {
    requireAdmin();

    return $renderAdmin("admin/faq.html.twig", "faq", [
        "faqItems" => $faqItemRepository->findAll(),
        "csrfToken" => (new CsrfProtection())->generateToken("faq"),
    ]);
});

// Vérifie le jeton CSRF des formulaires FAQ ; renvoie l'identifiant de l'admin connecté.
$guardFaqForm = function (): ?int {
    $guard = requireAdmin();

    $token = $_POST["csrf_token"] ?? "";
    if (!is_string($token) || !(new CsrfProtection())->isTokenValid("faq", $token)) {
        http_response_code(403);
        exit("Jeton CSRF invalide.");
    }

    return $guard->currentUserId();
};

/** @return array{string, string}|null question et réponse validées, ou null si invalides */
$readFaqForm = function (): ?array {
    $question = is_string($_POST["question"] ?? null) ? trim($_POST["question"]) : "";
    $answer = is_string($_POST["answer"] ?? null) ? trim($_POST["answer"]) : "";

    if (
        $question === ""
        || mb_strlen($question) > FaqItem::QUESTION_MAX_LENGTH
        || $answer === ""
        || mb_strlen($answer) > FaqItem::ANSWER_MAX_LENGTH
    ) {
        Flash::set("La question et la réponse sont obligatoires (255 et 5000 caractères maximum).", "error");
        return null;
    }

    return [$question, $answer];
};

$router->post("/admin/faq/ajouter", function () use ($pdo, $faqItemRepository, $guardFaqForm, $readFaqForm): string {
    $userId = $guardFaqForm();

    $input = $readFaqForm();
    if ($input !== null) {
        $faqItemRepository->create(...$input);
        Flash::set("Question ajoutée au site.");
        if ($userId !== null) {
            (new AdminAuditLogRepository($pdo))->log($userId, "Ajout d une question de FAQ");
        }
    }

    header("Location: /admin/faq");
    return "";
});

$router->post("/admin/faq/modifier", function () use ($pdo, $faqItemRepository, $guardFaqForm, $readFaqForm): string {
    $userId = $guardFaqForm();

    $id = is_string($_POST["id"] ?? null) ? (int) $_POST["id"] : 0;
    $input = $readFaqForm();
    if ($id > 0 && $input !== null) {
        $faqItemRepository->update($id, ...$input);
        Flash::set("Question modifiée.");
        if ($userId !== null) {
            (new AdminAuditLogRepository($pdo))->log($userId, "Modification de la question de FAQ numero " . $id);
        }
    }

    header("Location: /admin/faq");
    return "";
});

$router->post("/admin/faq/supprimer", function () use ($pdo, $faqItemRepository, $guardFaqForm): string {
    $userId = $guardFaqForm();

    $id = is_string($_POST["id"] ?? null) ? (int) $_POST["id"] : 0;
    if ($id > 0) {
        $faqItemRepository->delete($id);
        Flash::set("Question supprimée.");
        if ($userId !== null) {
            (new AdminAuditLogRepository($pdo))->log($userId, "Suppression de la question de FAQ numero " . $id);
        }
    }

    header("Location: /admin/faq");
    return "";
});

$router->post("/admin/faq/deplacer", function () use ($faqItemRepository, $guardFaqForm): string {
    $guardFaqForm();

    $id = is_string($_POST["id"] ?? null) ? (int) $_POST["id"] : 0;
    $direction = $_POST["direction"] ?? "";
    if ($id > 0 && ($direction === "haut" || $direction === "bas")) {
        $faqItemRepository->move($id, $direction === "haut");
    }

    header("Location: /admin/faq");
    return "";
});

$router->post("/contact", function () use ($pdo): string {
    (new SessionManager())->start();

    $csrf = new CsrfProtection();
    $token = $_POST["csrf_token"] ?? "";
    if (!is_string($token) || !$csrf->isTokenValid("contact", $token)) {
        http_response_code(403);
        return "Jeton CSRF invalide.";
    }

    $honeypot = is_string($_POST["website"] ?? null) ? (string) $_POST["website"] : "";
    if ($honeypot !== "") {
        header("Location: " . Locale::url("/?contact=merci#contact"));
        return "";
    }

    $rateLimiter = new RateLimiter($pdo);
    $ipHash = RateLimiter::hashIp((string) ($_SERVER["REMOTE_ADDR"] ?? ""));

    if ($rateLimiter->tooManyAttempts($ipHash, "contact", 3, 3600)) {
        header("Location: " . Locale::url("/?contact=limite#contact"));
        return "";
    }

    // Règles des champs (longueurs, courriel, téléphone, consentement) : ContactSubmission, testée par tests/Domain.
    $submission = ContactSubmission::fromPost($_POST);
    if ($submission === null) {
        header("Location: " . Locale::url("/?contact=erreur#contact"));
        return "";
    }

    $rateLimiter->recordAttempt($ipHash, "contact");

    (new ContactMessageRepository($pdo))->create($submission->name, $submission->email, $submission->phone, $submission->message);

    try {
        (new ContactNotifier())->notify($submission->name, $submission->email, $submission->phone, $submission->message);
    } catch (Throwable $e) {
        // Le message est deja enregistre en base, l'echec d'envoi d'email n'est pas bloquant
        error_log("Notification de contact non envoyee (" . $e::class . ") : " . $e->getMessage());
    }

    header("Location: " . Locale::url("/?contact=merci#contact"));
    return "";
});

$router->post("/avis", function () use ($pdo): string {
    (new SessionManager())->start();

    $csrf = new CsrfProtection();
    $token = $_POST["csrf_token"] ?? "";
    if (!is_string($token) || !$csrf->isTokenValid("avis", $token)) {
        http_response_code(403);
        return "Jeton CSRF invalide.";
    }

    $honeypot = is_string($_POST["website"] ?? null) ? (string) $_POST["website"] : "";
    if ($honeypot !== "") {
        header("Location: " . Locale::url("/avis?statut=merci"));
        return "";
    }

    $rateLimiter = new RateLimiter($pdo);
    $ipHash = RateLimiter::hashIp((string) ($_SERVER["REMOTE_ADDR"] ?? ""));

    if ($rateLimiter->tooManyAttempts($ipHash, "avis", 1, 60 * 60 * 24 * 30)) {
        header("Location: " . Locale::url("/avis?statut=limite"));
        return "";
    }

    $authorName = is_string($_POST["author_name"] ?? null) ? trim((string) $_POST["author_name"]) : "";
    $body = is_string($_POST["body"] ?? null) ? trim((string) $_POST["body"]) : "";

    // Consentement à la publication exigé côté serveur : la case « required » du navigateur se contourne.
    $consent = isset($_POST["consent"]);

    if (!$consent || $authorName === "" || mb_strlen($authorName) > 100 || $body === "" || mb_strlen($body) > 2000) {
        header("Location: " . Locale::url("/avis?statut=erreur"));
        return "";
    }

    $rateLimiter->recordAttempt($ipHash, "avis");

    (new ReviewRepository($pdo))->create($authorName, $body);

    header("Location: " . Locale::url("/avis?statut=merci"));
    return "";
});

if ($loginPath !== null) {
    $router->post($loginPath, function () use ($pdo, $loginPath): string {
        $session = new SessionManager();
        $session->start();

        $csrf = new CsrfProtection();
        $token = $_POST["csrf_token"] ?? "";
        if (!is_string($token) || !$csrf->isTokenValid("login", $token)) {
            http_response_code(403);
            return "Jeton CSRF invalide.";
        }

        $email = is_string($_POST["email"] ?? null) ? trim((string) $_POST["email"]) : "";
        $password = is_string($_POST["password"] ?? null) ? (string) $_POST["password"] : "";

        // Un seul message pour tous les échecs (identifiants faux ou trop d'essais) : rien ne révèle si l'email existe.
        $failureMessage = "Email ou mot de passe incorrect. Après plusieurs essais, la connexion est bloquée quelques minutes.";
        $throttler = new LoginThrottler(new RateLimiter($pdo), RateLimiter::hashIp((string) ($_SERVER["REMOTE_ADDR"] ?? "")));

        if ($throttler->isBlocked($email)) {
            $_SESSION["login_error"] = $failureMessage;
            header("Location: " . $loginPath);
            return "";
        }

        $userRepository = new UserRepository($pdo);
        $user = $userRepository->findByEmail($email);

        // Email inconnu : on vérifie quand même un hachage factice, pour un temps de réponse identique.
        $passwordMatches = (new PasswordHasher())->verify($password, $user->passwordHash ?? PasswordHasher::DUMMY_HASH);

        if ($user === null || !$passwordMatches) {
            $throttler->registerFailure($email);
            $_SESSION["login_error"] = $failureMessage;
            header("Location: " . $loginPath);
            return "";
        }

        $throttler->registerSuccess($email);
        $userRepository->recordSuccessfulLogin($user->id);
        $session->regenerate();
        $_SESSION["admin_user_id"] = $user->id;

        header("Location: /admin");
        return "";
    });
}

$router->post("/deconnexion", function () use ($loginPath): string {
    $session = new SessionManager();
    $session->start();

    $csrf = new CsrfProtection();
    $token = $_POST["csrf_token"] ?? "";
    if (!is_string($token) || !$csrf->isTokenValid("logout", $token)) {
        http_response_code(403);
        return "Jeton CSRF invalide.";
    }

    $session->destroy();

    header("Location: " . ($loginPath ?? "/"));
    return "";
});

// Langue déduite de l'adresse (/en/… = anglais) : les routes sont déclarées une seule fois, avec leurs adresses françaises.
$requestPath = parse_url($_SERVER["REQUEST_URI"] ?? "/", PHP_URL_PATH);
$resolvedPath = Locale::resolve(is_string($requestPath) ? $requestPath : "/");
// Avis masqués : page publique, envoi et modération répondent comme des pages inexistantes.
if (!Site::reviewsEnabled() && preg_match('#^/(admin/)?avis(/|$)#', $resolvedPath) === 1) {
    NotFound::send();
}
$router->dispatch($_SERVER["REQUEST_METHOD"] ?? "GET", $resolvedPath);

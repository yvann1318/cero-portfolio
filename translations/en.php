<?php

declare(strict_types=1);

// Traductions anglaises : clé = texte français exact du template, valeur = anglais.
// Les %marqueurs% sont remplacés à l'affichage (nom, ville, nombres…).
return [
    // En-tête et menu
    'Accueil' => 'Home',
    'Présentation' => 'About',
    'Galerie' => 'Gallery',
    'Avis' => 'Reviews',
    'FAQ' => 'FAQ',
    'Contact' => 'Contact',
    'Prendre rendez-vous' => 'Book an appointment',
    'Navigation principale' => 'Main navigation',
    'Menu' => 'Menu',
    "%brand%, retour à l'accueil" => '%brand%, back to home',

    // Pied de page
    'Tatoueur · %region%' => 'Tattoo artist · %region%',
    'Instagram de %name% (nouvel onglet)' => "%name%'s Instagram (opens in a new tab)",
    'Mentions légales' => 'Legal notice',
    'Politique de confidentialité' => 'Privacy policy',

    // Haut de l'accueil
    'Voir mes pièces' => 'See my work',
    ' sur Instagram (nouvel onglet)' => ' on Instagram (opens in a new tab)',
    'Défiler' => 'Scroll',

    // Galerie
    'Portfolio' => 'Portfolio',
    '%shown% réalisations affichées sur %total%' => '%shown% of %total% pieces shown',
    "Aucune réalisation pour l'instant." => 'No work to show yet.',
    'Voir plus de réalisations' => 'See more work',
    '%n% restante' => '%n% left',
    '%n% restantes' => '%n% left',
    'Impossible de charger les réalisations. Réessayez dans un instant.' => "Couldn't load the work. Please try again in a moment.",
    'Filtrer la galerie' => 'Filter the gallery',
    '%category% : sous-catégories' => '%category%: subcategories',
    'Tout' => 'All',
    '(%n% pièce)' => '(%n% piece)',
    '(%n% pièces)' => '(%n% pieces)',
    'Agrandir : ' => 'Enlarge: ',
    'Tatouage' => 'Tattoo',
    'Réalisation' => 'Piece',
    'Dessin' => 'Drawing',
    'Tattoo' => 'Tattoo',
    'Concept' => 'Concept',
    'Grand format' => 'Large scale',
    '%alt% par %name%' => '%alt% by %name%',

    // Styles (noms enregistrés en base)
    'Gothique' => 'Gothic',
    'Horreur' => 'Horror',

    // Visionneuse
    'Visionneuse de la galerie' => 'Gallery viewer',
    'Fermer' => 'Close',
    'Partager' => 'Share',
    'Lien copié' => 'Link copied',
    "Copie impossible : copiez l'adresse de la page." => "Couldn't copy the link: copy the page address instead.",
    'Pièce précédente' => 'Previous piece',
    'Pièce suivante' => 'Next piece',

    // Avis
    'Avis clients' => 'Client reviews',
    'Tous les avis sont publiés, positifs comme négatifs, sauf ceux qui sont injurieux, hors sujet ou manifestement faux.' => 'All reviews are published, positive or negative, except those that are abusive, off-topic or clearly fake.',
    'Avis clients : faites défiler horizontalement' => 'Client reviews: scroll horizontally',
    'Avis précédents' => 'Previous reviews',
    'Avis suivants' => 'Next reviews',
    'Aucun avis pour le moment.' => 'No reviews yet.',
    'Laisser un avis' => 'Leave a review',
    'Merci pour votre avis ! Il sera visible après validation.' => 'Thank you for your review! It will appear once it has been approved.',
    'Vous avez déjà laissé un avis récemment : un seul avis par personne est accepté sur 30 jours.' => "You've already left a review recently: only one review per person is accepted every 30 days.",
    "Votre avis n'a pas pu être envoyé : vérifiez que votre prénom, votre avis et la case de consentement sont bien remplis." => "Your review couldn't be sent: please check that your first name, your review and the consent box are filled in.",
    'Prénom ou pseudo' => 'First name or nickname',
    'Votre avis' => 'Your review',
    "J'accepte que mon prénom ou pseudo et mon avis soient publiés sur ce site après modération, conformément à la" => 'I agree that my first name or nickname and my review may be published on this site after moderation, in accordance with the',
    '. Je peux en demander le retrait à tout moment.' => '. I can ask for it to be removed at any time.',
    'Envoyer mon avis' => 'Send my review',

    // FAQ
    'Questions fréquentes' => 'Frequently asked questions',
    'Les questions fréquentes arrivent bientôt. En attendant, posez la vôtre avec le formulaire de contact.' => 'Frequently asked questions are coming soon. In the meantime, ask yours using the contact form.',

    // Contact
    'Tous les champs sont obligatoires, sauf mention contraire.' => 'All fields are required unless marked otherwise.',
    'Message envoyé, merci ! Nous vous répondrons rapidement.' => 'Message sent, thank you! We will get back to you shortly.',
    'Une erreur est survenue, merci de réessayer.' => 'Something went wrong, please try again.',
    'Vous avez déjà envoyé plusieurs messages. Merci de réessayer dans une heure.' => 'You have already sent several messages. Please try again in an hour.',
    'Site web (ne pas remplir)' => 'Website (leave blank)',
    'Nom' => 'Name',
    'Courriel' => 'Email',
    'Téléphone (optionnel)' => 'Phone (optional)',
    'Votre projet' => 'Your project',
    'Décrivez votre projet : idée, zone du corps, taille approximative, disponibilités...' => 'Describe your project: idea, placement on the body, approximate size, availability...',
    "N'indiquez aucune information de santé (allergies, traitements, grossesse…) : on en parlera de vive voix au rendez-vous." => "Please don't include any health information (allergies, medication, pregnancy…): we'll discuss it in person at your appointment.",
    "J'accepte que mes données soient utilisées pour traiter ma demande, conformément à la" => 'I agree that my information may be used to handle my request, in accordance with the',
    'politique de confidentialité' => 'privacy policy',
    'Envoyer' => 'Send',

    // Référencement : titres, descriptions et données structurées
    '%brand% — Tatoueur à %region%' => '%brand% — Tattoo artist in %region%',
    '%brand% — Tatoueur gothique et horreur à %region%' => '%brand% — Gothic and horror tattoo artist in %region%',
    'Tatoueur gothique et horreur à %region% : pièces dark, blackwork et grand format sur rendez-vous.' => 'Gothic and horror tattoo artist in %region%: dark pieces, blackwork and large-scale work by appointment.',
    'Laisser un avis — %brand%, tatoueur à %region%' => 'Leave a review — %brand%, tattoo artist in %region%',
    'Vous vous êtes fait tatouer par %name% à %region% ? Partagez votre expérience : chaque avis est publié après modération.' => 'Got tattooed by %name% in %region%? Share your experience: every review is published after moderation.',
    'Informations légales sur le site de %brand%, tatoueur à %region%.' => 'Legal information about the website of %brand%, tattoo artist in %region%.',
    'Comment %brand% recueille, utilise et protège vos renseignements personnels, conformément à la Loi 25 du Québec.' => 'How %brand% collects, uses and protects your personal information, in accordance with Québec\'s Law 25.',

    // Pays (sélecteur d'indicatif téléphonique)
    'États-Unis' => 'United States',
    'Belgique' => 'Belgium',
    'Suisse' => 'Switzerland',
    'Haïti' => 'Haiti',
    'Mexique' => 'Mexico',
    'Royaume-Uni' => 'United Kingdom',
    'Allemagne' => 'Germany',
    'Italie' => 'Italy',
    'Espagne' => 'Spain',
    'Maroc' => 'Morocco',
    'Algérie' => 'Algeria',
    'Tunisie' => 'Tunisia',
    // Galerie en main de cartes
    'Réalisations' => 'Work',
    'Voir la pièce' => 'View piece',
];

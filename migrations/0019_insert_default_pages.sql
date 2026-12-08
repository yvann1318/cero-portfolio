-- Textes de départ de l'accueil (slogan sous le nom) et de la présentation : contenu du site, pas des données de test.
-- Le back-office ne fait que modifier une page existante : sans ces lignes, enregistrer la présentation ne ferait rien.
-- INSERT IGNORE (slug unique) : une base qui les a déjà (local, seed) n'est pas touchée.
INSERT IGNORE INTO pages_content (slug, title, content_html) VALUES
    ('accueil', 'Cero Tattoo', '<p>Tatouage gothique, dark et horreur — basé au Québec.</p>'),
    ('presentation', 'Présentation', '<p>Texte de présentation à remplacer depuis le back-office.</p>');

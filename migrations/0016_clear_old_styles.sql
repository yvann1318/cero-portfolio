-- Les styles (Dotwork, Blackwork…) laissent la place aux sous-catégories de la galerie (0017, 0018).
-- Les photos déjà classées perdent leur style (style_id à NULL par la clé étrangère) : à reclasser dans l'admin.
DELETE FROM styles;

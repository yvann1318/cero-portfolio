-- Un « style » est désormais une sous-catégorie, rattachée à sa catégorie : tatouage ou dessin.
ALTER TABLE styles ADD COLUMN category ENUM('tatouage', 'dessin') NOT NULL AFTER id;

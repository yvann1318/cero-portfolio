-- Liste fixe, identique en local et en production (ce n'est pas un seed). Libellés en français, traduits sur /en/.
INSERT INTO styles (category, name, slug) VALUES
    ('tatouage', 'Tattoo', 'tattoo'),
    ('tatouage', 'Grand format', 'tatouage-grand-format'),
    ('dessin', 'Concept', 'concept'),
    ('dessin', 'Grand format', 'dessin-grand-format');

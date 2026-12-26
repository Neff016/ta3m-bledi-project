-- Données de DÉMONSTRATION (facultatif) : 30 annonces réparties sur les 12 derniers mois,
-- avec des propositions et des signalements, pour remplir les graphiques du tableau de bord.
--
-- À importer APRÈS racines_de_demain.sql, une seule fois. Aucune table n'est modifiée.
-- Les dates sont calculées à partir du jour de l'import ; les auteurs sont les membres amel, karim et sonia.
--
-- Pour tout retirer (les propositions et signalements liés partent avec les annonces) :
--   DELETE FROM annonce WHERE description LIKE '%(démonstration)';

USE racines_de_demain;
SET NAMES utf8mb4;

START TRANSACTION;

-- mois = il y a combien de mois ; jour = décalage en jours dans le mois (limité à aujourd'hui pour le mois en cours)
CREATE TEMPORARY TABLE demo (
    mois INT, jour INT, email VARCHAR(120), titre VARCHAR(100), categorie VARCHAR(20), produit VARCHAR(60),
    quantite DECIMAL(10,2), unite VARCHAR(20), souhait VARCHAR(150), lieu VARCHAR(80), statut VARCHAR(20)
) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

INSERT INTO demo VALUES
(11,  6, 'amel@racines.tn',  'Oranges maltaises du Cap Bon',   'fruits',  'Oranges',        12, 'kg',     'Huile d''olive',        'Nabeul',  'échangée'),
(11, 19, 'karim@racines.tn', 'Graines de fèves de Béja',       'graines', 'Fèves',          10, 'sachet', 'Graines de pois chiche', 'Béja',   'échangée'),
(10,  9, 'sonia@racines.tn', 'Citrons non traités',            'fruits',  'Citrons',         8, 'kg',     'Œufs fermiers',         'Nabeul',  'échangée'),
( 9,  4, 'karim@racines.tn', 'Petits pois frais',              'légumes', 'Petits pois',     6, 'kg',     'Fraises',               'Béja',    'échangée'),
( 9, 15, 'amel@racines.tn',  'Graines de tomates anciennes',   'graines', 'Tomates',        15, 'sachet', 'Graines de piment',     'Nabeul',  'échangée'),
( 9, 23, 'sonia@racines.tn', 'Menthe fraîche du jardin',       'herbes',  'Menthe',         12, 'botte',  'Persil',                'Ariana',  'active'),
( 8,  2, 'amel@racines.tn',  'Fraises de Korba',               'fruits',  'Fraises',         9, 'kg',     'Miel',                  'Nabeul',  'échangée'),
( 8, 11, 'karim@racines.tn', 'Artichauts violets',             'légumes', 'Artichauts',     20, 'pièce',  'Pommes de terre',       'Bizerte', 'échangée'),
( 8, 20, 'sonia@racines.tn', 'Plants de basilic',              'herbes',  'Basilic',        10, 'pièce',  'Plants de tomates',     'Ariana',  'active'),
( 7,  5, 'karim@racines.tn', 'Pommes de terre nouvelles',      'légumes', 'Pommes de terre', 25, 'kg',    'Oignons',               'Bizerte', 'échangée'),
( 7, 12, 'amel@racines.tn',  'Abricots bien mûrs',             'fruits',  'Abricots',        7, 'kg',     'Confiture',             'Nabeul',  'échangée'),
( 7, 21, 'sonia@racines.tn', 'Graines de courgettes',          'graines', 'Courgettes',      8, 'sachet', 'Graines de melon',      'Tunis',   'active'),
( 6,  3, 'amel@racines.tn',  'Tomates de saison',              'légumes', 'Tomates',        15, 'kg',     'Pêches',                'Nabeul',  'échangée'),
( 6,  9, 'karim@racines.tn', 'Pêches jaunes',                  'fruits',  'Pêches',         10, 'kg',     'Tomates',               'Béja',    'échangée'),
( 6, 17, 'sonia@racines.tn', 'Thym séché de montagne',         'herbes',  'Thym',          400, 'g',      'Romarin',               'Zaghouan', 'active'),
( 6, 24, 'karim@racines.tn', 'Piments doux',                   'légumes', 'Piments',         5, 'kg',     'Aubergines',            'Béja',    'active'),
( 5,  7, 'amel@racines.tn',  'Pastèques du Cap Bon',           'fruits',  'Pastèques',       8, 'pièce',  'Poivrons',              'Nabeul',  'échangée'),
( 5, 14, 'sonia@racines.tn', 'Aubergines du potager',          'légumes', 'Aubergines',      6, 'kg',     'Figues',                'Ariana',  'échangée'),
( 5, 22, 'karim@racines.tn', 'Figues fraîches',                'fruits',  'Figues',          4, 'kg',     'Raisins',               'Bizerte', 'active'),
( 4,  8, 'sonia@racines.tn', 'Raisins de Mornag',              'fruits',  'Raisins',        10, 'kg',     'Grenades',              'Tunis',   'échangée'),
( 4, 18, 'amel@racines.tn',  'Tomates à sécher',               'légumes', 'Tomates',        20, 'kg',     'Ail',                   'Nabeul',  'active'),
( 3,  5, 'karim@racines.tn', 'Grenades douces',                'fruits',  'Grenades',       12, 'kg',     'Dattes',                'Béja',    'échangée'),
( 3, 13, 'amel@racines.tn',  'Graines de coriandre',           'graines', 'Coriandre',      12, 'sachet', 'Graines de cumin',      'Nabeul',  'active'),
( 3, 25, 'sonia@racines.tn', 'Courges musquées',               'légumes', 'Courges',         6, 'pièce',  'Citrons',               'Ariana',  'active'),
( 2,  6, 'karim@racines.tn', 'Olives vertes à préparer',       'fruits',  'Olives',         18, 'kg',     'Huile d''olive',        'Béja',    'échangée'),
( 2, 16, 'amel@racines.tn',  'Épinards frais',                 'légumes', 'Épinards',       10, 'botte',  'Blettes',               'Nabeul',  'active'),
( 1,  3, 'sonia@racines.tn', 'Romarin du jardin',              'herbes',  'Romarin',         9, 'botte',  'Laurier',               'Zaghouan', 'active'),
( 1,  8, 'karim@racines.tn', 'Fenouils tendres',               'légumes', 'Fenouils',        7, 'kg',     'Carottes',              'Bizerte', 'active'),
( 0,  2, 'amel@racines.tn',  'Clémentines de Menzel Bouzelfa', 'fruits',  'Clémentines',    15, 'kg',     'Noix',                  'Nabeul',  'active'),
( 0,  9, 'karim@racines.tn', 'Graines de blé ancien',          'graines', 'Blé',             5, 'kg',     'Graines d''orge',       'Béja',    'active');

INSERT INTO annonce (idUtilisateur, titre, categorie, produit, description, quantite, unite, echangeSouhaite, localisation, datePublication, statut)
SELECT u.idUtilisateur, d.titre, d.categorie, d.produit,
       CONCAT(d.produit, ' de ma récolte, à échanger près de ', d.lieu, '. (démonstration)'),
       d.quantite, d.unite, d.souhait, d.lieu,
       LEAST(DATE_FORMAT(CURDATE(), '%Y-%m-01') - INTERVAL d.mois MONTH + INTERVAL d.jour DAY + INTERVAL 9 HOUR, NOW()),
       d.statut
FROM demo d INNER JOIN utilisateur u ON u.email = d.email
ORDER BY d.mois DESC, d.jour;

DROP TEMPORARY TABLE demo;

-- Une proposition acceptée pour chaque annonce échangée, en attente pour les autres (une sur deux), deux jours après la publication.
INSERT INTO proposition (idAnnonce, idUtilisateur, offre, message, dateProposition, statut)
SELECT a.idAnnonce, u.idUtilisateur, a.echangeSouhaite, 'Bonjour, votre annonce m''intéresse. Quand pouvons-nous nous voir ?',
       LEAST(a.datePublication + INTERVAL 2 DAY, NOW()), IF(a.statut = 'échangée', 'acceptée', 'en attente')
FROM annonce a INNER JOIN utilisateur u
     ON u.email = CASE a.idUtilisateur WHEN (SELECT idUtilisateur FROM utilisateur WHERE email = 'amel@racines.tn')
                                       THEN 'karim@racines.tn' ELSE 'amel@racines.tn' END
WHERE a.description LIKE '%(démonstration)' AND (a.statut = 'échangée' OR a.idAnnonce % 2 = 0);

-- Quelques propositions refusées, envoyées par Sonia.
INSERT INTO proposition (idAnnonce, idUtilisateur, offre, message, dateProposition, statut)
SELECT a.idAnnonce, u.idUtilisateur, 'Pois chiches secs', '', LEAST(a.datePublication + INTERVAL 1 DAY, NOW()), 'refusée'
FROM annonce a INNER JOIN utilisateur u ON u.email = 'sonia@racines.tn'
WHERE a.description LIKE '%(démonstration)' AND a.titre IN
      ('Oranges maltaises du Cap Bon', 'Fraises de Korba', 'Tomates de saison', 'Grenades douces', 'Fenouils tendres');

-- Deux annonces signalées à traiter, avec le même nombre de signalements dans les deux tables.
INSERT INTO signalement (idAnnonce, idUtilisateur, dateSignalement)
SELECT a.idAnnonce, u.idUtilisateur, LEAST(a.datePublication + INTERVAL 3 DAY, NOW())
FROM annonce a INNER JOIN utilisateur u ON u.email IN ('amel@racines.tn', 'karim@racines.tn', 'sonia@racines.tn')
WHERE a.description LIKE '%(démonstration)' AND u.idUtilisateur <> a.idUtilisateur
      AND a.titre IN ('Fenouils tendres', 'Clémentines de Menzel Bouzelfa');

UPDATE annonce a
SET a.statut = 'signalée', a.nbSignalements = (SELECT COUNT(*) FROM signalement s WHERE s.idAnnonce = a.idAnnonce)
WHERE a.description LIKE '%(démonstration)' AND a.titre IN ('Fenouils tendres', 'Clémentines de Menzel Bouzelfa');

COMMIT;

-- =========================================================
--  Taam Bledi — Catalogue des variétés du Musée (16 variétés)
--  À importer APRÈS SQL/database.sql (phpMyAdmin → ta3m_bledi → Importer)
--  Remplit la table varieties avec les variétés affichées sur la page Produits :
--  la liste « Variété concernée » des témoignages et le Back Office « Variétés » s'en servent.
--  INSERT IGNORE : on peut l'importer plusieurs fois sans créer de doublons (name est UNIQUE).
--  Le prix (0 par défaut) se règle ensuite dans le Back Office → Variétés.
-- =========================================================
INSERT IGNORE INTO varieties (name, cat, regions, description, img, created_by_role) VALUES
  ('Blé dur', 'Céréales', 'Tunis, Kairouan', 'Céréale emblématique de la cuisine tunisienne, base du couscous et des pâtes.', 'bledur.jpg', 'admin'),
  ('Blé tendre', 'Céréales', 'Béja', 'Cultivé dans les plaines du nord, utilisé pour le pain et la pâtisserie.', 'bletend.jpg', 'admin'),
  ('Orge', 'Céréales', 'Tunis, Sfax, Béja, Médenine', 'Céréale rustique adaptée aux zones semi-arides, pour l’alimentation humaine et animale.', 'orge.jpg', 'admin'),
  ('Olivier', 'Oliviers', 'Sfax, Médenine', 'Arbre emblématique de la Tunisie, source d’une huile d’olive très réputée.', 'olivier.jpg', 'admin'),
  ('Agrumes', 'Fruits', 'Tunis', 'Oranges, citrons et clémentines cultivés dans la région de Tunis.', 'agrumes.jpg', 'admin'),
  ('Amandier', 'Fruits', 'Sfax', 'Arbre résistant à la sécheresse, cultivé pour ses amandes.', 'amande.jpg', 'admin'),
  ('Pistachier', 'Fruits', 'Kairouan', 'Arbre des zones arides, cultivé pour ses pistaches.', 'pistachier.jpg', 'admin'),
  ('Grenadier', 'Fruits', 'Gafsa, Tozeur', 'Grenade des oasis, appréciée pour sa douceur.', 'grenadier.jpg', 'admin'),
  ('Abricotier', 'Fruits', 'Gafsa', 'Fruit de printemps parfumé, cultivé dans les vergers du centre-ouest.', 'abricotier.jpg', 'admin'),
  ('Palmier dattier', 'Fruits', 'Gafsa, Tozeur', 'Palmier des oasis du sud tunisien, producteur de dattes.', 'palmier dattier.jpg', 'admin'),
  ('Figuier', 'Fruits', 'Médenine', 'Arbre rustique dont les figues se consomment fraîches ou séchées.', 'figuier.jpg', 'admin'),
  ('Piment', 'Légumes', 'Kairouan', 'Ingrédient de base de la harissa et de nombreux plats tunisiens.', 'piment.jpg', 'admin'),
  ('Tomate', 'Légumes', 'Bizerte', 'Légume incontournable de la cuisine tunisienne, frais ou en concentré.', 'tomate.jpg', 'admin'),
  ('Pomme de terre', 'Légumes', 'Bizerte', 'Culture du nord, consommée toute l’année.', 'pomme de terre.jpg', 'admin'),
  ('Artichaut', 'Légumes', 'Bizerte', 'Légume de saison apprécié pour son cœur tendre.', 'artichaut.jpg', 'admin'),
  ('Henné', 'Plantes', 'Tozeur', 'Plante tinctoriale des oasis, utilisée dans les soins et la décoration traditionnelle.', 'henné.jpg', 'admin');

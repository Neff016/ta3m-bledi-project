-- Base de données Taam Bledi (Backoffice MVC PHP / MySQL)
CREATE DATABASE IF NOT EXISTS ta3m_bledi CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ta3m_bledi;

-- 1. (Plus de table « users » ici : les comptes sont ceux du site, table « utilisateur ».
--     La table « users » appartient au module Ateliers : Ateliers/Database/ta3m_bledi.sql)

-- 2. Table des variétés (produits)
CREATE TABLE IF NOT EXISTS varieties (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL UNIQUE,
  cat ENUM('Céréales', 'Oliviers', 'Fruits', 'Légumes', 'Plantes') NOT NULL,
  regions VARCHAR(200) NOT NULL,
  description TEXT NOT NULL,
  img VARCHAR(200) DEFAULT '',
  price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  sales_count INT NOT NULL DEFAULT 0,
  stock INT NOT NULL DEFAULT 50,
  created_by_role ENUM('admin', 'farmer') NOT NULL DEFAULT 'admin',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 3. Table des témoignages clients (lecture seule dans le backoffice)
CREATE TABLE IF NOT EXISTS testimonials (
  id INT AUTO_INCREMENT PRIMARY KEY,
  author VARCHAR(120) NOT NULL,
  region VARCHAR(100) NOT NULL,
  variety_name VARCHAR(120) NOT NULL,
  rating TINYINT NOT NULL,
  status ENUM('Validé', 'En attente') NOT NULL DEFAULT 'Validé',
  text TEXT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Données de démonstration (Variétés tunisiennes)
INSERT IGNORE INTO varieties (name, cat, regions, description, img, price, sales_count, stock, created_by_role) VALUES
('Blé dur', 'Céréales', 'Tunis, Kairouan', 'Céréale emblématique de la cuisine tunisienne, base du couscous.', 'bledur.jpg', 22.00, 184, 95, 'admin'),
('Blé tendre', 'Céréales', 'Béja', 'Cultivé dans les plaines du nord, utilisé pour le pain et la pâtisserie.', 'bletend.jpg', 18.00, 112, 70, 'admin'),
('Orge', 'Céréales', 'Tunis, Sfax, Béja, Médenine', 'Céréale rustique adaptée aux zones semi-arides.', 'orge.jpg', 15.00, 96, 120, 'admin'),
('Olivier', 'Oliviers', 'Sfax, Médenine', 'Arbre emblématique de la Tunisie, source d’huile d’olive réputée.', 'olivier.jpg', 45.00, 248, 64, 'admin'),
('Agrumes', 'Fruits', 'Tunis', 'Oranges, citrons et clémentines cultivés dans la région de Tunis.', 'agrume.jpg', 28.00, 138, 52, 'admin'),
('Grenadier', 'Fruits', 'Gafsa, Tozeur', 'Grenade des oasis, appréciée pour sa douceur.', 'grenadier.jpg', 26.00, 154, 48, 'admin'),
('Palmier dattier', 'Fruits', 'Gafsa, Tozeur', 'Palmier des oasis du sud tunisien, producteur de dattes.', 'palmier_dattier.jpg', 50.00, 221, 55, 'admin'),
('Piment', 'Légumes', 'Kairouan', 'Ingrédient de base de la harissa tunisienne.', 'piment.jpg', 14.00, 193, 110, 'admin'),
('Tomate', 'Légumes', 'Bizerte', 'Légume incontournable de la cuisine tunisienne.', 'tomate.jpg', 12.00, 167, 130, 'admin'),
('Henné', 'Plantes', 'Tozeur', 'Plante tinctoriale des oasis utilisée dans les soins traditionnels.', 'henne.jpg', 20.00, 146, 72, 'admin');


-- Catalogue complet du Musée (16 variétés, avec leurs photos dans View/FrontOffice/assets/img/produit/).
-- INSERT IGNORE : les variétés déjà présentes ci-dessus ne sont pas recréées (name est UNIQUE).
INSERT IGNORE INTO varieties (name, cat, regions, description, img, created_by_role) VALUES
  ('Blé dur', 'Céréales', 'Tunis, Kairouan', 'Céréale emblématique de la cuisine tunisienne, base du couscous et des pâtes.', 'bledur.jpg', 'admin'),
  ('Blé tendre', 'Céréales', 'Béja', 'Cultivé dans les plaines du nord, utilisé pour le pain et la pâtisserie.', 'bletend.jpg', 'admin'),
  ('Orge', 'Céréales', 'Tunis, Sfax, Béja, Médenine', 'Céréale rustique adaptée aux zones semi-arides, pour l’alimentation humaine et animale.', 'orge.jpg', 'admin'),
  ('Olivier', 'Oliviers', 'Sfax, Médenine', 'Arbre emblématique de la Tunisie, source d’une huile d’olive très réputée.', 'olivier.jpg', 'admin'),
  ('Agrumes', 'Fruits', 'Tunis', 'Oranges, citrons et clémentines cultivés dans la région de Tunis.', 'agrume.jpg', 'admin'),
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

-- Données de démonstration (Témoignages clients)
INSERT INTO testimonials (author, region, variety_name, rating, status, text) VALUES
('Kamel Ben Salem', 'Kairouan', 'Blé dur', 5, 'Validé', 'Les semences de blé dur local ont donné une récolte exceptionnelle cette année.'),
('Amira Trabelsi', 'Sfax', 'Olivier', 5, 'Validé', 'J’ai parrainé un jeune olivier via Taam Bledi. Suivi transparent et excellente communication.'),
('Fatma Gharbi', 'Bizerte', 'Tomate', 4, 'Validé', 'Très belle variété traditionnelle de tomate de plein champ, très parfumée.'),
('Nizar Ayari', 'Béja', 'Blé tendre', 3, 'Validé', 'Bonne variété dans l’ensemble, mais le délai de livraison était un peu long.'),
('Ines Chaabane', 'Bizerte', 'Artichaut', 2, 'Validé', 'L’emballage a souffert pendant le transport, même si le service client a été réactif.'),
('Rami Hammami', 'Kairouan', 'Pistachier', 5, 'Validé', 'Excellente initiative pour protéger nos variétés locales.');

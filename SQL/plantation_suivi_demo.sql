-- Base locale isolee pour la demonstration Plantation/Suivi.
-- A executer manuellement dans phpMyAdmin ou le client MySQL.
-- Aucune table ni donnee de ta3m_bledi n'est lue, modifiee ou copiee.

CREATE DATABASE IF NOT EXISTS ta3m_bledi_demo
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE ta3m_bledi_demo;

CREATE TABLE IF NOT EXISTS varietes (
    idVariete INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(120) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS plantations (
    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    owner_verified TINYINT(1) NOT NULL DEFAULT 0,
    name VARCHAR(100) NOT NULL,
    variety VARCHAR(100) NOT NULL,
    region VARCHAR(100) NOT NULL,
    surface DECIMAL(12,2) NOT NULL,
    planted_date DATE NOT NULL,
    status VARCHAR(30) NOT NULL DEFAULT 'Semis',
    address VARCHAR(255) NULL,
    latitude DECIMAL(10,7) NULL,
    longitude DECIMAL(10,7) NULL,
    type_support VARCHAR(30) NULL,
    variety_id INT NULL,
    KEY idx_demo_plantation_owner (user_id, owner_verified),
    CONSTRAINT fk_demo_plantation_variety FOREIGN KEY (variety_id)
        REFERENCES varietes(idVariete) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS suivis (
    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    plantation_id INT NOT NULL,
    user_id INT NULL,
    followup_date DATE NOT NULL,
    stage VARCHAR(30) NOT NULL,
    condition_state VARCHAR(30) NOT NULL,
    observation TEXT NULL,
    photo VARCHAR(500) NULL,
    etat VARCHAR(100) NULL,
    arrosage VARCHAR(100) NULL,
    diagnosticIA TEXT NULL,
    height_cm DECIMAL(6,2) NULL,
    KEY idx_demo_suivi_plantation_date (plantation_id, followup_date),
    CONSTRAINT fk_demo_suivi_plantation FOREIGN KEY (plantation_id)
        REFERENCES plantations(id) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO varietes (nom)
SELECT 'Tomate - variété de démonstration'
WHERE NOT EXISTS (
    SELECT 1 FROM varietes WHERE nom = 'Tomate - variété de démonstration'
);

INSERT INTO plantations
    (user_id, owner_verified, name, variety, region, surface, planted_date, status, address, type_support, variety_id)
SELECT
    1, 1, 'Plantation de démonstration', v.nom, 'Parcelle locale', 12.50,
    DATE_SUB(CURDATE(), INTERVAL 1 DAY), 'Croissance', 'Parcelle locale', 'jardin', v.idVariete
FROM varietes v
WHERE v.nom = 'Tomate - variété de démonstration'
  AND NOT EXISTS (
      SELECT 1 FROM plantations WHERE name = 'Plantation de démonstration'
  );

INSERT INTO suivis
    (plantation_id, user_id, followup_date, stage, condition_state, observation, etat, arrosage)
SELECT
    p.id, p.user_id, CURDATE(), p.status, 'Bon',
    'Observation fictive pour la démonstration locale.', 'Bon', 'Arrosage de test'
FROM plantations p
WHERE p.name = 'Plantation de démonstration'
  AND NOT EXISTS (
      SELECT 1 FROM suivis WHERE plantation_id = p.id
  );

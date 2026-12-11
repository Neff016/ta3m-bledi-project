-- =====================================================================
-- Taam Bledi : notifications réelles (cloche en haut de toutes les pages)
-- À importer UNE fois dans phpMyAdmin, base ta3m_bledi (onglet Importer).
-- Ne supprime rien. Peut être réimporté sans problème.
-- =====================================================================

-- Notifications lues par chaque utilisateur (sur tous ses appareils)
CREATE TABLE IF NOT EXISTS notification_lue (
  idUtilisateur INT NOT NULL,
  cle VARCHAR(100) NOT NULL,                 -- ex : a-ter-12 (nouveau terrain n°12), badge-5…
  dateLecture DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (idUtilisateur, cle),
  CONSTRAINT fk_notification_lue_utilisateur FOREIGN KEY (idUtilisateur)
    REFERENCES utilisateur(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Date d'ajout d'une récolte (pour prévenir l'admin quand un agriculteur ajoute une récolte)
ALTER TABLE recolte ADD COLUMN IF NOT EXISTS dateAjout DATETIME NULL;
-- Les anciennes récoltes ne doivent pas apparaître comme « nouvelles » : on leur met leur date de récolte
UPDATE recolte SET dateAjout = dateRecolte WHERE dateAjout IS NULL;
ALTER TABLE recolte MODIFY dateAjout DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;

-- Date de création d'un terrain (déjà ajoutée par ta3m_bledi_terrains_avance.sql ; sans effet si elle existe)
ALTER TABLE terrain ADD COLUMN IF NOT EXISTS dateCreation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;

-- Messages envoyés depuis la page Contact (lus par l'admin dans Back Office > Messages de contact)
CREATE TABLE IF NOT EXISTS message_contact (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL,
  sujet VARCHAR(150) NOT NULL,
  message TEXT NOT NULL,
  idUtilisateur INT NULL,                    -- rempli si la personne était connectée
  dateEnvoi DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  traite TINYINT(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Migration additive pour les bases deja installees (MariaDB/XAMPP).
-- Sauvegarder la base avant execution. Ne supprime aucune donnee.
USE ta3m_bledi;

ALTER TABLE workshops
    ADD COLUMN IF NOT EXISTS start_time TIME NOT NULL DEFAULT '09:00:00',
    ADD COLUMN IF NOT EXISTS duration SMALLINT UNSIGNED NOT NULL DEFAULT 60,
    ADD COLUMN IF NOT EXISTS trainer VARCHAR(120) NOT NULL DEFAULT '',
    ADD COLUMN IF NOT EXISTS image VARCHAR(255) DEFAULT NULL;

ALTER TABLE workshops
    MODIFY COLUMN status ENUM('active','draft','cancelled') NOT NULL DEFAULT 'active';

ALTER TABLE registrations
    ADD COLUMN IF NOT EXISTS status ENUM('confirmed','cancelled') NOT NULL DEFAULT 'confirmed';

-- Les inscriptions deja presentes restent confirmees. Les colonnes ajoutees aux
-- ateliers recoivent leurs valeurs par defaut, a completer au besoin par l'admin.

-- Calendrier agricole : importer uniquement apres avoir choisi la base voulue.
-- Ce script ajoute une table et ne modifie ni ne supprime les tables existantes.
-- Les jours de repetition sont des numeros ISO : 1=lundi, ..., 7=dimanche.

CREATE TABLE IF NOT EXISTS plantation_activities (
    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    plantation_id INT NOT NULL,
    activity_type ENUM('watering', 'observation') NOT NULL,
    planned_date DATE NOT NULL,
    planned_time TIME NULL,
    status ENUM('planned', 'completed', 'cancelled') NOT NULL DEFAULT 'planned',
    note VARCHAR(500) NULL,
    series_id CHAR(32) NULL,
    repeat_days VARCHAR(20) NULL,
    repeat_until DATE NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_plantation_activities_date (plantation_id, planned_date),
    UNIQUE KEY uq_plantation_activity_series_date (series_id, planned_date),
    CONSTRAINT fk_plantation_activities_plantation
        FOREIGN KEY (plantation_id) REFERENCES plantations(id)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

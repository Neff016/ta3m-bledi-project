-- Migration additive : conserve toutes les lignes et ajoute l'heure prévue.
-- À exécuter séparément après autorisation explicite.
ALTER TABLE plantation_activities
    ADD COLUMN planned_time TIME NULL AFTER planned_date;

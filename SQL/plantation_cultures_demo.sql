-- Ajoute les cultures agricoles à la base locale de démonstration uniquement.
-- Le renommage conserve l'identifiant de la culture fictive déjà liée à la plantation de démo.
-- Ce script ne lit, ne modifie et ne supprime aucune donnée de la base principale.

UPDATE ta3m_bledi_demo.varietes AS ancienne
LEFT JOIN ta3m_bledi_demo.varietes AS tomate
    ON tomate.nom = 'Tomate'
SET ancienne.nom = 'Tomate'
WHERE ancienne.nom = 'Tomate - variété de démonstration'
  AND tomate.idVariete IS NULL;

INSERT INTO ta3m_bledi_demo.varietes (nom)
SELECT cultures.nom
FROM (
    SELECT 'Tomate' AS nom
    UNION ALL SELECT 'Pomme de terre'
    UNION ALL SELECT 'Olivier'
    UNION ALL SELECT 'Fraise'
    UNION ALL SELECT 'Piment'
    UNION ALL SELECT 'Blé'
    UNION ALL SELECT 'Orge'
    UNION ALL SELECT 'Laitue'
    UNION ALL SELECT 'Oignon'
    UNION ALL SELECT 'Agrumes'
) AS cultures
WHERE NOT EXISTS (
    SELECT 1
    FROM ta3m_bledi_demo.varietes AS existante
    WHERE existante.nom = cultures.nom
);

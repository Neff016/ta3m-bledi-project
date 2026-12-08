-- =========================================================
--  Taam Bledi — Terrains de la communauté
--  À importer APRÈS ta3m_bledi_terrains_recoltes.sql et ta3m_bledi_terrains_avance.sql
--  (phpMyAdmin → base ta3m_bledi → onglet Importer)
--
--  Un terrain ajouté apparaît à tous les utilisateurs connectés (page terrainsCommunaute.php).
--  partage = 1 : visible par la communauté (par défaut) ; 0 : privé (seul le propriétaire le voit)
-- =========================================================
ALTER TABLE terrain
  ADD COLUMN IF NOT EXISTS partage TINYINT(1) NOT NULL DEFAULT 1;

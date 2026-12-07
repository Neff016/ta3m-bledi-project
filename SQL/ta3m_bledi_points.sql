-- =========================================================
--  Ta3m Bledi : points fidélité (adoption de graines)
--  phpMyAdmin → onglet SQL → coller → Exécuter
--  (adoption.php crée aussi cette table automatiquement)
-- =========================================================

USE ta3m_bledi;

CREATE TABLE IF NOT EXISTS utilisateur_points (
  id INT AUTO_INCREMENT PRIMARY KEY,
  idUtilisateur INT NOT NULL,
  points INT NOT NULL,
  motif VARCHAR(255) NOT NULL,
  dateAttribution DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_up_user (idUtilisateur)
) ENGINE=InnoDB;

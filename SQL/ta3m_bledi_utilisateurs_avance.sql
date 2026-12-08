-- =====================================================================
--  Taam Bledi — Module Utilisateurs et Badges : fonctions avancées
--   · Connexion par QR code (téléphone) et Google / Apple en option (comptes liés)
--   · Centre de sécurité : JournalConnexion, Appareil, verrouillage après 5 échecs
--   · Certificat de badge vérifiable (QR code, révocation)
--   · RGPD : date du consentement
--
--  À importer APRÈS ta3m_bledi_utilisateurs_badges.sql et ta3m_bledi_terrains_recoltes.sql
--  Le script peut être importé plusieurs fois sans erreur (MariaDB / XAMPP).
-- =====================================================================
USE ta3m_bledi;

ALTER TABLE utilisateur
  ADD COLUMN IF NOT EXISTS googleId VARCHAR(64) NULL,              -- identifiant « sub » du compte Google lié
  ADD COLUMN IF NOT EXISTS appleId VARCHAR(64) NULL,               -- identifiant « sub » du compte Apple lié
  ADD COLUMN IF NOT EXISTS motDePasseDefini TINYINT(1) NOT NULL DEFAULT 1,  -- 0 : compte créé avec Google/Apple
  ADD COLUMN IF NOT EXISTS echecsConnexion INT NOT NULL DEFAULT 0, -- mots de passe faux à la suite
  ADD COLUMN IF NOT EXISTS verrouilleJusqua DATETIME NULL,         -- verrouillage temporaire (15 min)
  ADD COLUMN IF NOT EXISTS dateConsentement DATETIME NULL;         -- RGPD : acceptation de la politique de confidentialité

ALTER TABLE utilisateur ADD UNIQUE INDEX IF NOT EXISTS uq_utilisateur_google (googleId);
ALTER TABLE utilisateur ADD UNIQUE INDEX IF NOT EXISTS uq_utilisateur_apple (appleId);

-- ---------------------------------------------------------
-- Journal des connexions (réussies et échouées)
--   methode : MOT_DE_PASSE / CLE_ACCES / GOOGLE / APPLE
--   idUtilisateur vide si l'email saisi n'existe pas
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS journal_connexion (
  id INT AUTO_INCREMENT PRIMARY KEY,
  idUtilisateur INT NULL,
  emailSaisi VARCHAR(100) NULL,
  methode VARCHAR(12) NOT NULL,
  reussie TINYINT(1) NOT NULL,
  motif VARCHAR(60) NULL,                 -- raison de l'échec
  ip VARCHAR(45) NULL,
  navigateur VARCHAR(40) NULL,
  systeme VARCHAR(40) NULL,
  nouvelAppareil TINYINT(1) NOT NULL DEFAULT 0,
  dateConnexion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_journal_utilisateur (idUtilisateur, dateConnexion),
  CONSTRAINT fk_journal_utilisateur FOREIGN KEY (idUtilisateur) REFERENCES utilisateur(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- Appareils reconnus (un cookie aléatoire identifie le navigateur, on garde seulement son hash)
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS appareil (
  id INT AUTO_INCREMENT PRIMARY KEY,
  idUtilisateur INT NOT NULL,
  empreinte CHAR(64) NOT NULL,
  nom VARCHAR(80) NOT NULL,               -- ex : Chrome sur Windows
  derniereIp VARCHAR(45) NULL,
  premiereConnexion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  derniereConnexion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT uq_appareil UNIQUE (idUtilisateur, empreinte),
  CONSTRAINT fk_appareil_utilisateur FOREIGN KEY (idUtilisateur) REFERENCES utilisateur(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- Certificat de badge (Attribution 1 → 0..1 Certificat)
-- Les informations sont recopiées : le certificat reste vérifiable même si le badge est retiré
-- (il apparaît alors comme « révoqué »).
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS certificat (
  id INT AUTO_INCREMENT PRIMARY KEY,
  code CHAR(12) NOT NULL UNIQUE,
  idAttribution INT NULL UNIQUE,
  idUtilisateur INT NULL,
  titulaire VARCHAR(101) NOT NULL,
  badgeNom VARCHAR(50) NOT NULL,
  badgePoints INT NOT NULL,
  dateObtention DATETIME NOT NULL,
  dateDelivrance DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  revoque TINYINT(1) NOT NULL DEFAULT 0,
  dateRevocation DATETIME NULL,
  motifRevocation VARCHAR(255) NULL,
  CONSTRAINT fk_certificat_attribution FOREIGN KEY (idAttribution) REFERENCES utilisateur_badge(id) ON DELETE SET NULL,
  CONSTRAINT fk_certificat_utilisateur FOREIGN KEY (idUtilisateur) REFERENCES utilisateur(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- Connexion par QR code (comme WhatsApp Web)
--   l'ordinateur affiche un QR code → le téléphone (déjà connecté) le scanne et autorise
--   statut : EN_ATTENTE → VALIDEE (ou REFUSEE) → UTILISEE ; valable 2 minutes
--   on garde seulement le hash SHA-256 du jeton contenu dans le QR code
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS connexion_qr (
  id INT AUTO_INCREMENT PRIMARY KEY,
  jeton CHAR(64) NOT NULL UNIQUE,
  statut VARCHAR(10) NOT NULL DEFAULT 'EN_ATTENTE',
  idUtilisateur INT NULL,                 -- compte qui a autorisé depuis son téléphone
  navigateur VARCHAR(40) NULL,            -- ordinateur qui demande la connexion
  systeme VARCHAR(40) NULL,
  ip VARCHAR(45) NULL,
  dateCreation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  dateExpiration DATETIME NOT NULL,
  dateValidation DATETIME NULL,
  CONSTRAINT fk_qr_utilisateur FOREIGN KEY (idUtilisateur) REFERENCES utilisateur(id) ON DELETE CASCADE
) ENGINE=InnoDB;

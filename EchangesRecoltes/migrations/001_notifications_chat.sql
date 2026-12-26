-- Migration 001 : notifications + chat entre membres
-- À exécuter sur une base racines_de_demain EXISTANTE : elle ajoute seulement
-- les 3 nouvelles tables, sans supprimer ni modifier les données existantes.
-- (Pour une installation neuve, racines_de_demain.sql contient déjà ces tables.)

USE racines_de_demain;
SET NAMES utf8mb4;

-- Une conversation = UNE annonce + UN membre intéressé.
-- Le vendeur n'est pas stocké : c'est l'auteur de l'annonce (annonce.idUtilisateur),
-- ce qui évite deux informations qui pourraient se contredire.
CREATE TABLE IF NOT EXISTS conversation (
    idConversation     INT UNSIGNED NOT NULL AUTO_INCREMENT,
    idAnnonce          INT UNSIGNED NOT NULL,
    idMembre           INT UNSIGNED NOT NULL,      -- le membre intéressé (acheteur)
    dateCreation       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    dateDernierMessage DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (idConversation),
    UNIQUE KEY uq_conversation_annonce_membre (idAnnonce, idMembre),   -- pas de doublon
    KEY idx_conversation_membre (idMembre, dateDernierMessage),
    CONSTRAINT fk_conversation_annonce FOREIGN KEY (idAnnonce)
        REFERENCES annonce (idAnnonce) ON DELETE CASCADE,
    CONSTRAINT fk_conversation_membre FOREIGN KEY (idMembre)
        REFERENCES utilisateur (idUtilisateur) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS message (
    idMessage      INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    idConversation INT UNSIGNED  NOT NULL,
    idExpediteur   INT UNSIGNED  NOT NULL,
    contenu        VARCHAR(1000) NOT NULL,
    dateEnvoi      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    lu             TINYINT(1)    NOT NULL DEFAULT 0,
    PRIMARY KEY (idMessage),
    KEY idx_message_conversation (idConversation, idMessage),      -- messages dans l'ordre / « après l'id X »
    KEY idx_message_expediteur_date (idExpediteur, dateEnvoi),     -- anti-spam : messages de la dernière minute
    CONSTRAINT fk_message_conversation FOREIGN KEY (idConversation)
        REFERENCES conversation (idConversation) ON DELETE CASCADE,
    CONSTRAINT fk_message_expediteur FOREIGN KEY (idExpediteur)
        REFERENCES utilisateur (idUtilisateur) ON DELETE CASCADE,
    CONSTRAINT ck_message_contenu CHECK (CHAR_LENGTH(contenu) BETWEEN 1 AND 1000)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Aucune URL n'est stockée : le lien est reconstruit dans le code à partir du type + des id.
CREATE TABLE IF NOT EXISTS notification (
    idNotification   INT UNSIGNED NOT NULL AUTO_INCREMENT,
    idUtilisateur    INT UNSIGNED NOT NULL,        -- destinataire
    type             ENUM('nouvelle_proposition', 'proposition_acceptee', 'proposition_refusee',
                          'nouveau_message', 'annonce_signalee') NOT NULL,
    message          VARCHAR(255) NOT NULL,        -- texte court, affiché avec e()
    idAnnonce        INT UNSIGNED NOT NULL,        -- annonce concernée (toujours connue)
    idConversation   INT UNSIGNED NULL,            -- seulement pour « nouveau_message »
    lue              TINYINT(1)   NOT NULL DEFAULT 0,
    dateNotification DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (idNotification),
    KEY idx_notification_destinataire (idUtilisateur, lue, dateNotification),  -- liste + compteur de non lues
    KEY idx_notification_conversation (idConversation, idUtilisateur, lue),   -- 1 seule non lue par conversation
    CONSTRAINT fk_notification_utilisateur FOREIGN KEY (idUtilisateur)
        REFERENCES utilisateur (idUtilisateur) ON DELETE CASCADE,
    CONSTRAINT fk_notification_annonce FOREIGN KEY (idAnnonce)
        REFERENCES annonce (idAnnonce) ON DELETE CASCADE,
    CONSTRAINT fk_notification_conversation FOREIGN KEY (idConversation)
        REFERENCES conversation (idConversation) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

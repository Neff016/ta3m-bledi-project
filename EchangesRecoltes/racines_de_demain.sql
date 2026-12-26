-- Installation neuve : crée la base racines_de_demain, ses 7 tables et les données de démonstration.
-- Attention : les tables existantes sont supprimées puis recréées. Pour une base existante, voir migrations/.

CREATE DATABASE IF NOT EXISTS racines_de_demain
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE racines_de_demain;

SET NAMES utf8mb4;

DROP TABLE IF EXISTS notification;
DROP TABLE IF EXISTS message;
DROP TABLE IF EXISTS conversation;
DROP TABLE IF EXISTS signalement;
DROP TABLE IF EXISTS proposition;
DROP TABLE IF EXISTS annonce;
DROP TABLE IF EXISTS utilisateur;

CREATE TABLE utilisateur (
    idUtilisateur INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nom           VARCHAR(60)  NOT NULL,
    prenom        VARCHAR(60)  NOT NULL,
    email         VARCHAR(120) NOT NULL,
    role          ENUM('membre', 'admin') NOT NULL DEFAULT 'membre',
    ville         VARCHAR(80)  NOT NULL DEFAULT '',
    PRIMARY KEY (idUtilisateur),
    UNIQUE KEY uq_utilisateur_email (email)
) ENGINE=InnoDB;

CREATE TABLE annonce (
    idAnnonce       INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    idUtilisateur   INT UNSIGNED  NOT NULL,
    titre           VARCHAR(100)  NOT NULL,
    categorie       ENUM('graines', 'fruits', 'légumes', 'herbes') NOT NULL,
    produit         VARCHAR(60)   NOT NULL,
    description     TEXT          NOT NULL,
    quantite        DECIMAL(10,2) NOT NULL,
    unite           ENUM('kg', 'g', 'pièce', 'botte', 'litre', 'sachet') NOT NULL DEFAULT 'kg',
    echangeSouhaite VARCHAR(150)  NOT NULL,
    localisation    VARCHAR(80)   NOT NULL,
    photo           VARCHAR(255)  NOT NULL DEFAULT '',
    datePublication DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    statut          ENUM('active', 'échangée', 'signalée') NOT NULL DEFAULT 'active',
    nbSignalements  INT UNSIGNED  NOT NULL DEFAULT 0,
    PRIMARY KEY (idAnnonce),
    KEY idx_annonce_utilisateur (idUtilisateur),
    KEY idx_annonce_statut_date (statut, datePublication),
    KEY idx_annonce_categorie (categorie),
    CONSTRAINT fk_annonce_utilisateur FOREIGN KEY (idUtilisateur)
        REFERENCES utilisateur (idUtilisateur) ON DELETE CASCADE,
    CONSTRAINT ck_annonce_quantite CHECK (quantite > 0 AND quantite <= 100000)
) ENGINE=InnoDB;

CREATE TABLE proposition (
    idProposition   INT UNSIGNED NOT NULL AUTO_INCREMENT,
    idAnnonce       INT UNSIGNED NOT NULL,
    idUtilisateur   INT UNSIGNED NOT NULL,
    offre           VARCHAR(150) NOT NULL,
    message         VARCHAR(500) NOT NULL DEFAULT '',
    dateProposition DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    statut          ENUM('en attente', 'acceptée', 'refusée') NOT NULL DEFAULT 'en attente',
    PRIMARY KEY (idProposition),
    KEY idx_proposition_annonce (idAnnonce, statut),
    KEY idx_proposition_utilisateur (idUtilisateur),
    CONSTRAINT fk_proposition_annonce FOREIGN KEY (idAnnonce)
        REFERENCES annonce (idAnnonce) ON DELETE CASCADE,
    CONSTRAINT fk_proposition_utilisateur FOREIGN KEY (idUtilisateur)
        REFERENCES utilisateur (idUtilisateur) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE signalement (
    idAnnonce       INT UNSIGNED NOT NULL,
    idUtilisateur   INT UNSIGNED NOT NULL,
    dateSignalement DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (idAnnonce, idUtilisateur),
    CONSTRAINT fk_signalement_annonce FOREIGN KEY (idAnnonce)
        REFERENCES annonce (idAnnonce) ON DELETE CASCADE,
    CONSTRAINT fk_signalement_utilisateur FOREIGN KEY (idUtilisateur)
        REFERENCES utilisateur (idUtilisateur) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---- Chat entre membres (voir aussi migrations/001_notifications_chat.sql)

-- Une conversation = UNE annonce + UN membre intéressé ; le vendeur est l'auteur de l'annonce.
CREATE TABLE conversation (
    idConversation     INT UNSIGNED NOT NULL AUTO_INCREMENT,
    idAnnonce          INT UNSIGNED NOT NULL,
    idMembre           INT UNSIGNED NOT NULL,
    dateCreation       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    dateDernierMessage DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (idConversation),
    UNIQUE KEY uq_conversation_annonce_membre (idAnnonce, idMembre),
    KEY idx_conversation_membre (idMembre, dateDernierMessage),
    CONSTRAINT fk_conversation_annonce FOREIGN KEY (idAnnonce)
        REFERENCES annonce (idAnnonce) ON DELETE CASCADE,
    CONSTRAINT fk_conversation_membre FOREIGN KEY (idMembre)
        REFERENCES utilisateur (idUtilisateur) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE message (
    idMessage      INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    idConversation INT UNSIGNED  NOT NULL,
    idExpediteur   INT UNSIGNED  NOT NULL,
    contenu        VARCHAR(1000) NOT NULL,
    dateEnvoi      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    lu             TINYINT(1)    NOT NULL DEFAULT 0,
    PRIMARY KEY (idMessage),
    KEY idx_message_conversation (idConversation, idMessage),
    KEY idx_message_expediteur_date (idExpediteur, dateEnvoi),
    CONSTRAINT fk_message_conversation FOREIGN KEY (idConversation)
        REFERENCES conversation (idConversation) ON DELETE CASCADE,
    CONSTRAINT fk_message_expediteur FOREIGN KEY (idExpediteur)
        REFERENCES utilisateur (idUtilisateur) ON DELETE CASCADE,
    CONSTRAINT ck_message_contenu CHECK (CHAR_LENGTH(contenu) BETWEEN 1 AND 1000)
) ENGINE=InnoDB;

-- ---- Notifications (aucune URL stockée : le lien est reconstruit dans le code)
CREATE TABLE notification (
    idNotification   INT UNSIGNED NOT NULL AUTO_INCREMENT,
    idUtilisateur    INT UNSIGNED NOT NULL,
    type             ENUM('nouvelle_proposition', 'proposition_acceptee', 'proposition_refusee',
                          'nouveau_message', 'annonce_signalee', 'nouvelle_annonce') NOT NULL,
    message          VARCHAR(255) NOT NULL,
    idAnnonce        INT UNSIGNED NOT NULL,
    idConversation   INT UNSIGNED NULL,
    lue              TINYINT(1)   NOT NULL DEFAULT 0,
    dateNotification DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (idNotification),
    KEY idx_notification_destinataire (idUtilisateur, lue, dateNotification),
    KEY idx_notification_conversation (idConversation, idUtilisateur, lue),
    CONSTRAINT fk_notification_utilisateur FOREIGN KEY (idUtilisateur)
        REFERENCES utilisateur (idUtilisateur) ON DELETE CASCADE,
    CONSTRAINT fk_notification_annonce FOREIGN KEY (idAnnonce)
        REFERENCES annonce (idAnnonce) ON DELETE CASCADE,
    CONSTRAINT fk_notification_conversation FOREIGN KEY (idConversation)
        REFERENCES conversation (idConversation) ON DELETE CASCADE
) ENGINE=InnoDB;


INSERT INTO utilisateur (idUtilisateur, nom, prenom, email, role, ville) VALUES
(1, 'Racines',   'Admin', 'admin@racines.tn', 'admin',  'Tunis'),
(2, 'Ben Salah', 'Amel',  'amel@racines.tn',  'membre', 'Nabeul'),
(3, 'Jebali',    'Karim', 'karim@racines.tn', 'membre', 'Béja'),
(4, 'Mansouri',  'Sonia', 'sonia@racines.tn', 'membre', 'Sousse');

INSERT INTO annonce
    (idAnnonce, idUtilisateur, titre, categorie, produit, description, quantite, unite, echangeSouhaite, localisation, photo, datePublication, statut, nbSignalements)
VALUES
(1, 2, 'Graines de tomate locale', 'graines', 'Tomate locale',
 'Graines de tomate de variété locale, sélectionnées et séchées au soleil depuis trois saisons. Très bon rendement en plein champ.',
 200, 'g', 'Graines de piment baklouti', 'Nabeul', '', DATE_SUB(NOW(), INTERVAL 1 DAY), 'active', 0),
(2, 3, 'Figues de Djebba', 'fruits', 'Figue',
 'Figues fraîches cueillies cette semaine dans mon verger à Djebba. Sucrées et parfaites pour la confiture ou le séchage.',
 5, 'kg', 'Grenades ou olives', 'Béja', '', DATE_SUB(NOW(), INTERVAL 2 DAY), 'active', 0),
(3, 4, 'Menthe fraîche du jardin', 'herbes', 'Menthe',
 'Menthe très parfumée, cultivée sans traitement. Idéale pour le thé à la menthe ou les salades.',
 15, 'botte', 'Coriandre fraîche', 'Sousse', '', DATE_SUB(NOW(), INTERVAL 53 HOUR), 'active', 0),
(4, 2, 'Piment baklouti de saison', 'légumes', 'Piment baklouti',
 'Piments baklouti rouges, récoltés à maturité. Parfaits pour la harissa maison ou le séchage.',
 8, 'kg', 'Ail rose ou oignons', 'Nabeul', '', DATE_SUB(NOW(), INTERVAL 3 DAY), 'active', 0),
(5, 4, 'Grenades de Gabès', 'fruits', 'Grenade',
 'Grenades juteuses et bien mûres, rapportées de la famille à Gabès. Très peu d''acidité.',
 10, 'kg', 'Dattes', 'Sousse', '', DATE_SUB(NOW(), INTERVAL 78 HOUR), 'active', 0),
(6, 3, 'Graines de courge', 'graines', 'Courge',
 'Graines de courge d''une variété ancienne, conservées au sec. Idéales pour semer au printemps.',
 300, 'g', 'Graines de pastèque ou de melon', 'Bizerte', '', DATE_SUB(NOW(), INTERVAL 4 DAY), 'active', 0),
(7, 2, 'Fèves fraîches', 'légumes', 'Fève',
 'Fèves fraîches de printemps, tendres et faciles à écosser. Récolte du matin.',
 12, 'kg', 'Petits pois', 'Mahdia', '', DATE_SUB(NOW(), INTERVAL 9 DAY), 'échangée', 0),
(8, 4, 'Thym sauvage séché', 'herbes', 'Thym',
 'Thym sauvage ramassé et séché à l''ombre dans la montagne de Zaghouan. Arôme très intense.',
 10, 'sachet', 'Romarin', 'Zaghouan', '', DATE_SUB(NOW(), INTERVAL 5 DAY), 'active', 0),
(9, 3, 'Oranges maltaises', 'fruits', 'Orange maltaise',
 'Oranges maltaises du Cap Bon, très juteuses. Récolte en cours, quantité disponible limitée.',
 20, 'kg', 'Citrons ou mandarines', 'Cap Bon', '', DATE_SUB(NOW(), INTERVAL 6 DAY), 'active', 0),
(10, 2, 'Semences d''orge locale', 'graines', 'Orge',
 'Semences d''orge d''une variété locale, conservées depuis plusieurs générations dans la famille.',
 5, 'kg', 'Semences de blé dur', 'Siliana', '', DATE_SUB(NOW(), INTERVAL 7 DAY), 'signalée', 3),
(11, 4, 'Ail rose de Kairouan', 'légumes', 'Ail rose',
 'Ail rose séché, tresses prêtes à conserver. Goût puissant, très bonne conservation.',
 6, 'kg', 'Oignons', 'Kairouan', '', DATE_SUB(NOW(), INTERVAL 8 DAY), 'active', 1),
(12, 3, 'Coriandre fraîche', 'herbes', 'Coriandre',
 'Coriandre cultivée sans produits chimiques, coupée le matin même de l''échange.',
 20, 'botte', 'Menthe ou persil', 'Béja', '', DATE_SUB(NOW(), INTERVAL 10 DAY), 'active', 0);

INSERT INTO proposition (idProposition, idAnnonce, idUtilisateur, offre, message, dateProposition, statut) VALUES
(1, 1, 3, '100 g de graines de piment baklouti', 'Bonjour Amel, mes graines sont de la dernière récolte. On peut se retrouver à Nabeul.', DATE_SUB(NOW(), INTERVAL 8 HOUR), 'en attente'),
(2, 2, 4, '4 kg de grenades de Gabès', '', DATE_SUB(NOW(), INTERVAL 28 HOUR), 'en attente'),
(3, 7, 3, '10 kg de petits pois', 'Petits pois tout frais, cueillis hier.', DATE_SUB(NOW(), INTERVAL 8 DAY), 'acceptée'),
(4, 7, 4, '5 kg de pommes de terre', '', DATE_SUB(NOW(), INTERVAL 195 HOUR), 'refusée'),
(5, 3, 2, '10 bottes de coriandre', 'Je peux passer à Sousse samedi.', DATE_SUB(NOW(), INTERVAL 1 DAY), 'en attente');

INSERT INTO signalement (idAnnonce, idUtilisateur) VALUES
(10, 1), (10, 3), (10, 4),
(11, 3);

-- Les identifiants suivants continuent après les données de démonstration
ALTER TABLE utilisateur AUTO_INCREMENT = 5;
ALTER TABLE annonce     AUTO_INCREMENT = 13;
ALTER TABLE proposition AUTO_INCREMENT = 6;

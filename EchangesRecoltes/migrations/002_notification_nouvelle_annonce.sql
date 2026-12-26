-- Migration 002 : nouveau type de notification « nouvelle_annonce ».
-- À exécuter UNE fois sur une base existante (après 001_notifications_chat.sql).
-- Relancer ce fichier ne pose pas de problème : MODIFY redéfinit simplement la même liste.
-- Les notifications déjà enregistrées ne changent pas (on AJOUTE une valeur à la fin de l'ENUM).

USE racines_de_demain;
SET NAMES utf8mb4;

ALTER TABLE notification
    MODIFY type ENUM('nouvelle_proposition', 'proposition_acceptee', 'proposition_refusee',
                     'nouveau_message', 'annonce_signalee', 'nouvelle_annonce') NOT NULL;

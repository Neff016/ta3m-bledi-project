TAAM BLEDI - MODULE ATELIERS (Front Office + Back Office)

Dossier : Ateliers/ dans le projet ta3m-bledi-project.
 - Front_Office/index.php : pages publiques (ateliers, calendrier, mes inscriptions)
 - Back_Office/index.php  : administration (ateliers, calendrier, inscriptions), dans le Back Office du site
 - Shared/                : code commun (contrôleurs, modèles, vues) aux deux espaces
 - public/                : CSS et JS du module
 - Database/ta3m_bledi.sql : tables workshops, users et registrations (à importer dans la base ta3m_bledi)
 - Database/migrations/ : mise à jour d'une base déjà installée (heure, durée, formateur, photo, statut des inscriptions)
 - public/uploads/ : photos des ateliers

Connexion : le compte du site (View/FrontOffice/connexion.php). La base de données est celle du site (Config/config.php).

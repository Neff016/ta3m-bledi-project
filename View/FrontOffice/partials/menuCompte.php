<?php
/*
 * Menu du compte (pages PHP) :
 *  - non connecté : un lien « Connexion »
 *  - connecté     : le prénom, avec Mon profil, Mes badges, Centre de sécurité (et Back Office pour l'admin), Déconnexion
 * Les pages .html utilisent la même logique en JavaScript (assets/js/menu-compte.js + etatSession.php).
 */
$pageCourante = basename($_SERVER['SCRIPT_NAME'] ?? '');
if (!empty($_SESSION['user_id'])):
    $prenomMenu = (string) ($_SESSION['prenom'] ?? '');
?>
          <li class="dropdown"><a href="#" class="<?= in_array($pageCourante, ['profil.php', 'mesBadges.php', 'securite.php'], true) ? 'active' : '' ?>">
              <span class="d-inline-flex align-items-center"><span class="ub-menu-avatar"><?= e(mb_strtoupper(mb_substr($prenomMenu, 0, 1))) ?></span><?= e($prenomMenu) ?></span>
              <i class="bi bi-chevron-down toggle-dropdown"></i></a>
            <ul>
              <li><a href="profil.php" class="<?= $pageCourante === 'profil.php' ? 'active' : '' ?>">Mon profil</a></li>
              <li><a href="mesBadges.php" class="<?= $pageCourante === 'mesBadges.php' ? 'active' : '' ?>">Mes badges</a></li>
              <li><a href="securite.php" class="<?= $pageCourante === 'securite.php' ? 'active' : '' ?>">Centre de sécurité</a></li>
              <?php if (($_SESSION['role'] ?? '') === 'ADMIN'): ?><li><a href="../BackOffice/listeUtilisateurs.php">Back Office</a></li><?php endif; ?>
              <li><a href="deconnexion.php">Déconnexion</a></li>
            </ul>
          </li>
<?php else: ?>
          <li><a href="connexion.php" class="<?= in_array($pageCourante, ['connexion.php', 'inscription.php'], true) ? 'active' : '' ?>">Connexion</a></li>
<?php endif; ?>

<?php
/*
 * Politique de confidentialité (RGPD) : page publique
 */
require_once __DIR__ . '/../../Controller/AuthGuard.php';

$titrePage = 'Politique de confidentialité';
require __DIR__ . '/partials/ubHaut.php';
?>
    <section class="ub-page">
      <div class="container" style="max-width: 860px">

        <div class="ub-hero">
          <span class="ub-hero-label">RGPD</span>
          <h1>Politique de confidentialité</h1>
        </div>

        <div class="ub-card">
          <h2 class="h5">1. Quelles données ?</h2>
          <ul>
            <li><strong>Compte :</strong> nom, prénom, email, téléphone, photo (facultative), rôle.</li>
            <li><strong>Activité :</strong> terrains, récoltes, badges obtenus et certificats.</li>
            <li><strong>Sécurité :</strong> date, navigateur, système et adresse IP de chaque connexion ; appareils reconnus ; clés d'accès (Face ID).</li>
            <li><strong>Google / Apple :</strong> seulement l'identifiant du compte, l'email, le nom et le prénom. Jamais votre mot de passe Google ou Apple.</li>
          </ul>

          <h2 class="h5 mt-4">2. Pourquoi ?</h2>
          <ul>
            <li>Faire fonctionner votre espace (terrains, récoltes, badges).</li>
            <li>Protéger votre compte : blocage après 5 mots de passe faux, alerte en cas de nouvel appareil.</li>
            <li>Permettre la vérification publique de vos certificats (seuls le nom du titulaire, le badge et les dates sont visibles).</li>
          </ul>
          <p>Vos données ne sont ni vendues ni utilisées pour de la publicité.</p>

          <h2 class="h5 mt-4">3. Combien de temps ?</h2>
          <ul>
            <li>Tant que votre compte existe.</li>
            <li>Après une suppression, le compte est désactivé puis peut être restauré par l'administrateur ; les certificats liés sont affichés comme « suspendus ».</li>
          </ul>

          <h2 class="h5 mt-4">4. Vos droits</h2>
          <ul>
            <li><strong>Accès et portabilité :</strong> bouton « Télécharger mes données » dans votre profil (fichier JSON).</li>
            <li><strong>Rectification :</strong> onglet « Mes informations » du profil.</li>
            <li><strong>Effacement :</strong> onglet « Supprimer le compte » du profil.</li>
            <li><strong>Contrôle :</strong> Centre de sécurité (journal des connexions, appareils, comptes liés).</li>
          </ul>

          <h2 class="h5 mt-4">5. Consentement</h2>
          <p class="mb-0">Votre accord est demandé à l'inscription et sa date est enregistrée. Vous la retrouvez dans votre profil.</p>
        </div>

        <p class="text-center mt-4"><a href="index.html" class="btn btn-outline-secondary"><i class="bi bi-house"></i> Accueil</a></p>
      </div>
    </section>
<?php require __DIR__ . '/partials/ubBas.php'; ?>

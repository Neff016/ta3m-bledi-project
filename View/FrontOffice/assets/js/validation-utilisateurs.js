/*
 * Contrôle de saisie (JavaScript) : module Utilisateurs (Front Office)
 * Mêmes règles que UtilisateurController.php (côté serveur).
 * Formulaires : connexion, inscription, profil, mot de passe, mot de passe oublié, réinitialisation.
 */
document.addEventListener('DOMContentLoaded', function () {

  /* ---------- Outils ---------- */

  function valeur(id) {
    const champ = document.getElementById(id);
    return champ ? champ.value.trim() : '';
  }

  function afficherErreur(id, message) {
    const champ = document.getElementById(id);
    const zone = document.getElementById('erreur-' + id);
    if (!champ || !zone) return;
    zone.textContent = message;
    champ.classList.toggle('is-invalid', message !== '');
  }

  // Chaque fonction "verifier..." retourne true si le champ est correct
  function verifierNomPrenom(id, libelle) {
    const v = valeur(id);
    if (v === '') return afficherErreur(id, libelle + ' est obligatoire.'), false;
    if (v.length < 2 || v.length > 50) return afficherErreur(id, libelle + ' doit contenir entre 2 et 50 caractères.'), false;
    if (!/^[\p{L}\s'\-]+$/u.test(v)) return afficherErreur(id, libelle + ' ne doit contenir que des lettres.'), false;
    afficherErreur(id, '');
    return true;
  }

  function verifierEmail(id) {
    const v = valeur(id);
    if (v === '') return afficherErreur(id, "L'email est obligatoire."), false;
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v) || v.length > 100) {
      return afficherErreur(id, "L'email n'est pas valide (exemple@mail.com)."), false;
    }
    afficherErreur(id, '');
    return true;
  }

  function verifierTelephone(id) {
    const v = valeur(id);
    if (v === '') return afficherErreur(id, 'Le téléphone est obligatoire.'), false;
    if (!/^\d{8}$/.test(v)) return afficherErreur(id, 'Le téléphone doit contenir exactement 8 chiffres.'), false;
    afficherErreur(id, '');
    return true;
  }

  function verifierNonVide(id, message) {
    if (document.getElementById(id).value === '') return afficherErreur(id, message), false;
    afficherErreur(id, '');
    return true;
  }

  // Mot de passe : 8 à 64 caractères, au moins une lettre et un chiffre, + confirmation identique
  function verifierMotDePasse(idMdp, idConfirmation) {
    let ok = true;
    const mdp = document.getElementById(idMdp).value;
    const conf = document.getElementById(idConfirmation).value;

    if (mdp === '') {
      afficherErreur(idMdp, 'Le mot de passe est obligatoire.'); ok = false;
    } else if (mdp.length < 8 || mdp.length > 64) {
      afficherErreur(idMdp, 'Le mot de passe doit contenir entre 8 et 64 caractères.'); ok = false;
    } else if (!/[A-Za-z]/.test(mdp) || !/\d/.test(mdp)) {
      afficherErreur(idMdp, 'Le mot de passe doit contenir au moins une lettre et un chiffre.'); ok = false;
    } else {
      afficherErreur(idMdp, '');
    }

    if (conf !== mdp) {
      afficherErreur(idConfirmation, 'Les deux mots de passe ne correspondent pas.'); ok = false;
    } else {
      afficherErreur(idConfirmation, '');
    }
    return ok;
  }

  // Case à cocher obligatoire (consentement RGPD)
  function verifierCoche(id, message) {
    const champ = document.getElementById(id);
    if (!champ) return true;
    if (!champ.checked) return afficherErreur(id, message), false;
    afficherErreur(id, '');
    return true;
  }

  function verifierPhoto(id) {
    const champ = document.getElementById(id);
    if (!champ || champ.files.length === 0) { afficherErreur(id, ''); return true; }
    const fichier = champ.files[0];
    if (!['image/jpeg', 'image/png', 'image/webp', 'image/gif'].includes(fichier.type)) {
      return afficherErreur(id, 'Format accepté : JPG, PNG, WEBP ou GIF.'), false;
    }
    if (fichier.size > 2 * 1024 * 1024) return afficherErreur(id, "L'image ne doit pas dépasser 2 Mo."), false;
    afficherErreur(id, '');
    return true;
  }

  // Branche une fonction de vérification sur un formulaire (bloque l'envoi si erreur)
  function brancher(idFormulaire, verification) {
    const form = document.getElementById(idFormulaire);
    if (!form) return;
    form.addEventListener('submit', function (event) {
      if (!verification()) event.preventDefault();
    });
  }

  /* ---------- Formulaires ---------- */

  brancher('formConnexion', function () {
    const a = verifierEmail('email');
    const b = verifierNonVide('motDePasse', 'Le mot de passe est obligatoire.');
    return a && b;
  });

  brancher('formCodeEmail', function () {
    return verifierEmail('email');
  });

  brancher('formInscription', function () {
    const resultats = [
      verifierNomPrenom('nom', 'Le nom'),
      verifierNomPrenom('prenom', 'Le prénom'),
      verifierEmail('email'),
      verifierTelephone('telephone'),
      verifierMotDePasse('motDePasse', 'confirmation'),
      verifierCoche('consentement', 'Vous devez accepter la politique de confidentialité pour créer un compte.'),
    ];
    return resultats.every(Boolean);
  });

  brancher('formProfil', function () {
    const resultats = [
      verifierNomPrenom('nom', 'Le nom'),
      verifierNomPrenom('prenom', 'Le prénom'),
      verifierEmail('email'),
      verifierTelephone('telephone'),
      verifierPhoto('photo'),
    ];
    return resultats.every(Boolean);
  });

  brancher('formMotDePasse', function () {
    // Compte créé avec Google/Apple : pas encore de mot de passe, donc pas de champ « ancien mot de passe »
    const a = document.getElementById('ancienMdp') ? verifierNonVide('ancienMdp', "L'ancien mot de passe est obligatoire.") : true;
    const b = verifierMotDePasse('nouveauMdp', 'confirmMdp');
    return a && b;
  });

  brancher('formMotDePasseOublie', function () {
    return verifierEmail('email');
  });

  brancher('formCode', function () {
    const code = valeur('code');
    if (code === '') return afficherErreur('code', 'Le code est obligatoire.'), false;
    if (!/^\d{6}$/.test(code)) return afficherErreur('code', 'Le code doit contenir exactement 6 chiffres.'), false;
    afficherErreur('code', '');
    return true;
  });

  brancher('formReinitialiser', function () {
    return verifierMotDePasse('nouveauMdp', 'confirmMdp');
  });
});

/* =====================================================================
 *  Page profil : suppression du compte, aperçu photo, force du mot de passe
 * ===================================================================== */
document.addEventListener('DOMContentLoaded', function () {
  function erreur(id, message) {
    const champ = document.getElementById(id);
    const zone  = document.getElementById('erreur-' + id);
    if (zone) zone.textContent = message;
    if (champ) champ.classList.toggle('is-invalid', message !== '');
    return message === '';
  }

  // 1) Supprimer mon compte : mot de passe + mot "SUPPRIMER"
  const formSupp = document.getElementById('formSuppression');
  if (formSupp) {
    formSupp.addEventListener('submit', function (event) {
      const champMdp = document.getElementById('mdpSuppression');   // absent si le compte n'a pas de mot de passe
      const a = !champMdp || erreur('mdpSuppression', champMdp.value === '' ? 'Entrez votre mot de passe pour confirmer.' : '');
      const b = erreur('confirmation',
        document.getElementById('confirmation').value.trim() !== 'SUPPRIMER' ? 'Tapez SUPPRIMER en majuscules pour confirmer.' : '');
      if (!a || !b || !confirm('Dernière confirmation : supprimer votre compte ?')) {
        event.preventDefault();
      }
    });
  }

  // 2) Aperçu de la photo choisie (avant l'envoi)
  const inputPhoto = document.getElementById('photo');
  const apercu     = document.getElementById('apercuPhoto');
  if (inputPhoto && apercu) {
    inputPhoto.addEventListener('change', function () {
      const fichier = inputPhoto.files[0];
      if (!fichier) return;
      if (!/^image\/(jpeg|png|webp|gif)$/.test(fichier.type)) {
        erreur('photo', 'Choisissez une image JPG, PNG, WEBP ou GIF.');
        return;
      }
      if (fichier.size > 2 * 1024 * 1024) {
        erreur('photo', "L'image ne doit pas dépasser 2 Mo.");
        return;
      }
      erreur('photo', '');
      apercu.src = URL.createObjectURL(fichier);
      apercu.classList.remove('d-none');
      const initiales = document.getElementById('apercuInitiales');
      if (initiales) initiales.classList.add('d-none');
    });
  }

  // 3) Indicateur de force du nouveau mot de passe
  const mdp   = document.getElementById('nouveauMdp');
  const barre = document.getElementById('forceBarre');
  const texte = document.getElementById('forceTexte');
  if (mdp && barre && texte) {
    mdp.addEventListener('input', function () {
      const v = mdp.value;
      let score = 0;
      if (v.length >= 8) score++;
      if (/[A-Za-z]/.test(v) && /\d/.test(v)) score++;
      if (/[A-Z]/.test(v) && /[a-z]/.test(v)) score++;
      if (/[^A-Za-z0-9]/.test(v) || v.length >= 12) score++;
      const niveaux = [
        ['0%', '', '8 caractères minimum, une lettre et un chiffre.'],
        ['25%', '#dc3545', 'Faible'],
        ['50%', '#fd7e14', 'Moyen'],
        ['75%', '#20c997', 'Bon'],
        ['100%', '#198754', 'Excellent'],
      ];
      const n = v === '' ? niveaux[0] : niveaux[Math.max(score, 1)];
      barre.style.width = n[0];
      barre.style.background = n[1];
      texte.textContent = n[2];
    });
  }
});

/*
 * Connexion par QR code (ordinateur) : demande l'état au serveur toutes les 2 secondes.
 * Dès que le téléphone a autorisé, on ouvre la page du compte.
 */
(function () {
  const carte = document.getElementById('carteQr');
  if (!carte) return;
  const statut   = document.getElementById('statutQr');
  const compteur = document.getElementById('compteur');
  let reste = parseInt(carte.dataset.secondes, 10) || 0;
  let fini  = false;

  function afficher(classe, icone, texte) {
    fini = true;
    statut.className = 'ub-qr-statut mt-3 mb-1 text-' + classe;
    statut.innerHTML = '';
    const i = document.createElement('i');
    i.className = 'bi ' + icone;
    statut.append(i, ' ' + texte);
  }

  function expirer() {
    document.getElementById('boiteQr').classList.add('ub-qr-expire');
    afficher('muted', 'bi-clock-history', 'QR code expiré. Cliquez sur « Nouveau QR code ».');
  }

  // Compte à rebours (2 minutes)
  const minuteur = setInterval(function () {
    if (fini) { clearInterval(minuteur); return; }
    reste--;
    if (reste <= 0) { clearInterval(minuteur); expirer(); return; }
    compteur.textContent = '(' + Math.floor(reste / 60) + ':' + String(reste % 60).padStart(2, '0') + ')';
  }, 1000);

  async function interroger() {
    if (fini) return;
    try {
      const donnees = new FormData();
      donnees.append('csrf_token', carte.dataset.csrf);
      const rep = await fetch('etatQr.php', { method: 'POST', body: donnees, credentials: 'same-origin' });
      const etat = await rep.json();
      if (etat.statut === 'CONNECTE') {
        afficher('success', 'bi-check-circle-fill', 'Autorisé ! Ouverture de votre compte…');
        window.location.href = etat.url;
        return;
      }
      if (etat.statut === 'REFUSEE') {
        afficher('danger', 'bi-x-circle-fill', 'Connexion refusée depuis le téléphone.');
        return;
      }
      if (etat.statut === 'EXPIREE') { expirer(); return; }
    } catch (e) {
      // réseau momentanément indisponible : on réessaie au prochain tour
    }
    setTimeout(interroger, 2000);
  }
  setTimeout(interroger, 2000);
})();

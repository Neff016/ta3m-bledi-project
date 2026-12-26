/*
 * Page d'accueil : remplit les sections « en chiffres », « ce mois-ci au champ », « la communauté »
 * avec les vraies données du site (vitrine.php). Aucune donnée personnelle n'est affichée.
 */
(function () {
  'use strict';
  var langue = (function () { try { return localStorage.getItem('taam.lang') || 'fr'; } catch (e) { return 'fr'; } })();
  var locale = langue === 'ar' ? 'ar-TN' : langue === 'en' ? 'en-GB' : 'fr-FR';
  function echapper(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }

  // Compteurs animés quand la section devient visible
  function animer(el, cible, decimales) {
    var debut = null, duree = 1400;
    var reduit = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    function pas(t) {
      if (!debut) debut = t;
      var p = reduit ? 1 : Math.min(1, (t - debut) / duree);
      var v = cible * (1 - Math.pow(1 - p, 3));
      el.textContent = v.toLocaleString(locale, { minimumFractionDigits: decimales, maximumFractionDigits: decimales });
      if (p < 1) requestAnimationFrame(pas);
    }
    requestAnimationFrame(pas);
  }

  var EAU = { FAIBLE: 'Besoin en eau faible', MOYEN: 'Besoin en eau moyen', ELEVE: 'Besoin en eau élevé' };

  fetch('vitrine.php', { cache: 'no-store' }).then(function (r) { return r.json(); }).then(function (d) {
    // 1. Chiffres
    var compteurs = document.querySelectorAll('[data-compteur]');
    var lance = false;
    function lancer() {
      if (lance) return; lance = true;
      compteurs.forEach(function (el) { animer(el, Number(d.chiffres[el.getAttribute('data-compteur')] || 0), Number(el.getAttribute('data-decimales') || 0)); });
    }
    var zone = document.getElementById('chiffres');
    if ('IntersectionObserver' in window && zone) {
      new IntersectionObserver(function (e, o) { if (e[0].isIntersecting) { lancer(); o.disconnect(); } }, { threshold: .3 }).observe(zone);
    } else { lancer(); }

    // 2. Saison et cultures conseillées
    var s = document.getElementById('tbSaison');
    if (s) s.textContent = d.saison || '';
    var box = document.getElementById('tbCultures');
    if (box) {
      box.innerHTML = (d.cultures || []).length ? d.cultures.map(function (c) {
        return '<div class="col-md-6 col-lg-3"><div class="tb-culture">' +
          '<h4>' + echapper(c.nom) + ' <span class="tb-badge-eau tb-eau-' + echapper(c.besoinEau) + '">' + echapper(EAU[c.besoinEau] || c.besoinEau) + '</span></h4>' +
          '<small>' + echapper(c.categorie) + ' · ' + echapper(c.dureeJours) + ' jours</small>' +
          '<p>' + echapper(c.conseil) + '</p></div></div>';
      }).join('') : '<div class="col-12 text-center text-muted">Importez le script SQL des cultures pour voir les conseils de saison.</div>';
    }

    // 3. Prochains ateliers
    var at = document.getElementById('tbAteliers');
    if (at) {
      at.innerHTML = (d.ateliers || []).length ? d.ateliers.map(function (a) {
        var date = new Date(a.workshop_date + 'T00:00:00').toLocaleDateString(locale, { day: 'numeric', month: 'long' });
        return '<div class="tb-atelier"><span class="tb-atelier-icone">' + echapper(a.icon) + '</span><div><strong>' + echapper(a.title) +
          '</strong><small><i class="bi bi-calendar3"></i> ' + echapper(date) + ' · <i class="bi bi-geo-alt"></i> ' + echapper(a.location) + '</small></div></div>';
      }).join('') : '<p>Aucun atelier prévu pour le moment.</p>';
    }

    // 3 ter. Dernières annonces d'échange
    var ech = document.getElementById('tbEchanges');
    if (ech) {
      var icones = { graines: '🌱', fruits: '🍊', 'légumes': '🥕', herbes: '🌿' };
      ech.innerHTML = (d.echanges || []).length ? d.echanges.map(function (a) {
        var q = String(a.quantite).replace(/\.0+$|(\.\d*?)0+$/, '$1');
        return '<a class="tb-atelier tb-lien" href="../../EchangesRecoltes/index.php?page=annonce&id=' + encodeURIComponent(a.idAnnonce) + '">' +
          '<span class="tb-atelier-icone">' + (icones[a.categorie] || '🌾') + '</span><div><strong>' + echapper(a.titre) + '</strong>' +
          '<small>' + echapper(q + ' ' + a.unite) + ' · <i class="bi bi-geo-alt"></i> ' + echapper(a.localisation) + '</small>' +
          '<small><i class="bi bi-arrow-left-right"></i> ' + echapper(a.echangeSouhaite) + '</small></div></a>';
      }).join('') : '<p>Aucune annonce pour le moment.</p>';
    }

    // 3 bis. Derniers témoignages validés par l'administrateur (vrais avis)
    var tem = document.getElementById('tbTemoignages');
    if (tem && (d.temoignages || []).length) {
      tem.innerHTML = d.temoignages.map(function (t) {
        var n = Math.max(0, Math.min(5, Number(t.rating) || 0));
        return '<div class="col-md-4"><div class="tb-avis"><div class="tb-etoiles">' + '★'.repeat(n) + '☆'.repeat(5 - n) + '</div>' +
          '<p>« ' + echapper(String(t.text).slice(0, 220)) + (String(t.text).length > 220 ? '…' : '') + ' »</p>' +
          '<strong>' + echapper(t.author) + '</strong><small>' + echapper(t.region) + ' · ' + echapper(t.variety_name) + '</small></div></div>';
      }).join('');
    }

    // 4. Carte de la communauté (un cercle par wilaya, taille = nombre de terrains)
    var carte = document.getElementById('tbCarteCommunaute');
    if (carte && window.L) {
      var map = L.map(carte, { scrollWheelZoom: false, attributionControl: true }).setView([34.2, 9.6], 6);
      L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 12, attribution: '© OpenStreetMap' }).addTo(map);
      (d.wilayas || []).forEach(function (w) {
        L.circleMarker([w.lat, w.lng], { radius: 8 + Math.min(22, w.terrains * 4), color: '#2f5d3a', weight: 2, fillColor: '#6a994e', fillOpacity: .55 })
          .addTo(map).bindTooltip('<strong>' + echapper(w.nom) + '</strong><br>' + w.terrains + ' terrain(s) · ' + w.hectares + ' ha');
      });
    } else if (carte) {
      carte.innerHTML = '<p class="p-4 text-muted">Carte indisponible : vérifiez votre connexion Internet.</p>';
    }
  }).catch(function () {});
})();

/* Installer Taam Bledi comme une application (navigateurs qui le proposent) */
(function () {
  var invite = null, bouton = document.getElementById('tbInstaller');
  window.addEventListener('beforeinstallprompt', function (e) {
    e.preventDefault(); invite = e;
    if (bouton) bouton.hidden = false;
  });
  if (bouton) bouton.addEventListener('click', function () {
    if (!invite) return;
    invite.prompt();
    invite.userChoice.finally(function () { invite = null; bouton.hidden = true; });
  });
  // Lien d'invitation WhatsApp avec l'adresse réelle du site
  var wa = document.getElementById('tbPartagerWhatsapp');
  if (wa) wa.href = 'https://wa.me/?text=' + encodeURIComponent('Découvre Taam Bledi, la plateforme gratuite des agriculteurs tunisiens : ' + location.href.split('#')[0]);
})();

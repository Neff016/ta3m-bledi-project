/*
 * Outils communs à TOUT le site Taam Bledi (ajoutés dans l'en-tête de chaque page) :
 *   1. Langue      : Français / English / العربية (traduction de la page + sens de lecture arabe)
 *   2. Mode sombre : clair / sombre, mémorisé dans le navigateur
 *   3. Notifications : cloche avec les nouveautés du compte connecté (notifications.php)
 * Le choix de langue et de thème est partagé avec le module Tunisie 2050 (mêmes clés).
 */
(function () {
  'use strict';
  if (window.TB_OUTILS) return;                       // déjà chargé
  window.TB_OUTILS = true;

  var html = document.documentElement;
  // Dossier View/FrontOffice/ du site, calculé depuis l'adresse de ce fichier
  var script = document.currentScript || document.querySelector('script[src*="outils-site.js"]');
  var BASE = script ? script.src.replace(/assets\/js\/outils-site\.js.*$/, '') : '';

  /* ---------------- Mémoire du navigateur ---------------- */
  function lire(cle) { try { return localStorage.getItem(cle); } catch (e) { return null; } }
  function ecrire(cle, val) { try { localStorage.setItem(cle, val); } catch (e) {} }
  function cookie(nom) { var m = document.cookie.match(new RegExp('(?:^|; )' + nom + '=([^;]*)')); return m ? m[1] : null; }

  var LANGUES = { fr: 'Français', en: 'English', ar: 'العربية' };
  var langue = lire('taam.lang') || cookie('taam_lang') || 'fr';
  if (!LANGUES[langue]) langue = 'fr';

  /* ---------------- 2. Thème ---------------- */
  function appliquerTheme(th) {
    html.setAttribute('data-theme', th);
    html.setAttribute('data-bs-theme', th);
    var i = document.querySelector('#tbsTheme i');
    if (i) i.className = 'bi ' + (th === 'dark' ? 'bi-sun' : 'bi-moon-stars');
    var b = document.getElementById('tbsTheme');
    if (b) b.title = traduire(th === 'dark' ? 'Mode clair' : 'Mode sombre');
  }
  var theme = lire('taam.theme') === 'dark' ? 'dark' : 'light';
  appliquerTheme(theme);

  /* ---------------- 1. Traduction ---------------- */
  var D = {};          // dictionnaire de la langue choisie (chargé par traductions.php)
  // Phrases avec une partie variable : [expression, anglais, arabe]. Les groupes (…) marqués * sont traduits eux aussi.
  var MODELES = [
    [/^(.+) \(kc ([\d.]+)\)$/, '*$1 (kc $2)', '*$1 (kc $2)'],
    [/^(\d+) récolte\(s\) · (.+)$/, '$1 harvest(s) · $2', '$1 محصول · $2'],
    [/^(\d+) récolte\(s\)$/, '$1 harvest(s)', '$1 محصول'],
    [/^(\d+) récolte\(s\) notée\(s\) A ou B sur (\d+)$/, '$1 harvest(s) rated A or B out of $2', '$1 محصول بتقييم A أو B من $2'],
    [/^moyenne : (.+)$/, 'average: $1', 'المعدل: $1'],
    [/^Ajouté le (.+)$/, 'Added on $1', 'أضيف في $1'],
    [/^Obtenu le (.+)$/, 'Earned on $1', 'تم الحصول عليه في $1'],
    [/^Membre depuis (.+)$/, 'Member since $1', 'عضو منذ $1'],
    [/^Bonjour (.+)$/, 'Hello $1', 'مرحبًا $1'],
    [/^dont (\d+) % d’irrigation$/, 'including $1% irrigation', 'منها $1٪ ري'],
    [/^(.+) kg au total$/, '$1 kg in total', '$1 كغ في المجموع'],
    [/^(.+) t récoltées au total$/, '$1 t harvested in total', '$1 طن مجنية في المجموع'],
    [/^(\d+) terrain\(s\) trouvé\(s\)$/, '$1 field(s) found', 'تم العثور على $1 أرض'],
    [/^Récolté en (\d+)$/, 'Harvested in $1', 'جُني في $1'],
    [/^Voir le classement complet \((\d+) cultures\)$/, 'See the full ranking ($1 crops)', 'عرض الترتيب الكامل ($1 زراعة)'],
    [/^Hors saison \(à planter en : (.+)\)$/, 'Out of season (plant in: *$1)', 'خارج الموسم (يُزرع في: *$1)'],
    [/^(.+) · (\d+) jours · eau (.+)$/, '*$1 · $2 days · water *$3', '*$1 · $2 يوم · الماء *$3'],
    [/^Votre rendement de (.+) à (.+) est en dessous de la moyenne nationale\.$/, 'Your *$1 yield in *$2 is below the national average.', 'مردودك من *$1 في *$2 أقل من المعدل الوطني.'],
    [/^Votre rendement de (.+) à (.+) est au-dessus de la moyenne de (\d+) agriculteur\(s\) de (.+)\.$/, 'Your *$1 yield in *$2 is above the average of $3 farmer(s) in *$4.', 'مردودك من *$1 في *$2 أعلى من معدل $3 فلاح في *$4.'],
    [/^Votre rendement passé : (.+) \(moyenne : (.+)\)$/, 'Your past yield: $1 (average: $2)', 'مردودك السابق: $1 (المعدل: $2)'],
    [/^Votre culture la plus rentable : (.+) \((.+) DT par hectare\)\.$/, 'Your most profitable crop: *$1 ($2 TND per hectare).', 'زراعتك الأكثر مردودية: *$1 ($2 د.ت للهكتار).'],
    [/^Le contrat foncier se termine dans (\d+) jour\(s\), le (.+) : pensez à le renouveler\.$/, 'The land contract ends in $1 day(s), on $2: remember to renew it.', 'ينتهي عقد الأرض بعد $1 يوم، في $2: لا تنسَ تجديده.'],
    [/^: environ (.+) vers le (.+)$/, ': about $1 around $2', ': حوالي $1 في حدود $2'],
    [/^Date estimée · fiabilité (faible|moyenne|bonne)(.*)$/, 'Estimated date · reliability $1$2', 'تاريخ تقديري · موثوقية $1$2'],
    [/^([\d  .,]+) DT$/, '$1 TND', '$1 د.ت']
  ];
  function traduire(texte) {
    var cle = texte.replace(/\s+/g, ' ').trim();
    if (!cle) return null;
    if (Object.prototype.hasOwnProperty.call(D, cle)) return D[cle];
    if (langue === 'fr') return null;
    for (var i = 0; i < MODELES.length; i++) {
      var m = cle.match(MODELES[i][0]);
      var modele = MODELES[i][langue === 'en' ? 1 : 2];
      if (!m || !modele) continue;
      return modele.replace(/(\*?)\$(\d)/g, function (tout, etoile, n) {
        var morceau = m[+n] || '';
        return etoile ? (traduire(morceau) || morceau) : morceau;
      });
    }
    return null;
  }
  // Ne pas toucher : scripts, champs de saisie, zones gérées par Tunisie 2050 (data-i18n), éléments marqués translate="no"
  var IGNORER = 'script,style,noscript,textarea,code,pre,[data-i18n],[data-tr],[translate="no"],.leaflet-container,.notranslate';
  function traduireNoeud(racine) {
    if (!racine) return;
    var marcheur = document.createTreeWalker(racine, NodeFilter.SHOW_TEXT, {
      acceptNode: function (n) { var p = n.parentElement; return !p || p.closest(IGNORER) ? 2 : 1; }
    });
    var n, liste = [];
    while ((n = marcheur.nextNode())) liste.push(n);
    liste.forEach(function (t) {
      var nouveau = traduire(t.nodeValue);
      if (nouveau !== null && nouveau !== t.nodeValue.trim()) {
        t.nodeValue = t.nodeValue.replace(t.nodeValue.trim(), nouveau);
      }
    });
    var el = racine.querySelectorAll ? racine.querySelectorAll('[placeholder],[title],[aria-label],input[type=submit],input[type=button]') : [];
    Array.prototype.forEach.call(el, function (e) {
      if (e.closest(IGNORER.replace('textarea,', ''))) return;
      ['placeholder', 'title', 'aria-label'].forEach(function (a) {
        var v = e.getAttribute(a); var nv = v && traduire(v);
        if (nv) e.setAttribute(a, nv);
      });
      if ((e.type === 'submit' || e.type === 'button') && e.value) { var nv = traduire(e.value); if (nv) e.value = nv; }
    });
  }
  function appliquerLangue() {
    html.setAttribute('lang', langue);
    if (langue === 'ar') {
      html.setAttribute('dir', 'rtl');
      // Bootstrap version droite-à-gauche (même dossier que la version normale)
      document.querySelectorAll('link[href*="bootstrap.min.css"]').forEach(function (l) {
        if (l.id !== 'bs-css') l.href = l.href.replace('bootstrap.min.css', 'bootstrap.rtl.min.css');
      });
    }
    if (document.title) { var t = traduire(document.title.replace(/ - Taam Bledi$/, '')); if (t) document.title = t + ' - Taam Bledi'; }
    traduireNoeud(document.body);
    // Textes ajoutés plus tard par JavaScript (menus, résultats, messages…)
    var attente = null, ajoutes = [];
    new MutationObserver(function (mutations) {
      mutations.forEach(function (m) { m.addedNodes.forEach(function (x) { ajoutes.push(x.nodeType === 3 ? x.parentNode : x); }); });
      clearTimeout(attente);
      attente = setTimeout(function () { var l = ajoutes; ajoutes = []; l.forEach(function (x) { if (x && x.isConnected) traduireNoeud(x); }); }, 60);
    }).observe(document.body, { childList: true, subtree: true });
  }
  function changerLangue(l) {
    ecrire('taam.lang', l);
    document.cookie = 'taam_lang=' + l + ';path=/;max-age=31536000;SameSite=Lax';
    location.reload();                                // le serveur (pages PHP) affiche aussi la nouvelle langue
  }

  /* ---------------- 3. Notifications ---------------- */
  var TEXTES_NOTIF = {
    fr: { badge: 'Nouveau badge : {nom}', recolte: 'Récolte de {culture} prévue le {date} ({terrain})',
          contrat: 'Le contrat de « {terrain} » se termine dans {jours} jour(s) ({date})',
          communaute: 'Nouveau terrain partagé : {nom} ({wilaya})', securite: '{n} tentative(s) de connexion échouée(s) sur votre compte',
          titre: 'Notifications', vide: 'Aucune nouvelle notification.', lu: 'Tout marquer comme lu',
          invite: 'Connectez-vous pour voir vos notifications.', connexion: 'Se connecter' },
    en: { badge: 'New badge: {nom}', recolte: '{culture} harvest planned on {date} ({terrain})',
          contrat: 'The contract for “{terrain}” ends in {jours} day(s) ({date})',
          communaute: 'New shared field: {nom} ({wilaya})', securite: '{n} failed login attempt(s) on your account',
          titre: 'Notifications', vide: 'No new notifications.', lu: 'Mark all as read',
          invite: 'Log in to see your notifications.', connexion: 'Log in' },
    ar: { badge: 'شارة جديدة: {nom}', recolte: 'جني {culture} متوقع في {date} ({terrain})',
          contrat: 'ينتهي عقد «{terrain}» بعد {jours} يوم ({date})',
          communaute: 'أرض جديدة مشتركة: {nom} ({wilaya})', securite: '{n} محاولة دخول فاشلة إلى حسابك',
          titre: 'الإشعارات', vide: 'لا توجد إشعارات جديدة.', lu: 'تعليم الكل كمقروء',
          invite: 'سجّل الدخول لرؤية إشعاراتك.', connexion: 'تسجيل الدخول' }
  };
  var ICONES = { badge: 'bi-award', recolte: 'bi-basket', contrat: 'bi-file-earmark-text', communaute: 'bi-people', securite: 'bi-shield-exclamation' };
  var T = TEXTES_NOTIF[langue];
  function lues() { try { return JSON.parse(lire('tb.notifsLues') || '[]'); } catch (e) { return []; } }
  function echapper(s) { return String(s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  var notifs = [], connecte = false;

  function afficherNotifs() {
    var menu = document.getElementById('tbsNotifMenu'), pastille = document.getElementById('tbsNotifNb');
    if (!menu) return;
    var dejaLues = lues();
    var nonLues = notifs.filter(function (n) { return dejaLues.indexOf(n.id) === -1; });
    pastille.textContent = nonLues.length;
    pastille.hidden = !nonLues.length;
    var h = '<div class="tbs-menu-titre"><strong>' + T.titre + '</strong>' +
            (nonLues.length ? '<button type="button" id="tbsToutLu">' + T.lu + '</button>' : '') + '</div>';
    if (!connecte) {
      h += '<p class="tbs-vide">' + T.invite + ' <a href="' + BASE + 'connexion.php">' + T.connexion + '</a></p>';
    } else if (!notifs.length) {
      h += '<p class="tbs-vide">' + T.vide + '</p>';
    } else {
      notifs.forEach(function (n) {
        var texte = (T[n.type] || '').replace(/\{(\w+)\}/g, function (x, k) {
          var v = n.v[k] === undefined ? '' : String(n.v[k]);
          return echapper(traduire(v) || v);
        });
        h += '<a class="tbs-notif' + (dejaLues.indexOf(n.id) === -1 ? ' non-lue' : '') + '" data-id="' + echapper(n.id) + '" href="' + BASE + n.lien + '">' +
             '<i class="bi ' + (ICONES[n.type] || 'bi-bell') + '"></i><span>' + texte + '</span></a>';
      });
    }
    menu.innerHTML = h;
  }
  function chargerNotifs() {
    fetch(BASE + 'notifications.php', { credentials: 'same-origin', cache: 'no-store' })
      .then(function (r) { return r.json(); })
      .then(function (d) { connecte = !!d.connecte; notifs = d.notifications || []; afficherNotifs(); })
      .catch(function () { afficherNotifs(); });
  }

  /* ---------------- Boutons dans l'en-tête ---------------- */
  function creerOutils() {
    var nav = document.getElementById('navmenu');
    if (!nav || document.getElementById('tbsOutils')) return;
    var boite = document.createElement('div');
    boite.id = 'tbsOutils';
    boite.className = 'tbs-outils notranslate';
    boite.innerHTML =
      '<div class="tbs-groupe">' +
        '<button type="button" class="tbs-btn" id="tbsLangue" aria-haspopup="true" aria-expanded="false" title="Langue / Language / اللغة">' +
          '<i class="bi bi-translate"></i><span>' + langue.toUpperCase() + '</span></button>' +
        '<div class="tbs-menu" id="tbsLangueMenu" hidden>' +
          Object.keys(LANGUES).map(function (l) {
            return '<button type="button" data-langue="' + l + '"' + (l === langue ? ' class="actif"' : '') + ' lang="' + l + '">' + LANGUES[l] + '</button>';
          }).join('') +
        '</div>' +
      '</div>' +
      '<button type="button" class="tbs-btn" id="tbsTheme"><i class="bi bi-moon-stars"></i></button>' +
      '<div class="tbs-groupe">' +
        '<button type="button" class="tbs-btn" id="tbsNotif" aria-haspopup="true" aria-expanded="false" title="' + T.titre + '">' +
          '<i class="bi bi-bell"></i><span class="tbs-pastille" id="tbsNotifNb" hidden>0</span></button>' +
        '<div class="tbs-menu tbs-menu-notif" id="tbsNotifMenu" hidden></div>' +
      '</div>';
    nav.parentNode.insertBefore(boite, nav.nextSibling);
    appliquerTheme(theme);

    function basculer(bouton, menu) {
      var ouvert = !menu.hidden;
      document.querySelectorAll('.tbs-menu').forEach(function (m) { m.hidden = true; });
      document.querySelectorAll('.tbs-btn[aria-expanded]').forEach(function (b) { b.setAttribute('aria-expanded', 'false'); });
      menu.hidden = ouvert;
      bouton.setAttribute('aria-expanded', String(!ouvert));
    }
    var bl = document.getElementById('tbsLangue'), ml = document.getElementById('tbsLangueMenu');
    bl.addEventListener('click', function (e) { e.stopPropagation(); basculer(bl, ml); });
    ml.addEventListener('click', function (e) {
      var b = e.target.closest('[data-langue]');
      if (b && b.getAttribute('data-langue') !== langue) changerLangue(b.getAttribute('data-langue'));
    });
    document.getElementById('tbsTheme').addEventListener('click', function () {
      theme = theme === 'dark' ? 'light' : 'dark';
      ecrire('taam.theme', theme);
      appliquerTheme(theme);
      if (window.Taam && Taam.setTheme) Taam.setTheme(theme);   // graphiques de Tunisie 2050
    });
    var bn = document.getElementById('tbsNotif'), mn = document.getElementById('tbsNotifMenu');
    bn.addEventListener('click', function (e) { e.stopPropagation(); basculer(bn, mn); });
    mn.addEventListener('click', function (e) {
      e.stopPropagation();
      if (e.target.id === 'tbsToutLu') {
        ecrire('tb.notifsLues', JSON.stringify(lues().concat(notifs.map(function (n) { return n.id; })).slice(-200)));
        afficherNotifs();
        return;
      }
      var lien = e.target.closest('.tbs-notif');
      if (lien) ecrire('tb.notifsLues', JSON.stringify(lues().concat([lien.getAttribute('data-id')]).slice(-200)));
    });
    document.addEventListener('click', function () {
      ml.hidden = true; mn.hidden = true;
      bl.setAttribute('aria-expanded', 'false'); bn.setAttribute('aria-expanded', 'false');
    });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { ml.hidden = true; mn.hidden = true; } });
    afficherNotifs();
    chargerNotifs();
  }

  /* ---------------- Démarrage ---------------- */
  // Style des outils et du mode sombre
  if (!document.querySelector('link[href*="outils-site.css"]')) {
    var css = document.createElement('link');
    css.rel = 'stylesheet';
    css.href = BASE + 'assets/css/outils-site.css';
    document.head.appendChild(css);
  }
  function demarrer() {
    creerOutils();
    // Même en français : les textes anglais du modèle (Home, About Us…) sont traduits
    var s = document.createElement('script');
    s.src = BASE + 'traductions.php';
    s.onload = function () { D = (window.TB_DICO && window.TB_DICO[langue]) || {}; appliquerLangue(); };
    document.head.appendChild(s);
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', demarrer);
  else demarrer();
})();

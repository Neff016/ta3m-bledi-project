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
    [/^([\d  .,]+) DT$/, '$1 TND', '$1 د.ت'],
    // Back Office : titres « Back Office — … », compteurs « Liste (3) », « Terrains (8 résultats) »
    [/^· (\d{2}\/\d{2}\/\d{4}) à (\d{2}:\d{2})$/, '· $1 at $2', '· $1 على الساعة $2'],
    [/^(\d{1,2}) (janvier|février|mars|avril|mai|juin|juillet|août|septembre|octobre|novembre|décembre)( \d{4})?$/, '*$2 $1$3', '$1 *$2$3'],
    [/^(.+) · (\d+) jours$/, '*$1 · $2 days', '*$1 · $2 يوم'],
    [/^(\d+) terrain\(s\) · ([\d.]+) ha$/, '$1 field(s) · $2 ha', '$1 أرض · $2 هك'],
    [/^(\d+) résultat\(s\)$/, '$1 result(s)', '$1 نتيجة'],
    [/^(\d+) badges?$/, '$1 badge(s)', '$1 شارة'],
    [/^(\d+) points? de fidélité$/, '$1 loyalty point(s)', '$1 نقطة وفاء'],
    [/^\((\d+) points au total\)\. Continuez comme ça !$/, '($1 points in total). Keep it up!', '($1 نقطة في المجموع). واصل هكذا!'],
    [/^Pas encore obtenu : (.+)$/, 'Not earned yet: *$1', 'لم تُكتسب بعد: *$1'],
    [/^Encore (\d+) points pour le niveau « (.+) »\.$/, '$1 more points to reach the “*$2” level.', 'بقيت $1 نقطة لبلوغ مستوى «*$2».'],
    [/^« (.+) » — (.+) \($/, '“*$1” — *$2 (', '«*$1» — *$2 ('],
    [/^(Chrome|Firefox|Edge|Safari|Opera|Navigateur inconnu) sur (.+)$/, '$1 on $2', '$1 على $2'],
    [/^Back Office — (.+)$/, 'Back Office — *$1', 'لوحة الإدارة — *$1'],
    [/^(.+) \((Tunisie 2050|Ateliers)\)$/, '*$1 (*$2)', '*$1 (*$2)'],
    [/^(.+) \((\d+) résultats?\)$/, '*$1 ($2 results)', '*$1 ($2 نتيجة)'],
    [/^(.+) \((\d+)\)$/, '*$1 ($2)', '*$1 ($2)'],
    [/^(.+) \((\d+) pts\)$/, '*$1 ($2 pts)', '*$1 ($2 نقطة)'],
    [/^(Élevé|Moyen|Faible) \(([\d.]+)\)$/, '*$1 ($2)', '*$1 ($2)'],
    [/^Modifier un terrain : (.+)$/, 'Edit a field: $1', 'تعديل أرض: $1'],
    [/^Dernière connexion le (.+) à (.+) · IP (.+)$/, 'Last login on $1 at $2 · IP $3', 'آخر دخول في $1 على الساعة $2 · IP $3'],
    [/^Reconnu depuis le (.+) à (.+)$/, 'Recognised since $1 at $2', 'معروف منذ $1 على الساعة $2'],
    [/^Vérifier le certificat (.+)$/, 'Verify certificate $1', 'التحقق من الشهادة $1'],
    [/^Lien du QR code : (.+)$/, 'QR code link: $1', 'رابط رمز QR: $1'],
    [/^▣? ?Plantée le (.+)$/, 'Planted on $1', 'زُرعت في $1'],
    [/^Ateliers de (.+)$/, 'Workshops in *$1', 'ورشات *$1'],
    [/^(Janvier|Février|Mars|Avril|Mai|Juin|Juillet|Août|Septembre|Octobre|Novembre|Décembre) (\d{4})$/, '*$1 $2', '*$1 $2'],
    [/^(Jan|Fév|Mar|Avr|Mai|Juin|Juil|Août|Sep|Oct|Nov|Déc) (\d{2,4})$/, '*$1 $2', '*$1 $2'],
    [/^Date estimée · fiabilité (faible|moyenne|bonne) \(1 seule récolte\) · tendance (stable|hausse|baisse)$/, 'Estimated date · reliability *$1 (only 1 harvest) · trend *$2', 'تاريخ تقديري · موثوقية *$1 (محصول واحد) · اتجاه *$2'],
    [/^Date estimée · fiabilité (faible|moyenne|bonne) · tendance (stable|hausse|baisse)$/, 'Estimated date · reliability *$1 · trend *$2', 'تاريخ تقديري · موثوقية *$1 · اتجاه *$2'],
    [/^Dernière culture : (.+) \((.+)\)\. Le plan continue le cycle\.$/, 'Last crop: *$1 (*$2). The plan continues the cycle.', 'آخر زراعة: *$1 (*$2). المخطط يواصل الدورة.'],
    [/^La culture proposée est choisie selon le sol \((.+)\) et la wilaya \((.+)\) du terrain\.$/, 'The suggested crop is chosen according to the soil (*$1) and governorate (*$2) of the field.', 'الزراعة المقترحة مختارة حسب التربة (*$1) والولاية (*$2) للأرض.']
  ];
  function traduire(texte) {
    var cle = texte.replace(/\s+/g, ' ').trim();
    if (!cle) return null;
    if (Object.prototype.hasOwnProperty.call(D, cle)) return D[cle];
    if (langue === 'fr') return null;
    if (cle.indexOf(', ') > 0 && cle.length < 200) {             // liste : « Printemps, Été », « Nabeul, Bizerte »
      var morceaux = cle.split(', '), trouves = 0;
      var courts = morceaux.every(function (m) { return m.split(' ').length <= 3 && !/[:;.!?]/.test(m); });
      var tr = morceaux.map(function (m) { if (Object.prototype.hasOwnProperty.call(D, m)) { trouves++; return D[m]; } return m; });
      if (courts && trouves && trouves >= morceaux.length - (langue === 'en' ? morceaux.length : 0)) return tr.join(langue === 'ar' ? '، ' : ', ');
    }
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
    // Back Office (SB Admin) : le modèle n'est pas prévu pour la droite-à-gauche → texte traduit, mise en page gardée
    if (langue === 'ar' && !document.getElementById('accordionSidebar')) {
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
          a_inscription: 'Nouvel utilisateur inscrit : {nom} ({email})', a_terrain: '{auteur} a ajouté le terrain « {nom} » ({wilaya})',
          a_recolte: '{auteur} a ajouté une récolte : {culture}, {quantite}', a_plantation: '{auteur} a ajouté la plantation « {nom} » ({culture})',
          a_suivi: '{auteur} a ajouté un suivi sur « {nom} » ({stade})', a_atelier: '{auteur} s’est inscrit à l’atelier « {nom} »',
          a_temoignage: 'Nouveau témoignage de {auteur} sur {nom}', a_avis: 'Nouvel avis sur Tunisie 2050 : « {message} »', a_contact: 'Nouveau message de {auteur} : « {nom} »',
          e_proposition: 'Nouvelle proposition d’échange pour « {titre} »', e_acceptee: 'Votre proposition pour « {titre} » a été acceptée',
          e_refusee: 'Votre proposition pour « {titre} » a été refusée', e_message: 'Nouveau message à propos de « {titre} »',
          e_signalee: 'Votre annonce « {titre} » a été signalée et sera vérifiée',
          a_annonce: '{auteur} a publié l’annonce d’échange « {titre} »', a_signalement: 'Annonce signalée à vérifier : « {titre} »',
          titre: 'Notifications', vide: 'Aucune nouvelle notification.', lu: 'Tout marquer comme lu', nouvelle: 'Nouvelle notification',
          invite: 'Connectez-vous pour voir vos notifications.', connexion: 'Se connecter',
          ilya: 'il y a {n}', min: 'min', h: 'h', j: 'j', maintenant: 'à l’instant', bientot: 'à venir' },
    en: { badge: 'New badge: {nom}', recolte: '{culture} harvest planned on {date} ({terrain})',
          contrat: 'The contract for “{terrain}” ends in {jours} day(s) ({date})',
          communaute: 'New shared field: {nom} ({wilaya})', securite: '{n} failed login attempt(s) on your account',
          a_inscription: 'New user signed up: {nom} ({email})', a_terrain: '{auteur} added the field “{nom}” ({wilaya})',
          a_recolte: '{auteur} added a harvest: {culture}, {quantite}', a_plantation: '{auteur} added the planting “{nom}” ({culture})',
          a_suivi: '{auteur} added a follow-up on “{nom}” ({stade})', a_atelier: '{auteur} registered for the workshop “{nom}”',
          a_temoignage: 'New testimonial from {auteur} about {nom}', a_avis: 'New feedback on Tunisia 2050: “{message}”', a_contact: 'New message from {auteur}: “{nom}”',
          e_proposition: 'New exchange proposal for “{titre}”', e_acceptee: 'Your proposal for “{titre}” was accepted',
          e_refusee: 'Your proposal for “{titre}” was declined', e_message: 'New message about “{titre}”',
          e_signalee: 'Your listing “{titre}” was reported and will be checked',
          a_annonce: '{auteur} posted the exchange listing “{titre}”', a_signalement: 'Reported listing to check: “{titre}”',
          titre: 'Notifications', vide: 'No new notifications.', lu: 'Mark all as read', nouvelle: 'New notification',
          invite: 'Log in to see your notifications.', connexion: 'Log in',
          ilya: '{n} ago', min: 'min', h: 'h', j: 'd', maintenant: 'just now', bientot: 'upcoming' },
    ar: { badge: 'شارة جديدة: {nom}', recolte: 'جني {culture} متوقع في {date} ({terrain})',
          contrat: 'ينتهي عقد «{terrain}» بعد {jours} يوم ({date})',
          communaute: 'أرض جديدة مشتركة: {nom} ({wilaya})', securite: '{n} محاولة دخول فاشلة إلى حسابك',
          a_inscription: 'مستخدم جديد سجّل: {nom} ({email})', a_terrain: '{auteur} أضاف الأرض «{nom}» ({wilaya})',
          a_recolte: '{auteur} أضاف محصولًا: {culture}، {quantite}', a_plantation: '{auteur} أضاف الزراعة «{nom}» ({culture})',
          a_suivi: '{auteur} أضاف متابعة على «{nom}» ({stade})', a_atelier: '{auteur} سجّل في الورشة «{nom}»',
          a_temoignage: 'شهادة جديدة من {auteur} حول {nom}', a_avis: 'رأي جديد على تونس 2050: «{message}»', a_contact: 'رسالة جديدة من {auteur}: «{nom}»',
          e_proposition: 'عرض تبادل جديد لـ«{titre}»', e_acceptee: 'تم قبول عرضك لـ«{titre}»',
          e_refusee: 'تم رفض عرضك لـ«{titre}»', e_message: 'رسالة جديدة حول «{titre}»',
          e_signalee: 'تم الإبلاغ عن إعلانك «{titre}» وسيتم التحقق منه',
          a_annonce: '{auteur} نشر إعلان التبادل «{titre}»', a_signalement: 'إعلان مُبلَّغ عنه للتحقق: «{titre}»',
          titre: 'الإشعارات', vide: 'لا توجد إشعارات جديدة.', lu: 'تعليم الكل كمقروء', nouvelle: 'إشعار جديد',
          invite: 'سجّل الدخول لرؤية إشعاراتك.', connexion: 'تسجيل الدخول',
          ilya: 'منذ {n}', min: 'دقيقة', h: 'ساعة', j: 'يوم', maintenant: 'الآن', bientot: 'قادم' }
  };
  var ICONES = { badge: 'bi-award', recolte: 'bi-basket', contrat: 'bi-file-earmark-text', communaute: 'bi-people', securite: 'bi-shield-exclamation',
                 a_inscription: 'bi-person-plus', a_terrain: 'bi-geo-alt', a_recolte: 'bi-basket', a_plantation: 'bi-flower1',
                 a_suivi: 'bi-clipboard-check', a_atelier: 'bi-calendar-check', a_temoignage: 'bi-chat-quote', a_avis: 'bi-chat-heart', a_contact: 'bi-envelope',
                 e_proposition: 'bi-arrow-left-right', e_acceptee: 'bi-check-circle', e_refusee: 'bi-x-circle', e_message: 'bi-chat-dots',
                 e_signalee: 'bi-flag', a_annonce: 'bi-arrow-left-right', a_signalement: 'bi-flag' };
  var T = TEXTES_NOTIF[langue];
  function lues() {
    var l; try { l = JSON.parse(lire('tb.notifsLues') || '[]'); } catch (e) { l = []; }
    notifs.forEach(function (n) { if (n.lu && l.indexOf(n.id) === -1) l.push(n.id); });   // lues enregistrées dans la base
    return l;
  }
  var CSRF = '', dejaVues = null;
  // Marque des notifications comme lues : dans la base (tous les appareils) et dans ce navigateur
  function marquerLues(ids) {
    ecrire('tb.notifsLues', JSON.stringify(lues().concat(ids).slice(-300)));
    notifs.forEach(function (n) { if (ids.indexOf(n.id) !== -1) n.lu = true; });
    if (!CSRF || !ids.length) return;
    var corps = new URLSearchParams();
    corps.append('csrf_token', CSRF);
    ids.forEach(function (i) { corps.append('cles[]', i); });
    fetch(BASE + 'notifications.php', { method: 'POST', credentials: 'same-origin', body: corps }).catch(function () {});
  }
  // « il y a 5 min »
  function depuis(quand) {
    if (!quand) return '';
    var d = new Date(String(quand).replace(' ', 'T')), s = (Date.now() - d.getTime()) / 1000;
    if (isNaN(s)) return '';
    if (s < 0) return T.bientot;
    if (s < 60) return T.maintenant;
    var n = s < 3600 ? Math.round(s / 60) + ' ' + T.min : s < 86400 ? Math.round(s / 3600) + ' ' + T.h : Math.round(s / 86400) + ' ' + T.j;
    return T.ilya.replace('{n}', n);
  }
  // Petite fenêtre en bas de l'écran quand une nouvelle notification arrive
  function annoncer(n, texte) {
    var boite = document.getElementById('tbsAnnonces');
    if (!boite) { boite = document.createElement('div'); boite.id = 'tbsAnnonces'; boite.className = 'tbs-annonces notranslate'; document.body.appendChild(boite); }
    var a = document.createElement('a');
    a.className = 'tbs-annonce';
    a.href = BASE + n.lien;
    a.innerHTML = '<i class="bi ' + (ICONES[n.type] || 'bi-bell') + '"></i><span><strong>' + T.nouvelle + '</strong><br>' + texte + '</span>';
    boite.appendChild(a);
    setTimeout(function () { a.classList.add('part'); setTimeout(function () { a.remove(); }, 400); }, 7000);
  }
  function texteNotif(n) {
    return (T[n.type] || '').replace(/\{(\w+)\}/g, function (x, k) {
      var v = n.v[k] === undefined || n.v[k] === null ? '' : String(n.v[k]);
      return echapper(traduire(v) || v);
    });
  }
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
        h += '<a class="tbs-notif' + (dejaLues.indexOf(n.id) === -1 ? ' non-lue' : '') + '" data-id="' + echapper(n.id) + '" href="' + BASE + n.lien + '">' +
             '<i class="bi ' + (ICONES[n.type] || 'bi-bell') + '"></i><span>' + texteNotif(n) +
             '<small class="tbs-quand">' + depuis(n.quand) + '</small></span></a>';
      });
    }
    menu.innerHTML = h;
  }
  function chargerNotifs() {
    fetch(BASE + 'notifications.php', { credentials: 'same-origin', cache: 'no-store' })
      .then(function (r) { return r.json(); })
      .then(function (d) {
        connecte = !!d.connecte; estAdmin = !!d.admin; notifs = d.notifications || []; CSRF = d.csrf || '';
        // Nouvelles notifications depuis le dernier passage : petite annonce à l'écran
        var lu = lues();
        if (dejaVues) notifs.forEach(function (n) { if (dejaVues.indexOf(n.id) === -1 && lu.indexOf(n.id) === -1) annoncer(n, texteNotif(n)); });
        dejaVues = notifs.map(function (n) { return n.id; });
        afficherNotifs();
      })
      .catch(function () { afficherNotifs(); });
  }
  // Mise à jour automatique toutes les 30 secondes (et quand on revient sur l'onglet)
  setInterval(function () { if (!document.hidden) chargerNotifs(); }, 30000);
  document.addEventListener('visibilitychange', function () { if (!document.hidden && dejaVues) chargerNotifs(); });

  /* ---------------- Boutons dans l'en-tête ---------------- */
  function creerOutils() {
    var nav = document.getElementById('navmenu');
    var barreBO = !nav && document.querySelector('nav.topbar');           // Back Office (SB Admin)
    if ((!nav && !barreBO) || document.getElementById('tbsOutils')) return;
    if (barreBO && !document.querySelector('link[href*="bootstrap-icons"]')) {
      var icones = document.createElement('link');
      icones.rel = 'stylesheet';
      icones.href = BASE + 'assets/vendor/bootstrap-icons/bootstrap-icons.css';
      document.head.appendChild(icones);
    }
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
      '<button type="button" class="tbs-btn" id="tbsChercher" title="Rechercher (Ctrl+K)" aria-label="Rechercher"><i class="bi bi-search"></i></button>' +
      '<button type="button" class="tbs-btn" id="tbsTheme"><i class="bi bi-moon-stars"></i></button>' +
      '<div class="tbs-groupe">' +
        '<button type="button" class="tbs-btn" id="tbsNotif" aria-haspopup="true" aria-expanded="false" title="' + T.titre + '">' +
          '<i class="bi bi-bell"></i><span class="tbs-pastille" id="tbsNotifNb" hidden>0</span></button>' +
        '<div class="tbs-menu tbs-menu-notif" id="tbsNotifMenu" hidden></div>' +
      '</div>';
    if (nav) {
      nav.parentNode.insertBefore(boite, nav.nextSibling);
    } else {
      boite.classList.add('tbs-bo');
      // Cloches d'exemple du modèle SB Admin (fausses alertes « 3+ », « 7 ») : remplacées par la vraie cloche
      ['alertsDropdown', 'messagesDropdown'].forEach(function (id) {
        var faux = document.getElementById(id);
        if (faux && faux.closest('li')) faux.closest('li').remove();
      });
      var droite = barreBO.querySelector('.navbar-nav.ml-auto');
      if (droite) droite.insertBefore(boite, droite.firstChild);
      else barreBO.appendChild(boite);
    }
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
        marquerLues(notifs.map(function (n) { return n.id; }));
        afficherNotifs();
        return;
      }
      var lien = e.target.closest('.tbs-notif');
      if (lien) marquerLues([lien.getAttribute('data-id')]);
    });
    document.addEventListener('click', function () {
      ml.hidden = true; mn.hidden = true;
      bl.setAttribute('aria-expanded', 'false'); bn.setAttribute('aria-expanded', 'false');
    });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { ml.hidden = true; mn.hidden = true; } });
    document.getElementById('tbsChercher').addEventListener('click', function (e) { e.stopPropagation(); ouvrirPalette(); });
    // Back Office : la barre « Rechercher… » du modèle ouvre la recherche rapide
    document.querySelectorAll('form.navbar-search').forEach(function (f) {
      f.addEventListener('submit', function (e) { e.preventDefault(); var c = f.querySelector('input'); ouvrirPalette(c ? c.value : ''); });
      var c = f.querySelector('input'); if (c) c.addEventListener('focus', function () { c.blur(); ouvrirPalette(); });
    });
    afficherNotifs();
    chargerNotifs();
  }

  /* ---------------- 4. Recherche rapide (Ctrl+K) : toutes les pages et actions du site ---------------- */
  var RACINE = BASE.replace(/View\/FrontOffice\/$/, '');          // /ta3m-bledi-project/
  var PAGES = [
    // [groupe, icône, titre, adresse (depuis la racine du projet), mots-clés]
    ['Pages', 'bi-house', 'Accueil', 'View/FrontOffice/index.html', 'home accueil'],
    ['Pages', 'bi-info-circle', 'À propos', 'View/FrontOffice/about.html', 'equipe mission about'],
    ['Pages', 'bi-flower2', 'Produits', 'View/FrontOffice/services.html', 'varietes musee graines adopter produits'],
    ['Pages', 'bi-chat-quote', 'Témoignages', 'View/FrontOffice/testimonials.html', 'avis temoignages'],
    ['Pages', 'bi-journal-text', 'Blog', 'View/FrontOffice/blog.html', 'articles conseils'],
    ['Pages', 'bi-envelope', 'Contact', 'View/FrontOffice/contact.html', 'message aide question'],
    ['Pages', 'bi-globe-europe-africa', 'Tunisie 2050', 'Tunisie2050/index.php?page=tounes', 'climat regions 2050'],
    ['Pages', 'bi-map', 'Carte interactive', 'Tunisie2050/index.php?page=carte', 'carte wilaya climat'],
    ['Pages', 'bi-exclamation-triangle', 'Cultures menacées', 'Tunisie2050/index.php?page=cultures', 'menace climat'],
    ['Pages', 'bi-calendar-event', 'Nos ateliers', 'ta3m_bledi_front/Front_Office/index.php?page=ateliers', 'ateliers formation'],
    ['Pages', 'bi-calendar3', 'Calendrier', 'ta3m_bledi_front/Front_Office/index.php?page=calendrier', 'ateliers dates'],
    ['Pages', 'bi-arrow-left-right', 'Annonces d’échange', 'EchangesRecoltes/index.php?page=annonces', 'echanges echange troc annonces surplus graines'],
    ['Pages', 'bi-map', 'Carte des échanges', 'EchangesRecoltes/index.php?page=carte', 'echanges carte annonces'],
    ['Mon espace', 'bi-speedometer2', 'Tableau de bord', 'View/FrontOffice/tableauDeBord.php', 'dashboard statistiques'],
    ['Mon espace', 'bi-geo-alt', 'Mes terrains', 'View/FrontOffice/mesTerrains.php', 'terrains parcelles'],
    ['Mon espace', 'bi-plus-circle', 'Ajouter un terrain', 'View/FrontOffice/ajouterTerrain.php', 'nouveau terrain'],
    ['Mon espace', 'bi-basket', 'Mes récoltes', 'View/FrontOffice/mesRecoltes.php', 'recoltes production'],
    ['Mon espace', 'bi-plus-circle', 'Ajouter une récolte', 'View/FrontOffice/ajouterRecolte.php', 'nouvelle recolte'],
    ['Mon espace', 'bi-flower1', 'Mes plantations', 'index.php?action=plantations', 'plantations'],
    ['Mon espace', 'bi-clipboard-check', 'Mes suivis', 'index.php?action=suivis', 'suivis observations'],
    ['Mon espace', 'bi-stars', 'Recommandation IA', 'View/FrontOffice/recommandation.php', 'que planter conseil ia'],
    ['Mon espace', 'bi-droplet', "Consommation d'eau", 'View/FrontOffice/consommationEau.php', 'eau irrigation arrosage fao'],
    ['Mon espace', 'bi-globe2', 'Bilan environnemental', 'View/FrontOffice/bilanEnvironnemental.php', 'carbone eau environnement'],
    ['Mon espace', 'bi-people', 'Terrains de la communauté', 'View/FrontOffice/terrainsCommunaute.php', 'communaute partage'],
    ['Mon espace', 'bi-calendar-check', 'Mes inscriptions', 'ta3m_bledi_front/Front_Office/index.php?page=mes-inscriptions', 'ateliers reservations'],
    ['Mon espace', 'bi-megaphone', 'Publier une annonce', 'EchangesRecoltes/index.php?page=annonce-create', 'echange publier vendre donner'],
    ['Mon espace', 'bi-card-list', 'Mes annonces', 'EchangesRecoltes/index.php?page=mes-annonces', 'echanges annonces'],
    ['Mon espace', 'bi-arrow-left-right', 'Mes propositions', 'EchangesRecoltes/index.php?page=mes-propositions', 'echanges propositions offres'],
    ['Mon espace', 'bi-chat-dots', 'Messages', 'EchangesRecoltes/index.php?page=messages', 'echanges messages discussion'],
    ['Mon compte', 'bi-person', 'Mon profil', 'View/FrontOffice/profil.php', 'compte profil photo'],
    ['Mon compte', 'bi-award', 'Mes badges', 'View/FrontOffice/mesBadges.php', 'badges points niveau'],
    ['Mon compte', 'bi-shield-lock', 'Centre de sécurité', 'View/FrontOffice/securite.php', 'securite mot de passe appareils'],
    ['Mon compte', 'bi-download', 'Mes données', 'View/FrontOffice/mesDonnees.php', 'rgpd donnees export'],
    ['Back Office', 'bi-bar-chart', 'Statistiques', 'View/BackOffice/dashboard.php', 'admin statistiques'],
    ['Back Office', 'bi-people', 'Utilisateurs', 'View/BackOffice/listeUtilisateurs.php', 'admin utilisateurs comptes'],
    ['Back Office', 'bi-geo-alt', 'Terrains', 'View/BackOffice/listeTerrains.php', 'admin terrains'],
    ['Back Office', 'bi-basket', 'Récoltes', 'View/BackOffice/listeRecoltes.php', 'admin recoltes'],
    ['Back Office', 'bi-flower1', 'Plantations', 'index.php?action=admin_plantations', 'admin plantations'],
    ['Back Office', 'bi-calendar-event', 'Gérer les ateliers', 'ta3m_bledi_back/Back_Office/index.php?page=admin-ateliers', 'admin ateliers'],
    ['Back Office', 'bi-arrow-left-right', 'Tableau de bord échanges', 'EchangesRecoltes/index.php?page=admin', 'admin echanges annonces'],
    ['Back Office', 'bi-flag', 'Annonces signalées', 'EchangesRecoltes/index.php?page=admin-signalements', 'admin signalements moderation'],
    ['Back Office', 'bi-chat-quote', 'Témoignages', 'View/BackOffice/listeTemoignages.php', 'admin moderation temoignages'],
    ['Back Office', 'bi-envelope', 'Messages de contact', 'View/BackOffice/messagesContact.php', 'admin messages contact'],
    ['Back Office', 'bi-globe-europe-africa', 'Tableau de bord 2050', 'Tunisie2050/index.php?page=admin-dashboard', 'admin tunisie 2050'],
  ];
  var estAdmin = false;
  function sansAccents(t) { return String(t).toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, ''); }
  function ouvrirPalette(texteInitial) {
    var fond = document.getElementById('tbsPalette');
    if (!fond) {
      fond = document.createElement('div');
      fond.id = 'tbsPalette';
      fond.className = 'tbs-palette-fond notranslate';
      fond.innerHTML = '<div class="tbs-palette" role="dialog" aria-modal="true" aria-label="Recherche">' +
        '<div class="tbs-palette-saisie"><i class="bi bi-search"></i><input type="search" id="tbsPaletteChamp" autocomplete="off" placeholder="' +
        echapper(traduire('Rechercher une page ou une action…') || 'Rechercher une page ou une action…') + '"><kbd>Esc</kbd></div>' +
        '<div class="tbs-palette-liste" id="tbsPaletteListe" role="listbox"></div></div>';
      document.body.appendChild(fond);
      fond.addEventListener('click', function (e) { if (e.target === fond) fermerPalette(); });
      var champ = document.getElementById('tbsPaletteChamp');
      champ.addEventListener('input', function () { remplirPalette(champ.value); });
      champ.addEventListener('keydown', function (e) {
        var items = [].slice.call(document.querySelectorAll('.tbs-palette-item'));
        var i = items.indexOf(document.querySelector('.tbs-palette-item.actif'));
        if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
          e.preventDefault();
          if (items.length) {
            if (i >= 0) items[i].classList.remove('actif');
            i = e.key === 'ArrowDown' ? (i + 1) % items.length : (i - 1 + items.length) % items.length;
            items[i].classList.add('actif'); items[i].scrollIntoView({ block: 'nearest' });
          }
        } else if (e.key === 'Enter' && i >= 0) { e.preventDefault(); location.href = items[i].href; }
        else if (e.key === 'Escape') fermerPalette();
      });
    }
    fond.hidden = false;
    document.body.style.overflow = 'hidden';
    var champ2 = document.getElementById('tbsPaletteChamp');
    champ2.value = typeof texteInitial === 'string' ? texteInitial : ''; remplirPalette(champ2.value); setTimeout(function () { champ2.focus(); }, 30);
  }
  function fermerPalette() { var f = document.getElementById('tbsPalette'); if (f) f.hidden = true; document.body.style.overflow = ''; }
  function remplirPalette(q) {
    var mots = sansAccents(q).split(/\s+/).filter(Boolean);
    var groupes = {}, ordre = [];
    PAGES.forEach(function (p) {
      if (p[0] === 'Back Office' && !estAdmin) return;
      if (p[0] !== 'Pages' && !connecte && p[0] !== 'Back Office') return;
      var titre = traduire(p[2]) || p[2];
      var motsPage = sansAccents(titre + ' ' + p[2] + ' ' + p[4]).split(/[\s'’·-]+/);
      // chaque mot tapé doit être le début d'un mot de la page (« eau » trouve « Consommation d'eau », pas « tableau »)
      if (mots.every(function (m) { return motsPage.some(function (w) { return w.indexOf(m) === 0; }); })) {
        if (!groupes[p[0]]) { groupes[p[0]] = []; ordre.push(p[0]); }
        groupes[p[0]].push(p);
      }
    });
    var h = '';
    ordre.forEach(function (g) {
      h += '<div class="tbs-palette-groupe">' + echapper(traduire(g) || g) + '</div>';
      groupes[g].forEach(function (p) {
        h += '<a class="tbs-palette-item" role="option" href="' + RACINE + p[3] + '"><i class="bi ' + p[1] + '"></i><span>' + echapper(traduire(p[2]) || p[2]) + '</span></a>';
      });
    });
    var liste = document.getElementById('tbsPaletteListe');
    liste.innerHTML = h || '<p class="tbs-vide">' + echapper(traduire('Aucun résultat.') || 'Aucun résultat.') + '</p>';
    var premier = liste.querySelector('.tbs-palette-item'); if (premier) premier.classList.add('actif');
  }
  document.addEventListener('keydown', function (e) {
    if ((e.ctrlKey || e.metaKey) && (e.key === 'k' || e.key === 'K')) { e.preventDefault(); ouvrirPalette(); }
  });

  /* ---------------- Démarrage ---------------- */
  // Style des outils et du mode sombre
  if (!document.querySelector('link[href*="outils-site.css"]')) {
    var css = document.createElement('link');
    css.rel = 'stylesheet';
    css.href = BASE + 'assets/css/outils-site.css';
    document.head.appendChild(css);
  }
  function demarrer() {
    // Accessibilité : « Aller au contenu » pour les claviers et lecteurs d'écran
    var principal = document.querySelector('main, #content, .main');
    if (principal && !document.getElementById('tbsAllerContenu')) {
      if (!principal.id) principal.id = 'contenu-principal';
      var saut = document.createElement('a');
      saut.id = 'tbsAllerContenu'; saut.className = 'tbs-aller-contenu'; saut.href = '#' + principal.id;
      saut.textContent = 'Aller au contenu';
      document.body.insertBefore(saut, document.body.firstChild);
    }
    creerOutils();
    // Même en français : les textes anglais du modèle (Home, About Us…) sont traduits
    var s = document.createElement('script');
    s.src = BASE + 'traductions.php?v=12';   // changer le numéro quand le dictionnaire change
    s.onload = function () { D = (window.TB_DICO && window.TB_DICO[langue]) || {}; appliquerLangue(); };
    document.head.appendChild(s);
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', demarrer);
  else demarrer();
})();

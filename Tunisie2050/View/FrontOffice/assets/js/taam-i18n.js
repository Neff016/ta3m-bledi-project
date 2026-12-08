/* Taam Bledi – translation engine (FR / AR / EN), RTL switching and theme helpers.
 * Strings live in taam-strings.js (UI) ; this file also holds the "phrasebook" used to translate
 * French text that comes from the database (region names, descriptions, crop names, stress levels). */
(function () {
  'use strict';
  const SUPPORTED = ['fr', 'ar', 'en'];
  const doc = document.documentElement;

  const readLang = () => {
    let l = null;
    try { l = localStorage.getItem('taam.lang'); } catch (e) {}
    if (!SUPPORTED.includes(l)) {
      const m = document.cookie.match(/(?:^|; )taam_lang=(fr|ar|en)/);
      l = m ? m[1] : doc.getAttribute('lang');
    }
    return SUPPORTED.includes(l) ? l : 'fr';
  };

  const Taam = window.Taam = window.Taam || {};
  Taam.lang = readLang();
  Taam.dict = Taam.dict || { fr: {}, ar: {}, en: {} };

  /* ---------- UI strings ---------- */
  Taam.t = function (key, vars) {
    const d = Taam.dict;
    let s = (d[Taam.lang] && d[Taam.lang][key]);
    if (s === undefined) s = d.fr[key];
    if (s === undefined) s = key;
    if (vars) s = s.replace(/\{(\w+)\}/g, (m, k) => (vars[k] !== undefined ? vars[k] : m));
    return s;
  };

  /* ---------- Phrasebook for database text ---------- */
  const PH = { en: {}, ar: {} };
  const add = (fr, en, ar) => { const k = fr.toLowerCase(); PH.en[k] = en; PH.ar[k] = ar; };
  const stress = [['faible', 'low', 'ضعيف'], ['modéré', 'moderate', 'متوسط'], ['élevé', 'high', 'مرتفع'], ['critique', 'critical', 'حرج']];
  stress.forEach(([f, e, a]) => add(f, e, a));
  [['Blé tendre', 'Bread wheat', 'القمح اللين'], ['Pois chiche', 'Chickpea', 'الحمص'], ['Abricotier', 'Apricot', 'المشمش'],
   ['Pomme de terre', 'Potato', 'البطاطا'], ['Piment', 'Chili pepper', 'الفلفل الحار']].forEach(x => add(...x));
  add('Situation actuelle, utilisée comme référence.', 'Current situation, used as the reference.', 'الوضع الحالي، يُستخدم كمرجع.');
  add("Capitale et plaine côtière du nord, entre agrumes, céréales et maraîchage.", "Capital and northern coastal plain, between citrus, cereals and market gardening.", "العاصمة والسهل الساحلي الشمالي، بين الحمضيات والحبوب والخضروات.");
  add("Grande région d'oliveraies du centre-est, très exposée à la sécheresse.", "Large olive-growing region of the centre-east, very exposed to drought.", "جهة كبرى للزياتين بالوسط الشرقي، شديدة التعرض للجفاف.");
  add("Plaine agricole semi-aride du centre : céréales, pistachiers et piments.", "Semi-arid farming plain of the centre: cereals, pistachio trees and chili peppers.", "سهل فلاحي شبه جاف بالوسط: حبوب وفستق وفلفل.");
  add("Grenier à blé du nord-ouest, aux sols fertiles et aux pluies plus abondantes.", "Wheat granary of the north-west, with fertile soils and more abundant rain.", "مخزن القمح بالشمال الغربي، بتربة خصبة وأمطار أوفر.");
  add("Sud-ouest : oasis et vergers de grenadiers et d'abricotiers.", "South-west: oases and orchards of pomegranate and apricot trees.", "الجنوب الغربي: واحات وبساتين رمان ومشمش.");
  add("Sud-est aride : oliviers, figuiers et orge sur des sols pauvres.", "Arid south-east: olive trees, figs and barley on poor soils.", "الجنوب الشرقي الجاف: زيتون وتين وشعير في تربة فقيرة.");
  add("Nord littoral : maraîchage (tomate, pomme de terre, artichaut).", "Coastal north: market gardening (tomato, potato, artichoke).", "الشمال الساحلي: خضروات (طماطم وبطاطا وخرشوف).");
  add("Oasis du Jérid, terre de la datte Deglet Nour.", "Jérid oases, land of the Deglet Nour date.", "واحات الجريد، أرض تمر دقلة النور.");
  add('Région introuvable', 'Region not found', 'الجهة غير موجودة');
  add('Page introuvable', 'Page not found', 'الصفحة غير موجودة');

  let indexed = false;
  function indexContent() {
    if (indexed || !window.TAAM_CONTENT) return;
    indexed = true;
    const C = window.TAAM_CONTENT;
    C.crops.forEach(c => add(c.fr, c.en, c.ar));
    Object.values(C.govNames).forEach(n => add(n[0], n[1], n[2]));
    // Names that differ between the DB and the dataset
    add('Le Kef', 'Kef', 'الكاف'); add('Kébili', 'Kebili', 'قبلي');
  }

  // "Horizon 2030 : stress hydrique Élevé (données illustratives)."
  const reHorizon = /^Horizon (\d{4}) : stress hydrique (\S+) \(données illustratives\)\.$/;

  Taam.tr = function (text) {
    if (text == null) return text;
    const raw = String(text);
    if (Taam.lang === 'fr') return raw;
    indexContent();
    const k = raw.trim().toLowerCase();
    const hit = PH[Taam.lang][k];
    if (hit !== undefined) {
      // keep the original capital letter for words such as stress levels
      return /^[A-ZÉÈÀ]/.test(raw.trim()) && Taam.lang === 'en' ? hit.charAt(0).toUpperCase() + hit.slice(1) : hit;
    }
    const m = raw.match(reHorizon);
    if (m) {
      const lvl = PH[Taam.lang][m[2].toLowerCase()] || m[2];
      return Taam.lang === 'en'
        ? 'Horizon ' + m[1] + ': ' + lvl + ' water stress (illustrative data).'
        : 'أفق ' + m[1] + ': إجهاد مائي ' + lvl + ' (بيانات توضيحية).';
    }
    return raw;
  };

  /* ---------- Helpers ---------- */
  const LOCALES = { fr: 'fr-FR', en: 'en-GB', ar: 'ar-TN-u-nu-latn' };
  Taam.locale = () => LOCALES[Taam.lang];
  Taam.fmtDate = (iso, opts) => new Date(iso + 'T12:00:00').toLocaleDateString(Taam.locale(), opts || { day: 'numeric', month: 'long', year: 'numeric' });
  Taam.pick = (obj) => (obj && (obj[Taam.lang] || obj.fr)) || '';
  Taam.num = (n, d = 1) => Number(n).toLocaleString(Taam.locale(), { minimumFractionDigits: d, maximumFractionDigits: d });

  /* ---------- Apply language to the page ---------- */
  Taam.apply = function (root) {
    root = root || document;
    root.querySelectorAll('[data-i18n]').forEach(el => { el.textContent = Taam.t(el.getAttribute('data-i18n')); });
    root.querySelectorAll('[data-i18n-ph]').forEach(el => { el.setAttribute('placeholder', Taam.t(el.getAttribute('data-i18n-ph'))); });
    root.querySelectorAll('[data-i18n-title]').forEach(el => { el.setAttribute('title', Taam.t(el.getAttribute('data-i18n-title'))); });
    root.querySelectorAll('[data-i18n-aria]').forEach(el => { el.setAttribute('aria-label', Taam.t(el.getAttribute('data-i18n-aria'))); });
    root.querySelectorAll('[data-tr]').forEach(el => {
      if (el.dataset.orig === undefined) el.dataset.orig = el.textContent;
      el.textContent = Taam.tr(el.dataset.orig);
    });
  };

  Taam.setLang = function (lang, silent) {
    if (!SUPPORTED.includes(lang)) return;
    Taam.lang = lang;
    try { localStorage.setItem('taam.lang', lang); } catch (e) {}
    document.cookie = 'taam_lang=' + lang + ';path=/;max-age=31536000;SameSite=Lax';
    doc.setAttribute('lang', lang);
    doc.setAttribute('dir', lang === 'ar' ? 'rtl' : 'ltr');
    const css = document.getElementById('bs-css');
    if (css) {
      const want = css.getAttribute(lang === 'ar' ? 'data-rtl' : 'data-ltr');
      if (css.getAttribute('href') !== want) css.setAttribute('href', want);
    }
    Taam.apply();
    const key = document.body && document.body.getAttribute('data-title-key');
    if (key) document.title = Taam.t(key) + ' · Taam Bledi';
    const code = document.getElementById('tbLangCode');
    if (code) code.textContent = lang.toUpperCase();
    if (!silent) document.dispatchEvent(new CustomEvent('taam:lang', { detail: lang }));
  };

  /* ---------- Theme ---------- */
  Taam.theme = () => doc.getAttribute('data-theme') || 'light';
  Taam.chartTheme = function () {
    if (!window.Chart) return;
    const dark = Taam.theme() === 'dark';
    Chart.defaults.color = dark ? '#c9d6ce' : '#5d6b63';
    Chart.defaults.borderColor = dark ? 'rgba(255,255,255,.08)' : 'rgba(0,0,0,.08)';
    (Chart.instances ? Object.values(Chart.instances) : []).forEach(c => c.update());
  };
  Taam.setTheme = function (th) {
    doc.setAttribute('data-theme', th);
    doc.setAttribute('data-bs-theme', th);
    try { localStorage.setItem('taam.theme', th); } catch (e) {}
    const i = document.getElementById('tbThemeIcon');
    if (i) i.className = 'bi ' + (th === 'dark' ? 'bi-sun' : 'bi-moon-stars');
    Taam.chartTheme();
    document.dispatchEvent(new CustomEvent('taam:theme', { detail: th }));
  };
  Taam.chartTheme();

  // Arabic and the Arabic stylesheet must be in place before first paint
  if (Taam.lang === 'ar' && !doc.hasAttribute('dir')) doc.setAttribute('dir', 'rtl');
})();

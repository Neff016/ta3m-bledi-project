/* Taam Bledi – shared front-end features:
 * profile state (points, badges, favorites) · daily missions · search · notifications ·
 * feedback · theme/language switchers · loader · back-to-top · quote of the day.
 * State lives in localStorage (key "taam.v1"): there is no visitor account in this module. */
(function () {
  'use strict';
  const T = window.Taam, C = window.TAAM_CONTENT, B = window.TAAM || {};
  const $ = (s, r) => (r || document).querySelector(s);
  const $$ = (s, r) => Array.from((r || document).querySelectorAll(s));
  const esc = (s) => String(s == null ? '' : s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  T.esc = esc; T.$ = $; T.$$ = $$;
  const urls = B.urls || {};

  /* ============ State ============ */
  const KEY = 'taam.v1';
  const fresh = () => ({
    points: 0, badges: {}, days: {}, notifs: [], read: [], tips: [],
    favs: { region: [], gov: [], crop: [] },
    stats: { crops: [], varieties: [], regions: [], tips: 0, compare: 0, favAdds: 0 },
  });
  let S;
  try { S = Object.assign(fresh(), JSON.parse(localStorage.getItem(KEY) || '{}')); } catch (e) { S = fresh(); }
  S.favs = Object.assign(fresh().favs, S.favs); S.stats = Object.assign(fresh().stats, S.stats);
  let memoryOnly = false;
  const save = () => {
    try { localStorage.setItem(KEY, JSON.stringify(S)); } catch (e) { memoryOnly = true; }
    document.dispatchEvent(new CustomEvent('taam:state'));
  };
  T.state = () => S;
  T.reset = () => { S = fresh(); save(); };

  const pad = (n) => String(n).padStart(2, '0');
  const dayKey = (d) => { d = d || new Date(); return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()); };
  T.today = () => dayKey();

  /* ============ Levels ============ */
  const LEVELS = [{ at: 0, e: '🌱' }, { at: 40, e: '🌿' }, { at: 100, e: '🪴' }, { at: 200, e: '🌳' }, { at: 350, e: '🫒' }, { at: 550, e: '🌴' }];
  T.levelInfo = function () {
    let i = 0;
    LEVELS.forEach((l, k) => { if (S.points >= l.at) i = k; });
    const cur = LEVELS[i], nxt = LEVELS[i + 1];
    return { index: i, emoji: cur.e, name: T.t('level.' + i), next: nxt ? nxt.at - S.points : 0, nextName: nxt ? T.t('level.' + (i + 1)) : '',
             pct: nxt ? Math.round((S.points - cur.at) / (nxt.at - cur.at) * 100) : 100 };
  };

  /* ============ Missions ============ */
  const POOL = [
    { id: 'discover_crop', ev: 'crop_open', pts: 10, icon: 'bi-flower2', link: 'decouvrir' },
    { id: 'read_variety', ev: 'variety_read', pts: 15, icon: 'bi-book', link: 'decouvrir' },
    { id: 'share_tip', ev: 'tip_shared', pts: 20, icon: 'bi-lightbulb', link: 'missions#tipPanel' },
    { id: 'explore_region', ev: 'region_visit', pts: 10, icon: 'bi-compass', link: 'carte' },
    { id: 'add_fav', ev: 'fav_add', pts: 5, icon: 'bi-heart', link: 'decouvrir' },
    { id: 'compare_time', ev: 'compare_used', pts: 10, icon: 'bi-thermometer-sun', link: 'comparer' },
  ];
  const ALL_BONUS = 15, PER_DAY = 3;
  const seedOf = (k) => k.split('-').reduce((a, n) => a * 31 + parseInt(n, 10), 7);
  function rng(seed) { return function () { seed |= 0; seed = seed + 0x6D2B79F5 | 0; let t = Math.imul(seed ^ seed >>> 15, 1 | seed); t = t + Math.imul(t ^ t >>> 7, 61 | t) ^ t; return ((t ^ t >>> 14) >>> 0) / 4294967296; }; }
  T.missionsToday = function () {
    const k = dayKey(), r = rng(seedOf(k)), a = POOL.slice();
    for (let i = a.length - 1; i > 0; i--) { const j = Math.floor(r() * (i + 1)); [a[i], a[j]] = [a[j], a[i]]; }
    const done = (S.days[k] && S.days[k].done) || {};
    return a.slice(0, PER_DAY).map(m => Object.assign({ done: !!done[m.id], title: T.t('mission.' + m.id + '.t'), desc: T.t('mission.' + m.id + '.d') }, m));
  };
  T.streak = function () {
    let n = 0; const d = new Date();
    const has = (dt) => { const e = S.days[dayKey(dt)]; return e && Object.keys(e.done || {}).length > 0; };
    if (!has(d)) d.setDate(d.getDate() - 1);
    while (has(d)) { n++; d.setDate(d.getDate() - 1); }
    return n;
  };

  /* ============ Badges ============ */
  const BADGES = [
    { id: 'first_seed', e: '🌱', test: s => Object.values(s.days).some(d => Object.keys(d.done || {}).length) },
    { id: 'explorer', e: '🧭', test: s => s.stats.regions.length >= 5 },
    { id: 'curious', e: '🔎', test: s => s.stats.crops.length >= 5 },
    { id: 'guardian', e: '🛡️', test: s => s.stats.varieties.length >= 3 },
    { id: 'collector', e: '❤️', test: s => favCount() >= 5 },
    { id: 'streak3', e: '🔥', test: () => T.streak() >= 3 },
    { id: 'climate_watcher', e: '🌡️', test: s => s.stats.compare >= 1 },
    { id: 'gardener', e: '🪴', test: s => s.stats.tips >= 1 },
    { id: 'perfect_day', e: '⭐', test: s => Object.values(s.days).some(d => d.bonus) },
  ];
  T.BADGES = BADGES;
  const favCount = () => Object.values(S.favs).reduce((n, a) => n + a.length, 0);

  function pushNotif(id, type, vars) {
    if (S.notifs.some(n => n.id === id)) return;
    S.notifs.unshift({ id, type, vars, ts: Date.now() });
    S.notifs = S.notifs.slice(0, 30);
  }
  function checkBadges() {
    BADGES.forEach(b => {
      if (!S.badges[b.id] && b.test(S)) {
        S.badges[b.id] = Date.now();
        T.toast(T.t('toast.badge', { name: T.t('badge.' + b.id + '.t') }), b.e);
        pushNotif('badge-' + b.id, 'badge', { badge: b.id });
      }
    });
  }

  T.addPoints = (n) => { S.points += n; };

  // Every feature reports what the visitor did; missions and badges react to it
  T.track = function (ev, data) {
    data = data || {};
    const st = S.stats, uniq = (arr, v) => { if (v != null && !arr.includes(v)) arr.push(v); };
    if (ev === 'crop_open') uniq(st.crops, data.id);
    if (ev === 'variety_read') uniq(st.varieties, data.id);
    if (ev === 'region_visit') uniq(st.regions, data.id);
    if (ev === 'tip_shared') st.tips++;
    if (ev === 'compare_used') st.compare++;
    if (ev === 'fav_add') st.favAdds++;

    const k = dayKey(); const day = S.days[k] = S.days[k] || { done: {}, bonus: false };
    const todays = T.missionsToday();
    todays.forEach(m => {
      if (m.ev === ev && !m.done) {
        day.done[m.id] = Date.now();
        S.points += m.pts;
        T.toast(T.t('toast.mission', { p: m.pts }), '🎯');
      }
    });
    if (!day.bonus && todays.every(m => day.done[m.id])) {
      day.bonus = true; S.points += ALL_BONUS;
      T.toast(T.t('toast.allDone', { p: ALL_BONUS }), '⭐');
    }
    checkBadges();
    save();
  };

  /* ============ Favorites ============ */
  T.fav = {
    has: (t, id) => S.favs[t] && S.favs[t].includes(String(id)),
    toggle: function (t, id) {
      id = String(id);
      const a = S.favs[t]; if (!a) return false;
      const i = a.indexOf(id);
      if (i >= 0) { a.splice(i, 1); checkBadges(); save(); return false; }
      a.push(id); save(); T.track('fav_add', { type: t, id }); return true;
    },
  };
  function paintFavs() {
    $$('[data-fav]').forEach(b => {
      const [t, id] = b.getAttribute('data-fav').split(':'); const on = T.fav.has(t, id);
      b.classList.toggle('is-fav', on); b.setAttribute('aria-pressed', on ? 'true' : 'false');
      const i = $('i', b); if (i) i.className = 'bi ' + (on ? 'bi-heart-fill' : 'bi-heart');
    });
  }
  document.addEventListener('click', (e) => {
    const b = e.target.closest('[data-fav]'); if (!b) return;
    e.preventDefault(); e.stopPropagation();
    const [t, id] = b.getAttribute('data-fav').split(':');
    T.fav.toggle(t, id);
  });

  /* ============ Toasts & modal ============ */
  T.toast = function (msg, icon) {
    const box = $('#tbToasts'); if (!box) return;
    const el = document.createElement('div'); el.className = 'tb-toast';
    el.innerHTML = '<span class="tb-toast-i">' + (icon || '🌿') + '</span><span>' + esc(msg) + '</span>';
    box.appendChild(el);
    requestAnimationFrame(() => el.classList.add('show'));
    setTimeout(() => { el.classList.remove('show'); setTimeout(() => el.remove(), 350); }, 3600);
  };
  T.modal = function (html, cls) {
    const prev = document.activeElement;
    const ov = document.createElement('div'); ov.className = 'tb-overlay';
    ov.innerHTML = '<div class="tb-dialog ' + (cls || '') + '" role="dialog" aria-modal="true">' +
      '<button type="button" class="tb-x" aria-label="' + esc(T.t('common.close')) + '"><i class="bi bi-x-lg"></i></button>' + html + '</div>';
    document.body.appendChild(ov); document.body.classList.add('tb-lock');
    requestAnimationFrame(() => ov.classList.add('show'));
    const api = { el: ov, dlg: $('.tb-dialog', ov), close: function () {
      document.removeEventListener('keydown', onKey); ov.classList.remove('show');
      document.body.classList.remove('tb-lock');
      setTimeout(() => ov.remove(), 250); if (prev && prev.focus) prev.focus(); if (api.onclose) api.onclose();
    } };
    const onKey = (e) => { if (e.key === 'Escape') api.close(); };
    document.addEventListener('keydown', onKey);
    ov.addEventListener('mousedown', (e) => { if (e.target === ov) api.close(); });
    $('.tb-x', ov).addEventListener('click', api.close);
    return api;
  };

  /* ============ Quote of the day ============ */
  function paintQuote() {
    if (!C) return;
    const k = dayKey(), idx = Math.abs(seedOf(k)) % C.quotes.length;
    $$('[data-quote-text]').forEach(el => { el.textContent = '“' + T.pick(C.quotes[idx]) + '”'; });
  }

  /* ============ Header counters, progress bars ============ */
  function paintProfile() {
    const li = T.levelInfo(), ms = T.missionsToday(), done = ms.filter(m => m.done).length;
    $$('[data-points-total]').forEach(e => e.textContent = S.points);
    const hp = $('#tbPoints'); if (hp) hp.textContent = S.points;
    $$('[data-level-name]').forEach(e => e.textContent = li.name);
    $$('[data-level-emoji]').forEach(e => e.textContent = li.emoji);
    $$('[data-level-bar] span').forEach(e => e.style.width = li.pct + '%');
    $$('[data-level-next]').forEach(e => e.textContent = li.next ? T.t('level.next', { n: li.next, name: li.nextName }) : T.t('level.max'));
    $$('[data-mission-done]').forEach(e => e.textContent = done);
    $$('[data-mission-total]').forEach(e => e.textContent = ms.length);
    $$('[data-mission-bar]').forEach(e => { const p = Math.round(done / ms.length * 100); $('span', e).style.width = p + '%'; e.setAttribute('aria-valuenow', p); });
    $$('[data-streak]').forEach(e => e.textContent = T.streak());
  }

  /* ============ Notifications ============ */
  function buildNotifs() {
    const out = [];
    const left = T.missionsToday().filter(m => !m.done).length;
    if (left) out.push({ id: 'mission-' + dayKey(), icon: 'bi-bullseye', text: T.t('notif.mission', { n: left }), url: urls.missions });
    S.notifs.forEach(n => { if (n.type === 'badge') out.push({ id: n.id, icon: 'bi-award', text: T.t('notif.badge', { name: T.t('badge.' + n.vars.badge + '.t') }), url: urls.profil }); });
    return out;
  }
  function paintNotifs() {
    const menu = $('#tbNotifMenu'); if (!menu) return;
    const items = buildNotifs(), unread = items.filter(n => !S.read.includes(n.id));
    const dot = $('#tbBellCount'); dot.textContent = unread.length; dot.classList.toggle('d-none', !unread.length);
    menu.innerHTML = '<div class="tb-notif-head"><strong>' + esc(T.t('notif.title')) + '</strong>' +
      (unread.length ? '<button type="button" class="tb-link" id="tbReadAll">' + esc(T.t('notif.markall')) + '</button>' : '') + '</div>' +
      (items.length ? items.map(n => '<a class="tb-notif-item ' + (S.read.includes(n.id) ? '' : 'unread') + '" href="' + esc(n.url) + '" data-nid="' + esc(n.id) + '"><i class="bi ' + n.icon + '"></i><span>' + esc(n.text) + '</span></a>').join('')
                    : '<div class="tb-notif-empty">' + esc(T.t('notif.none')) + '</div>');
    menu._items = items;
  }
  document.addEventListener('click', (e) => {
    const menu = $('#tbNotifMenu'); if (!menu || !menu.contains(e.target)) return;
    if (e.target.closest('#tbReadAll')) { S.read = Array.from(new Set(S.read.concat(menu._items.map(n => n.id)))); save(); return; }
    const a = e.target.closest('[data-nid]'); if (a) { S.read.push(a.getAttribute('data-nid')); save(); }
  });

  /* ============ Search ============ */
  const norm = (s) => String(s || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f\u064B-\u065F\u0670]/g, '')
    .replace(/[أإآ]/g, 'ا').replace(/ة/g, 'ه').replace(/ى/g, 'ي').replace(/[-_'’]/g, ' ');
  const all3 = (o) => [o.fr, o.en, o.ar].filter(Boolean).join(' ');
  let INDEX = null;
  function buildIndex() {
    const ix = [], D = T.dict;
    const pages = [['nav.carte', 'carte', 'bi-map'], ['nav.decouvrir', 'decouvrir', 'bi-flower2'], ['nav.comparer', 'comparer', 'bi-thermometer-sun'],
      ['nav.missions', 'missions', 'bi-bullseye'], ['nav.profil', 'profil', 'bi-person-circle'], ['nav.cultures', 'cultures', 'bi-exclamation-triangle']];
    pages.forEach(([k, p, ic]) => ix.push({ type: 'page', icon: ic, title: () => T.t(k), url: urls[p], hay: norm(['fr', 'en', 'ar'].map(l => D[l][k]).join(' ')) }));
    const gn = {}; Object.values(C.govNames).forEach(n => gn[n[0].toLowerCase()] = n);
    (B.regions || []).forEach(r => { const n = gn[r.nom.toLowerCase()] || [r.nom, r.nom, r.nom];
      ix.push({ type: 'region', icon: 'bi-geo-alt', title: () => T.tr(r.nom), url: r.url, hay: norm(r.nom + ' ' + n.join(' ') + ' ' + r.gouv) }); });
    Object.entries(C.govNames).forEach(([id, n]) => ix.push({ type: 'gov', icon: 'bi-pin-map', title: () => n[T.lang === 'ar' ? 2 : T.lang === 'en' ? 1 : 0], url: urls.carte + '#' + id, hay: norm(n.join(' ')) }));
    C.crops.forEach(c => ix.push({ type: 'crop', icon: 'bi-flower2', title: () => c[T.lang], url: urls.decouvrir + '#c-' + c.id, hay: norm(all3(c)) }));
    C.varieties.forEach(v => { const c = C.crops.find(x => x.id === v.crop);
      ix.push({ type: 'variety', icon: 'bi-book', title: () => v.name + ' · ' + c[T.lang], url: urls.decouvrir + '#v-' + v.id, hay: norm(v.name + ' ' + all3(c)) }); });
    return ix;
  }
  function openSearch(prefill) {
    if (!INDEX) INDEX = buildIndex();
    const m = T.modal('<div class="tb-search"><div class="tb-search-box"><i class="bi bi-search"></i><input type="search" id="tbQ" autocomplete="off" placeholder="' + esc(T.t('search.ph')) + '"></div><div id="tbRes" class="tb-res"></div><div class="tb-search-hint">' + esc(T.t('search.hint')) + '</div></div>', 'tb-dialog-search');
    const q = $('#tbQ', m.el), res = $('#tbRes', m.el); let sel = 0, rows = [];
    const typeLbl = (t) => T.t('search.type.' + t);
    function run() {
      const toks = norm(q.value).split(/\s+/).filter(Boolean);
      if (!toks.length) { rows = []; res.innerHTML = ''; return; }
      rows = INDEX.filter(e => toks.every(t => e.hay.includes(t)))
        .map(e => ({ e, s: toks.reduce((a, t) => a + (e.hay.startsWith(t) ? 2 : e.hay.includes(' ' + t) ? 1 : 0), 0) }))
        .sort((a, b) => b.s - a.s).slice(0, 12).map(x => x.e);
      sel = 0;
      res.innerHTML = rows.length ? rows.map((e, i) => '<a class="tb-res-item ' + (i === 0 ? 'sel' : '') + '" href="' + esc(e.url) + '"><i class="bi ' + e.icon + '"></i><span>' + esc(e.title()) + '</span><small>' + esc(typeLbl(e.type)) + '</small></a>').join('')
        : '<div class="tb-notif-empty">' + esc(T.t('search.none')) + '</div>';
    }
    q.addEventListener('input', run);
    q.addEventListener('keydown', (e) => {
      const items = $$('.tb-res-item', res); if (!items.length) return;
      if (e.key === 'ArrowDown' || e.key === 'ArrowUp') { e.preventDefault(); items[sel].classList.remove('sel'); sel = (sel + (e.key === 'ArrowDown' ? 1 : items.length - 1)) % items.length; items[sel].classList.add('sel'); items[sel].scrollIntoView({ block: 'nearest' }); }
      if (e.key === 'Enter') { e.preventDefault(); items[sel].click(); }
    });
    res.addEventListener('click', () => setTimeout(m.close, 0));
    if (prefill) { q.value = prefill; run(); }
    q.focus();
  }
  T.openSearch = openSearch;
  document.addEventListener('keydown', (e) => {
    const typing = /^(INPUT|TEXTAREA|SELECT)$/.test((e.target.tagName || '')) || e.target.isContentEditable;
    if (((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') || (!typing && e.key === '/')) { e.preventDefault(); if (!$('.tb-dialog-search')) openSearch(); }
  });

  /* ============ Feedback ============ */
  T.sendFeedback = async function (fd) {
    fd.append('csrf', B.csrf || ''); fd.append('lang', T.lang);
    const res = await fetch(urls.feedback, { method: 'POST', body: fd, credentials: 'same-origin', headers: { 'X-Requested-With': 'fetch' } });
    let j = {}; try { j = await res.json(); } catch (e) {}
    return { ok: res.ok && j.ok, status: res.status, body: j };
  };
  function openFeedback() {
    const m = T.modal('<h2 class="mb-1">' + esc(T.t('fb.title')) + '</h2><p class="muted">' + esc(T.t('fb.lead')) + '</p>' +
      '<form id="fbForm" novalidate><label class="label-small">' + esc(T.t('fb.type')) + '</label>' +
      '<select name="type" class="form-select mb-3"><option value="suggestion">' + esc(T.t('fb.type.suggestion')) + '</option><option value="bug">' + esc(T.t('fb.type.bug')) + '</option><option value="autre">' + esc(T.t('fb.type.autre')) + '</option></select>' +
      '<label class="label-small" for="fbMsg">' + esc(T.t('fb.message')) + '</label><textarea id="fbMsg" name="message" rows="4" maxlength="1000" class="form-control mb-3" placeholder="' + esc(T.t('fb.ph')) + '"></textarea>' +
      '<label class="label-small" for="fbMail">' + esc(T.t('fb.email')) + '</label><input id="fbMail" name="email" type="email" maxlength="100" class="form-control mb-3" dir="ltr">' +
      '<input type="text" name="website" class="tb-hp" tabindex="-1" autocomplete="off" aria-hidden="true">' +
      '<div class="d-flex align-items-center gap-3"><button class="btn-dark-green" type="submit"><i class="bi bi-send"></i> ' + esc(T.t('fb.send')) + '</button><span class="muted small" id="fbMsgOut" role="status"></span></div></form>');
    const form = $('#fbForm', m.el), out = $('#fbMsgOut', m.el);
    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      const msg = form.message.value.trim();
      if (msg.length < 10) { out.textContent = T.t('fb.tooShort'); out.className = 'small text-danger'; return; }
      out.textContent = T.t('common.loading'); out.className = 'muted small';
      try {
        const r = await T.sendFeedback(new FormData(form));
        if (r.ok) { m.dlg.innerHTML = '<div class="tb-thanks"><div class="tb-thanks-i">🌱</div><h2>' + esc(T.t('fb.thanks')) + '</h2><p class="muted">' + esc(T.t('fb.thanks.sub')) + '</p><button class="btn-dark-green" type="button" id="fbClose">' + esc(T.t('common.close')) + '</button></div>'; $('#fbClose', m.el).addEventListener('click', m.close); }
        else { out.textContent = r.status === 429 ? T.t('fb.rate') : r.status === 422 ? T.t('fb.invalid') : T.t('fb.err'); out.className = 'small text-danger'; }
      } catch (err) { out.textContent = T.t('fb.err'); out.className = 'small text-danger'; }
    });
    $('#fbMsg', m.el).focus();
  }
  T.openFeedback = openFeedback;

  /* ============ Wiring ============ */
  function refreshAll() { paintProfile(); paintNotifs(); paintFavs(); }
  T.refresh = refreshAll;
  document.addEventListener('taam:state', refreshAll);
  document.addEventListener('taam:lang', () => { paintQuote(); refreshAll(); INDEX = null; });

  T.setLang(T.lang, true);
  T.setTheme(T.theme());
  paintQuote(); refreshAll();

  $$('#tbLangMenu [data-lang]').forEach(b => b.addEventListener('click', () => T.setLang(b.getAttribute('data-lang'))));
  const tb = $('#tbThemeBtn'); if (tb) tb.addEventListener('click', () => T.setTheme(T.theme() === 'dark' ? 'light' : 'dark'));
  const sb = $('#tbSearchBtn'); if (sb) sb.addEventListener('click', () => openSearch());
  const fb = $('#tbFeedbackBtn'); if (fb) fb.addEventListener('click', openFeedback);
  const top = $('#tbTopBtn');
  if (top) {
    const onScroll = () => top.classList.toggle('show', window.scrollY > 420);
    window.addEventListener('scroll', onScroll, { passive: true }); onScroll();
    top.addEventListener('click', () => window.scrollTo({ top: 0, behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' }));
  }
  if (memoryOnly) T.toast(T.t('common.nostorage'), '⚠️');

  // Region page visit (existing page exposes window.TOUNES)
  if (window.TOUNES && window.TOUNES.ville && window.TOUNES.ville.id != null) T.track('region_visit', { id: 'r' + window.TOUNES.ville.id });

  // Loader: shorter on repeat visits in the same session
  const loader = $('#taam-loader');
  if (loader) {
    let first = true; try { first = !sessionStorage.getItem('taam.seen'); sessionStorage.setItem('taam.seen', '1'); } catch (e) {}
    const min = matchMedia('(prefers-reduced-motion: reduce)').matches ? 0 : (first ? 1100 : 450), t0 = performance.now();
    const hide = () => setTimeout(() => { loader.classList.add('is-done'); setTimeout(() => loader.remove(), 600); }, Math.max(0, min - (performance.now() - t0)));
    if (document.readyState === 'complete') hide(); else window.addEventListener('load', hide);
    setTimeout(hide, 6000);
  }
  document.dispatchEvent(new CustomEvent('taam:ready'));
})();

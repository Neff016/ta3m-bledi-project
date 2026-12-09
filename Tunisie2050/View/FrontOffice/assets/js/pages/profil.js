/* Profile: level, stats, badges, favorites */
(function () {
  'use strict';
  const T = Taam, C = TAAM_CONTENT, B = TAAM, $ = T.$, esc = T.esc;
  let tab = 'crop';
  const govName = (id) => { const n = C.govNames[id]; return n ? n[T.lang === 'ar' ? 2 : T.lang === 'en' ? 1 : 0] : id; };

  function stats() {
    const s = T.state().stats, fav = Object.values(T.state().favs).reduce((n, a) => n + a.length, 0);
    const rows = [['bi-flower2', s.crops.length, 'stat.crops'], ['bi-book', s.varieties.length, 'stat.varieties'], ['bi-compass', s.regions.length, 'stat.regions'],
      ['bi-fire', T.streak(), 'stat.streak'],
      ['bi-heart', fav, 'stat.favs'], ['bi-chat-heart', s.tips, 'stat.tips']];
    $('#statTiles').innerHTML = rows.map(r => '<div class="col-6 col-md-3"><div class="stat-tile"><i class="bi ' + r[0] + '"></i><strong>' + r[1] + '</strong><small>' + esc(T.t(r[2])) + '</small></div></div>').join('');
  }
  function badges() {
    const have = T.state().badges;
    $('#badgeGrid').innerHTML = T.BADGES.map(b => '<div class="col-6 col-md-4 col-xl-3"><div class="tb-badge ' + (have[b.id] ? 'on' : '') + '"><div class="tb-badge-e">' + (have[b.id] ? b.e : '🔒') + '</div><strong>' + esc(T.t('badge.' + b.id + '.t')) + '</strong><small>' + esc(T.t('badge.' + b.id + '.d')) + '</small></div></div>').join('');
    $('#badgeCount').textContent = Object.keys(have).length; $('#badgeTotal').textContent = T.BADGES.length;
  }
  function favs() {
    const F = T.state().favs; let items = [];
    if (tab === 'crop') items = F.crop.map(id => C.crops.find(c => c.id === id)).filter(Boolean).map(c => ({ key: 'crop:' + c.id, e: c.emoji, title: c[T.lang], sub: '', url: B.urls.decouvrir + '#c-' + c.id }));
    if (tab === 'region') {
      items = F.region.map(id => (B.regions || []).find(r => String(r.id) === id)).filter(Boolean).map(r => ({ key: 'region:' + r.id, e: '📍', title: T.tr(r.nom), sub: T.t('fav.regionSub'), url: r.url }))
        .concat(F.gov.filter(id => C.govNames[id]).map(id => ({ key: 'gov:' + id, e: '🗺️', title: govName(id), sub: T.t('fav.govSub'), url: B.urls.carte + '#' + id })));
    }
    $('#favList').innerHTML = items.length ? '<div class="row g-3">' + items.map(i => '<div class="col-md-6"><div class="tb-favrow"><span class="tb-favrow-e">' + i.e + '</span><a href="' + esc(i.url) + '"><strong>' + esc(i.title) + '</strong><small>' + esc(i.sub) + '</small></a><button type="button" class="tb-heart" data-fav="' + i.key + '" aria-label="' + esc(T.t('fav.toggle')) + '"><i class="bi bi-heart"></i></button></div></div>').join('') + '</div>'
      : '<p class="muted mb-0">' + esc(T.t('fav.empty')) + '</p>';
    T.refresh();
  }
  const all = () => { stats(); badges(); favs(); };
  $('#favTabs').addEventListener('click', (e) => { const b = e.target.closest('[data-tab]'); if (!b) return; tab = b.getAttribute('data-tab'); T.$$('#favTabs .tb-pill').forEach(x => x.classList.toggle('active', x === b)); favs(); });
  $('#btnReset').addEventListener('click', () => { if (confirm(T.t('profile.reset.confirm'))) { T.reset(); T.toast(T.t('profile.reset.done'), '🌱'); } });
  // keep a removed favorite visible until the tab is redrawn (click on the heart re-renders through taam:state)
  document.addEventListener('taam:state', all); document.addEventListener('taam:lang', all);
  all();
})();

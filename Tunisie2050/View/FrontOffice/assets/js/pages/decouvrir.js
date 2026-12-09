/* Discover the crops: grid, filters, detail modal, "Surprise me!" */
(function () {
  'use strict';
  const T = Taam, C = TAAM_CONTENT, B = TAAM, $ = T.$, esc = T.esc;
  const grid = $('#cropGrid'); let filter = 'all', q = '', last = null;
  const norm = (s) => String(s).toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
  const threat = (c) => (B.threats[c.fr.toLowerCase()] || []).filter(Boolean);
  const art = (c, big) => {
    const img = B.cropImg && B.cropImg[c.id];
    return '<div class="tb-crop-art ' + (big ? 'big' : '') + '" style="--c:' + c.color + '">' + (img ? '<img src="' + esc(img) + '" alt="' + esc(c[T.lang]) + '">' : '<span>' + c.emoji + '</span>') + '</div>';
  };
  const govName = (id) => { const n = C.govNames[id]; return n ? n[T.lang === 'ar' ? 2 : T.lang === 'en' ? 1 : 0] : id; };

  function render() {
    const list = C.crops.filter(c => {
      if (q && !norm([c.fr, c.en, c.ar].join(' ')).includes(q)) return false;
      if (filter === 'risk') return c.varieties.length > 0;
      if (filter === 'climate') return threat(c).length > 0;
      if (filter === 'fav') return T.fav.has('crop', c.id);
      return true;
    });
    $('#cropCount').textContent = list.length;
    grid.innerHTML = list.length ? list.map(c => {
      const th = threat(c).length;
      return '<div class="col-sm-6 col-xl-4"><article class="tb-crop" data-open="' + c.id + '" tabindex="0">' + art(c) +
        '<button type="button" class="tb-heart" data-fav="crop:' + c.id + '" aria-label="' + esc(T.t('fav.toggle')) + '"><i class="bi bi-heart"></i></button>' +
        '<h3>' + esc(c[T.lang]) + '</h3><div class="tb-pillrow">' +
        (c.varieties.length ? '<span class="badge-pill stress-eleve">' + esc(T.t('decouvrir.varRisk', { n: c.varieties.length })) + '</span>' : '') +
        (th ? '<span class="badge-pill stress-modere">' + esc(T.t('decouvrir.climateN', { n: th, y: B.year })) + '</span>' : '') +
        '</div><p>' + esc(T.pick(c.history).split('. ')[0].replace(/\.$/, '') + '.') + '</p></article></div>';
    }).join('') : '<div class="col-12"><p class="muted">' + esc(T.t('decouvrir.none')) + '</p></div>';
    T.refresh();
  }

  function openCrop(id, varId, fromSurprise) {
    const c = C.crops.find(x => x.id === id); if (!c) return;
    last = id; T.track('crop_open', { id });
    const th = threat(c), vars = C.varieties.filter(v => v.crop === id);
    const html = art(c, true) + '<div class="tb-dlg-body"><div class="d-flex align-items-start justify-content-between gap-2"><h2>' + esc(c[T.lang]) + '</h2>' +
      '<button type="button" class="tb-heart" data-fav="crop:' + id + '" aria-label="' + esc(T.t('fav.toggle')) + '"><i class="bi bi-heart"></i></button></div>' +
      '<p class="tb-sub">' + esc([c.fr, c.en, c.ar].filter(x => x !== c[T.lang]).join(' · ')) + '</p>' +
      '<h4>' + esc(T.t('decouvrir.history')) + '</h4><p>' + esc(T.pick(c.history)) + '</p>' +
      '<h4>' + esc(T.t('decouvrir.where')) + '</h4><div class="tb-pillrow">' + c.regions.map(r => '<a class="chip" href="' + esc(B.urls.carte + '#' + r) + '">' + esc(govName(r)) + '</a>').join('') + '</div>' +
      (th.length ? '<h4>' + esc(T.t('decouvrir.climate', { y: B.year })) + '</h4><div class="tb-pillrow">' + th.map(r => '<span class="chip">' + esc(T.tr(r)) + '</span>').join('') + '</div>' : '') +
      (vars.length ? '<h4>' + esc(T.t('decouvrir.atRisk')) + '</h4>' + vars.map(v => '<details class="tb-var" data-var="' + v.id + '"><summary>' + esc(v.name) + '</summary><p>' + esc(T.pick(v.note)) + '</p></details>').join('') : '') +
      (fromSurprise ? '<div class="mt-3"><button type="button" class="btn-dark-green" id="again"><i class="bi bi-stars"></i> ' + esc(T.t('decouvrir.again')) + '</button></div>' : '') + '</div>';
    const m = T.modal(html, 'tb-dialog-crop');
    T.refresh();
    m.el.addEventListener('toggle', (e) => { if (e.target.matches('details[data-var]') && e.target.open) T.track('variety_read', { id: e.target.getAttribute('data-var') }); }, true);
    if (varId) { const d = m.el.querySelector('details[data-var="' + varId + '"]'); if (d) { d.open = true; d.scrollIntoView({ block: 'center' }); } }
    const again = $('#again', m.el); if (again) again.addEventListener('click', () => { m.close(); setTimeout(surprise, 300); });
    m.onclose = () => { if (/^#[cv]-/.test(location.hash)) history.replaceState(null, '', location.pathname + location.search); };
  }

  function surprise() {
    const btn = $('#btnSurprise'); btn.classList.add('spin');
    let pool = C.crops.filter(c => c.id !== last); const c = pool[Math.floor(Math.random() * pool.length)];
    setTimeout(() => { btn.classList.remove('spin'); openCrop(c.id, null, true); }, 550);
  }

  function fromHash() {
    const m = location.hash.match(/^#([cv])-(\w+)$/); if (!m) return;
    if (m[1] === 'c') openCrop(m[2]);
    else { const v = C.varieties.find(x => x.id === m[2]); if (v) openCrop(v.crop, v.id); }
  }

  grid.addEventListener('click', (e) => { if (e.target.closest('[data-fav]')) return; const a = e.target.closest('[data-open]'); if (a) openCrop(a.getAttribute('data-open')); });
  grid.addEventListener('keydown', (e) => { if (e.key === 'Enter') { const a = e.target.closest('[data-open]'); if (a) openCrop(a.getAttribute('data-open')); } });
  $('#cropSearch').addEventListener('input', (e) => { q = norm(e.target.value.trim()); render(); });
  $('#cropFilters').addEventListener('click', (e) => { const b = e.target.closest('[data-filter]'); if (!b) return; filter = b.getAttribute('data-filter'); T.$$('#cropFilters .tb-pill').forEach(x => x.classList.toggle('active', x === b)); render(); });
  $('#btnSurprise').addEventListener('click', surprise);
  document.addEventListener('taam:lang', render);
  document.addEventListener('taam:state', () => { if (filter === 'fav') render(); });
  window.addEventListener('hashchange', fromHash);

  render(); fromHash();
  if (/[?&]surprise=1/.test(location.search)) setTimeout(surprise, 700);
})();

/* Interactive map of the 24 governorates */
(function () {
  'use strict';
  const T = Taam, C = TAAM_CONTENT, B = TAAM, $ = T.$, esc = T.esc;
  const map = L.map('govMap', { zoomControl: true, scrollWheelZoom: false, minZoom: 5 }).setView([34.0, 9.6], 6);
  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 12, attribution: '© OpenStreetMap' }).addTo(map);
  const layers = {}; let selected = null, feats = {};
  const nm = (p) => p['name_' + T.lang] || p.name_fr;
  const zoneColor = (p) => C.zones[p.region] || '#6fa38a';
  const base = (f) => ({ color: '#ffffff', weight: 1.2, fillColor: zoneColor(f.properties), fillOpacity: 0.6 });

  function legend() {
    $('#govLegend').innerHTML = Object.keys(C.zones).map(z => '<span><i style="background:' + C.zones[z] + '"></i>' + esc(T.t('zone.' + z)) + '</span>').join('');
  }

  function panel(id) {
    const p = feats[id], d = C.gov[id]; if (!p || !d) return;
    const dbRegion = (B.regions || []).find(r => r.nom.toLowerCase() === p.name_fr.toLowerCase());
    const others = ['fr', 'en', 'ar'].filter(l => l !== T.lang).map(l => p['name_' + l]).join(' · ');
    $('#govPanel').innerHTML =
      '<div class="d-flex justify-content-between align-items-start gap-2"><div><div class="eyebrow-s">' + esc(T.t('zone.' + p.region)) + '</div><h2 class="mb-0">' + esc(nm(p)) + '</h2><div class="tb-sub">' + esc(others) + '</div></div>' +
      '<button type="button" class="tb-heart" data-fav="gov:' + id + '" aria-label="' + esc(T.t('fav.toggle')) + '"><i class="bi bi-heart"></i></button></div>' +
      '<div class="tb-facts"><div><small>' + esc(T.t('carte.capital')) + '</small><strong>' + esc(p['capital_' + T.lang] || p.capital_fr) + '</strong></div>' +
      '<div><small>' + esc(T.t('carte.pop')) + '</small><strong>' + esc(T.num(p.population_2024 / 1000, 0)) + ' k</strong></div>' +
      '<div><small>' + esc(T.t('carte.area')) + '</small><strong>' + esc(T.num(p.area_km2, 0)) + ' km²</strong></div></div>' +
      '<h4>' + esc(T.t('carte.crops')) + '</h4><div class="tb-pillrow">' + d.crops.map(cid => { const c = C.crops.find(x => x.id === cid); return '<a class="chip" href="' + esc(B.urls.decouvrir + '#c-' + cid) + '">' + c.emoji + ' ' + esc(c[T.lang]) + '</a>'; }).join('') + '</div>' +
      '<h4>' + esc(T.t('carte.spec')) + '</h4><p>' + esc(T.pick(d.spec)) + '</p>' +
      '<h4>' + esc(T.t('carte.threatened')) + '</h4>' + (d.varieties.length ? '<div class="tb-pillrow">' + d.varieties.map(v => { const x = C.varieties.find(y => y.id === v); return '<a class="chip chip-risk" href="' + esc(B.urls.decouvrir + '#v-' + v) + '">' + esc(x.name) + '</a>'; }).join('') + '</div>' : '<p class="muted">' + esc(T.t('carte.noneListed')) + '</p>') +
      '<h4>' + esc(T.t('carte.trad')) + '</h4><p>' + esc(T.pick(d.trad)) + '</p>' +
      (dbRegion ? '<a class="btn-dark-green mt-2" href="' + esc(dbRegion.url) + '">' + esc(T.t('carte.proj')) + ' <i class="bi bi-arrow-right"></i></a>' : '');
    T.refresh();
  }

  function select(id, fly) {
    if (!layers[id]) return;
    if (selected && layers[selected]) layers[selected].setStyle(base(layers[selected].feature));
    selected = id; layers[id].setStyle({ weight: 3, color: '#1f3d2b', fillOpacity: 0.85 }); layers[id].bringToFront();
    panel(id); T.track('region_visit', { id: 'g' + id });
    if (fly) map.fitBounds(layers[id].getBounds(), { maxZoom: 8, padding: [20, 20] });
    if (location.hash !== '#' + id) history.replaceState(null, '', '#' + id);
  }

  legend();
  fetch(B.base + 'assets/data/tunisia-governorates.geojson').then(r => r.json()).then(gj => {
    gj.features.forEach(f => feats[f.properties.id] = f.properties);
    L.geoJSON(gj, {
      style: base,
      onEachFeature: (f, layer) => {
        layers[f.properties.id] = layer;
        layer.bindTooltip(nm(f.properties), { sticky: true, direction: 'top' });
        layer.on({ click: () => select(f.properties.id), mouseover: () => { if (selected !== f.properties.id) layer.setStyle({ fillOpacity: 0.85 }); }, mouseout: () => { if (selected !== f.properties.id) layer.setStyle(base(f)); } });
      },
    }).addTo(map);
    const h = location.hash.slice(1); if (layers[h]) select(h, true);
  });
  window.addEventListener('hashchange', () => { const h = location.hash.slice(1); if (layers[h] && h !== selected) select(h, true); });
  document.addEventListener('taam:lang', () => { legend(); Object.keys(layers).forEach(id => layers[id].setTooltipContent(nm(feats[id]))); if (selected) panel(selected); });
  setTimeout(() => map.invalidateSize(), 300);
})();

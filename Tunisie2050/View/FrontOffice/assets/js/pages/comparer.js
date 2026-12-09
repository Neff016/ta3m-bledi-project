/* Then · Now · 2050 comparison.
 * "Then" is NOT measured data: it is an illustrative estimate derived from the reference year (see THEN below). */
(function () {
  'use strict';
  const T = Taam, $ = T.$, esc = T.esc, D = window.COMPARE;
  if (!D || !D.series.length) return;
  const THEN = { dTemp: -0.9, rainFactor: 1.07 };   // ← adjust here when real historical data is available
  const sel = $('#cmpRegion'), range = $('#cmpRange');
  let chart = null, used = false, pref = Infinity;
  sel.innerHTML = D.series.map(s => '<option value="' + s.id + '"></option>').join('');
  const start = D.series.find(s => s.id === D.start); sel.value = (start || D.series[0]).id;
  const region = () => D.series.find(s => String(s.id) === String(sel.value));
  const names = () => Array.from(sel.options).forEach((o, i) => { o.textContent = T.tr(D.series[i].nom); });

  function steps(s) {
    const base = s.rows[0];
    const then = { key: 'then', label: T.t('cmp.then'), temp: base.temp + THEN.dTemp, pluie: Math.round(base.pluie * THEN.rainFactor), stress: null, cultures: [], est: true };
    return [then].concat(s.rows.map((r, i) => Object.assign({ key: i === 0 ? 'now' : 'y' + r.annee, label: i === 0 ? T.t('cmp.now') + ' · ' + r.annee : String(r.annee) }, r)));
  }
  function col(p, ref, kind) {
    const dT = ref ? p.temp - ref.temp : null, dR = ref && ref.pluie ? (p.pluie - ref.pluie) / ref.pluie * 100 : null;
    const sg = (n, d) => (n >= 0 ? '+' : '−') + T.num(Math.abs(n), d);
    return '<div class="col-md-4"><section class="panel cmp-col cmp-' + kind + '"><div class="eyebrow-s">' + esc(T.t('cmp.' + kind)) + '</div><h2>' + esc(p.label) + (p.est ? ' <span class="badge-pill stress-modere">' + esc(T.t('cmp.estimate')) + '</span>' : '') + '</h2>' +
      '<div class="cmp-big"><i class="bi bi-thermometer-half"></i> ' + T.num(p.temp) + ' °C' + (dT != null ? ' <small class="' + (dT > 0 ? 'up' : 'down') + '">' + sg(dT, 1) + ' °C</small>' : '') + '</div>' +
      '<div class="cmp-big"><i class="bi bi-cloud-rain"></i> ' + T.num(p.pluie, 0) + ' mm' + (dR != null ? ' <small class="' + (dR < 0 ? 'up' : 'down') + '">' + sg(dR, 0) + ' %</small>' : '') + '</div>' +
      '<div class="mb-2"><small class="muted">' + esc(T.t('ville.stress')) + '</small><div>' + (p.stress ? '<span class="badge-pill ' + stressCls(p.stress) + '">' + esc(T.tr(p.stress)) + '</span>' : '<span class="muted">—</span>') + '</div></div>' +
      '<small class="muted">' + esc(T.t('nav.cultures')) + '</small><div class="tb-pillrow">' + (p.est ? '<span class="muted small">' + esc(T.t('cmp.noData')) + '</span>' : p.cultures.length ? p.cultures.map(c => '<span class="chip">' + esc(T.tr(c)) + '</span>').join('') : '<span class="muted small">' + esc(T.t('ville.nocrop')) + '</span>') + '</div></section></div>';
  }
  const stressCls = (s) => ({ 'Faible': 'stress-faible', 'Modéré': 'stress-modere', 'Élevé': 'stress-eleve', 'Critique': 'stress-critique' }[s] || '');

  function draw() {
    const s = region(), st = steps(s), now = st[1], future = st.slice(2), idx = Math.max(0, Math.min(pref, future.length - 1)), pick = future[idx] || now;
    range.max = Math.max(future.length - 1, 0); range.value = idx; range.disabled = future.length < 2;
    $('#cmpCols').innerHTML = col(st[0], now, 'then') + col(now, null, 'now') + col(pick, now, 'future');
    $('#cmpYearLabel').textContent = pick.label;
    $('#cmpTicks').innerHTML = future.map(p => '<span>' + esc(p.label) + '</span>').join('');
    if (window.Chart) {
      const cfg = { labels: st.map(p => p.key === 'then' ? T.t('cmp.then') : String(p.annee)), t: st.map(p => +p.temp.toFixed(2)), r: st.map(p => p.pluie) };
      if (chart) chart.destroy();
      chart = new Chart($('#cmpChart'), { data: { labels: cfg.labels, datasets: [
        { type: 'bar', label: T.t('ville.rainfall') + ' (mm)', data: cfg.r, yAxisID: 'y1', backgroundColor: 'rgba(95,174,124,.35)', borderRadius: 6 },
        { type: 'line', label: T.t('ville.temp') + ' (°C)', data: cfg.t, yAxisID: 'y', borderColor: '#d96c3b', backgroundColor: '#d96c3b', tension: .3, pointRadius: 4 }] },
        options: { responsive: true, interaction: { mode: 'index', intersect: false }, scales: { y: { position: 'left', title: { display: true, text: '°C' } }, y1: { position: 'right', grid: { drawOnChartArea: false }, title: { display: true, text: 'mm' } } } } });
    }
  }
  function touched() { if (!used) { used = true; Taam.track('compare_used'); } }
  sel.addEventListener('change', () => { touched(); pref = Infinity; draw(); });
  range.addEventListener('input', () => { touched(); pref = parseInt(range.value, 10) || 0; draw(); });
  document.addEventListener('taam:lang', () => { names(); draw(); });
  document.addEventListener('taam:theme', draw);
  names(); draw();
})();

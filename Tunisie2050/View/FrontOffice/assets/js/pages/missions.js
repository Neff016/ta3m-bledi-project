/* Daily missions page + plantation tip form */
(function () {
  'use strict';
  const T = Taam, B = TAAM, $ = T.$, esc = T.esc;
  function render() {
    const ms = T.missionsToday();
    $('#missionList').innerHTML = ms.map(m => {
      const href = B.urls[m.link.split('#')[0]] + (m.link.includes('#') ? '#' + m.link.split('#')[1] : '');
      return '<div class="tb-mission ' + (m.done ? 'done' : '') + '"><div class="tb-mission-i"><i class="bi ' + (m.done ? 'bi-check-lg' : m.icon) + '"></i></div>' +
        '<div class="flex-grow-1"><strong>' + esc(m.title) + '</strong><div class="muted small">' + esc(m.desc) + '</div></div>' +
        '<span class="tb-pts">+' + m.pts + '</span>' + (m.done ? '<span class="tb-done-l">' + esc(T.t('missions.done')) + '</span>' : '<a class="btn-ghost btn-sm" href="' + esc(href) + '">' + esc(T.t('missions.go')) + '</a>') + '</div>';
    }).join('');
    const mine = T.state().tips || [];
  }
  const form = $('#tipForm'), msg = $('#tipMsg');
  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    const text = $('#tipText').value.trim();
    if (text.length < 10) { msg.textContent = T.t('fb.tooShort'); msg.className = 'small text-danger'; return; }
    msg.textContent = T.t('common.loading'); msg.className = 'muted small';
    const fd = new FormData(form); fd.append('type', 'astuce'); fd.append('message', text);
    try {
      const r = await T.sendFeedback(fd);
      if (r.ok) { $('#tipText').value = ''; msg.textContent = T.t('tip.thanks'); msg.className = 'small text-success'; T.state().tips.push({ ts: Date.now(), text }); T.track('tip_shared'); }
      else { msg.textContent = r.status === 429 ? T.t('fb.rate') : T.t('fb.err'); msg.className = 'small text-danger'; }
    } catch (err) { msg.textContent = T.t('fb.err'); msg.className = 'small text-danger'; }
  });
  document.addEventListener('taam:state', render); document.addEventListener('taam:lang', render);
  render();
  if (location.hash === '#tipPanel') $('#tipPanel').scrollIntoView({ behavior: 'smooth' });
})();

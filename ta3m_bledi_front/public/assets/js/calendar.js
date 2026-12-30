/* Calendrier des ateliers — Front Office + Back Office */
(() => {
  const root = document.getElementById('calendar');
  const dataEl = document.getElementById('calendarData');
  if (!root || !dataEl) return;

  let events = [];
  try { events = JSON.parse(dataEl.textContent || '[]'); } catch (e) { events = []; }

  const mode = root.dataset.mode || 'front';          // front | back
  const viewer = root.dataset.viewer || 'guest';      // guest | user | admin
  const loginUrl = root.dataset.loginUrl || 'index.php?page=login';
  const addUrl = root.dataset.addUrl || '';
  const editUrl = root.dataset.editUrl || '';

  const MONTHS = ['Janvier','Février','Mars','Avril','Mai','Juin','Juillet','Août','Septembre','Octobre','Novembre','Décembre'];
  const DAYS = ['Lun','Mar','Mer','Jeu','Ven','Sam','Dim'];

  const grid = root.querySelector('.cal-grid');
  const title = root.querySelector('.cal-title');
  const details = document.querySelector('.cal-details'); // panneau situé à côté de #calendar
  const registerForm = document.getElementById('calRegisterForm');

  const pad = n => String(n).padStart(2, '0');
  const iso = (y, m, d) => `${y}-${pad(m + 1)}-${pad(d)}`;
  const frDate = s => { const [y, m, d] = s.split('-'); return `${d}/${m}/${y}`; };

  const byDate = {};
  const categoryFilter = document.getElementById('calendarCategory');
  const statusFilter = document.getElementById('calendarStatus');
  [...new Set(events.map(ev => ev.category).filter(Boolean))].sort().forEach(category => {
    const option = document.createElement('option'); option.value = category; option.textContent = category; categoryFilter?.appendChild(option);
  });
  function applyFilters() {
    Object.keys(byDate).forEach(key => delete byDate[key]);
    events.filter(ev => (!categoryFilter?.value || ev.category === categoryFilter.value))
      .filter(ev => {
        const state = statusFilter?.value || '';
        if (state === 'available') return ev.status === 'active' && Number(ev.places_left) > 0;
        if (state === 'full') return Number(ev.places_left) <= 0;
        return !state || ev.status === state;
      }).forEach(ev => { (byDate[ev.date] = byDate[ev.date] || []).push(ev); });
  }
  applyFilters();

  const now = new Date();
  const todayIso = iso(now.getFullYear(), now.getMonth(), now.getDate());

  // Mois de départ : prochain atelier à venir, sinon mois courant.
  const upcoming = events.map(e => e.date).filter(d => d >= todayIso).sort()[0];
  let cur = upcoming ? new Date(+upcoming.slice(0, 4), +upcoming.slice(5, 7) - 1, 1)
                     : new Date(now.getFullYear(), now.getMonth(), 1);
  let selected = null;

  function el(tag, cls, text) {
    const n = document.createElement(tag);
    if (cls) n.className = cls;
    if (text !== undefined) n.textContent = text;
    return n;
  }

  function eventClass(ev) {
    if (ev.status === 'draft' || ev.status === 'cancelled') return 'cal-event draft';
    if (ev.registered) return 'cal-event registered';
    if (ev.places_left <= 0) return 'cal-event full';
    return 'cal-event';
  }

  function render() {
    const y = cur.getFullYear(), m = cur.getMonth();
    title.textContent = `${MONTHS[m]} ${y}`;
    grid.innerHTML = '';
    DAYS.forEach(d => grid.appendChild(el('div', 'cal-dow', d)));

    const offset = (new Date(y, m, 1).getDay() + 6) % 7; // semaine commençant le lundi
    const total = new Date(y, m + 1, 0).getDate();
    for (let i = 0; i < offset; i++) grid.appendChild(el('div', 'cal-cell empty-cell'));

    for (let d = 1; d <= total; d++) {
      const key = iso(y, m, d);
      const cell = el('button', 'cal-cell');
      cell.type = 'button';
      if (key === todayIso) cell.classList.add('today');
      if (key === selected) cell.classList.add('selected');
      cell.appendChild(el('span', 'cal-num', String(d)));
      (byDate[key] || []).slice(0, 2).forEach(ev => {
        cell.appendChild(el('span', eventClass(ev), `${ev.time ? ev.time.slice(0, 5) + ' ' : ''}${ev.icon} ${ev.title}`));
      });
      const extra = (byDate[key] || []).length - 2;
      if (extra > 0) cell.appendChild(el('span', 'cal-more', `+${extra} autre${extra > 1 ? 's' : ''}`));
      cell.addEventListener('click', () => { selected = key; render(); showDay(key); });
      grid.appendChild(cell);
    }
  }

  function actionFor(ev) {
    const box = el('div', 'cal-actions');
    if (mode === 'back') {
      const edit = el('a', 'btn', 'Modifier');
      edit.href = `${editUrl}${editUrl.includes('?') ? '&' : '?'}edit=${ev.id}`;
      box.appendChild(edit);
      return box;
    }
    if (viewer === 'user') {
      if (ev.registered) box.appendChild(el('span', 'badge ok', '✓ Déjà inscrit'));
      else if (ev.places_left <= 0) box.appendChild(el('span', 'badge ko', 'Complet'));
      else if (registerForm) {
        const b = el('button', 'btn', "S'inscrire");
        b.type = 'button';
        b.addEventListener('click', () => {
          registerForm.querySelector('[name="workshop_id"]').value = ev.id;
          registerForm.submit();
        });
        box.appendChild(b);
      }
    } else if (viewer === 'guest') {
      const a = el('a', 'btn', 'Se connecter pour s’inscrire');
      a.href = `${loginUrl}${loginUrl.includes('?') ? '&' : '?'}workshop_id=${ev.id}`;
      box.appendChild(a);
    }
    return box;
  }

  function showDay(key) {
    details.innerHTML = '';
    details.appendChild(el('h3', '', `Ateliers du ${frDate(key)}`));
    const list = byDate[key] || [];
    if (!list.length) details.appendChild(el('p', 'cal-none', 'Aucun atelier ce jour-là.'));
    list.forEach(ev => {
      const item = el('div', 'cal-item');
      item.appendChild(el('div', 'cal-item-icon', ev.icon));
      const body = el('div', 'cal-item-body');
      const head = el('strong', '', ev.title);
      body.appendChild(head);
      body.appendChild(el('span', 'tag', ev.category));
      if (ev.status === 'draft') body.appendChild(el('span', 'tag tag-draft', 'Brouillon'));
      body.appendChild(el('p', '', ev.description));
      body.appendChild(el('small', '', `${ev.time ? ev.time.slice(0, 5) + ' · ' : ''}${ev.duration ? ev.duration + ' min · ' : ''}${ev.location} · ${Math.max(0, ev.places_left)}/${ev.capacity} places disponibles${ev.trainer ? ' · Formateur : ' + ev.trainer : ''}`));
      body.appendChild(actionFor(ev));
      item.appendChild(body);
      details.appendChild(item);
    });
    if (mode === 'back' && addUrl) {
      const add = el('a', 'btn btn-outline', '+ Ajouter un atelier à cette date');
      add.href = `${addUrl}${addUrl.includes('?') ? '&' : '?'}date=${key}`;
      details.appendChild(add);
    }
  }

  function showMonthSummary() {
    const y = cur.getFullYear(), m = cur.getMonth();
    const prefix = `${y}-${pad(m + 1)}-`;
    const list = events.filter(e => e.date.startsWith(prefix)).sort((a, b) => a.date.localeCompare(b.date));
    details.innerHTML = '';
    details.appendChild(el('h3', '', `Ateliers de ${MONTHS[m]} ${y}`));
    if (!list.length) { details.appendChild(el('p', 'cal-none', 'Aucun atelier ce mois-ci.')); return; }
    list.forEach(ev => {
      const row = el('button', 'cal-row');
      row.type = 'button';
      row.appendChild(el('span', 'cal-row-date', frDate(ev.date).slice(0, 5)));
      row.appendChild(el('span', 'cal-row-title', `${ev.icon} ${ev.title}`));
      row.addEventListener('click', () => { selected = ev.date; render(); showDay(ev.date); });
      details.appendChild(row);
    });
  }

  function go(delta) {
    cur = new Date(cur.getFullYear(), cur.getMonth() + delta, 1);
    selected = null;
    render();
    showMonthSummary();
  }

  root.querySelector('[data-cal="prev"]').addEventListener('click', () => go(-1));
  root.querySelector('[data-cal="next"]').addEventListener('click', () => go(1));
  root.querySelector('[data-cal="today"]').addEventListener('click', () => {
    cur = new Date(now.getFullYear(), now.getMonth(), 1);
    selected = null; render(); showMonthSummary();
  });

  categoryFilter?.addEventListener('change', () => { applyFilters(); render(); showMonthSummary(); });
  statusFilter?.addEventListener('change', () => { applyFilters(); render(); showMonthSummary(); });

  render();
  showMonthSummary();
})();

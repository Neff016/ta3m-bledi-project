(() => {
  const menuToggle = document.querySelector('.sidebar-toggle');
  menuToggle?.addEventListener('click', () => document.querySelector('.admin-sidebar')?.classList.toggle('open'));
  const dashboardData = document.getElementById('dashboardData');
  if (dashboardData && window.Chart) {
    const data = JSON.parse(dashboardData.textContent || '{}');
    const palette = ['#315d4b', '#4f8065', '#7eaa83', '#a9c7a9', '#d2e2d2', '#c79b55', '#7297a0', '#ad6a5e'];
    const line = document.getElementById('monthlyChart');
    if (line) new Chart(line, {type: 'line', data: {labels: (data.months || []).map(x => x.label), datasets: [{label: 'Inscriptions', data: (data.months || []).map(x => x.value), borderColor: '#4f8065', backgroundColor: 'rgba(79,128,101,.12)', pointBackgroundColor: '#315d4b', fill: true, lineTension: .25}]}, options: {responsive: true, maintainAspectRatio: false, legend: {display: false}, scales: {yAxes: [{ticks: {beginAtZero: true, precision: 0}}]}}});
    const pie = document.getElementById('categoryChart');
    if (pie) new Chart(pie, {type: 'doughnut', data: {labels: (data.categories || []).map(x => x.label), datasets: [{data: (data.categories || []).map(x => Number(x.value)), backgroundColor: palette}]}, options: {responsive: true, maintainAspectRatio: false, legend: {position: 'bottom'}}});
    const bars = document.getElementById('workshopChart');
    if (bars) new Chart(bars, {type: 'horizontalBar', data: {labels: (data.workshops || []).map(x => x.label), datasets: [{label: 'Inscriptions confirmées', data: (data.workshops || []).map(x => Number(x.value)), backgroundColor: '#7eaa83'}]}, options: {responsive: true, maintainAspectRatio: false, legend: {display: false}, scales: {xAxes: [{ticks: {beginAtZero: true, precision: 0}}]}}});
  }
  const search = document.getElementById('search');
  const category = document.getElementById('category');
  const cards = [...document.querySelectorAll('.workshop-card')];
  const noResults = document.getElementById('noResults');

  function filterCards() {
    if (!search || !category) return;
    const q = search.value.trim().toLocaleLowerCase('fr');
    const cat = category.value;
    let visible = 0;
    cards.forEach(card => {
      const matches = (card.dataset.title.includes(q) || card.dataset.description.includes(q))
        && (!cat || card.dataset.category === cat);
      card.hidden = !matches;
      if (matches) visible++;
    });
    if (noResults) noResults.hidden = visible !== 0;
  }

  search?.addEventListener('input', filterCards);
  category?.addEventListener('change', filterCards);

  const recommendBtn = document.getElementById('recommendBtn');
  recommendBtn?.addEventListener('click', () => {
    const interest = document.getElementById('interest')?.value || '';
    const match = cards.find(card => card.dataset.category === interest);
    const result = document.getElementById('aiResult');
    if (!result) return;
    result.style.display = 'block';
    result.textContent = match
      ? `Suggestion : ${match.querySelector('h3')?.textContent}. ${match.querySelector('.card-body p')?.textContent || ''}`
      : 'Aucun atelier disponible dans cette catégorie pour le moment.';
  });

  document.querySelectorAll('.edit-workshop').forEach(button => {
    button.addEventListener('click', () => {
      const form = document.querySelector('.admin-form');
      if (!form) return;
      const fields = {
        id: button.dataset.id,
        title: button.dataset.title,
        category: button.dataset.category,
        description: button.dataset.description,
        workshop_date: button.dataset.date,
        start_time: button.dataset.startTime,
        duration: button.dataset.duration,
        location: button.dataset.location,
        trainer: button.dataset.trainer,
        capacity: button.dataset.capacity,
        current_image: button.dataset.image,
        icon: button.dataset.icon,
        status: button.dataset.status
      };
      Object.entries(fields).forEach(([name, value]) => {
        const input = form.querySelector(`[name="${name}"]`);
        if (input) input.value = value;
      });
      form.scrollIntoView({ behavior: 'smooth', block: 'center' });
    });
  });

  // Depuis le calendrier Back Office : pré-remplir la date (?date=) ou ouvrir un atelier (?edit=)
  const params = new URLSearchParams(window.location.search);
  const form = document.querySelector('.admin-form');
  if (form && params.get('date') && /^\d{4}-\d{2}-\d{2}$/.test(params.get('date'))) {
    const dateInput = form.querySelector('[name="workshop_date"]');
    if (dateInput) dateInput.value = params.get('date');
    form.scrollIntoView({ behavior: 'smooth', block: 'center' });
  }
  if (params.get('edit')) {
    const btn = document.querySelector(`.edit-workshop[data-id="${CSS.escape(params.get('edit'))}"]`);
    btn?.click();
  }

})();

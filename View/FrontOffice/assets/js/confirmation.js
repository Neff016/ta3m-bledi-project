/*
 * Demande de confirmation avant d'envoyer un formulaire : <form data-confirm="Texte de la question ?">
 * (évite les onsubmit="confirm('…')" écrits dans le HTML)
 */
document.addEventListener('submit', function (e) {
  const form = e.target;
  if (form.dataset && form.dataset.confirm && !window.confirm(form.dataset.confirm)) {
    e.preventDefault();
  }
}, true);

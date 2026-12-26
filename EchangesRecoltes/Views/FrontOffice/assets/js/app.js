// Racines de Demain – Front Office : confirmations + contrôle de saisie côté client
document.addEventListener('DOMContentLoaded', function () {
    // Textes traduits, transmis par le layout (clés « js.* » des fichiers lang/*.php)
    var textes = JSON.parse(document.getElementById('i18n').textContent);
    var t = function (cle, valeurs) {
        return (textes[cle] || cle).replace(/:([a-z]+)/g, function (tout, nom) {
            return valeurs && nom in valeurs ? valeurs[nom] : tout;
        });
    };

    // Sélecteur de langue : se ferme au clic à côté ou avec Échap
    var langSwitch = document.querySelector('.lang-switch');
    if (langSwitch) {
        document.addEventListener('click', function (ev) {
            if (!langSwitch.contains(ev.target)) { langSwitch.open = false; }
        });
        document.addEventListener('keydown', function (ev) {
            if (ev.key === 'Escape') { langSwitch.open = false; }
        });
    }

    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (ev) {
            if (!window.confirm(form.dataset.confirm)) { ev.preventDefault(); }
        });
    });

    ['annonce-form', 'proposition-form', 'message-form'].forEach(function (id) {
        var form = document.getElementById(id);
        if (!form) { return; }

        form.addEventListener('submit', function (ev) {
            var valid = true;
            form.querySelectorAll('.error.js').forEach(function (n) { n.remove(); });

            form.querySelectorAll('input, textarea, select').forEach(function (field) {
                if (field.type === 'file' || field.type === 'hidden') { return; }
                var value = field.value.trim();
                var label = field.dataset.label || t('field');
                var message = '';

                if (field.required && value === '') {
                    message = t('required', { label: label });
                } else if (value !== '' && field.minLength > 0 && value.length < field.minLength) {
                    message = t('min', { label: label, min: field.minLength });
                } else if (field.maxLength > 0 && value.length > field.maxLength) {
                    message = t('max', { label: label, max: field.maxLength });
                } else if (field.type === 'number' && value !== '' && (Number(value) <= 0 || Number(value) > Number(field.max || Infinity))) {
                    message = t('range', { label: label, max: field.max });
                }

                if (message) {
                    valid = false;
                    var small = document.createElement('small');
                    small.className = 'error js';
                    small.textContent = message;
                    field.insertAdjacentElement('afterend', small);
                }
            });

            if (!valid) { ev.preventDefault(); }
        });
    });

    // Carte : changer de ville sans recharger la page
    var frame = document.getElementById('map-frame');
    if (frame) {
        var places = document.querySelectorAll('.map-place');
        var annoncesLink = document.getElementById('map-annonces');
        var lieuName = document.getElementById('map-lieu');

        places.forEach(function (link) {
            link.addEventListener('click', function (ev) {
                // Ctrl, Cmd, Maj ou clic molette : lien normal
                if (ev.ctrlKey || ev.metaKey || ev.shiftKey || ev.button !== 0) { return; }
                var embed = link.dataset.embed || '';
                if (embed.indexOf('https://maps.google.com/') !== 0) { return; } // seulement Google Maps
                ev.preventDefault();

                frame.src = embed;
                frame.title = t('map_title', { place: link.dataset.lieu });

                places.forEach(function (other) {
                    other.classList.remove('active');
                    other.removeAttribute('aria-current');
                });
                link.classList.add('active');
                link.setAttribute('aria-current', 'true');

                if (annoncesLink) { annoncesLink.href = link.dataset.annonces; }
                if (lieuName) { lieuName.textContent = link.dataset.lieu; }   // textContent : jamais de HTML
                history.replaceState(null, '', link.href);                     // l'URL garde la ville choisie
                document.querySelectorAll('.lang-menu a').forEach(function (a) {
                    a.href = link.href + '&lang=' + a.lang;                    // et le changement de langue aussi
                });
            });
        });
    }

    // ---- Cloche : badge mis à jour toutes les 30 s si l'onglet est visible
    var badge = document.querySelector('[data-notif-badge]');
    var bell = badge ? badge.closest('a') : null;
    if (badge && bell && bell.dataset.countUrl) {
        var timer = null;

        var afficher = function (n) {
            badge.textContent = n > 99 ? '99+' : String(n);   // jamais d'innerHTML
            badge.hidden = n === 0;                            // rien de non lu
            bell.setAttribute('aria-label', t('notifications', { n: n }));
        };

        var arreter = function () {
            if (timer !== null) { clearInterval(timer); timer = null; }
            document.removeEventListener('visibilitychange', surVisibilite);
        };

        var rafraichir = function () {
            if (document.visibilityState !== 'visible') { return; }   // onglet caché
            fetch(bell.dataset.countUrl, { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
                .then(function (r) {
                    if (r.status === 401) { arreter(); return null; }   // déconnecté
                    return r.ok ? r.json() : null;
                })
                .then(function (data) {
                    if (data && typeof data.nonLues === 'number') { afficher(data.nonLues); }
                })
                .catch(function () { /* réseau coupé : nouvel essai au prochain tour */ });
        };

        var surVisibilite = function () { rafraichir(); };   // mise à jour au retour sur l'onglet

        timer = setInterval(rafraichir, 30000);
        document.addEventListener('visibilitychange', surVisibilite);
    }
});

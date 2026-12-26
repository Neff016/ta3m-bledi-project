// Racines de Demain – Back Office
document.addEventListener('DOMContentLoaded', function () {
    // ---- Menus déroulants (langue, compte) : se ferment au clic à côté ou avec Échap
    var dropdowns = document.querySelectorAll('.lang-switch, .user-menu');
    document.addEventListener('click', function (ev) {
        dropdowns.forEach(function (d) { if (!d.contains(ev.target)) { d.open = false; } });
    });

    // ---- Menu mobile : tiroir, page bloquée derrière
    var root = document.documentElement;
    var sidebar = document.getElementById('sidebar');
    var page = document.querySelector('.main');
    var menuBtn = document.querySelector('[data-menu-open]');
    var small = window.matchMedia('(max-width: 900px)');
    function toggleMenu(open) {
        sidebar.classList.toggle('open', open);
        root.classList.toggle('menu-open', open);
        page.inert = open;
        menuBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
        if (open) { sidebar.querySelector('.sidebar-close').focus(); } else { menuBtn.focus(); }
    }
    function closeMenu() { if (sidebar.classList.contains('open')) { toggleMenu(false); } }
    menuBtn.addEventListener('click', function () { toggleMenu(true); });
    document.querySelectorAll('[data-menu-close], .sidebar a').forEach(function (b) {
        b.addEventListener('click', closeMenu);
    });
    small.addEventListener('change', closeMenu);   // fenêtre agrandie ou téléphone tourné

    // ---- Menu réduit aux icônes (grand écran), choix mémorisé
    var navBtn = document.querySelector('[data-nav-toggle]');
    function isMini() { return root.classList.contains('nav-mini') && !small.matches; }
    function labelNav() {
        var mini = root.classList.contains('nav-mini');
        var text = mini ? navBtn.dataset.expand : navBtn.dataset.collapse;
        navBtn.setAttribute('aria-expanded', mini ? 'false' : 'true');
        navBtn.setAttribute('aria-label', text);
        navBtn.dataset.tip = text;
    }
    navBtn.addEventListener('click', function () {
        var mini = root.classList.toggle('nav-mini');
        try { localStorage.setItem('adminNav', mini ? 'mini' : 'full'); } catch (e) { /* stockage bloqué */ }
        labelNav();
        hideTip();
    });
    labelNav();

    // Infobulles du menu réduit, à la souris et au clavier
    var tip = document.createElement('div');
    tip.className = 'nav-tip';
    tip.hidden = true;
    tip.setAttribute('aria-hidden', 'true');
    document.body.appendChild(tip);
    function hideTip() { tip.hidden = true; }
    function showTip(ev) {
        if (!isMini()) { return; }
        var box = ev.currentTarget.getBoundingClientRect();
        tip.textContent = ev.currentTarget.dataset.tip;
        tip.hidden = false;
        tip.style.top = Math.max(4, box.top + (box.height - tip.offsetHeight) / 2) + 'px';
        // largeur finale lue dans le CSS : juste aussi pendant l'animation et en arabe
        tip.style.insetInlineStart = 'calc(' + getComputedStyle(sidebar).getPropertyValue('--nav') + ' + 6px)';
    }
    sidebar.querySelectorAll('[data-tip]').forEach(function (el) {
        el.addEventListener('mouseenter', showTip);
        el.addEventListener('mouseleave', hideTip);
        el.addEventListener('focus', showTip);
        el.addEventListener('blur', hideTip);
    });
    sidebar.querySelector('nav').addEventListener('scroll', hideTip);

    document.addEventListener('keydown', function (ev) {
        if (ev.key !== 'Escape') { return; }
        dropdowns.forEach(function (d) {
            if (d.open) { d.open = false; d.querySelector('summary').focus(); }
        });
        hideTip();
        closeMenu();
    });

    // ---- Messages : un succès disparaît après 5 s, sauf survol ou focus
    document.querySelectorAll('.toast').forEach(function (toast) {
        var timer = null;
        function close() {
            toast.classList.add('leaving');
            setTimeout(function () { toast.remove(); }, 250);
        }
        function start() { timer = setTimeout(close, 5000); }
        function stop() { clearTimeout(timer); }
        toast.querySelector('[data-toast-close]').addEventListener('click', close);
        if (toast.classList.contains('toast-success')) {
            start();
            toast.addEventListener('mouseenter', stop);
            toast.addEventListener('mouseleave', start);
            toast.addEventListener('focusin', stop);
            toast.addEventListener('focusout', start);
        }
    });

    // ---- Filtres : lignes par page appliquées dès le changement
    document.querySelectorAll('[data-autosubmit]').forEach(function (select) {
        select.addEventListener('change', function () { select.form.requestSubmit(); });
    });

    // ---- Actions groupées
    var bulk = document.getElementById('bulk');
    var boxes = document.querySelectorAll('input[name="ids[]"]');
    function checked() { return document.querySelectorAll('input[name="ids[]"]:checked').length; }
    // Remplace {n} et {status} dans un texte déjà traduit par PHP
    function fillBulk(text) {
        if (!bulk) { return text; }
        var status = bulk.elements.statut;
        return text.replace('{n}', checked()).replace('{status}', function () {
            return status.options[status.selectedIndex].text;
        });
    }
    if (bulk) {
        var all = bulk.querySelector('[data-check-all]');
        var count = bulk.querySelector('[data-bulk-count]');
        var refresh = function () {
            var n = checked();
            all.checked = n === boxes.length;
            all.indeterminate = n > 0 && n < boxes.length;
            count.textContent = fillBulk(count.dataset.bulkCount);
            bulk.querySelectorAll('button').forEach(function (b) { b.disabled = n === 0; });
        };
        all.addEventListener('change', function () {
            boxes.forEach(function (b) { b.checked = all.checked; });
            refresh();
        });
        boxes.forEach(function (b) { b.addEventListener('change', refresh); });
        window.addEventListener('pageshow', refresh);   // retour arrière : le navigateur garde les cases cochées
        refresh();
    }

    // ---- Confirmation : le formulaire (ou le bouton cliqué) porte « data-confirm »
    var modal = document.getElementById('confirm');
    var okBtn = modal.querySelector('[data-confirm-ok]');
    var pending = null;   // formulaire et bouton en attente de réponse

    document.addEventListener('submit', function (ev) {
        var form = ev.target;
        var button = ev.submitter;
        var source = button && button.dataset.confirm ? button : form;
        if (!source.dataset.confirm || form.dataset.confirmed === '1') { return; }
        ev.preventDefault();

        pending = { form: form, button: button };
        modal.querySelector('[data-confirm-text]').textContent = fillBulk(source.dataset.confirm);
        // Suppression en rouge, autres actions en vert.
        var danger = !button || button.classList.contains('btn-danger');
        modal.querySelector('[data-confirm-warning]').hidden = !danger;
        modal.classList.toggle('modal-danger', danger);
        okBtn.className = danger ? 'btn btn-danger' : 'btn';
        okBtn.textContent = button ? button.textContent.trim() : okBtn.textContent;
        modal.showModal();
    });
    okBtn.addEventListener('click', function () {
        var p = pending;
        modal.close();
        p.form.dataset.confirmed = '1';
        p.form.requestSubmit(p.button);   // garde le nom et la valeur du bouton cliqué
        delete p.form.dataset.confirmed;
    });
    modal.querySelector('[data-confirm-cancel]').addEventListener('click', function () { modal.close(); });
    modal.addEventListener('click', function (ev) {
        if (ev.target === modal) { modal.close(); }   // clic sur le fond
    });
});

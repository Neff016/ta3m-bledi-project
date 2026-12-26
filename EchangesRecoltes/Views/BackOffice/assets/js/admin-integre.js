// Échanges de récoltes – Back Office dans le Back Office Taam Bledi (SB Admin) : sans le menu du module
document.addEventListener('DOMContentLoaded', function () {
    // ---- Menus déroulants (langue, compte) : se ferment au clic à côté ou avec Échap
    var dropdowns = document.querySelectorAll('.lang-switch, .user-menu');
    document.addEventListener('click', function (ev) {
        dropdowns.forEach(function (d) { if (!d.contains(ev.target)) { d.open = false; } });
    });

    document.addEventListener('keydown', function (ev) {
        if (ev.key !== 'Escape') { return; }
        dropdowns.forEach(function (d) { if (d.open) { d.open = false; } });
    });

    // ---- Messages : un succès disparaît après 5 s, sauf survol ou focus
    document.querySelectorAll('.er-toast').forEach(function (toast) {
        var timer = null;
        function close() {
            toast.classList.add('leaving');
            setTimeout(function () { toast.remove(); }, 250);
        }
        function start() { timer = setTimeout(close, 5000); }
        function stop() { clearTimeout(timer); }
        toast.querySelector('[data-toast-close]').addEventListener('click', close);
        if (toast.classList.contains('er-toast-success')) {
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
        var source = button && button.dataset.erConfirm ? button : form;
        if (!source.dataset.erConfirm || form.dataset.confirmed === '1') { return; }
        ev.preventDefault();

        pending = { form: form, button: button };
        modal.querySelector('[data-confirm-text]').textContent = fillBulk(source.dataset.erConfirm);
        // Suppression en rouge, autres actions en vert.
        var danger = !button || button.classList.contains('btn-danger');
        modal.querySelector('[data-confirm-warning]').hidden = !danger;
        modal.classList.toggle('er-modal-danger', danger);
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

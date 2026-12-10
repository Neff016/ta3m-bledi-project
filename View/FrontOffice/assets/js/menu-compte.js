/*
 * Menu du compte sur les pages .html (même rendu que partials/menuCompte.php)
 *  - non connecté : lien « Connexion » (déjà dans la page)
 *  - connecté     : prénom + Mon profil, Mes badges, Centre de sécurité, Déconnexion
 */
// Dossier View/FrontOffice/ (calculé depuis ce fichier) : marche aussi depuis index.php à la racine (module Plantation)
const MENU_COMPTE_BASE = (document.currentScript ? document.currentScript.src : '').replace(/assets\/js\/menu-compte\.js.*$/, '');
document.addEventListener('DOMContentLoaded', function () {
  'use strict';
  const BASE = MENU_COMPTE_BASE;
  const li = document.getElementById('menuCompte');
  if (!li || !window.fetch) return;

  fetch(BASE + 'etatSession.php', { credentials: 'same-origin', cache: 'no-store' })
    .then(function (r) { return r.ok ? r.json() : { connecte: false }; })
    .then(function (etat) {
      if (!etat.connecte) return;
      const lien = document.createElement('a');
      lien.href = '#';
      const avatar = document.createElement('span');
      avatar.className = 'ub-menu-avatar';
      avatar.textContent = (etat.prenom || '?').charAt(0).toUpperCase();
      // styles en ligne : les pages .html ne chargent pas utilisateurs.css
      avatar.style.cssText = 'display:inline-flex;align-items:center;justify-content:center;width:28px;height:28px;'
        + 'border-radius:50%;background:#2f5d45;color:#fff;font-size:.8rem;font-weight:700;margin-inline-end:6px';
      const nom = document.createElement('span');         // avatar + prénom dans un seul bloc (menu mobile)
      nom.style.cssText = 'display:inline-flex;align-items:center';
      nom.append(avatar, document.createTextNode(etat.prenom));   // texte : pas d'injection HTML
      const fleche = document.createElement('i');
      fleche.className = 'bi bi-chevron-down toggle-dropdown';
      lien.append(nom, ' ', fleche);

      const sousMenu = document.createElement('ul');
      const liens = [['profil.php', 'Mon profil'], ['mesBadges.php', 'Mes badges']];
      if (etat.admin) liens.push(['../BackOffice/listeUtilisateurs.php', 'Back Office']);
      liens.push(['deconnexion.php', 'Déconnexion']);
      liens.forEach(function (l) {
        const item = document.createElement('li');
        const a = document.createElement('a');
        a.href = BASE + l[0];
        a.textContent = l[1];
        item.appendChild(a);
        sousMenu.appendChild(item);
      });

      li.className = 'dropdown';
      li.replaceChildren(lien, sousMenu);

      // Ouverture du sous-menu sur mobile (comme main.js pour les autres menus)
      fleche.addEventListener('click', function (e) {
        e.preventDefault();
        lien.classList.toggle('active');
        sousMenu.classList.toggle('dropdown-active');
        e.stopImmediatePropagation();
      });
    })
    .catch(function () { /* hors ligne : on garde « Connexion » */ });
});

/*
 * Confort d'utilisation du module « Santé des plantes » (déclaration, liste, suivi).
 * Tout est une amélioration : sans JavaScript, le formulaire s'affiche en entier et fonctionne.
 * La validation reste faite par validation.js ET par le serveur (PHP).
 * Fichier externe : la CSP interdit le JavaScript écrit dans la page.
 */
(function () {
  'use strict';

  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };

  // ---------------------------------------------------------- 1. Assistant en étapes
  function assistant(form) {
    var panels = $$('.wz-panel', form);
    if (panels.length < 2) return;
    var tetes = $$('.assistant-tete button', form);
    var barre = $('.wz-barre i', form);
    var courant = 0;

    form.classList.add('wz-on');
    panels[panels.length - 1].classList.add('dernier');

    function erreurEtape(i) {
      var p = panels[i], msgs = [];
      $$('input, select, textarea', p).forEach(function (c) {
        if (!c.name || c.type === 'radio' || c.type === 'checkbox' || c.type === 'hidden') return;
        if (c.offsetParent === null) return;
        if (!c.checkValidity()) {
          var l = c.id ? $('label[for="' + c.id + '"]', p) : null;
          msgs.push((l ? l.textContent.trim().replace(/\s*\(.*\)\s*$/, '') : c.name) + ' : ' + c.validationMessage);
        }
      });
      if (i === 0) {
        if (!$('input[name="plante"]:checked', p)) msgs.unshift('Choisis ta plante.');
        var autre = $('#p-autre', p), champ = $('#autre', p);
        if (autre && autre.checked && champ && (champ.value.trim().length < 2)) msgs.push('Indique le nom de ta plante (2 à 60 caractères).');
      }
      return msgs;
    }

    function montrerErreurs(i, msgs) {
      var p = panels[i], ancien = $('.js-etape-err', p);
      if (ancien) ancien.remove();
      if (!msgs.length) return;
      var b = document.createElement('div');
      b.className = 'msg msg-err js-etape-err';
      b.setAttribute('role', 'alert');
      b.style.gridColumn = '1 / -1';
      msgs.forEach(function (t) { var d = document.createElement('div'); d.textContent = t; b.appendChild(d); });
      var nav = $('.wz-nav', p);
      p.insertBefore(b, nav);
    }

    function aller(i, force) {
      if (i < 0 || i >= panels.length) return;
      if (!force && i > courant) {                       // on ne saute pas une étape incomplète
        for (var k = courant; k < i; k++) {
          var e = erreurEtape(k);
          if (e.length) { aller(k, true); montrerErreurs(k, e); return; }
        }
      }
      courant = i;
      panels.forEach(function (p, k) { p.classList.toggle('on', k === i); });
      tetes.forEach(function (t, k) { t.classList.toggle('on', k === i); t.classList.toggle('ok', k < i); });
      if (barre) barre.style.width = Math.round((i + 1) * 100 / panels.length) + '%';
      var top = form.getBoundingClientRect().top + window.pageYOffset - 90;
      if (window.pageYOffset > top) window.scrollTo({ top: top, behavior: 'smooth' });
    }

    form.addEventListener('click', function (e) {
      var b = e.target.closest ? e.target.closest('[data-go], .suite, .prec') : null;
      if (!b || !form.contains(b)) return;
      if (b.hasAttribute('data-go')) { e.preventDefault(); aller(parseInt(b.getAttribute('data-go'), 10)); return; }
      e.preventDefault();
      aller(courant + (b.classList.contains('suite') ? 1 : -1));
    });

    // Si validation.js bloque l'envoi : on ramène l'utilisateur à la première étape fautive
    form.addEventListener('submit', function (e) {
      if (!e.defaultPrevented) return;
      for (var k = 0; k < panels.length; k++) {
        if (erreurEtape(k).length) { aller(k, true); return; }
      }
    });

    // Entrée dans un champ : étape suivante au lieu d'envoyer le formulaire trop tôt
    form.addEventListener('keydown', function (e) {
      if (e.key === 'Enter' && courant < panels.length - 1 && e.target.tagName === 'INPUT' && e.target.type !== 'submit') {
        e.preventDefault();
        aller(courant + 1);
      }
    });

    // Une erreur serveur (retour du formulaire) : on repart de l'étape 1 avec tout visible si besoin
    aller(0, true);
  }

  // ---------------------------------------------------------- 2. Recherche dans la liste des plantes
  function rechercheChoix() {
    var champ = $('#filtre-plante');
    if (!champ) return;
    champ.addEventListener('input', function () {
      var q = champ.value.trim().toLowerCase();
      $$('.plantes-choix .p-card').forEach(function (c) {
        var t = c.textContent.toLowerCase();
        var checked = $('input:checked', c);
        c.classList.toggle('cache', q !== '' && t.indexOf(q) === -1 && !checked);
      });
    });
  }

  // ---------------------------------------------------------- 3. Zone de dépôt de photo
  function depotPhoto() {
    $$('.depot').forEach(function (z) {
      var input = $('input[type="file"]', z), img = $('.apercu', z), nom = $('.nom-fichier', z);
      if (!input) return;
      function maj() {
        var f = input.files && input.files[0];
        if (!f) { z.classList.remove('a-photo'); if (nom) nom.textContent = ''; return; }
        if (nom) nom.textContent = f.name + ' (' + (f.size / 1024 / 1024).toFixed(2).replace('.', ',') + ' Mo)';
        if (img && f.type.indexOf('image/') === 0 && window.URL) {
          if (img.getAttribute('data-url')) URL.revokeObjectURL(img.getAttribute('data-url'));
          var u = URL.createObjectURL(f);
          img.setAttribute('data-url', u);
          img.src = u;
          z.classList.add('a-photo');
        }
      }
      input.addEventListener('change', maj);
      ['dragenter', 'dragover'].forEach(function (ev) { z.addEventListener(ev, function () { z.classList.add('survol'); }); });
      ['dragleave', 'drop'].forEach(function (ev) { z.addEventListener(ev, function () { z.classList.remove('survol'); }); });
    });
  }

  // ---------------------------------------------------------- 4. Filtres de la liste (cartes)
  function filtres() {
    var barre = $('.filtres');
    if (!barre) return;
    function appliquer(f) {
      $$('button[data-filtre]', barre).forEach(function (x) { x.classList.toggle('on', x.getAttribute('data-filtre') === f); });
      $$('.s-kpi[data-kpi]').forEach(function (k) { k.classList.toggle('on', f !== 'tous' && k.getAttribute('data-kpi') === f); });
      var n = 0;
      $$('.pl').forEach(function (c) {
        var ok = f === 'tous' || (f === 'urgent' ? c.hasAttribute('data-urgent') : c.getAttribute('data-statut') === f);
        c.hidden = !ok;
        if (ok) n++;
      });
      var v = $('#aucun-filtre');
      if (v) v.hidden = n !== 0;
    }
    barre.addEventListener('click', function (e) {
      var b = e.target.closest ? e.target.closest('button[data-filtre]') : null;
      if (!b) return;
      appliquer(b.getAttribute('data-filtre'));
    });
    // Les 4 chiffres du haut sont des raccourcis vers ces filtres
    $$('.s-kpi[data-kpi]').forEach(function (k) {
      k.addEventListener('click', function (e) {
        e.preventDefault();
        var f = k.getAttribute('data-kpi');
        appliquer(k.classList.contains('on') ? 'tous' : f);
        var l = document.getElementById('liste');
        if (l && l.scrollIntoView) l.scrollIntoView({ behavior: 'smooth', block: 'start' });
      });
    });
  }

  // ---------------------------------------------------------- 5. Confirmation avant suppression
  function confirmations() {
    document.addEventListener('submit', function (e) {
      var m = e.target && e.target.getAttribute ? e.target.getAttribute('data-confirm') : null;
      if (m && !window.confirm(m)) e.preventDefault();
    });
    document.addEventListener('change', function (e) {   // « Modifier » : un clic sur une photo de maladie enregistre le choix
      var r = e.target;
      if (r && r.name === 'maladie_slug' && r.type === 'radio' && r.form) {
        if (r.form.requestSubmit) r.form.requestSubmit(); else r.form.submit();
      }
    });
    document.addEventListener('click', function (e) {   // liens avec confirmation (ex. « Changer de maladie »)
      var a = e.target && e.target.closest ? e.target.closest('a[data-confirm]') : null;
      if (a && !window.confirm(a.getAttribute('data-confirm'))) e.preventDefault();
    });
  }

  // ---------------------------------------------------------- 6. Suivi : mise en avant de la plante ciblée
  function cible() {
    var h = (location.hash || '').replace('#', '');
    if (!h) return;
    var c = document.getElementById(h);
    if (c && c.classList.contains('suivi-carte')) c.classList.add('cible');
  }

  document.addEventListener('DOMContentLoaded', function () {
    $$('form.form-assistant').forEach(assistant);
    rechercheChoix();
    depotPhoto();
    filtres();
    confirmations();
    cible();
  });
})();

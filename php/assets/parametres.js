/* Page Paramètres : onglets, aperçu en direct, barre « modifications non enregistrées ».
   (Fichier externe : la CSP du site interdit le JavaScript inline.) */
(function () {
  'use strict';
  var d = document.documentElement;
  var form = document.getElementById('form-prefs');
  var bar = document.getElementById('barre-enreg');

  function store(k, v) { try { localStorage.setItem(k, v); } catch (e) { /* stockage indisponible */ } }
  if (form) {   // ce qui est enregistré en base devient le thème du navigateur
    store('tc_theme', form.dataset.theme);
    store('tc_taille', form.dataset.taille);
    store('tc_accent', form.dataset.accent);
    if (window.tcApplyAccent) { window.tcApplyAccent(form.dataset.accent); }
  }

  /* --- Onglets --- */
  var tabs = Array.prototype.slice.call(document.querySelectorAll('.pm-nav a'));
  var panels = Array.prototype.slice.call(document.querySelectorAll('[data-panel]'));
  function show(name) {
    if (!tabs.some(function (a) { return a.dataset.tab === name; })) { name = 'compte'; }
    tabs.forEach(function (a) { a.classList.toggle('actif', a.dataset.tab === name); });
    panels.forEach(function (p) { p.hidden = p.dataset.panel !== name; });
  }
  window.addEventListener('hashchange', function () { show(location.hash.slice(1)); });
  show(location.hash.slice(1) || 'compte');
  var err = document.querySelector('.msg-err[data-tab]');
  if (err && !location.hash) { show(err.dataset.tab); }

  if (!form) { return; }

  /* --- Aperçu en direct du thème, de la taille et de la couleur --- */
  function preview() {
    var t = form.elements.theme.value;
    if (t === 'auto') { t = window.matchMedia && matchMedia('(prefers-color-scheme: dark)').matches ? 'sombre' : 'clair'; }
    d.setAttribute('data-theme', t);
    d.setAttribute('data-taille', form.elements.taille.value);
    d.setAttribute('data-accent', form.elements.accent.value);
    if (window.tcApplyAccent) { window.tcApplyAccent(form.elements.accent.value); }
  }

  /* --- Barre d'enregistrement : visible dès qu'on modifie quelque chose --- */
  function dirty() { if (bar) { bar.hidden = false; } }
  form.addEventListener('change', function (e) {
    if (['theme', 'taille', 'accent'].indexOf(e.target.name) > -1) { preview(); }
    dirty();
  });
  form.addEventListener('input', dirty);
  if (err && err.dataset.tab !== 'donnees' && err.dataset.tab !== 'compte') { dirty(); }   // erreur de validation : on garde la barre sous la main

  document.getElementById('btn-reset').addEventListener('click', function () {
    var v = { theme: 'clair', taille: 'normal', accent: 'vert', langue: 'fr', canal: 'app', rappel_heure: '08:00',
              region: '', exploitation: '', unite_temp: 'C', unite_surface: 'm2', profil_public: '1' };
    Object.keys(v).forEach(function (k) { form.elements[k].value = v[k]; });
    ['notif_rappel', 'notif_guerison', 'notif_admin'].forEach(function (k) { form.elements[k].checked = true; });
    Array.prototype.forEach.call(form.querySelectorAll('input[name="cultures[]"]'), function (c) { c.checked = false; });
    preview();
  });

  /* --- Confirmation avant suppression du compte --- */
  Array.prototype.forEach.call(document.querySelectorAll('form[data-confirm]'), function (f) {
    f.addEventListener('submit', function (e) { if (!window.confirm(f.dataset.confirm)) { e.preventDefault(); } });
  });
})();

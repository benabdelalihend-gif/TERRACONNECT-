/*
 * Validation côté navigateur (confort de l'utilisateur).
 * IMPORTANT : le serveur (PHP) revalide TOUJOURS tout : ce fichier ne remplace pas la validation PHP.
 * S'applique aux formulaires portant l'attribut data-validate.
 */
(function () {
  'use strict';

  function aujourdhui() {
    var d = new Date();
    return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
  }

  function ecartJours(a, b) { // b - a en jours
    return Math.round((new Date(b) - new Date(a)) / 86400000);
  }

  function libelle(champ) {
    var l = champ.id ? document.querySelector('label[for="' + champ.id + '"]') : null;
    return l ? l.textContent.trim().replace(/\s*\(.*\)\s*$/, '') : (champ.name || 'Champ');
  }

  function verifier(form) {
    var erreurs = [];

    // 1) Contraintes HTML (required, minlength, maxlength, min, max, pattern, type...)
    Array.prototype.forEach.call(form.elements, function (champ) {
      if (!champ.name || champ.type === 'hidden' || champ.type === 'submit' || champ.type === 'radio' || champ.type === 'checkbox') return;
      if (champ.id === 'jours' && champ.value !== '' && parseInt(champ.value, 10) < 1) {
        erreurs.push(libelle(champ) + ' : il faut au moins 1 jour de maladie.');
      } else if (!champ.checkValidity()) {
        erreurs.push(libelle(champ) + ' : ' + champ.validationMessage);
      }
    });

    // 2) Groupe de boutons radio « plante »
    if (form.querySelector('input[name="plante"]') && !form.querySelector('input[name="plante"]:checked')) {
      erreurs.push('Choisis ta plante.');
    }
    var autre = form.querySelector('#p-autre');
    var champAutre = form.querySelector('#autre');
    if (autre && autre.checked && champAutre) {
      var n = champAutre.value.trim().length;
      if (n < 2 || n > 60) erreurs.push('Indique le nom de ta plante (2 à 60 caractères).');
    }

    // 3) Cases à cocher : au moins N cochées
    Array.prototype.forEach.call(form.querySelectorAll('fieldset[data-min-checked]'), function (fs) {
      var min = parseInt(fs.getAttribute('data-min-checked'), 10) || 1;
      if (fs.querySelectorAll('input[type="checkbox"]:checked').length < min) erreurs.push(fs.getAttribute('data-msg') || 'Coche au moins une case.');
    });

    // 4) Règles métiers sur les dates (R1, R2, R3)
    var plantation = form.querySelector('#plantation');
    var date = form.querySelector('#date');
    var jours = form.querySelector('#jours');
    if (plantation && date && plantation.value && date.value) {
      if (plantation.value > date.value) erreurs.push('La date de plantation ne peut pas être après la date de déclaration.');
      if (date.value > aujourdhui()) erreurs.push('La date de déclaration ne peut pas être dans le futur.');
      if (jours && jours.value !== '' && plantation.value <= date.value) {
        var age = ecartJours(plantation.value, date.value);
        if (parseInt(jours.value, 10) > age) erreurs.push('« Malade depuis » (' + jours.value + ' jours) dépasse l\u2019âge de la plante (' + age + ' jours).');
      }
    }

    // 5) Photo : taille et type
    var photo = form.querySelector('#photo');
    if (photo && photo.files && photo.files[0]) {
      var f = photo.files[0];
      if (f.size > 3 * 1024 * 1024) erreurs.push('La photo dépasse 3 Mo.');
      if (['image/jpeg', 'image/png', 'image/webp'].indexOf(f.type) === -1) erreurs.push('La photo doit être au format JPG, PNG ou WEBP.');
    }
    return erreurs;
  }

  Array.prototype.forEach.call(document.querySelectorAll('form[data-validate]'), function (form) {
    form.addEventListener('submit', function (e) {
      var ancien = form.querySelector('.js-erreurs');
      if (ancien) ancien.remove();
      var erreurs = verifier(form);
      if (erreurs.length === 0) return;
      e.preventDefault();
      var boite = document.createElement('div');
      boite.className = 'msg msg-err js-erreurs';
      boite.setAttribute('role', 'alert');
      boite.style.gridColumn = '1 / -1';
      erreurs.forEach(function (t) {
        var d = document.createElement('div');
        d.textContent = t; // textContent : pas d'injection HTML
        boite.appendChild(d);
      });
      form.insertBefore(boite, form.firstChild);
      boite.scrollIntoView({ behavior: 'smooth', block: 'center' });
    });
  });
})();

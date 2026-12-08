/* Confort connexion / inscription : afficher le mot de passe, force du mot de passe, confirmation. Fichier externe (CSP). */
(function () {
  'use strict';
  function ready(f) { if (document.readyState !== 'loading') f(); else document.addEventListener('DOMContentLoaded', f); }

  ready(function () {
    // 1. Bouton « afficher / masquer »
    Array.prototype.slice.call(document.querySelectorAll('.champ')).forEach(function (c) {
      var i = c.querySelector('input[type="password"]');
      if (!i) return;
      var b = document.createElement('button');
      b.type = 'button'; b.className = 'voir-mdp';
      b.setAttribute('aria-label', 'Afficher le mot de passe');
      b.innerHTML = '<i class="fa-regular fa-eye"></i>';
      b.addEventListener('click', function () {
        var vu = i.type === 'text';
        i.type = vu ? 'password' : 'text';
        b.setAttribute('aria-label', vu ? 'Afficher le mot de passe' : 'Masquer le mot de passe');
        b.firstChild.className = vu ? 'fa-regular fa-eye' : 'fa-regular fa-eye-slash';
      });
      c.appendChild(b);
    });

    // 2. Inscription : force + confirmation
    var mdp = document.getElementById('i-mdp'), conf = document.getElementById('i-mdp2');
    if (mdp) {
      var f = document.createElement('div');
      f.className = 'force-mdp';
      f.innerHTML = '<div class="barre"><i></i></div><small></small>';
      mdp.closest('.form-group').appendChild(f);
      var barre = f.querySelector('i'), txt = f.querySelector('small');
      var niveaux = [['#c0392b', 'Trop court', 15], ['#d9822b', 'Faible', 35], ['#e0c43a', 'Moyen', 60], ['#5fa043', 'Bon', 82], ['#2e8b57', 'Excellent', 100]];
      mdp.addEventListener('input', function () {
        var v = mdp.value, s = 0;
        f.classList.toggle('on', v.length > 0);
        if (v.length >= 8) s++;
        if (v.length >= 12) s++;
        if (/[a-z]/.test(v) && /[A-Z]/.test(v)) s++;
        if (/\d/.test(v)) s++;
        if (/[^A-Za-z0-9]/.test(v)) s++;
        var n = v.length < 8 ? 0 : Math.min(4, Math.max(1, s - 1));
        barre.style.width = niveaux[n][2] + '%'; barre.style.background = niveaux[n][0]; txt.textContent = niveaux[n][1];
        verif();
      });
    }
    if (conf) {
      var h = document.createElement('div');
      h.className = 'indice-mdp';
      conf.closest('.form-group').appendChild(h);
      conf.addEventListener('input', verif);
      window.__verifMdp = verif;
      function verif() {
        if (!conf || !h) return;
        var a = mdp ? mdp.value : '', b = conf.value;
        h.classList.toggle('on', b.length > 0);
        var ok = a === b;
        h.classList.toggle('ok', ok); h.classList.toggle('ko', !ok);
        h.textContent = ok ? 'Les mots de passe correspondent.' : 'Les mots de passe ne correspondent pas.';
      }
    }
    function verif() { if (window.__verifMdp) window.__verifMdp(); }
  });
})();

/* TerraConnect - accueil : apparition au défilement, compteurs, mot qui change, mini-diagnostic, simulateur de guérison. */
(function () {
  'use strict';
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
  var reduit = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  document.documentElement.classList.add('js');

  function observer(el, cb, seuil) {
    if (!('IntersectionObserver' in window)) { cb(el); return; }
    var o = new IntersectionObserver(function (es) {
      es.forEach(function (e) { if (e.isIntersecting) { cb(e.target); o.unobserve(e.target); } });
    }, { threshold: seuil || 0.2 });
    o.observe(el);
  }

  document.addEventListener('DOMContentLoaded', function () {
    // 1. Barre de progression + bouton « retour en haut »
    var barre = document.createElement('div'); barre.className = 'progression-page'; document.body.appendChild(barre);
    var haut = document.createElement('button'); haut.className = 'haut-page'; haut.type = 'button'; haut.setAttribute('aria-label', 'Retour en haut');
    haut.innerHTML = '<i class="fa-solid fa-arrow-up"></i>'; document.body.appendChild(haut);
    haut.addEventListener('click', function () { window.scrollTo({ top: 0, behavior: reduit ? 'auto' : 'smooth' }); });
    function defile() {
      var h = document.documentElement, max = h.scrollHeight - h.clientHeight;
      barre.style.width = (max > 0 ? Math.min(100, window.pageYOffset * 100 / max) : 0) + '%';
      haut.classList.toggle('on', window.pageYOffset > 600);
    }
    window.addEventListener('scroll', defile, { passive: true }); defile();

    // 2. Apparition au défilement
    $$('.bande > h2, .bande > .sur-titre, .serv, .mal-l, .avis, .apropos > div, .demo-diag > div, .guerison, .etape-l').forEach(function (el, i) {
      el.classList.add('reveal'); if (i % 3 === 1) el.classList.add('d1'); if (i % 3 === 2) el.classList.add('d2');
      observer(el, function (t) { t.classList.add('vu'); }, 0.15);
    });

    // 3. Compteurs animés
    $$('.chiffres b').forEach(function (b) {
      var m = b.textContent.match(/^(\d+)(.*)$/);
      if (!m) return;
      var cible = parseInt(m[1], 10), suite = m[2];
      observer(b, function () {
        if (reduit) return;
        var t0 = null;
        function pas(t) {
          if (t0 === null) t0 = t;
          var p = Math.min(1, (t - t0) / 1600), e = 1 - Math.pow(1 - p, 3);
          b.textContent = Math.round(cible * e) + suite;
          if (p < 1) requestAnimationFrame(pas);
        }
        requestAnimationFrame(pas);
      }, 0.5);
    });

    // 4. Mot qui change dans le héros
    var mot = $('.rotatif');
    if (mot && !reduit) {
      var mots = ['ton olivier', 'ta tomate', 'ta vigne', 'ton citronnier', 'ton palmier', 'ton potager'], i = 0, j = 0, eff = false;
      (function tape() {
        var w = mots[i], d = 110;
        if (!eff) { j++; mot.textContent = w.slice(0, j); if (j === w.length) { eff = true; d = 1500; } }
        else { j--; mot.textContent = w.slice(0, j); d = 55; if (j === 0) { eff = false; i = (i + 1) % mots.length; d = 300; } }
        setTimeout(tape, d);
      })();
    }

    // 5. Mini-diagnostic interactif
    var catalogue = {
      jaunes: { nom: 'Mildiou', img: 'images/mildiou.jpg', txt: 'Taches jaunes puis brunes sur les feuilles, surtout par temps humide.', conseil: 'Retire les feuilles atteintes et évite d\'arroser le feuillage.' },
      brunes: { nom: 'Alternariose', img: 'images/alternariose.jpg', txt: 'Taches brunes avec des cercles concentriques sur les feuilles.', conseil: 'Supprime les feuilles touchées et aère bien les plants.' },
      blanche: { nom: 'Oïdium', img: 'images/oidium.jpg', txt: 'Une poudre blanche, comme de la farine, couvre les feuilles.', conseil: 'Aère, évite l\'excès d\'azote et traite dès les premiers signes.' },
      orange: { nom: 'Rouille', img: 'images/rouille.jpg', txt: 'Petites pustules orange ou brunes sous les feuilles.', conseil: 'Ramasse les feuilles tombées et évite l\'humidité sur le feuillage.' },
      insectes: { nom: 'Pucerons', img: 'images/pucerons.jpg', txt: 'Petits insectes regroupés qui aspirent la sève des jeunes pousses.', conseil: 'Un jet d\'eau ou du savon noir dilué peut suffire au début.' },
      fletri: { nom: 'Flétrissement', img: 'images/fletrissement.jpg', txt: 'La plante se fane malgré un arrosage suffisant.', conseil: 'Vérifie le pied et les racines, et isole la plante si besoin.' },
      mosaique: { nom: 'Mosaïque', img: 'images/mosaique.jpg', txt: 'Feuilles marbrées de vert clair et foncé, parfois déformées.', conseil: 'Maladie virale : isole la plante et désinfecte tes outils.' }
    };
    var chips = $$('.symp-chips button'), vide = $('.res-vide'), carte = $('.res-carte');
    chips.forEach(function (b) {
      b.addEventListener('click', function () {
        var d = catalogue[b.getAttribute('data-s')];
        if (!d) return;
        chips.forEach(function (x) { x.classList.toggle('on', x === b); x.setAttribute('aria-pressed', x === b ? 'true' : 'false'); });
        $('img', carte).src = d.img; $('img', carte).alt = d.nom;
        $('h4', carte).textContent = d.nom; $('.txt', carte).textContent = d.txt; $('.conseil-s span', carte).textContent = d.conseil;
        vide.hidden = true; carte.classList.remove('on'); void carte.offsetWidth; carte.classList.add('on');
      });
    });

    // 6. « Comment ça marche » : la ligne se remplit
    var et = $('.etapes-l');
    if (et) observer(et, function () { et.classList.add('go'); et.style.setProperty('--avance', '1'); }, 0.4);

    // 7. Simulateur de guérison
    var r = $('#jour-range');
    if (r) {
      var feuilles = $$('.guerison .feuille'), tige = $('.guerison .tige'), fruit = $('.guerison .fruit');
      var tag = $('.etat-tag'), jourB = $('#jour-val'), msg = $('#etat-msg');
      var c0 = [168, 134, 58], c1 = [190, 184, 70], c2 = [79, 160, 67];
      function mix(a, b, t) { return a.map(function (v, k) { return Math.round(v + (b[k] - v) * t); }); }
      function rgb(c) { return 'rgb(' + c.join(',') + ')'; }
      function maj() {
        var d = parseInt(r.value, 10), t = (d - 1) / 13;
        var col = t < .5 ? mix(c0, c1, t * 2) : mix(c1, c2, (t - .5) * 2);
        var aff = 1 - t;                                   // 1 = très affaissée, 0 = droite
        feuilles.forEach(function (f, k) {
          var sens = f.getAttribute('data-sens') === 'g' ? -1 : 1;
          f.style.fill = rgb(col);
          f.style.transform = 'rotate(' + (sens * (10 + 42 * aff)) + 'deg)';
          f.style.transformOrigin = f.getAttribute('data-o');
        });
        tige.style.stroke = rgb(mix([120, 100, 50], [60, 130, 70], t));
        tige.style.transform = 'rotate(' + (aff * 9) + 'deg)'; tige.style.transformOrigin = '100px 168px';
        fruit.style.opacity = t > .7 ? (t - .7) / .3 : 0; fruit.style.transform = 'scale(' + (0.4 + 0.6 * t) + ')';
        jourB.textContent = d; r.style.setProperty('--p', ((d - 1) * 100 / 13) + '%');
        var e = d <= 3 ? ['fa-triangle-exclamation', 'Plante affaiblie', 'Les premiers jours sont décisifs : traite et observe.', '#fbe3e0', '#a32a2a']
              : d <= 7 ? ['fa-hourglass-half', 'État stable', 'Le traitement agit : l\'état ne s\'aggrave plus.', '#fdf3cf', '#8a6a00']
              : d <= 12 ? ['fa-arrow-trend-up', 'Elle s\'améliore', 'De nouvelles feuilles saines apparaissent.', '#dcf1d3', '#2d6a2d']
              : ['fa-heart-pulse', 'Guérie !', 'Bravo, ta plante est sauvée.', '#2e8b57', '#fff'];
        tag.innerHTML = '<i class="fa-solid ' + e[0] + '"></i> ' + e[1]; tag.style.background = e[3]; tag.style.color = e[4]; msg.textContent = e[2];
      }
      r.addEventListener('input', maj); maj();
      var auto = $('#jour-auto'), timer = null;
      if (auto) auto.addEventListener('click', function () {
        if (timer) { clearInterval(timer); timer = null; auto.innerHTML = '<i class="fa-solid fa-play"></i> Lancer l\'animation'; return; }
        r.value = 1; maj(); auto.innerHTML = '<i class="fa-solid fa-pause"></i> Pause';
        timer = setInterval(function () {
          var v = parseInt(r.value, 10) + 1;
          if (v > 14) { clearInterval(timer); timer = null; auto.innerHTML = '<i class="fa-solid fa-rotate-right"></i> Rejouer'; return; }
          r.value = v; maj();
        }, 450);
      });
    }
  });
})();

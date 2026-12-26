/* Menu déroulant du profil (barre du haut) */
(function () {
  var btn = document.getElementById('profilBtn');
  var liste = document.getElementById('profilListe');
  if (!btn || !liste) return;
  function ouvrir(v) {
    liste.hidden = !v;
    btn.setAttribute('aria-expanded', v ? 'true' : 'false');
    btn.parentNode.classList.toggle('ouvert', v);
  }
  btn.addEventListener('click', function (e) { e.stopPropagation(); ouvrir(liste.hidden); });
  document.addEventListener('click', function (e) { if (!liste.hidden && !liste.contains(e.target)) ouvrir(false); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !liste.hidden) { ouvrir(false); btn.focus(); } });
})();

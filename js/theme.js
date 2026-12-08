/* Applique tout de suite le thème / la taille / la couleur choisis (évite le flash au chargement).
   Les valeurs viennent de localStorage, rempli par la page Paramètres. Fichier externe : la CSP interdit le JS inline. */
(function () {
  var d = document.documentElement;
  function get(k, v) { try { return localStorage.getItem(k) || v; } catch (e) { return v; } }
  var t = get('tc_theme', 'clair');
  if (t === 'auto') { t = window.matchMedia && matchMedia('(prefers-color-scheme: dark)').matches ? 'sombre' : 'clair'; }
  d.setAttribute('data-theme', t);
  d.setAttribute('data-taille', get('tc_taille', 'normal'));
  d.setAttribute('data-accent', get('tc_accent', 'vert'));
})();

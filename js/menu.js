/* Menu latéral unique (identique à php/views/partials/front_top.php) pour les pages statiques
   (conseils, naissances, diagnostic, déchets). Une seule liste à modifier ici.
   Utilisation : <aside class="sidebar" data-actif="conseils"></aside><script src="../js/menu.js"></script> */
(function () {
  var aside = document.querySelector('aside.sidebar[data-actif]');
  if (!aside) { return; }
  var actif = aside.getAttribute('data-actif');
  var items = [
    ['accueil',     '../index.html',                    'fa-house',          'Accueil'],
    ['plantes',     '../php/index.php?action=plantes',  'fa-virus',          'Déclarer une plante malade'],
    ['suivi',       '../php/index.php?action=suivi',    'fa-calendar-check', 'Suivi du traitement'],
    ['plantations', '../plantations/plantations.php',   'fa-seedling',       'Plantations'],
    ['suiviagri',   '../plantations/suivi.php',         'fa-chart-line',     'Suivi agricole'],
    ['meteo',       '../php/meteo.php',                 'fa-cloud-sun',      'Météo agricole'],
    ['conseils',    '../frontoffice/conseils.php',     'fa-lightbulb',      'Conseils'],
    ['dechets',     '../frontoffice/dechets.php',       'fa-recycle',        'Déchets'],
    ['naissances',  '../frontoffice/naissances.php',   'fa-paw',            'Naissances'],
    ['profil',      '../php/index.php?action=profil',   'fa-user',           'Mon profil'],
    ['parametres',  '../php/index.php?action=parametres', 'fa-gear',         'Paramètres']
  ];
  var nav = items.map(function (i) {
    return '<a class="lien' + (i[0] === actif ? ' actif' : '') + '" href="' + i[1] + '"><i class="fa-solid ' + i[2] + '"></i> ' + i[3] + '</a>';
  }).join('');
  aside.innerHTML =
    '<a class="logo" href="../php/index.php?action=plantes"><img src="../logo.png" alt="Logo TerraConnect"><span>TerraConnect</span></a>' +
    '<nav>' + nav + '</nav>' +
    '<div class="deconnexion"><a class="lien" href="../php/index.php?action=logout"><i class="fa-solid fa-right-from-bracket"></i> Déconnexion</a></div>';
})();

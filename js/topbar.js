/* Barre du haut commune : cloche (notifications) et enveloppe (messages) dynamiques.
   Utilisation : <a data-tb="notif" ...><i ...></i><b hidden></b></a>  et  <a data-tb="msg" ...>...</a>
   + <script src="../js/topbar.js" defer></script>. Les données viennent de php/index.php?action=api_notifications.
   Sans connexion (401) ou sans JavaScript, les liens restent de simples liens. Aucun HTML n'est injecté
   depuis les données : tout passe par textContent. */
(function () {
  'use strict';
  var script = document.querySelector('script[src*="topbar.js"]');
  if (!script) { return; }
  var API = new URL('../php/index.php', script.src).href;
  var INTERVALLE = 60000;
  var boutons = Array.prototype.slice.call(document.querySelectorAll('a[data-tb]'));
  if (!boutons.length) { return; }

  var etat = null;       // dernière réponse de l'API
  var ouvert = null;     // panneau ouvert

  // ---------- style (injecté une fois ; variables du thème avec valeurs de secours)
  var st = document.createElement('style');
  st.textContent =
    '.tb-wrap{position:relative;display:inline-block}' +
    '.tb-panneau{position:absolute;right:0;top:calc(100% + 8px);width:min(350px,calc(100vw - 24px));max-height:440px;display:flex;flex-direction:column;background:#fff;color:#1f3328;border:1px solid #d8e3d2;border-radius:16px;box-shadow:0 14px 34px rgba(16,58,38,.16);z-index:200;overflow:hidden;text-align:left}' +
    '.tb-panneau[hidden]{display:none}' +
    '.tb-tete{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:12px 16px;border-bottom:1px solid #e6eee1;font-size:14px;font-weight:700;color:#1d5a3b}' +
    '.tb-tete button,.tb-tete a{background:none;border:0;box-shadow:none;padding:0;font:inherit;font-size:12px;font-weight:600;color:#2e7d52;cursor:pointer;text-decoration:underline}' +
    '.tb-liste{overflow-y:auto}' +
    '.tb-item{display:flex;gap:11px;align-items:flex-start;padding:11px 16px;border-bottom:1px solid #eef3ea;color:inherit;text-decoration:none;cursor:pointer;font-size:13.5px;line-height:1.4}' +
    '.tb-item:hover{background:#eaf4e2}' +
    '.tb-item.non-lu{background:#f4faee}' +
    '.tb-item .tb-i{flex:none;width:32px;height:32px;border-radius:10px;display:grid;place-items:center;background:#eaf4e2;color:#1d5a3b;font-size:14px}' +
    '.tb-item.danger .tb-i{background:#fbe3e0;color:#a32a2a}.tb-item.warn .tb-i{background:#fdf0cf;color:#8a6200}' +
    '.tb-corps{min-width:0;flex:1}.tb-corps b{display:block;font-weight:600}.tb-item.non-lu .tb-corps b{font-weight:800}' +
    '.tb-corps span{display:block;color:#62756a;font-size:12.5px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}' +
    '.tb-corps small{display:block;color:#7d8f84;font-size:11.5px;margin-top:2px}' +
    '.tb-point{flex:none;width:8px;height:8px;border-radius:50%;background:#c0392b;margin-top:6px}' +
    '.tb-vide{padding:22px 16px;text-align:center;color:#62756a;font-size:13.5px}' +
    '.tb-pied{padding:10px 16px;text-align:center;border-top:1px solid #e6eee1;font-size:13px}' +
    '.tb-pied a{color:#1d5a3b;font-weight:600}' +
    'html[data-theme="sombre"] .tb-panneau{background:#16231a;color:#e6efe8;border-color:#26352c}' +
    'html[data-theme="sombre"] .tb-tete,html[data-theme="sombre"] .tb-item,html[data-theme="sombre"] .tb-pied{border-color:#26352c}' +
    'html[data-theme="sombre"] .tb-item:hover{background:#1f3126}html[data-theme="sombre"] .tb-item.non-lu{background:#1b2c21}' +
    'html[data-theme="sombre"] .tb-tete{color:#b9dcb3}html[data-theme="sombre"] .tb-pied a{color:#b9dcb3}';
  document.head.appendChild(st);

  // ---------- utilitaires
  function el(tag, cls, texte) {
    var e = document.createElement(tag);
    if (cls) { e.className = cls; }
    if (texte !== undefined) { e.textContent = texte; }
    return e;
  }
  function url(lien) { return new URL(lien, API).href; }
  function quand(d) {
    var t = new Date(String(d).replace(' ', 'T'));
    if (isNaN(t)) { return ''; }
    var diff = (Date.now() - t.getTime()) / 60000;
    if (String(d).length > 10 && diff >= 0) {
      if (diff < 1) { return "à l'instant"; }
      if (diff < 60) { return 'il y a ' + Math.round(diff) + ' min'; }
      if (diff < 1440) { return 'il y a ' + Math.round(diff / 60) + ' h'; }
    }
    return ('0' + t.getDate()).slice(-2) + '/' + ('0' + (t.getMonth() + 1)).slice(-2) + '/' + t.getFullYear();
  }
  function fermer() {
    if (!ouvert) { return; }
    ouvert.panneau.hidden = true;
    ouvert.bouton.setAttribute('aria-expanded', 'false');
    ouvert = null;
  }
  function post(action, params) {
    var corps = new URLSearchParams(params || {});
    corps.set('csrf_token', etat ? etat.csrf : '');
    return fetch(API.replace(/\?.*$/, '') + '?action=' + action, {
      method: 'POST', credentials: 'same-origin',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body: corps.toString(), keepalive: true
    });
  }

  // ---------- construction des deux menus
  var menus = boutons.map(function (a) {
    var type = a.getAttribute('data-tb');
    var wrap = el('div', 'tb-wrap');
    a.parentNode.insertBefore(wrap, a);
    wrap.appendChild(a);
    var panneau = el('div', 'tb-panneau');
    panneau.hidden = true;
    panneau.setAttribute('role', 'dialog');
    panneau.setAttribute('aria-label', type === 'notif' ? 'Notifications' : 'Messages');
    wrap.appendChild(panneau);
    a.setAttribute('aria-haspopup', 'true');
    a.setAttribute('aria-expanded', 'false');
    var m = { type: type, bouton: a, panneau: panneau, badge: a.querySelector('b') };
    a.addEventListener('click', function (e) {
      if (!etat) { return; }                       // pas connecté / pas encore chargé : lien normal
      e.preventDefault();
      e.stopPropagation();
      var etaitOuvert = ouvert === m;
      fermer();
      if (!etaitOuvert) {
        dessiner(m);
        panneau.hidden = false;
        a.setAttribute('aria-expanded', 'true');
        ouvert = m;
      }
    });
    panneau.addEventListener('click', function (e) { e.stopPropagation(); });
    return m;
  });
  document.addEventListener('click', fermer);
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && ouvert) { var b = ouvert.bouton; fermer(); b.focus(); } });

  function pastille(m, n) {
    if (!m.badge) { return; }
    m.badge.textContent = n > 9 ? '9+' : String(n);
    m.badge.hidden = n < 1;
  }

  function dessiner(m) {
    var p = m.panneau;
    p.textContent = '';
    if (m.type === 'notif') { dessinerNotifs(m, p); } else { dessinerMessages(m, p); }
  }

  function dessinerNotifs(m, p) {
    var n = etat.notifications;
    var tete = el('div', 'tb-tete');
    tete.appendChild(el('span', null, 'Notifications'));
    if (n.non_lues > 0) {
      var tout = el('button', null, 'Tout marquer comme lu');
      tout.type = 'button';
      tout.addEventListener('click', function () {
        n.items.forEach(function (i) { i.lu = true; });
        n.non_lues = 0;
        pastille(m, 0);
        dessiner(m);
        post('api_notifications_lire', {});
      });
      tete.appendChild(tout);
    }
    p.appendChild(tete);
    var liste = el('div', 'tb-liste');
    if (!n.items.length) {
      liste.appendChild(el('div', 'tb-vide', 'Aucune notification pour le moment.'));
    }
    n.items.forEach(function (i) {
      var a = el('a', 'tb-item ' + (i.niveau || '') + (i.lu ? '' : ' non-lu'));
      a.href = url(i.lien);
      var ic = el('span', 'tb-i');
      ic.appendChild(el('i', 'fa-solid ' + String(i.icone).replace(/[^a-z0-9-]/gi, '')));
      var c = el('div', 'tb-corps');
      c.appendChild(el('b', null, i.texte));
      c.appendChild(el('small', null, quand(i.date)));
      a.appendChild(ic); a.appendChild(c);
      if (!i.lu) { a.appendChild(el('span', 'tb-point')); }
      a.addEventListener('click', function () { if (!i.lu) { post('api_notifications_lire', { cle: i.cle }); } });
      liste.appendChild(a);
    });
    p.appendChild(liste);
  }

  function dessinerMessages(m, p) {
    var d = etat.messages;
    var tete = el('div', 'tb-tete');
    tete.appendChild(el('span', null, 'Messages'));
    var tous = el('a', null, 'Tout voir');
    tous.href = url(d.lien_tous);
    tete.appendChild(tous);
    p.appendChild(tete);
    var liste = el('div', 'tb-liste');
    if (!d.items.length) {
      liste.appendChild(el('div', 'tb-vide', 'Aucun message pour le moment.'));
    }
    d.items.forEach(function (i) {
      var a = el('a', 'tb-item' + (i.lu ? '' : ' non-lu'));
      a.href = url(i.lien);
      var ic = el('span', 'tb-i');
      ic.appendChild(el('i', 'fa-regular fa-envelope'));
      var c = el('div', 'tb-corps');
      c.appendChild(el('b', null, i.de + ' · ' + i.sujet));
      c.appendChild(el('span', null, i.extrait));
      c.appendChild(el('small', null, quand(i.date)));
      a.appendChild(ic); a.appendChild(c);
      if (!i.lu) { a.appendChild(el('span', 'tb-point')); }
      liste.appendChild(a);
    });
    p.appendChild(liste);
    var pied = el('div', 'tb-pied');
    var nv = el('a', null, 'Écrire un message');
    nv.href = url(d.lien_tous);
    pied.appendChild(nv);
    p.appendChild(pied);
  }

  // ---------- chargement + rafraîchissement
  function charger() {
    fetch(API + '?action=api_notifications', { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
      .then(function (r) { return r.ok ? r.json() : null; })
      .then(function (j) {
        if (!j || !j.notifications) { return; }
        etat = j;
        menus.forEach(function (m) {
          pastille(m, m.type === 'notif' ? j.notifications.non_lues : j.messages.non_lus);
          if (ouvert === m) { dessiner(m); }
        });
      })
      .catch(function () { /* hors ligne : on garde l'état précédent */ });
  }
  charger();
  setInterval(function () { if (!document.hidden) { charger(); } }, INTERVALLE);
  document.addEventListener('visibilitychange', function () { if (!document.hidden) { charger(); } });
})();

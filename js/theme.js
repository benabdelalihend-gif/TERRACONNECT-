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

/* Couleur d'accent : change TOUTES les couleurs vertes du site (vert -> bleu / terre), page par page.
   Le CSS utilise var(--c-RRGGBB, #RRGGBB) : le vert d'origine reste la valeur par défaut. Ce script
   redéfinit ces variables selon localStorage.tc_accent (écrit par la page Paramètres).
   Fichier externe : la CSP du site interdit le JS inline. */
(function () {
  var HEX = "0b2e1e,0c1410,0c3322,0f1713,0f2e20,0f3a26,101713,10261a,102d24,123524,123d30,123e31,141d17,142e22,14472f,14482f,153a28,164e3b,166534,17221b,173b2c,173c2b,17402c,183d2b,192d23,1a261f,1b3326,1b3829,1b5a3b,1c2a21,1d2b22,1d5a3b,1e523a,1f2a23,1f2d24,1f3326,1f3328,1f5a3f,1f6045,1f6b46,1f7a4d,203b2c,21382c,216c50,235732,244737,244a34,246c50,254333,25602a,26352c,276749,27855d,2a352e,2a3a2f,2d6a2d,2d8a4a,2e6f40,2e7a56,2e7d52,2e7d5b,2e8b57,2f7a56,31513a,31553d,34d399,36493d,385445,38865d,3a4a3f,3a9d5d,3b5d2a,3d5a4a,3f7a3a,3f8a5f,438b5b,45694a,47794d,4b8a58,4c8b59,4c9a58,4fa36d,526b58,586c62,5aa650,5b9a2e,5c765f,5fa043,5fbf8a,607568,62756a,64766a,6b8d70,6b8f3a,6fae4f,6fcf5b,75a66b,77936e,79a86a,7cfc9b,7d9a86,7ec96a,7f9a86,7fb55a,83a96e,86d5a5,8aa393,8bb83f,8bbf65,8bd5ae,8dbb83,8fae9c,8fb09a,8fd3ab,8fe36a,9be15d,9fb3a6,a6d47f,aac7a0,b3e9c9,b5cdbb,b6d28a,b8c9b0,b8e5cc,b8f27c,b9cdbf,b9ceb1,b9d0c2,b9d6c4,b9d89a,b9e394,bbf7d0,bfe6a0,bfe6cc,bfe8a3,c2dbce,c4d1c6,c4e2bd,c4e5d1,c8e6c9,cbd9c8,ccfbf1,cfd8d2,cfe0c7,cfe0d4,cfe3c2,cfe3d6,cfe7bd,d3ecdf,d4e3ca,d4edbd,d5e4cf,d5e5ce,d6e3ce,d6ecc4,d7e3d2,d7e7cf,d8e3d2,d8f0cf,d8ff9e,d9f2d8,dce7d7,dce8dc,dce9d8,dcead2,dcf1d3,dcfce7,dfe8d9,dfe9d7,dff2d2,e0e9dc,e0ebd8,e1e9dc,e1ebd9,e1ecd8,e1eedb,e1efd9,e1f2e8,e2e9df,e2ecdc,e2f2e9,e2f3e8,e3ecdb,e3f1d6,e3f1e8,e3f5d3,e4ebe0,e4eee7,e4f3e1,e5ecdf,e5f1df,e5f1e8,e6f4da,e6f4ea,e6f5eb,e6f6ec,e7f1e6,e7f5d9,e8f3df,e8f5e9,e9efe4,e9f4df,e9f6dd,e9ffd0,eaf0e5,eaf4e2,ebf7e4,eceeea,edf3e8,edf5e8,edf8ed,eef4e9,eef5e8,eef6e8,f0f6eb,f0f9ea,f1f6ec,f1f7ec,f2f6ed,f3f8ef,f3f9ee,f4f7f5,f4f8f3,f4f9ef,f4f9f0,f4faf0,f4fbe9,f5f8f1,f5f8f2,f5faf1,f6faf2,f6fbf2,f7faf3,f7faf4,f8fbf5,fafcf8,fbfdf9,fcfdfb".split(",");
  var RGB = "10-30-20,124-252-155,139-191-101,14-39-25,16-23-19,16-58-38,166-212-127,182-210-138,19-55-36,190-240-140,20-40-30,20-60-40,20-70-45,207-224-199,23-64-44,232-243-223,25-55-35,27-73-45,28-65-43,28-78-48,29-90-59,30-70-45,31-122-77,31-65-43,35-68-45,36-83-55,39-103-73,46-125-91,63-138-95,76-154-88,95-160-67".split(",");
  var TARGET = { bleu: { h: 207, s: 1.35 }, terre: { h: 26, s: 1.15 } };
  function toHsl(r, g, b) {
    r /= 255; g /= 255; b /= 255;
    var mx = Math.max(r, g, b), mn = Math.min(r, g, b), l = (mx + mn) / 2, h = 0, s = 0, d = mx - mn;
    if (d) {
      s = l > 0.5 ? d / (2 - mx - mn) : d / (mx + mn);
      h = mx === r ? (g - b) / d + (g < b ? 6 : 0) : mx === g ? (b - r) / d + 2 : (r - g) / d + 4;
      h *= 60;
    }
    return [h, s, l];
  }
  function hue2(p, q, t) { if (t < 0) t += 1; if (t > 1) t -= 1; return t < 1/6 ? p + (q - p) * 6 * t : t < 1/2 ? q : t < 2/3 ? p + (q - p) * (2/3 - t) * 6 : p; }
  function shift(r, g, b, T) {
    var c = toHsl(r, g, b), h = (T.h + (c[0] - 140) * 0.3 + 360) % 360 / 360, s = Math.min(1, c[1] * T.s), l = c[2];
    var q = l < 0.5 ? l * (1 + s) : l + s - l * s, p = 2 * l - q;
    return [Math.round(hue2(p, q, h + 1/3) * 255), Math.round(hue2(p, q, h) * 255), Math.round(hue2(p, q, h - 1/3) * 255)];
  }
  function hx(n) { return (n < 16 ? "0" : "") + n.toString(16); }
  window.tcApplyAccent = function (a) {
    var st = document.documentElement.style, T = TARGET[a], i, c, p;
    for (i = 0; i < HEX.length; i++) {
      p = "--c-" + HEX[i];
      if (!T) { st.removeProperty(p); continue; }
      c = shift(parseInt(HEX[i].substr(0, 2), 16), parseInt(HEX[i].substr(2, 2), 16), parseInt(HEX[i].substr(4, 2), 16), T);
      st.setProperty(p, "#" + hx(c[0]) + hx(c[1]) + hx(c[2]));
    }
    for (i = 0; i < RGB.length; i++) {
      p = "--rgb-" + RGB[i]; c = RGB[i].split("-");
      if (!T) { st.removeProperty(p); continue; }
      c = shift(+c[0], +c[1], +c[2], T);
      st.setProperty(p, c[0] + "," + c[1] + "," + c[2]);
    }
  };
  var a = "vert"; try { a = localStorage.getItem("tc_accent") || "vert"; } catch (e) {}
  window.tcApplyAccent(a);
})();

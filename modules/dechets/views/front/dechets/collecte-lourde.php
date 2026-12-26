<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Collecte lourde (&gt; 6 kg) - TerraConnect</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?= h(asset('css/dechets.css')) ?>">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin=""/>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
    <script src="<?= h(url('js/accent.js')) ?>"></script>
</head>
<body class="bg-slate-50 text-slate-800 antialiased">

    <nav class="bg-white border-b border-slate-200 sticky top-0 z-50 shadow-sm">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between">
            <div class="flex items-center space-x-3">
                <img src="<?= h(url('logo.png')) ?>" alt="Logo TerraConnect" class="w-9 h-9 object-contain rounded-lg" onerror="this.style.display='none'">
                <span class="text-xl font-extrabold text-[#276749] tracking-tight">TerraConnect</span>
            </div>
            <a href="ajouter.php" class="text-sm font-semibold text-slate-600 hover:text-[#276749] flex items-center transition">
                <i class="fa-solid fa-arrow-left mr-2"></i> Retour au formulaire
            </a>
        </div>
    </nav>

    <main class="max-w-4xl mx-auto px-4 sm:px-6 py-10 space-y-6">
        <section class="terra-card p-6 sm:p-8 space-y-6">
            <div class="border-b border-slate-100 pb-5">
                <span class="inline-block bg-amber-100 text-amber-800 text-xs font-bold uppercase tracking-wider px-3 py-1 rounded-full mb-2">
                    <i class="fa-solid fa-circle-check mr-1"></i> Déchet enregistré
                </span>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900">Collecte lourde</h1>
                <p class="text-sm text-slate-500 mt-1">Votre déclaration dépasse 6 kg : un service de propreté peut venir la ramasser.</p>
            </div>

            <!-- Récapitulatif de la déclaration -->
            <div id="recap" class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
                <div class="bg-slate-50 border border-slate-200 rounded-xl p-3"><span class="block text-slate-500">Déchet</span><strong id="r-nom" class="text-slate-900 break-words">-</strong></div>
                <div class="bg-slate-50 border border-slate-200 rounded-xl p-3"><span class="block text-slate-500">Catégorie</span><strong id="r-cat" class="text-slate-900">-</strong></div>
                <div class="bg-amber-50 border border-amber-200 rounded-xl p-3"><span class="block text-amber-700">Poids</span><strong id="r-poids" class="text-amber-900">-</strong></div>
                <div class="bg-slate-50 border border-slate-200 rounded-xl p-3"><span class="block text-slate-500">Lieu</span><strong id="r-lieu" class="text-slate-900 break-words">-</strong></div>
            </div>

            <!-- Assistance collecte lourde : GPS + Services de propreté -->
            <div id="alerte-poids" class="rounded-2xl border-2 border-amber-300 bg-amber-50/90 p-5 space-y-4" role="region">
                <div class="flex items-start gap-3">
                    <span class="w-10 h-10 shrink-0 rounded-xl bg-amber-100 text-amber-600 flex items-center justify-center shadow-sm">
                        <i class="fa-solid fa-truck-pickup text-lg"></i>
                    </span>
                    <div>
                        <p class="text-sm font-extrabold text-amber-900">Poids supérieur à 6 kg : Assistance collecte lourde</p>
                        <p class="text-xs text-amber-800 mt-0.5 leading-relaxed">
                            Ce volume dépasse 6 kg. Activez le <strong>GPS</strong> ou sélectionnez votre gouvernorat pour localiser sur la carte et contacter directement le <strong>Service de propreté</strong> le plus proche.
                        </p>
                    </div>
                </div>
<div class="flex flex-col sm:flex-row gap-2.5">
                        <button type="button" id="btn-geoloc" class="flex items-center justify-center gap-2 bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold py-2.5 px-4 rounded-xl transition shadow-sm">
                            <i class="fa-solid fa-location-crosshairs"></i> Localiser par GPS
                        </button>
                        <select id="select-zone" class="terra-input bg-white sm:flex-1">
                            <option value="">… ou choisir votre gouvernorat (24)</option>
                        </select>
                    </div>

                    <p id="msg-position" class="hidden text-xs font-medium text-amber-900 bg-amber-100/80 px-3 py-2 rounded-lg"></p>

                    <!-- Carte GPS interactive claire et lisible -->
                    <div id="conteneur-carte" class="hidden space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-slate-600">
                            <span class="font-bold text-slate-900 text-sm"><i class="fa-solid fa-map-location-dot text-[#276749] mr-1.5"></i>Carte GPS en direct</span>
                            <div class="flex flex-wrap items-center gap-3 text-[11px] font-medium bg-white px-3 py-1.5 rounded-xl border border-slate-200 shadow-sm">
                                <span class="inline-flex items-center gap-1.5"><i class="fa-solid fa-location-dot text-[#ea4335] text-sm"></i>Votre position</span>
                                <span class="inline-flex items-center gap-1.5"><span class="w-3 h-3 rounded-full bg-[#276749] border-2 border-white shadow"></span>Camion / Service</span>
                                <span class="inline-flex items-center gap-1.5"><span class="w-4 h-1 rounded bg-[#276749] inline-block"></span>Trajet</span>
                            </div>
                        </div>
                        <div class="relative">
                            <div id="carte-gps" class="w-full h-96 sm:h-[430px] rounded-2xl border-2 border-slate-200 shadow-md z-0"></div>
                            <!-- Badge flottant sur la carte quand le véhicule est en route -->
                            <div id="hud-carte-camion" class="hidden absolute top-3 left-3 right-3 sm:right-auto sm:max-w-sm z-[500] bg-slate-900/95 text-white rounded-xl px-4 py-3 shadow-xl border border-[#8BBF65]/60 backdrop-blur-sm space-y-2">
                                <div class="flex items-center justify-between gap-3">
                                    <span class="text-[11px] font-extrabold uppercase tracking-wider text-[#8BBF65] flex items-center gap-1.5">
                                        <span class="w-2 h-2 rounded-full bg-emerald-400 animate-ping"></span>
                                        <span id="hud-etat-texte">En route vers vous</span>
                                    </span>
                                    <button type="button" id="btn-stop-suivi" class="text-[11px] text-slate-300 hover:text-white underline">Arrêter</button>
                                </div>
                                <div class="flex items-center justify-between gap-4 text-sm font-extrabold">
                                    <span><i class="fa-solid fa-clock text-amber-400 mr-1"></i><span id="hud-temps">-- min</span></span>
                                    <span><i class="fa-solid fa-route text-cyan-400 mr-1"></i><span id="hud-distance">-- km</span></span>
                                </div>
                                <div class="w-full bg-slate-700 rounded-full h-1.5 overflow-hidden">
                                    <div id="hud-barre-progression" class="bg-emerald-400 h-1.5 rounded-full transition-all duration-300" style="width: 0%"></div>
                                </div>
                                <p id="hud-service-nom" class="text-[11px] text-slate-300 truncate"></p>
                            </div>
                        </div>
                        <!-- Explication simple de ce que voit l'utilisateur -->
                        <div id="explication-gps" class="bg-white border border-slate-200 rounded-xl p-3.5 text-xs text-slate-700 flex flex-col sm:flex-row sm:items-center justify-between gap-2 shadow-sm">
                            <div class="flex items-center gap-2.5">
                                <span class="w-7 h-7 rounded-lg bg-[#E8F3DF] text-[#276749] flex items-center justify-center shrink-0 font-bold"><i class="fa-solid fa-circle-info"></i></span>
                                <span id="texte-aide-gps">La carte affiche <strong>votre position (bleu)</strong> et le <strong>service de propreté le plus proche (vert)</strong>. Cliquez sur <em>« Demander le ramassage »</em> pour voir le camion avancer sur la route.</span>
                            </div>
                        </div>
                    </div>

                    <!-- Fiche contact du service le plus proche + liste -->
                    <div id="resultat-agents" class="space-y-3"></div>

                    <!-- Bouton pour déclencher le suivi en direct style Glovo -->
                    <div id="bloc-demande-ramassage" class="hidden pt-1">
                        <button type="button" id="btn-demander-ramassage" class="w-full flex items-center justify-center gap-2 bg-[#276749] hover:bg-[#1e523a] text-white text-xs sm:text-sm font-bold py-3 px-4 rounded-xl transition shadow-md">
                            <i class="fa-solid fa-truck-fast"></i> Demander le ramassage &amp; suivre le camion en direct 
                        </button>
                    </div>
            </div>
<div class="pt-4 border-t border-slate-100 flex flex-col sm:flex-row gap-3">
                <a id="btn-continuer" href="#" class="flex-1 flex items-center justify-center gap-2 bg-[#276749] hover:bg-[#1e523a] text-white text-sm font-semibold py-3 px-4 rounded-xl transition shadow-sm">
                    <i class="fa-solid fa-arrow-right"></i> Continuer vers la fiche de traitement
                </a>
                <a href="ajouter.php" class="flex-1 flex items-center justify-center gap-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-sm font-semibold py-3 px-4 rounded-xl transition border border-slate-300">
                    <i class="fa-solid fa-plus"></i> Ajouter un autre déchet
                </a>
            </div>
        </section>
    </main>

    <script>
        // ---------------------------------------------------------
        // Page indépendante : collecte lourde (poids > 6 kg)
        // Données reçues depuis le formulaire via l'URL (?poids=..&nom=..)
        // ---------------------------------------------------------
        const SEUIL_KG = <?= (int)Dechet::SEUIL_LOURD_KG ?>;
        const NOMS_CAT = { plastique: "Plastique", papier: "Papier / Carton", metal: "Métal", verre: "Verre", organique: "Organique" };
        const params = new URLSearchParams(window.location.search);
        const INFO = {
            nom: (params.get("nom") || "").trim(),
            cat: params.get("cat") || "",
            poids: params.get("poids") || "",
            lieu: (params.get("lieu") || "").trim(),
            lat: parseFloat(params.get("lat")),
            lng: parseFloat(params.get("lng"))
        };

        (function () {
            const id = parseInt(params.get("id"), 10);
        })();

        document.getElementById("r-nom").textContent = INFO.nom || "-";
        document.getElementById("r-cat").textContent = NOMS_CAT[INFO.cat] || "-";
        document.getElementById("r-poids").textContent = INFO.poids ? INFO.poids + " kg" : "-";
        document.getElementById("r-lieu").textContent = INFO.lieu || "-";

        // Autorise l'accès à la fiche de traitement correspondante
        const btnContinuer = document.getElementById("btn-continuer");
        if (NOMS_CAT[INFO.cat]) {
            btnContinuer.href = "traitement.php?categorie=" + encodeURIComponent(INFO.cat);
            btnContinuer.addEventListener("click", function () {
                try { sessionStorage.setItem("terra_dechet_valide", INFO.cat); } catch (e) { }
            });
        } else {
            btnContinuer.classList.add("hidden");
        }

        // Base de données des 24 gouvernorats : coordonnées GPS + numéros municipaux
        const SERVICES_PROPRETE = {
            "Tunis": { lat: 36.8065, lng: 10.1815, nom: "Direction de la Propreté (Tunis Bab Assal) / Agence Municipale", tel: "+216 71 957 015", adresse: "Bd Ouled Haffouz, Bab Assal / 8 Rue Bab El Bhar, Tunis" },
            "Ariana": { lat: 36.8625, lng: 10.1956, nom: "Municipalité de l'Ariana", tel: "+216 71 711 100", adresse: "Avenue 18 Janvier 1952, Ariana" },
            "Ben Arous": { lat: 36.7531, lng: 10.2189, nom: "Bureau des Relations avec le Citoyen - Gouvernorat de Ben Arous", tel: "+216 71 385 100", adresse: "Chouchet Radès Nouvelle Médina, Ben Arous" },
            "La Manouba": { lat: 36.8089, lng: 10.0863, nom: "Bureau des Relations avec le Citoyen - Gouvernorat de La Manouba", tel: "+216 71 602 100", adresse: "Avenue Ibn Jazar, La Manouba" },
            "Sousse": { lat: 35.8256, lng: 10.6369, nom: "Municipalité de Sousse", tel: "+216 70 161 700", adresse: "Avenue Mohamed V, Sousse" },
            "Monastir": { lat: 35.7643, lng: 10.8113, nom: "Municipalité de Monastir", tel: "+216 73 461 271", adresse: "Avenue Habib Bourguiba, Monastir" },
            "Sfax": { lat: 34.7406, lng: 10.7603, nom: "Bureau des Relations avec le Citoyen - Gouvernorat de Sfax", tel: "+216 74 400 150", adresse: "Avenue de la Liberté, Sfax" },
            "Béja": { lat: 36.7256, lng: 9.1817, nom: "Bureau des Relations avec le Citoyen - Gouvernorat de Béja", tel: "+216 78 454 122", adresse: "Avenue Habib Bourguiba, Béja" },
            "Bizerte": { lat: 37.2744, lng: 9.8739, nom: "Bureau des Relations avec le Citoyen - Gouvernorat de Bizerte", tel: "+216 72 443 822", adresse: "Avenue Habib Bougatfa, Bizerte" },
            "Gabès": { lat: 33.8815, lng: 10.0982, nom: "Bureau des Relations avec le Citoyen - Gouvernorat de Gabès", tel: "+216 75 270 300", adresse: "Avenue Habib Bourguiba, Gabès" },
            "Gafsa": { lat: 34.425, lng: 8.7842, nom: "Bureau des Relations avec le Citoyen - Gouvernorat de Gafsa", tel: "+216 76 225 225", adresse: "Avenue Habib Bourguiba, Gafsa" },
            "Jendouba": { lat: 36.5012, lng: 8.7802, nom: "Bureau des Relations avec le Citoyen - Gouvernorat de Jendouba", tel: "+216 78 604 455", adresse: "Rue Khemaies Hajri, Jendouba" },
            "Kairouan": { lat: 35.6781, lng: 10.0963, nom: "Bureau des Relations avec le Citoyen - Gouvernorat de Kairouan", tel: "+216 77 226 777", adresse: "Route de Tunis, Kairouan" },
            "Kasserine": { lat: 35.1676, lng: 8.8365, nom: "Bureau des Relations avec le Citoyen - Gouvernorat de Kasserine", tel: "+216 77 474 622", adresse: "Avenue Habib Bourguiba, Kasserine" },
            "Kébili": { lat: 33.7044, lng: 8.969, nom: "Bureau des Relations avec le Citoyen - Gouvernorat de Kébili", tel: "+216 75 490 121", adresse: "Avenue Habib Bourguiba, Kébili" },
            "Le Kef": { lat: 36.1826, lng: 8.7148, nom: "Bureau des Relations avec le Citoyen - Gouvernorat du Kef", tel: "+216 78 201 200", adresse: "Rue de Beyrouth, Le Kef" },
            "Mahdia": { lat: 35.5047, lng: 11.0622, nom: "Bureau des Relations avec le Citoyen - Gouvernorat de Mahdia", tel: "+216 73 691 182", adresse: "Avenue 2 Mars, Mahdia" },
            "Médenine": { lat: 33.3549, lng: 10.5055, nom: "Bureau des Relations avec le Citoyen - Gouvernorat de Médenine", tel: "+216 75 640 018", adresse: "Siège du Gouvernorat, Médenine" },
            "Nabeul": { lat: 36.4513, lng: 10.7357, nom: "Bureau des Relations avec le Citoyen - Gouvernorat de Nabeul", tel: "+216 72 285 555", adresse: "Avenue Taieb M'hiri, Nabeul" },
            "Sidi Bouzid": { lat: 35.0382, lng: 9.4849, nom: "Bureau des Relations avec le Citoyen - Gouvernorat de Sidi Bouzid", tel: "+216 76 632 800", adresse: "Avenue Habib Bourguiba, Sidi Bouzid" },
            "Siliana": { lat: 36.085, lng: 9.3708, nom: "Bureau des Relations avec le Citoyen - Gouvernorat de Siliana", tel: "+216 78 871 833", adresse: "Boulevard de l'Environnement, Siliana" },
            "Tataouine": { lat: 32.9297, lng: 10.4518, nom: "Bureau des Relations avec le Citoyen - Gouvernorat de Tataouine", tel: "+216 75 870 353", adresse: "Nouvelle Tataouine" },
            "Tozeur": { lat: 33.9197, lng: 8.1335, nom: "Bureau des Relations avec le Citoyen - Gouvernorat de Tozeur", tel: "+216 76 460 100", adresse: "Avenue Abou Kacem Chebbi, Tozeur" },
            "Zaghouan": { lat: 36.4029, lng: 10.1429, nom: "Bureau des Relations avec le Citoyen - Gouvernorat de Zaghouan", tel: "+216 72 675 900", adresse: "Route du Temple des Eaux, Zaghouan" },
        };

        const AGENTS = Object.keys(SERVICES_PROPRETE).map(function (z) {
            const s = SERVICES_PROPRETE[z];
            return {
                nom: s.nom,
                zone: z,
                tel: s.tel,
                adresse: s.adresse,
                lat: s.lat,
                lng: s.lng
            };
        });


        const alerte       = document.getElementById("alerte-poids");
        const selectZone   = document.getElementById("select-zone");
        const msgPos       = document.getElementById("msg-position");
        const resultat     = document.getElementById("resultat-agents");
        const contCarte    = document.getElementById("conteneur-carte");

        let carteLeaflet = null;
        let groupeMarqueurs = null;
        let dernierePosition = null;
        let serviceCibleActuel = null;

        Object.keys(SERVICES_PROPRETE).forEach(function (z) {
            const o = document.createElement("option");
            o.value = z;
            o.textContent = z + " (" + SERVICES_PROPRETE[z].tel + ")";
            selectZone.appendChild(o);
        });

        // Distance à vol d'oiseau (formule de Haversine), en km
        function distanceKm(lat1, lon1, lat2, lon2) {
            const R = 6371, rad = Math.PI / 180;
            const dLat = (lat2 - lat1) * rad, dLon = (lon2 - lon1) * rad;
            const a = Math.sin(dLat / 2) ** 2 +
                      Math.cos(lat1 * rad) * Math.cos(lat2 * rad) * Math.sin(dLon / 2) ** 2;
            return 2 * R * Math.asin(Math.sqrt(a));
        }

        // Initialisation et mise à jour de la carte GPS Leaflet
        function mettreAJourCarte(userLat, userLng, estPositionExacte, servicesTries) {
            contCarte.classList.remove("hidden");

            if (!carteLeaflet) {
                carteLeaflet = L.map("carte-gps").setView([userLat, userLng], 14);
                const calqueGooglePlan = L.tileLayer("https://mt{s}.google.com/vt/lyrs=m&hl=fr&x={x}&y={y}&z={z}", {
                    subdomains: ["0", "1", "2", "3"],
                    maxZoom: 20,
                    attribution: "&copy; Google Maps"
                });
                const calqueGoogleHybride = L.tileLayer("https://mt{s}.google.com/vt/lyrs=y&hl=fr&x={x}&y={y}&z={z}", {
                    subdomains: ["0", "1", "2", "3"],
                    maxZoom: 20,
                    attribution: "&copy; Google Maps"
                });
                const calqueEsriPlan = L.tileLayer("https://server.arcgisonline.com/ArcGIS/rest/services/World_Street_Map/MapServer/tile/{z}/{y}/{x}", {
                    maxZoom: 19,
                    attribution: "&copy; Esri"
                });
                calqueGooglePlan.addTo(carteLeaflet);
                L.control.layers({
                    "Google Maps (Plan)": calqueGooglePlan,
                    "Google Maps (Satellite)": calqueGoogleHybride,
                    "Plan Esri": calqueEsriPlan
                }).addTo(carteLeaflet);
                groupeMarqueurs = L.layerGroup().addTo(carteLeaflet);
            } else {
                groupeMarqueurs.clearLayers();
            }

            setTimeout(function () { carteLeaflet.invalidateSize(); }, 100);

            const points = [];

            // Marqueur position utilisateur (épingle rouge style Google Maps)
            const iconeUser = L.divIcon({
                className: "",
                html: '<div style="position:relative;width:30px;height:38px;display:flex;align-items:center;justify-content:center;"><i class="fa-solid fa-location-dot" style="color:#ea4335;font-size:34px;filter:drop-shadow(0 3px 4px rgba(0,0,0,0.4));"></i><span style="position:absolute;top:9px;width:9px;height:9px;border-radius:50%;background:#811d16;"></span></div>',
                iconSize: [30, 38],
                iconAnchor: [15, 36]
            });
            L.marker([userLat, userLng], { icon: iconeUser })
                .addTo(groupeMarqueurs)
                .bindPopup(estPositionExacte ? "<strong>Votre position GPS</strong>" : "<strong>Centre du gouvernorat sélectionné</strong>");
            points.push([userLat, userLng]);

            // Marqueurs des 3 services de propreté les plus proches
            servicesTries.slice(0, 3).forEach(function (s, idx) {
                const couleur = idx === 0 ? "#276749" : "#d97706";
                const iconeService = L.divIcon({
                    className: "",
                    html: '<div style="background:' + couleur + ';color:#fff;width:28px;height:28px;border-radius:50%;border:2px solid #fff;display:flex;align-items:center;justify-content:center;font-size:12px;box-shadow:0 2px 6px rgba(0,0,0,0.3);"><i class="fa-solid fa-truck"></i></div>',
                    iconSize: [28, 28],
                    iconAnchor: [14, 14]
                });

                const itineraireUrl = "https://www.google.com/maps/dir/?api=1&destination=" + s.lat + "," + s.lng;
                const popupHtml =
                    '<div style="min-width:190px;font-family:sans-serif;">' +
                    '<strong style="color:var(--c-254333,#254333);font-size:12px;">' + s.nom + '</strong><br>' +
                    '<span style="font-size:11px;color:#475569;">' + s.adresse + '</span><br>' +
                    '<div style="margin-top:6px;display:flex;gap:6px;">' +
                    '<a href="tel:' + s.tel.replace(/\s+/g, "") + '" style="background:var(--c-276749,#276749);color:#fff;padding:4px 8px;border-radius:6px;text-decoration:none;font-size:11px;font-weight:bold;">📞 ' + s.tel + '</a>' +
                    '<a href="' + itineraireUrl + '" rel="noopener" style="background:#0284c7;color:#fff;padding:4px 8px;border-radius:6px;text-decoration:none;font-size:11px;font-weight:bold;">🧭 GPS</a>' +
                    '</div></div>';

                const marker = L.marker([s.lat, s.lng], { icon: iconeService })
                    .addTo(groupeMarqueurs)
                    .bindPopup(popupHtml);

                if (idx === 0) {
                    marker.openPopup();
                    L.polyline([[userLat, userLng], [s.lat, s.lng]], {
                        color: "#276749",
                        weight: 3,
                        dashArray: "6, 6"
                    }).addTo(groupeMarqueurs);
                }
                points.push([s.lat, s.lng]);
            });

            if (points.length > 1) {
                carteLeaflet.fitBounds(points, { padding: [35, 35], maxZoom: 13 });
            }
        }

        function carteAgent(a, principal) {
            const nomDechet = (INFO.nom || "déchets").trim();
            const poidsVal = INFO.poids || "plus de 6";
            const posInfo = (dernierePosition && dernierePosition.estExacte)
                ? " Ma position GPS : https://maps.google.com/?q=" + dernierePosition.lat.toFixed(5) + "," + dernierePosition.lng.toFixed(5)
                : "";
            const msg = encodeURIComponent(
                "Bonjour, j'ai environ " + poidsVal + " kg de déchets (" + nomDechet +
                ") à faire ramasser dans la zone de " + a.zone + "." + posInfo + " Pouvez-vous intervenir ?"
            );
            const telClean = a.tel.replace(/\s+/g, "");
            const telWa = a.tel.replace(/\D/g, "");
            const km = a.distance < 1 ? "moins de 1" : a.distance.toFixed(1);
            const itineraireUrl = "https://www.google.com/maps/dir/?api=1&destination=" + a.lat + "," + a.lng;

            if (!principal) {
                return '<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 bg-white/80 border border-amber-200 rounded-xl px-4 py-2.5 text-xs">' +
                       '<div><strong class="text-slate-800">' + a.nom + '</strong>' +
                       '<span class="block text-[11px] text-slate-500">' + a.adresse + ' &bull; ~' + km + ' km</span></div>' +
                       '<div class="flex items-center gap-2 shrink-0">' +
                       '<a class="bg-amber-100 hover:bg-amber-200 text-amber-900 font-semibold px-2.5 py-1.5 rounded-lg transition" href="tel:' + telClean + '"><i class="fa-solid fa-phone mr-1"></i>' + a.tel + '</a>' +
                       '<a class="bg-sky-100 hover:bg-sky-200 text-sky-800 font-semibold px-2.5 py-1.5 rounded-lg transition" href="' + itineraireUrl + '" rel="noopener"><i class="fa-solid fa-diamond-turn-right mr-1"></i>GPS</a>' +
                       '</div></div>';
            }

            return '<div class="bg-white border-2 border-[#276749] rounded-xl p-4 space-y-3 shadow-sm">' +
                   '<div class="flex items-start justify-between gap-3">' +
                       '<div>' +
                           '<span class="inline-block bg-[#E8F3DF] text-[#276749] text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded mb-1">Service de propreté le plus proche</span>' +
                           '<p class="font-extrabold text-slate-900 text-base">' + a.nom + '</p>' +
                           '<p class="text-xs text-slate-600 mt-0.5"><i class="fa-solid fa-building mr-1 text-slate-400"></i>' + a.adresse + '</p>' +
                           '<p class="text-xs text-[#276749] font-semibold mt-0.5"><i class="fa-solid fa-location-dot mr-1"></i>Gouvernorat de ' + a.zone + ' &bull; à environ ' + km + ' km</p>' +
                       '</div>' +
                       '<span class="w-11 h-11 shrink-0 rounded-full bg-[#E8F3DF] text-[#276749] flex items-center justify-center"><i class="fa-solid fa-truck-fast text-lg"></i></span>' +
                   '</div>' +
                   '<div class="grid grid-cols-1 sm:grid-cols-3 gap-2 pt-1">' +
                       '<a href="tel:' + telClean + '" class="flex items-center justify-center gap-2 bg-[#276749] hover:bg-[#1e523a] text-white text-xs font-bold py-2.5 px-3 rounded-xl transition shadow-sm"><i class="fa-solid fa-phone"></i> ' + a.tel + '</a>' +
                       '<a href="' + itineraireUrl + '" rel="noopener" class="flex items-center justify-center gap-2 bg-sky-600 hover:bg-sky-700 text-white text-xs font-bold py-2.5 px-3 rounded-xl transition shadow-sm"><i class="fa-solid fa-diamond-turn-right"></i> Itinéraire GPS</a>' +
                       '<a href="https://wa.me/' + telWa + '?text=' + msg + '" rel="noopener" class="flex items-center justify-center gap-2 bg-green-500 hover:bg-green-600 text-white text-xs font-bold py-2.5 px-3 rounded-xl transition shadow-sm"><i class="fa-brands fa-whatsapp"></i> WhatsApp</a>' +
                   '</div></div>';
        }

        function afficherAgents(lat, lng, estPositionExacte) {
            dernierePosition = { lat: lat, lng: lng, estExacte: estPositionExacte };
            const tries = AGENTS.map(function (a) {
                return Object.assign({}, a, { distance: distanceKm(lat, lng, a.lat, a.lng) });
            }).sort(function (x, y) { return x.distance - y.distance; });

            serviceCibleActuel = tries[0];
            blocDemandeRamassage.classList.remove("hidden");
            mettreAJourCarte(lat, lng, estPositionExacte, tries);

            let html = carteAgent(tries[0], true);
            if (tries.length > 1) {
                html += '<p class="text-[11px] font-bold uppercase tracking-wider text-amber-800 pt-1">Autres services de propreté à proximité</p>';
                tries.slice(1, 3).forEach(function (a) { html += carteAgent(a, false); });
            }
            resultat.innerHTML = html;
        }


        function afficherMessage(texte) {
            msgPos.innerHTML = texte;
            msgPos.classList.remove("hidden");
        }

        selectZone.addEventListener("change", function () {
            if (!selectZone.value) {
                resultat.innerHTML = "";
                contCarte.classList.add("hidden");
                blocDemandeRamassage.classList.add("hidden");
                return;
            }
            msgPos.classList.add("hidden");
            const s = SERVICES_PROPRETE[selectZone.value];
            afficherAgents(s.lat, s.lng, false);
        });

        document.getElementById("btn-geoloc").addEventListener("click", function () {
            if (!navigator.geolocation) {
                afficherMessage('<i class="fa-solid fa-circle-exclamation mr-1"></i>La géolocalisation n’est pas disponible sur ce navigateur : choisissez votre gouvernorat ci-dessus.');
                return;
            }
            afficherMessage('<i class="fa-solid fa-spinner fa-spin mr-1"></i>Recherche de votre position GPS en cours…');
            navigator.geolocation.getCurrentPosition(
                function (pos) {
                    selectZone.value = "";
                    const lat = pos.coords.latitude;
                    const lng = pos.coords.longitude;
                    afficherMessage('<i class="fa-solid fa-check-circle text-[#276749] mr-1"></i>Position GPS détectée (' + lat.toFixed(4) + ', ' + lng.toFixed(4) + ').');
                    afficherAgents(lat, lng, true);
                },
                function () {
                    afficherMessage('<i class="fa-solid fa-triangle-exclamation mr-1"></i>Position GPS indisponible (autorisation refusée ou signal faible). Sélectionnez votre gouvernorat dans la liste.');
                },
                { enableHighAccuracy: true, timeout: 10000 }
            );
        });

        // ---------------------------------------------------------
        // Suivi GPS en temps réel du camion / agent sur la carte
        // ---------------------------------------------------------
        let marqueurCamion = null;
        let ligneParcourue = null;
        let timerSuiviGlovo = null;

        const blocDemandeRamassage = document.getElementById("bloc-demande-ramassage");
        const hudCarteCamion = document.getElementById("hud-carte-camion");
        const hudEtatTexte = document.getElementById("hud-etat-texte");
        const hudTemps = document.getElementById("hud-temps");
        const hudDistance = document.getElementById("hud-distance");
        const hudServiceNom = document.getElementById("hud-service-nom");
        const hudBarreProgression = document.getElementById("hud-barre-progression");
        const texteAideGps = document.getElementById("texte-aide-gps");

        function arreterSuiviGlovo() {
            if (timerSuiviGlovo) {
                clearInterval(timerSuiviGlovo);
                timerSuiviGlovo = null;
            }
            if (marqueurCamion && groupeMarqueurs) {
                groupeMarqueurs.removeLayer(marqueurCamion);
                marqueurCamion = null;
            }
            if (ligneParcourue && groupeMarqueurs) {
                groupeMarqueurs.removeLayer(ligneParcourue);
                ligneParcourue = null;
            }
            if (window._routeComplete && groupeMarqueurs) {
                groupeMarqueurs.removeLayer(window._routeComplete);
                window._routeComplete = null;
            }
            if (hudCarteCamion) {
                hudCarteCamion.classList.add("hidden");
            }
            if (hudBarreProgression) {
                hudBarreProgression.style.width = "0%";
            }
        }

        async function demarrerSuiviGlovo() {
            if (!carteLeaflet || !groupeMarqueurs || !dernierePosition || !serviceCibleActuel) return;

            arreterSuiviGlovo();
            hudCarteCamion.classList.remove("hidden");
            hudServiceNom.textContent = serviceCibleActuel.nom + " (" + serviceCibleActuel.tel + ")";

            const startLat = serviceCibleActuel.lat;
            const startLng = serviceCibleActuel.lng;
            const endLat = dernierePosition.lat;
            const endLng = dernierePosition.lng;

            // Récupérer le vrai tracé routier via OSRM (avec repli ligne directe)
            let cheminRoute = [[startLat, startLng], [endLat, endLng]];
            let distanceTotaleKm = Math.max(0.2, distanceKm(startLat, startLng, endLat, endLng));
            let dureeTotaleSec = (distanceTotaleKm / 32) * 3600;

            try {
                const urlOsrm = "https://router.project-osrm.org/route/v1/driving/" +
                    startLng + "," + startLat + ";" + endLng + "," + endLat +
                    "?overview=full&geometries=geojson";
                const resp = await fetch(urlOsrm);
                if (resp.ok) {
                    const data = await resp.json();
                    if (data.routes && data.routes[0]) {
                        cheminRoute = data.routes[0].geometry.coordinates.map(function (c) { return [c[1], c[0]]; });
                        distanceTotaleKm = Math.max(0.1, data.routes[0].distance / 1000);
                        dureeTotaleSec = Math.max(60, data.routes[0].duration);
                    }
                }
            } catch (e) { /* repli ligne directe */ }

            // Tracer la route complète en gris clair et la route parcourue en vert
            window._routeComplete = L.polyline(cheminRoute, { color: "#94a3b8", weight: 5, opacity: 0.65 }).addTo(groupeMarqueurs);
            ligneParcourue = L.polyline([cheminRoute[0]], { color: "#276749", weight: 5 }).addTo(groupeMarqueurs);
            carteLeaflet.fitBounds(window._routeComplete.getBounds(), { padding: [45, 45] });

            const iconeCamion = L.divIcon({
                className: "",
                html: '<div style="background:var(--c-276749,#276749);color:#fff;width:40px;height:40px;border-radius:50%;border:3px solid #fff;display:flex;align-items:center;justify-content:center;font-size:17px;box-shadow:0 4px 14px rgba(var(--rgb-39-103-73,39,103,73),0.55);"><i class="fa-solid fa-truck-fast"></i></div>',
                iconSize: [40, 40],
                iconAnchor: [20, 20]
            });

            marqueurCamion = L.marker(cheminRoute[0], { icon: iconeCamion, zIndexOffset: 1000 })
                .addTo(groupeMarqueurs)
                .bindTooltip("Camion en route", { permanent: true, direction: "top", offset: [0, -18] });

            // Calcul des distances cumulées le long des segments de route
            const cumDist = [0];
            for (let i = 1; i < cheminRoute.length; i++) {
                cumDist.push(cumDist[i - 1] + distanceKm(cheminRoute[i - 1][0], cheminRoute[i - 1][1], cheminRoute[i][0], cheminRoute[i][1]));
            }
            const totalSegDist = cumDist[cumDist.length - 1] || 1;

            function pointSurRoute(ratio) {
                if (ratio <= 0) return { pos: cheminRoute[0], idx: 0 };
                if (ratio >= 1) return { pos: cheminRoute[cheminRoute.length - 1], idx: cheminRoute.length - 1 };
                const cible = ratio * totalSegDist;
                for (let i = 1; i < cumDist.length; i++) {
                    if (cumDist[i] >= cible) {
                        const segLen = cumDist[i] - cumDist[i - 1] || 1;
                        const t = (cible - cumDist[i - 1]) / segLen;
                        const lat = cheminRoute[i - 1][0] + (cheminRoute[i][0] - cheminRoute[i - 1][0]) * t;
                        const lng = cheminRoute[i - 1][1] + (cheminRoute[i][1] - cheminRoute[i - 1][1]) * t;
                        return { pos: [lat, lng], idx: i };
                    }
                }
                return { pos: cheminRoute[cheminRoute.length - 1], idx: cheminRoute.length - 1 };
            }

            let progression = 0;

            function tick() {
                progression = Math.min(1, progression + 0.02);
                const pt = pointSurRoute(progression);

                marqueurCamion.setLatLng(pt.pos);
                const trace = cheminRoute.slice(0, pt.idx).concat([pt.pos]);
                ligneParcourue.setLatLngs(trace);

                const restantKm = Math.max(0, distanceTotaleKm * (1 - progression));
                const minutesRestantes = Math.max(1, Math.ceil((dureeTotaleSec * (1 - progression)) / 60));
                const distLabel = restantKm < 0.1 && progression < 1
                    ? "< 0.1 km"
                    : restantKm.toFixed(1) + " km";

                hudDistance.textContent = distLabel;
                if (hudBarreProgression) {
                    hudBarreProgression.style.width = Math.round(progression * 100) + "%";
                }

                if (progression < 1) {
                    hudEtatTexte.textContent = "En route vers vous";
                    hudTemps.textContent = "~" + minutesRestantes + " min";
                    marqueurCamion.setTooltipContent("~" + minutesRestantes + " min • " + distLabel);
                    if (texteAideGps) {
                        texteAideGps.innerHTML = "Le camion de <strong>" + serviceCibleActuel.nom + "</strong> est en route vers votre point de collecte (" + distLabel + " restantes).";
                    }
                } else {
                    hudEtatTexte.textContent = "Arrivé sur place";
                    hudTemps.textContent = "0 min";
                    hudDistance.textContent = "0.0 km";
                    marqueurCamion.setTooltipContent("Arrivé !");
                    if (texteAideGps) {
                        texteAideGps.innerHTML = "<strong class='text-[#276749]'>Camion arrivé !</strong> L'équipe de collecte est sur place pour récupérer vos déchets.";
                    }
                    clearInterval(timerSuiviGlovo);
                    timerSuiviGlovo = null;
                }
            }

            tick();
            timerSuiviGlovo = setInterval(tick, 600);
        }

        document.getElementById("btn-demander-ramassage").addEventListener("click", demarrerSuiviGlovo);
        document.getElementById("btn-stop-suivi").addEventListener("click", arreterSuiviGlovo);


        // Si la position GPS a déjà été captée dans le formulaire, on l'utilise directement
        if (!isNaN(INFO.lat) && !isNaN(INFO.lng)) {
            afficherMessage('<i class="fa-solid fa-check-circle text-[#276749] mr-1"></i>Position GPS détectée (' + INFO.lat.toFixed(4) + ', ' + INFO.lng.toFixed(4) + ').');
            afficherAgents(INFO.lat, INFO.lng, true);
        }
    </script>

<!-- Animations interactives formulaires & boutons -->
    <script>
    (function () {
        if (window.__tcRichAnimBound) return;
        window.__tcRichAnimBound = true;

        document.addEventListener('submit', function (e) {
            var form = e.target;
            if (!form || form.tagName !== 'FORM') return;
            form.classList.remove('tc-form-submitting');
            void form.offsetWidth;
            form.classList.add('tc-form-submitting');
            var btn = form.querySelector('button[type="submit"], input[type="submit"]');
            if (btn) {
                btn.style.transform = 'scale(0.96)';
                setTimeout(function () {
                    btn.style.transform = '';
                }, 220);
            }
        }, true);

        document.addEventListener('focusin', function (e) {
            var el = e.target;
            if (!el || !el.closest) return;
            var wrap = el.closest('div, .form-group, fieldset');
            if (wrap && wrap.closest('form')) {
                wrap.style.zIndex = '5';
            }
        });

        document.addEventListener('focusout', function (e) {
            var el = e.target;
            if (!el || !el.closest) return;
            var wrap = el.closest('div, .form-group, fieldset');
            if (wrap) {
                wrap.style.zIndex = '';
            }
        });
    })();
    </script>

</body>
</html>

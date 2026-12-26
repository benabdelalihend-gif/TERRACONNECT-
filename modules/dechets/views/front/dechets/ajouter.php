<?php /** Vue : formulaire de déclaration. Variables : $erreurs, $categories, $categorie, $nomDechet, $poidsRaw, $quantiteRaw, $lieuCollecte, $notes, $latRaw, $lngRaw */ ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ajouter un déchet - TerraConnect</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?= h(asset('css/dechets.css')) ?>">
    <script src="<?= h(url('js/accent.js')) ?>"></script>
</head>
<body class="bg-slate-50 text-slate-800 antialiased">

    <nav class="bg-white border-b border-slate-200 sticky top-0 z-50 shadow-sm">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between">
            <div class="flex items-center space-x-3">
                <img src="<?= h(url('logo.png')) ?>" alt="Logo TerraConnect" class="w-9 h-9 object-contain rounded-lg" onerror="this.style.display='none'">
                <span class="text-xl font-extrabold text-[#276749] tracking-tight">TerraConnect</span>
            </div>
            <a href="index.php" class="text-sm font-semibold text-slate-600 hover:text-[#276749] flex items-center transition">
                <i class="fa-solid fa-arrow-left mr-2"></i> Retour au tableau de bord
            </a>
        </div>
    </nav>

    <main class="max-w-4xl mx-auto px-4 sm:px-6 py-10 space-y-8">
        <section class="terra-card p-6 sm:p-8">
            <div class="border-b border-slate-100 pb-5 mb-6">
                <span class="inline-block bg-[#E8F3DF] text-[#276749] text-xs font-bold uppercase tracking-wider px-3 py-1 rounded-full mb-2">
                    Nouvelle Déclaration
                </span>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900">Ajouter un déchet</h1>
                <p class="text-sm text-slate-500 mt-1">Renseignez les détails du tri effectué</p>
            </div>

            <?php if (!empty($erreurs)): ?>
                <div class="mb-5 rounded-xl bg-rose-50 border border-rose-200 p-4 text-sm text-rose-800">
                    <p class="font-bold mb-1">Veuillez corriger les erreurs suivantes :</p>
                    <ul class="list-disc list-inside text-xs space-y-1">
                        <?php foreach ($erreurs as $err): ?><li><?= h($err) ?></li><?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
            <form id="form-dechet" method="POST" action="ajouter.php" class="space-y-5" data-validate="dechet" novalidate>
                <?= Csrf::field() ?>
                <input type="hidden" name="latitude" id="latitude" value="<?= h($latRaw) ?>">
                <input type="hidden" name="longitude" id="longitude" value="<?= h($lngRaw) ?>">
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">Nom du déchet <span class="text-rose-500">*</span></label>
                    <input type="text" name="nom_dechet" id="nom-dechet" required value="<?= h($nomDechet) ?>" placeholder="Ex: Bouteilles plastiques PET" class="terra-input">
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">Catégorie de tri <span class="text-rose-500">*</span></label>
                    <select name="categorie" id="categorie" required class="terra-input bg-white">
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= h($cat['slug']) ?>" <?= $categorie === $cat['slug'] ? 'selected' : '' ?>><?= h($cat['libelle_form']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1.5">Poids estimé (kg) <span class="text-rose-500">*</span></label>
                        <input type="number" name="poids" id="poids" step="0.01" value="<?= h($poidsRaw) ?>" min="0" required placeholder="Ex: 7.50" class="terra-input">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1.5">Quantité (unités) <span class="text-rose-500">*</span></label>
                        <input type="number" name="quantite" min="1" step="1" required value="<?= h($quantiteRaw) ?>" placeholder="Ex: 10" class="terra-input">
                    </div>
                </div>

                <!-- Information : au-delà de 6 kg, la page "Collecte lourde" s'ouvre après l'enregistrement -->
                <div id="info-poids" class="hidden rounded-xl border border-amber-300 bg-amber-50 p-3 text-xs text-amber-900 flex items-start gap-2" role="status">
                    <i class="fa-solid fa-truck-pickup mt-0.5"></i>
                    <span>Poids supérieur à <strong>6 kg</strong> : après l'enregistrement, la page <strong>Collecte lourde</strong> s'ouvrira pour contacter le service de propreté le plus proche.</span>
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">Lieu de collecte / Point de tri <span class="text-rose-500">*</span></label>
                    <div class="flex gap-2">
                        <input type="text" name="lieu_collecte" id="lieu-collecte" required value="<?= h($lieuCollecte) ?>" placeholder="Ex: Point d'Apport Volontaire - Centre-Ville" class="terra-input flex-1">
                        <button type="button" id="btn-remplir-gps" title="Remplir avec mes coordonnées GPS" class="shrink-0 bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-300 px-3.5 rounded-xl text-xs font-semibold transition flex items-center gap-1.5">
                            <i class="fa-solid fa-location-dot text-[#276749]"></i> <span class="hidden sm:inline">Ma position</span>
                        </button>
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">Remarques (optionnel)</label>
                    <textarea name="notes" rows="2" placeholder="Précisions sur l'état ou le tri..." class="terra-input"><?= h($notes) ?></textarea>
                </div>

                <!-- Validation : la page de traitement n'est accessible qu'une fois le formulaire complété -->
                <div class="pt-4 border-t border-slate-100 space-y-2">
                    <button type="submit" class="w-full flex items-center justify-center gap-2 bg-[#276749] hover:bg-[#1e523a] text-white text-sm font-semibold py-3 px-4 rounded-xl transition shadow-sm">
                        <i class="fa-solid fa-circle-check"></i> Enregistrer le déchet
                    </button>
                    <p class="text-xs text-slate-500 text-center">Tous les champs marqués <span class="text-rose-500">*</span> sont obligatoires pour accéder à la fiche de traitement.</p>
                </div>
            </form>
        </section>
    </main>

    <script>
        const SEUIL_KG = <?= (int)Dechet::SEUIL_LOURD_KG ?>; // au-delà : page indépendante collecte-lourde.html
        const champPoids   = document.getElementById("poids");
        const lieuCollecte = document.getElementById("lieu-collecte");
        const infoPoids    = document.getElementById("info-poids");

        function verifierPoids() {
            const kg = parseFloat(String(champPoids.value).replace(",", "."));
            infoPoids.classList.toggle("hidden", !(!isNaN(kg) && kg > SEUIL_KG));
        }
        champPoids.addEventListener("input", verifierPoids);
        verifierPoids();

        // Bouton "Ma position" : remplit le lieu de collecte et mémorise les coordonnées
        document.getElementById("btn-remplir-gps").addEventListener("click", function () {
            if (!navigator.geolocation) {
                alert("La géolocalisation n'est pas supportée par votre navigateur.");
                return;
            }
            const btn = this;
            btn.disabled = true;
            navigator.geolocation.getCurrentPosition(
                function (pos) {
                    lieuCollecte.value = "Position GPS (" + pos.coords.latitude.toFixed(5) + ", " + pos.coords.longitude.toFixed(5) + ")";
                    const latEl = document.getElementById("latitude");
                    const lngEl = document.getElementById("longitude");
                    if (latEl) latEl.value = pos.coords.latitude;
                    if (lngEl) lngEl.value = pos.coords.longitude;
                    btn.disabled = false;
                },
                function () {
                    alert("Impossible de récupérer votre position GPS.");
                    btn.disabled = false;
                },
                { enableHighAccuracy: true, timeout: 10000 }
            );
        });

        // Enregistrement : le serveur redirige vers la fiche de traitement
        // (ou vers collecte-lourde.html si le poids dépasse 6 kg)
        document.getElementById("form-dechet").addEventListener("submit", function (e) {
            const form = e.target;
            form.querySelectorAll('input[type="text"][required]').forEach(function (i) { i.value = i.value.trim(); });
            if (!form.checkValidity()) {
                e.preventDefault();
                form.reportValidity();
                return;
            }
            const categorie = document.getElementById("categorie").value;
            try { sessionStorage.setItem("terra_dechet_valide", categorie); } catch (err) { }
        });
    </script>
    <script src="<?= h(asset('js/validation.js')) ?>"></script>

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

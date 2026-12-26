<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Traitement Verre - TerraConnect</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?= h(asset('css/dechets.css')) ?>">
    <script>
        // Accès réservé : le formulaire "Ajouter un déchet" doit avoir été complété
        (function () {
            var ok = false;
            try { ok = sessionStorage.getItem("terra_dechet_valide") === "verre"; } catch (e) { }
            if (!ok) window.location.replace("ajouter.php");
        })();
    </script>
    <script src="<?= h(url('js/accent.js')) ?>"></script>
</head>
<body class="bg-cyan-50/40 text-slate-800 min-h-screen flex items-center justify-center p-4">

    <main class="max-w-2xl w-full terra-card p-6 sm:p-8 border-t-8 border-cyan-500 space-y-6">
        <!-- En-tête + Image du conteneur verre -->
        <div class="flex flex-col sm:flex-row items-center gap-6 border-b border-slate-100 pb-6">
            <div class="w-28 h-28 shrink-0 bg-cyan-50 border-2 border-cyan-200 rounded-2xl flex flex-col items-center justify-center p-2 shadow-sm">
                <!-- Illustration Conteneur Verre -->
                <svg viewBox="0 0 80 80" class="w-16 h-16">
                    <path d="M24 22 C24 14, 56 14, 56 22 L60 66 H20 Z" fill="#06b6d4"/>
                    <circle cx="40" cy="30" r="5" fill="#0e7490"/>
                    <path d="M36 42 H44 L46 58 H34 Z" fill="#ffffff"/>
                </svg>
                <span class="text-[10px] font-extrabold uppercase tracking-wider text-cyan-800 mt-1">Conteneur Verre</span>
            </div>

            <div class="text-center sm:text-left space-y-2">
                <span class="inline-block px-3 py-1 rounded-full text-xs font-bold bg-cyan-100 text-cyan-800">
                    🩵 Filière Verre
                </span>
                <h1 class="text-2xl font-extrabold text-slate-900">Traitement du Verre</h1>
                <p class="text-xs font-semibold text-[#276749]">
                    <i class="fa-solid fa-circle-check mr-1"></i> Déchet enregistré sur TerraConnect
                </p>
            </div>
        </div>

        <!-- Petit message -->
        <div class="bg-[#E8F3DF] border border-[#cbd9c8] rounded-xl p-4 text-sm text-[#254333]">
            <p class="font-bold mb-1">Félicitations pour ce tri 100 % circulaire !</p>
            <p class="text-xs leading-relaxed">Votre dépôt dans le <strong>Conteneur Verre</strong> permet de refabriquer de nouvelles bouteilles à l'infini sans aucune perte de matière ni de qualité.</p>
        </div>

        <!-- Étapes de traitement -->
        <div class="space-y-3">
            <h2 class="text-base font-extrabold text-slate-900 flex items-center">
                <i class="fa-solid fa-gears text-cyan-600 mr-2"></i> Étapes de traitement :
            </h2>
            <ol class="space-y-2.5 text-xs sm:text-sm text-slate-700">
                <li class="flex items-start gap-3 bg-slate-50 p-3 rounded-xl border border-slate-100">
                    <span class="w-6 h-6 rounded-full bg-cyan-600 text-white font-bold text-xs flex items-center justify-center shrink-0">1</span>
                    <div><strong>Élimination des infusibles :</strong> Tri optique et aspiration pour retirer bouchons, métaux, céramiques et porcelaines.</div>
                </li>
                <li class="flex items-start gap-3 bg-slate-50 p-3 rounded-xl border border-slate-100">
                    <span class="w-6 h-6 rounded-full bg-cyan-600 text-white font-bold text-xs flex items-center justify-center shrink-0">2</span>
                    <div><strong>Broyage en calcin :</strong> Concassage du verre propre en petits éclats homogènes appelés « calcin ».</div>
                </li>
                <li class="flex items-start gap-3 bg-slate-50 p-3 rounded-xl border border-slate-100">
                    <span class="w-6 h-6 rounded-full bg-cyan-600 text-white font-bold text-xs flex items-center justify-center shrink-0">3</span>
                    <div><strong>Fusion & moulage :</strong> Fonte du calcin dans un four verrier à 1 550 °C puis soufflage de nouveaux bocaux et bouteilles.</div>
                </li>
            </ol>
        </div>

        <!-- Petit conseil -->
        <div class="bg-cyan-100/60 border border-cyan-200 rounded-xl p-4 text-cyan-950 flex items-start gap-3">
            <i class="fa-solid fa-lightbulb text-cyan-600 text-lg mt-0.5"></i>
            <div>
                <p class="text-xs font-bold">Petit conseil de tri :</p>
                <p class="text-xs text-cyan-900 mt-0.5">Retirez les couvercles et bouchons métalliques avant le dépôt. Ne mélangez jamais de vaisselle cassée, de miroirs ou d'ampoules avec le verre d'emballage.</p>
            </div>
        </div>

        <?php View::partial('front/dechets/_bloc_backoffice', ['dernierDechet' => $dernierDechet]); ?>

        <div class="pt-2 flex justify-end">
            <a href="index.php" class="bg-slate-900 hover:bg-slate-800 text-white text-sm font-semibold px-5 py-2.5 rounded-xl transition">
                Retour à l'accueil TerraConnect
            </a>
        </div>
    </main>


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
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Traitement Organique - TerraConnect</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?= h(asset('css/dechets.css')) ?>">
    <script>
        // Accès réservé : le formulaire "Ajouter un déchet" doit avoir été complété
        (function () {
            var ok = false;
            try { ok = sessionStorage.getItem("terra_dechet_valide") === "organique"; } catch (e) { }
            if (!ok) window.location.replace("ajouter.php");
        })();
    </script>
    <script src="<?= h(url('js/accent.js')) ?>"></script>
</head>
<body class="bg-amber-900/5 text-slate-800 min-h-screen flex items-center justify-center p-4">

    <main class="max-w-2xl w-full terra-card p-6 sm:p-8 border-t-8 border-amber-800 space-y-6">
        <!-- En-tête + Image du composteur -->
        <div class="flex flex-col sm:flex-row items-center gap-6 border-b border-slate-100 pb-6">
            <div class="w-28 h-28 shrink-0 bg-amber-900/10 border-2 border-amber-800/30 rounded-2xl flex flex-col items-center justify-center p-2 shadow-sm">
                <!-- Illustration Composteur Brun -->
                <svg viewBox="0 0 80 80" class="w-16 h-16">
                    <path d="M18 20 L40 12 L62 20 Z" fill="#78350f"/>
                    <rect x="20" y="20" width="40" height="46" rx="2" fill="#92400e"/>
                    <line x1="20" y1="32" x2="60" y2="32" stroke="#78350f" stroke-width="2"/>
                    <line x1="20" y1="44" x2="60" y2="44" stroke="#78350f" stroke-width="2"/>
                    <line x1="20" y1="56" x2="60" y2="56" stroke="#78350f" stroke-width="2"/>
                </svg>
                <span class="text-[10px] font-extrabold uppercase tracking-wider text-amber-950 mt-1">Composteur</span>
            </div>

            <div class="text-center sm:text-left space-y-2">
                <span class="inline-block px-3 py-1 rounded-full text-xs font-bold bg-amber-900/15 text-amber-950">
                    🟤 Filière Organique
                </span>
                <h1 class="text-2xl font-extrabold text-slate-900">Traitement Organique</h1>
                <p class="text-xs font-semibold text-[#276749]">
                    <i class="fa-solid fa-circle-check mr-1"></i> Déchet enregistré sur TerraConnect
                </p>
            </div>
        </div>

        <!-- Petit message -->
        <div class="bg-[#E8F3DF] border border-[#cbd9c8] rounded-xl p-4 text-sm text-[#254333]">
            <p class="font-bold mb-1">Merci de nourrir la terre naturellement !</p>
            <p class="text-xs leading-relaxed">Votre dépôt dans le <strong>Composteur</strong> réduit le volume des ordures incinérées et produit un engrais 100 % naturel pour les sols.</p>
        </div>

        <!-- Étapes de traitement -->
        <div class="space-y-3">
            <h2 class="text-base font-extrabold text-slate-900 flex items-center">
                <i class="fa-solid fa-gears text-amber-800 mr-2"></i> Étapes de traitement :
            </h2>
            <ol class="space-y-2.5 text-xs sm:text-sm text-slate-700">
                <li class="flex items-start gap-3 bg-slate-50 p-3 rounded-xl border border-slate-100">
                    <span class="w-6 h-6 rounded-full bg-amber-800 text-white font-bold text-xs flex items-center justify-center shrink-0">1</span>
                    <div><strong>Broyage & mélange :</strong> Association des biodéchets humides avec du broyat de bois sec pour assurer une bonne aération.</div>
                </li>
                <li class="flex items-start gap-3 bg-slate-50 p-3 rounded-xl border border-slate-100">
                    <span class="w-6 h-6 rounded-full bg-amber-800 text-white font-bold text-xs flex items-center justify-center shrink-0">2</span>
                    <div><strong>Fermentation aérobie :</strong> Montée naturelle en température (60-70 °C) sous l'action des micro-organismes, assainissant la matière.</div>
                </li>
                <li class="flex items-start gap-3 bg-slate-50 p-3 rounded-xl border border-slate-100">
                    <span class="w-6 h-6 rounded-full bg-amber-800 text-white font-bold text-xs flex items-center justify-center shrink-0">3</span>
                    <div><strong>Maturation & tamisage :</strong> Transformation en humus stable et tamisage fin pour obtenir un compost prêt pour les cultures.</div>
                </li>
            </ol>
        </div>

        <!-- Petit conseil -->
        <div class="bg-amber-900/10 border border-amber-900/20 rounded-xl p-4 text-amber-950 flex items-start gap-3">
            <i class="fa-solid fa-lightbulb text-amber-800 text-lg mt-0.5"></i>
            <div>
                <p class="text-xs font-bold">Petit conseil de tri :</p>
                <p class="text-xs text-amber-900 mt-0.5">Alternez toujours vos déchets humides (épluchures, marc de café) avec de la matière sèche (feuilles mortes, broyat de bois ou carton brun non imprimé) pour éviter les odeurs.</p>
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
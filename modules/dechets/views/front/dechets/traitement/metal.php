<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Traitement Métal & Canettes - TerraConnect</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?= h(asset('css/dechets.css')) ?>">
    <script>
        // Accès réservé : le formulaire "Ajouter un déchet" doit avoir été complété
        (function () {
            var ok = false;
            try { ok = sessionStorage.getItem("terra_dechet_valide") === "metal"; } catch (e) { }
            if (!ok) window.location.replace("ajouter.php");
        })();
    </script>
    <script src="<?= h(url('js/accent.js')) ?>"></script>
</head>
<body class="bg-amber-50/40 text-slate-800 min-h-screen flex items-center justify-center p-4">

    <main class="max-w-2xl w-full terra-card p-6 sm:p-8 border-t-8 border-amber-500 space-y-6">
        <!-- En-tête + Image de la corbeille jaune -->
        <div class="flex flex-col sm:flex-row items-center gap-6 border-b border-slate-100 pb-6">
            <div class="w-28 h-28 shrink-0 bg-amber-50 border-2 border-amber-200 rounded-2xl flex flex-col items-center justify-center p-2 shadow-sm">
                <!-- Illustration Corbeille Jaune -->
                <svg viewBox="0 0 80 80" class="w-16 h-16">
                    <rect x="16" y="14" width="48" height="8" rx="3" fill="#d97706"/>
                    <path d="M20 22 H60 L55 68 H25 Z" fill="#f59e0b"/>
                    <rect x="33" y="33" width="14" height="24" rx="4" fill="#ffffff"/>
                    <line x1="33" y1="38" x2="47" y2="38" stroke="#f59e0b" stroke-width="2"/>
                </svg>
                <span class="text-[10px] font-extrabold uppercase tracking-wider text-amber-800 mt-1">Bac Jaune</span>
            </div>

            <div class="text-center sm:text-left space-y-2">
                <span class="inline-block px-3 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-800">
                    🟡 Filière Métal / Canettes
                </span>
                <h1 class="text-2xl font-extrabold text-slate-900">Traitement Métal & Canettes</h1>
                <p class="text-xs font-semibold text-[#276749]">
                    <i class="fa-solid fa-circle-check mr-1"></i> Déchet enregistré sur TerraConnect
                </p>
            </div>
        </div>

        <!-- Petit message -->
        <div class="bg-[#E8F3DF] border border-[#cbd9c8] rounded-xl p-4 text-sm text-[#254333]">
            <p class="font-bold mb-1">Excellent réflexe pour les ressources minières !</p>
            <p class="text-xs leading-relaxed">Votre dépôt dans le <strong>Bac Jaune</strong> permet de recycler l'acier et l'aluminium à l'infini en économisant jusqu'à 95 % d'énergie.</p>
        </div>

        <!-- Étapes de traitement -->
        <div class="space-y-3">
            <h2 class="text-base font-extrabold text-slate-900 flex items-center">
                <i class="fa-solid fa-gears text-amber-600 mr-2"></i> Étapes de traitement :
            </h2>
            <ol class="space-y-2.5 text-xs sm:text-sm text-slate-700">
                <li class="flex items-start gap-3 bg-slate-50 p-3 rounded-xl border border-slate-100">
                    <span class="w-6 h-6 rounded-full bg-amber-500 text-white font-bold text-xs flex items-center justify-center shrink-0">1</span>
                    <div><strong>Séparation magnétique & courant de Foucault :</strong> Un aimant capte l'acier tandis qu'un champ électromagnétique éjecte l'aluminium.</div>
                </li>
                <li class="flex items-start gap-3 bg-slate-50 p-3 rounded-xl border border-slate-100">
                    <span class="w-6 h-6 rounded-full bg-amber-500 text-white font-bold text-xs flex items-center justify-center shrink-0">2</span>
                    <div><strong>Compactage en balles :</strong> Les métaux triés sont broyés et compressés en cubes denses pour faciliter le transport vers les fonderies.</div>
                </li>
                <li class="flex items-start gap-3 bg-slate-50 p-3 rounded-xl border border-slate-100">
                    <span class="w-6 h-6 rounded-full bg-amber-500 text-white font-bold text-xs flex items-center justify-center shrink-0">3</span>
                    <div><strong>Refonte en lingots :</strong> Fusion à haute température (660 °C pour l'aluminium, 1 500 °C pour l'acier) pour produire de nouvelles feuilles métalliques.</div>
                </li>
            </ol>
        </div>

        <!-- Petit conseil -->
        <div class="bg-amber-100/60 border border-amber-200 rounded-xl p-4 text-amber-950 flex items-start gap-3">
            <i class="fa-solid fa-lightbulb text-amber-600 text-lg mt-0.5"></i>
            <div>
                <p class="text-xs font-bold">Petit conseil de tri :</p>
                <p class="text-xs text-amber-900 mt-0.5">Videz et rincez brièvement vos boîtes de conserve et n'imbriquez pas les canettes en aluminium dans des boîtes en acier pour faciliter le tri magnétique.</p>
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
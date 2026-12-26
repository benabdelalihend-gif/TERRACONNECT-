<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Traitement Plastique - TerraConnect</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?= h(asset('css/dechets.css')) ?>">
    <script>
        // Accès réservé : le formulaire "Ajouter un déchet" doit avoir été complété
        (function () {
            var ok = false;
            try { ok = sessionStorage.getItem("terra_dechet_valide") === "plastique"; } catch (e) { }
            if (!ok) window.location.replace("ajouter.php");
        })();
    </script>
    <script src="<?= h(url('js/accent.js')) ?>"></script>
</head>
<body class="bg-blue-50/40 text-slate-800 min-h-screen flex items-center justify-center p-4">

    <main class="max-w-2xl w-full terra-card p-6 sm:p-8 border-t-8 border-blue-600 space-y-6">
        <!-- En-tête + Image de la corbeille bleue -->
        <div class="flex flex-col sm:flex-row items-center gap-6 border-b border-slate-100 pb-6">
            <div class="w-28 h-28 shrink-0 bg-blue-50 border-2 border-blue-200 rounded-2xl flex flex-col items-center justify-center p-2 shadow-sm">
                <!-- Illustration Corbeille Bleue -->
                <svg viewBox="0 0 80 80" class="w-16 h-16">
                    <rect x="16" y="14" width="48" height="8" rx="3" fill="#1d4ed8"/>
                    <path d="M20 22 H60 L55 68 H25 Z" fill="#2563eb"/>
                    <path d="M40 34 L46 44 H42 V54 H38 V44 H34 Z" fill="#ffffff"/>
                </svg>
                <span class="text-[10px] font-extrabold uppercase tracking-wider text-blue-800 mt-1">Bac Bleu</span>
            </div>

            <div class="text-center sm:text-left space-y-2">
                <span class="inline-block px-3 py-1 rounded-full text-xs font-bold bg-blue-100 text-blue-800">
                    🔵 Filière Plastique
                </span>
                <h1 class="text-2xl font-extrabold text-slate-900">Traitement du Plastique</h1>
                <p class="text-xs font-semibold text-[#276749]">
                    <i class="fa-solid fa-circle-check mr-1"></i> Déchet enregistré sur TerraConnect
                </p>
            </div>
        </div>

        <!-- Petit message -->
        <div class="bg-[#E8F3DF] border border-[#cbd9c8] rounded-xl p-4 text-sm text-[#254333]">
            <p class="font-bold mb-1">Merci pour votre geste éco-responsable !</p>
            <p class="text-xs leading-relaxed">Votre apport dans le <strong>Bac Bleu</strong> permet d'économiser du pétrole brut et d'éviter la pollution plastique dans nos océans.</p>
        </div>

        <!-- Étapes de traitement -->
        <div class="space-y-3">
            <h2 class="text-base font-extrabold text-slate-900 flex items-center">
                <i class="fa-solid fa-gears text-blue-600 mr-2"></i> Étapes de traitement :
            </h2>
            <ol class="space-y-2.5 text-xs sm:text-sm text-slate-700">
                <li class="flex items-start gap-3 bg-slate-50 p-3 rounded-xl border border-slate-100">
                    <span class="w-6 h-6 rounded-full bg-blue-600 text-white font-bold text-xs flex items-center justify-center shrink-0">1</span>
                    <div><strong>Tri optique par résine :</strong> Séparation automatisée des plastiques (PET transparent, PEHD opaque) par capteurs infrarouges.</div>
                </li>
                <li class="flex items-start gap-3 bg-slate-50 p-3 rounded-xl border border-slate-100">
                    <span class="w-6 h-6 rounded-full bg-blue-600 text-white font-bold text-xs flex items-center justify-center shrink-0">2</span>
                    <div><strong>Broyage & lavage :</strong> Réduction en petites paillettes suivie d'un lavage à chaud pour retirer étiquettes et résidus.</div>
                </li>
                <li class="flex items-start gap-3 bg-slate-50 p-3 rounded-xl border border-slate-100">
                    <span class="w-6 h-6 rounded-full bg-blue-600 text-white font-bold text-xs flex items-center justify-center shrink-0">3</span>
                    <div><strong>Régénération en granulés :</strong> Fusion des paillettes propres en granulés prêts à devenir de nouvelles bouteilles ou textiles.</div>
                </li>
            </ol>
        </div>

        <!-- Petit conseil -->
        <div class="bg-blue-50 border border-blue-200 rounded-xl p-4 text-blue-950 flex items-start gap-3">
            <i class="fa-solid fa-lightbulb text-blue-600 text-lg mt-0.5"></i>
            <div>
                <p class="text-xs font-bold">Petit conseil de tri :</p>
                <p class="text-xs text-blue-900 mt-0.5">Videz bien vos bouteilles sans les rincer, aplatissez-les dans le sens de la longueur et laissez les bouchons vissés dessus.</p>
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
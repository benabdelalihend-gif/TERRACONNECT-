<?php /** Vue : registre des déchets (Front Office). Variables fournies par FrontDechetController::index() */ ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TerraConnect - Plateforme de Suivi Écologique</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?= h(asset('css/dechets.css')) ?>">
    <script src="<?= h(url('js/accent.js')) ?>"></script>
</head>
<body class="bg-slate-50 text-slate-800 antialiased">

    <nav class="bg-white border-b border-slate-200 sticky top-0 z-50 shadow-sm">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
            <div class="flex items-center space-x-3">
                <img src="<?= h(url('logo.png')) ?>" alt="Logo TerraConnect" class="w-10 h-10 object-contain rounded-lg" onerror="this.style.display='none'">
                <span class="text-xl font-extrabold text-[#276749] tracking-tight">TerraConnect</span>
            </div>

            <div class="hidden md:flex items-center space-x-8 text-sm font-medium text-slate-600">
                <a href="#statistiques" class="hover:text-[#276749] transition">Statistiques</a>
                <a href="ajouter.php" class="hover:text-[#276749] transition">Déclarer un déchet</a>
                <a href="#registre" class="hover:text-[#276749] transition">Registre de tri</a>
                <?php if (Auth::estAdmin()): ?>
                <a href="<?= h(url('backoffice/dechets/index.php')) ?>" target="_top" class="hover:text-[#276749] transition">Administration</a>
                <?php endif; ?>
            </div>


        </div>
    </nav>

    <header class="tc-hero-banner border-b border-[#cbd9c8] py-10 relative overflow-hidden">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid grid-cols-1 lg:grid-cols-12 gap-8 items-center relative z-10">
            <div class="lg:col-span-7 space-y-5">
                <div class="inline-flex items-center px-3.5 py-1.5 rounded-full text-xs font-bold uppercase tracking-wider bg-white/90 border border-[#cbd9c8] text-[#276749] shadow-sm">
                    <i class="fa-solid fa-leaf mr-2 text-[#8BBF65]"></i> Plateforme de Suivi Écologique
                </div>
                <h1 class="text-3xl sm:text-4xl lg:text-[2.65rem] font-extrabold text-[#1b3829] leading-tight tracking-tight">
                    Chaque geste compte pour un <span class="tc-hero-highlight">avenir plus propre.</span>
                </h1>
                <p class="text-[#3d5a4a] text-base leading-relaxed max-w-2xl">
                    Enregistrez, classez et suivez vos apports en points de recyclage en temps réel avec persistance MySQL et visualisation directe de l'impact écologique.
                </p>

                <div class="pt-1 flex flex-wrap items-center gap-4">
                    <a href="ajouter.php" class="tc-btn-enregistrer group">
                        <span class="tc-btn-shine" aria-hidden="true"></span>
                        <span class="tc-btn-icon"><i class="fa-solid fa-recycle"></i></span>
                        <span>Enregistrer le déchet</span>
                        <i class="fa-solid fa-arrow-right tc-btn-arrow"></i>
                    </a>
                    <a href="#registre" class="inline-flex items-center gap-2 px-4 py-3 rounded-xl text-sm font-semibold text-[#276749] bg-white/80 hover:bg-white border border-[#cbd9c8] transition shadow-sm">
                        <i class="fa-solid fa-list-check"></i> Voir le registre
                    </a>
                </div>

                <div class="pt-2 grid grid-cols-3 gap-3 max-w-xl">
                    <div class="tc-mini-kpi">
                        <span class="tc-mini-kpi-val"><?= number_format($poidsTotal, 1, '.', '') ?> kg</span>
                        <span class="tc-mini-kpi-lbl">Triés</span>
                    </div>
                    <div class="tc-mini-kpi">
                        <span class="tc-mini-kpi-val"><?= (int)$totalDeclarations ?></span>
                        <span class="tc-mini-kpi-lbl">Apports</span>
                    </div>
                    <div class="tc-mini-kpi">
                        <span class="tc-mini-kpi-val"><?= number_format($co2Evite, 1, '.', '') ?> kg</span>
                        <span class="tc-mini-kpi-lbl">CO₂ évité</span>
                    </div>
                </div>
            </div>

            <div class="lg:col-span-5 tc-cycle-showcase rounded-2xl p-6 space-y-4">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-extrabold uppercase tracking-wider text-[#276749] flex items-center gap-2">
                        <i class="fa-solid fa-seedling text-[#8BBF65]"></i> Cycle de Renaissance
                    </span>
                    <span class="text-[11px] font-bold px-2.5 py-0.5 rounded-full bg-[#E8F3DF] text-[#276749]">Éco-Cycle</span>
                </div>

                <div class="tc-cycle-stage" aria-label="Animation du cycle écologique">
                    <svg class="tc-cycle-svg" viewBox="0 0 360 220" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <defs>
                            <linearGradient id="tcSkyGrad" x1="0" y1="0" x2="0" y2="220" gradientUnits="userSpaceOnUse">
                                <stop offset="0%" stop-color="#EAF6E0"/>
                                <stop offset="100%" stop-color="#D7ECC8"/>
                            </linearGradient>
                            <linearGradient id="tcSoilGrad" x1="0" y1="150" x2="0" y2="220" gradientUnits="userSpaceOnUse">
                                <stop offset="0%" stop-color="#4A6B48"/>
                                <stop offset="100%" stop-color="#276749"/>
                            </linearGradient>
                        </defs>
                        <rect width="360" height="220" rx="16" fill="url(#tcSkyGrad)"/>
                        <circle class="tc-sun-halo" cx="304" cy="48" r="24" fill="#8BBF65" fill-opacity="0.28"/>
                        <circle cx="304" cy="48" r="14" fill="#8BBF65"/>
                        <!-- Orbiting recycling ring -->
                        <g class="tc-orbit-ring" transform="translate(180 105)">
                            <circle r="58" stroke="#276749" stroke-width="1.6" stroke-dasharray="7 6" stroke-opacity="0.45"/>
                            <circle cx="58" cy="0" r="6" fill="#276749"/>
                            <circle cx="-58" cy="0" r="6" fill="#8BBF65"/>
                            <circle cx="0" cy="-58" r="5" fill="#3B82F6"/>
                            <circle cx="0" cy="58" r="5" fill="#F59E0B"/>
                        </g>
                        <!-- Ground & sprouts -->
                        <path d="M0 166C95 154 255 154 360 166V220H0V166Z" fill="url(#tcSoilGrad)"/>
                        <g class="tc-sprout-main" transform="translate(180 164)">
                            <path d="M0 0C-2 -24 0 -46 2 -68" stroke="#1E4D36" stroke-width="3.5" stroke-linecap="round"/>
                            <path d="M0 -34C-20 -46 -32 -38 -28 -22C-16 -18 -5 -24 0 -34Z" fill="#8BBF65" stroke="#1E4D36" stroke-width="1.5"/>
                            <path d="M1 -48C21 -62 34 -53 29 -36C17 -33 6 -39 1 -48Z" fill="#A3D67B" stroke="#1E4D36" stroke-width="1.5"/>
                            <path d="M2 -66C-8 -80 6 -90 14 -78C16 -70 9 -64 2 -66Z" fill="#8BBF65" stroke="#1E4D36" stroke-width="1.5"/>
                        </g>
                        <g class="tc-sprout-side" transform="translate(96 162)">
                            <path d="M0 0C0 -14 2 -24 3 -34" stroke="#E8F3DF" stroke-width="2.2" stroke-linecap="round"/>
                            <path d="M1 -20C-11 -26 -17 -20 -14 -11C-7 -9 -2 -13 1 -20Z" fill="#8BBF65"/>
                            <path d="M2 -28C12 -35 19 -29 16 -20C9 -18 4 -22 2 -28Z" fill="#A3D67B"/>
                        </g>
                    </svg>
                </div>

                <div class="grid grid-cols-3 gap-2 text-center pt-1">
                    <div class="tc-cycle-pill">
                        <i class="fa-solid fa-trash-can-arrow-up text-[#276749]"></i>
                        <span>1. Collecte</span>
                    </div>
                    <div class="tc-cycle-pill">
                        <i class="fa-solid fa-arrows-rotate text-[#276749]"></i>
                        <span>2. Recyclage</span>
                    </div>
                    <div class="tc-cycle-pill">
                        <i class="fa-solid fa-leaf text-[#276749]"></i>
                        <span>3. Renaissance</span>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-10">
        <?php if ($flash): ?>
            <div class="rounded-xl bg-[#E8F3DF] border border-[#cbd9c8] px-4 py-3 text-sm font-semibold text-[#254333]">
                <?= h($flash['message']) ?>
            </div>
        <?php endif; ?>

        <section id="statistiques" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
            <div class="terra-card p-5">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Poids Total Recyclé</span>
                <p class="text-2xl font-extrabold text-slate-900 mt-1"><?= number_format($poidsTotal, 2, '.', '') ?> kg</p>
            </div>
            <div class="terra-card p-5">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Déchets Enregistrés</span>
                <p class="text-2xl font-extrabold text-slate-900 mt-1"><?= $totalDeclarations ?></p>
            </div>
            <div class="terra-card p-5">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">CO₂ Évité (Est.)</span>
                <p class="text-2xl font-extrabold text-slate-900 mt-1"><?= number_format($co2Evite, 2, '.', '') ?> kg</p>
            </div>
            <div class="terra-card p-5">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Catégorie Principale</span>
                <p class="text-lg font-extrabold text-slate-900 mt-1">
                    <?= h($badgesCat[$catPrincipaleKey]['label'] ?? $catPrincipaleKey) ?>
                    <span class="text-sm font-semibold text-[#276749]">(<?= number_format($catPrincipalePoids, 2, '.', '') ?> kg)</span>
                </p>
            </div>
        </section>

        <section id="registre" class="space-y-5">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <h2 class="text-2xl font-bold text-slate-900">Registre des Déchets Triés</h2>

            </div>

            <div class="flex flex-wrap gap-2">
                <a href="index.php#registre" class="px-3 py-1.5 rounded-lg text-xs font-semibold <?= $filtreCat === '' ? 'bg-slate-900 text-white' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50' ?>">Tous</a>
                <?php foreach ($badgesCat as $slug => $meta): ?>
                    <a href="index.php?categorie=<?= h($slug) ?>#registre" class="px-3 py-1.5 rounded-lg text-xs font-semibold <?= $filtreCat === $slug ? 'bg-slate-900 text-white' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50' ?>">
                        <?= h($meta['label']) ?>
                    </a>
                <?php endforeach; ?>
            </div>

            <?php if (empty($dechets)): ?>
                <div class="terra-card p-8 text-center text-sm text-slate-500"><?= $filtreCat !== '' ? 'Aucun déchet enregistré pour ce filtre.' : 'Vous n\'avez encore enregistré aucun déchet.' ?></div>
            <?php else: ?>
                <div class="space-y-4">
                    <?php foreach ($dechets as $d):
                        $badge = $badgesCat[$d['categorie']] ?? ['label' => $d['categorie'], 'class' => 'bg-slate-100 text-slate-800'];
                    ?>
                    <article class="terra-card p-5 flex flex-col sm:flex-row justify-between gap-4">
                        <div class="space-y-1.5">
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="font-bold text-slate-900"><?= h($d['nom_dechet']) ?></h3>
                                <span class="px-2.5 py-0.5 rounded-md text-xs font-semibold <?= h($badge['class']) ?>"><?= h($badge['label']) ?></span>
                                <span class="px-2.5 py-0.5 rounded-md text-xs font-semibold <?= $d['statut'] === 'valide' ? 'bg-[#E8F3DF] text-[#276749]' : 'bg-amber-100 text-amber-800' ?>">
                                    <?= $d['statut'] === 'valide' ? 'Validé' : 'En attente' ?>
                                </span>
                                <?php if (!empty($d['dernier_lot'])): ?>
                                    <span class="px-2.5 py-0.5 rounded-md text-xs font-semibold bg-teal-50 text-teal-800 border border-teal-200">
                                        <i class="fa-solid fa-recycle mr-1"></i>Lot <?= h((string)$d['dernier_lot']) ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                            <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-slate-500">
                                <span class="font-bold text-slate-800"><?= number_format((float)$d['poids'], 2, '.', '') ?> kg</span>
                                <span>Qté : <?= (int)$d['quantite'] ?></span>
                                <?php if (!empty($d['lieu_collecte'])): ?>
                                    <span><i class="fa-solid fa-location-dot mr-1 text-slate-400"></i><?= h($d['lieu_collecte']) ?></span>
                                <?php endif; ?>
                                <span><i class="fa-regular fa-calendar mr-1 text-slate-400"></i><?= h(date('d/m/Y', strtotime((string)$d['date_declaration']))) ?></span>
                            </div>
                            <?php if (!empty($d['notes'])): ?>
                                <p class="text-xs italic text-slate-600 pt-1">"<?= h($d['notes']) ?>"</p>
                            <?php endif; ?>
                        </div>
                        <div class="flex sm:flex-col justify-end shrink-0">
                            <a href="modifier.php?id=<?= (int)$d['id'] ?>" class="text-xs font-semibold text-[#276749] bg-[#E8F3DF] border border-[#cbd9c8] px-3 py-1.5 rounded-lg transition text-center">Modifier</a>
                            <?php if (Dechet::modifiableParUtilisateur($d)): ?>
                            <form method="POST" action="supprimer.php" onsubmit="return confirm('Supprimer cette déclaration ?');">
                                <?= Csrf::field() ?>
                                <input type="hidden" name="id" value="<?= (int)$d['id'] ?>">
                                <button type="submit" class="w-full text-xs font-semibold text-rose-700 bg-rose-50 border border-rose-200 px-3 py-1.5 rounded-lg transition text-center">Supprimer</button>
                            </form>
                            <?php endif; ?>
                        </div>
                    </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </main>

    <footer class="bg-white border-t border-slate-200 mt-16 py-6 text-center text-sm text-slate-500">
        <p>&copy; 2026 TerraConnect - Plateforme de Suivi Écologique & Tri Sélectif.</p>
    </footer>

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

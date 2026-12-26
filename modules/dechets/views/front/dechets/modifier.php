<?php /** Vue : modification. Variables : $dechet, $erreurs, $categories, $retour, $action */ ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modifier un déchet - TerraConnect</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="<?= h(asset('css/dechets.css')) ?>">
    <script src="<?= h(url('js/accent.js')) ?>"></script>
</head>
<body class="bg-slate-50 text-slate-800 antialiased p-6">
    <div class="max-w-2xl mx-auto terra-card p-6 sm:p-8 space-y-6">
        <div class="flex items-center justify-between border-b border-slate-100 pb-4">
            <h1 class="text-xl font-extrabold text-slate-900">Modifier la déclaration #<?= (int)$dechet['id'] ?></h1>
            <a href="<?= h($retour) ?>" class="text-xs font-semibold text-[#276749] hover:underline">Retour au tableau de bord</a>
        </div>

        <?php foreach ($erreurs as $err): ?>
            <p class="text-xs text-rose-700 bg-rose-50 border border-rose-200 p-3 rounded-lg"><?= h($err) ?></p>
        <?php endforeach; ?>

        <form method="POST" action="<?= h($action) ?>" class="space-y-4" data-validate="dechet" novalidate>
            <?= Csrf::field() ?>
            <input type="hidden" name="id" value="<?= (int)$dechet['id'] ?>">
            <div>
                <label class="block text-sm font-semibold mb-1">Nom du déchet</label>
                <input type="text" name="nom_dechet" required value="<?= h($dechet['nom_dechet']) ?>" class="terra-input">
            </div>
            <div>
                <label class="block text-sm font-semibold mb-1">Catégorie</label>
                <select name="categorie" class="terra-input bg-white">
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= h($cat['slug']) ?>" <?= $dechet['categorie'] === $cat['slug'] ? 'selected' : '' ?>><?= h(ucfirst($cat['slug'])) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-semibold mb-1">Poids (kg)</label>
                    <input type="number" step="0.01" min="0.01" name="poids" required value="<?= h((string)$dechet['poids']) ?>" class="terra-input">
                </div>
                <div>
                    <label class="block text-sm font-semibold mb-1">Quantité</label>
                    <input type="number" min="1" step="1" name="quantite" required value="<?= h((string)$dechet['quantite']) ?>" class="terra-input">
                </div>
            </div>
            <div>
                <label class="block text-sm font-semibold mb-1">Lieu de collecte</label>
                <input type="text" name="lieu_collecte" required value="<?= h((string)$dechet['lieu_collecte']) ?>" class="terra-input">
            </div>
            <div>
                <label class="block text-sm font-semibold mb-1">Notes</label>
                <textarea name="notes" rows="3" class="terra-input"><?= h((string)$dechet['notes']) ?></textarea>
            </div>
            <button type="submit" class="bg-[#276749] hover:bg-[#1e523a] text-white text-sm font-semibold px-5 py-2.5 rounded-xl">
                Enregistrer les modifications
            </button>
        </form>
    </div>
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

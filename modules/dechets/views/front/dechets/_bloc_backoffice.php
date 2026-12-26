<?php
// Bloc commun des pages traitement : récapitulatif du déchet qui vient d'être enregistré.
// Variable fournie par le contrôleur : $dernierDechet (ou null).
$__d = $dernierDechet ?? null;
if ($__d): ?>
<div class="bg-slate-50 border border-slate-200 rounded-xl p-4 space-y-3">
    <p class="text-xs font-extrabold uppercase tracking-wider text-slate-500">
        <i class="fa-solid fa-clipboard-check text-[#276749] mr-1"></i> Déclaration enregistrée #<?= (int)$__d['id'] ?>
    </p>
    <div class="grid grid-cols-2 gap-2 text-xs text-slate-700">
        <div><span class="text-slate-400">Déchet :</span> <strong><?= h($__d['nom_dechet']) ?></strong></div>
        <div><span class="text-slate-400">Catégorie :</span> <strong><?= h(ucfirst((string)$__d['categorie'])) ?></strong></div>
        <div><span class="text-slate-400">Poids :</span> <strong><?= number_format((float)$__d['poids'], 2, '.', '') ?> kg</strong> (<?= (int)$__d['quantite'] ?>)</div>
        <div><span class="text-slate-400">Statut :</span> <strong><?= $__d['statut'] === 'valide' ? 'Validé' : 'En attente de validation' ?></strong></div>
    </div>
    </div>
<?php endif;

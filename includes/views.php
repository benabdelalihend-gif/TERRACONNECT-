<?php
function fieldValue(array $values, string $key, array $field, ?int $parcel): string {
    $value = $values[$key] ?? ($key === 'parcelle_id' ? ($parcel ?? '') : ($key === 'date_releve' ? date('Y-m-d\TH:i') : ($key === 'date_prev' ? date('Y-m-d') : ($key === 'active' ? '1' : ''))));
    return $field['type'] === 'datetime-local' ? substr(str_replace(' ', 'T', (string) $value), 0, 16) : (string) $value;
}
function displayValue(string $key, mixed $value, array $field): string {
    if ($field['type'] === 'select') return (string) (choices($field)[$value] ?? $value);
    return (string) $value;
}
function actionForm(string $entity, int $id, string $action, string $label, string $class): void { ?>
    <form method="post" class="inline-form" <?= $action === 'delete' ? 'data-confirm="Confirmer la suppression ?"' : '' ?>>
        <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
<input type="hidden" name="entity" value="<?= e($entity) ?>">
<input type="hidden" name="id" value="<?= $id ?>">
<input type="hidden" name="action" value="<?= e($action) ?>">
<button class="<?= e($class) ?>"><?= e($label) ?></button>
    </form><?php }
?>
<!doctype html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>TerraConnect | <?= $office === 'admin' ? 'Administration' : 'Agriculteur' ?></title><link rel="stylesheet" href="style.css">    <script src="js/accent.js"></script>
</head>
<body>
<aside class="sidebar">
<div class="brand">
<div class="brand-logo" aria-hidden="true">🌿</div>
<div>
<h1>TerraConnect</h1><span>Gestion agro-météorologique</span>
</div>
</div>
<?php if ($office === 'front'): ?><form method="get" class="control-group">
<input type="hidden" name="module" value="<?= e($module) ?>">
<label for="parcel-filter">Parcelle active</label>
<select id="parcel-filter" name="parcelle_id" <?= !$parcelles ? 'disabled' : '' ?>><?php foreach ($parcelles as $p): ?><option value="<?= e($p['id']) ?>" <?= (int)$p['id'] === $parcel ? 'selected' : '' ?>><?= e($p['nom'] . ' — ' . $p['culture']) ?></option><?php endforeach; ?></select>
<button class="btn-primary">Afficher</button>
</form><?php endif; ?>
<nav class="nav-menu" aria-label="Modules"><a class="nav-btn <?= $module === 'dashboard' ? 'active' : '' ?>" href="<?= e(officeUrl('dashboard', $parcel)) ?>">Tableau de bord</a><?php foreach ($definitions as $key => $def): ?><a class="nav-btn <?= $module === $key ? 'active' : '' ?>" href="<?= e(officeUrl($key, $parcel)) ?>" <?= $module === $key ? 'aria-current="page"' : '' ?>><?= e($def['label']) ?></a><?php endforeach; ?><a class="nav-btn" href="<?= $office === 'admin' ? 'index.php' : 'admin.php' ?>"><?= $office === 'admin' ? 'Espace agriculteur' : 'Espace administration' ?></a>
</nav>
<form method="post" action="login.php">
<input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
<input type="hidden" name="action" value="logout">
<button class="btn-primary">Se déconnecter</button>
</form>
</aside>
<main class="main-content">
<header class="topbar">
<div>
<h2><?= e($module === 'dashboard' ? 'Tableau de bord' : $definitions[$module]['label']) ?></h2>
<p><?= $office === 'admin' ? 'Vue globale de l’exploitation' : 'Suivi et gestion de vos données agricoles' ?></p>
</div><span class="role-pill"><?= $office === 'admin' ? 'Administration' : 'Agriculteur' ?></span>
</header>
<?php if ($flash): ?><div class="notice <?= e($flash[1]) ?>" role="status"><?= e($flash[0]) ?></div><?php endif; ?>
<?php if (!$parcelles): ?><p class="notice">Aucune parcelle. <a href="<?= e(officeUrl('parcelles')) ?>">Créer une parcelle</a> pour commencer.</p><?php endif; ?>
<?php if ($module === 'dashboard'): ?>
<div class="kpi-grid">
<div class="kpi-card"><span>Prévisions à venir</span><strong><?= count($future) ?></strong>
</div>
<div class="kpi-card"><span>Cumul prévu (dates à venir)</span><strong><?= number_format(array_sum(array_column($future, 'pluie')), 1) ?> mm</strong>
</div>
<div class="kpi-card"><span>Relevés / activités</span><strong><?= count($readings) ?> / <?= count($plans) ?></strong>
</div>
<div class="kpi-card"><span>Alertes actives</span><strong><?= count($alerts) ?></strong>
</div>
</div>
<?php if ($office === 'front'): ?>
<div class="kpi-grid dashboard-grid">
    <div class="kpi-card"><span>Prochaine température (min. / max.)</span><strong><?= $future ? e($future[0]['temp_min'] . ' / ' . $future[0]['temp_max'] . ' °C') : 'N/D' ?></strong>
</div>
    <div class="kpi-card"><span>Humidité du sol — dernier relevé</span><strong><?= $readings ? e($readings[0]['humidite_sol'] . ' %') : 'N/D' ?></strong>
</div>
</div>
<?php endif; ?>
<div class="two-col-grid dashboard-grid">
<section class="card">
<div class="card-header">
<h3>Météo — températures et pluie</h3>
</div>
<div class="stack-list">
<p class="muted">Données enregistrées, non connectées à une source météo en direct.</p><?php if ($office === 'front' && $weather): ?><canvas id="weatherChart" width="650" height="300" aria-label="Graphique des températures maximales et précipitations" data-previsions="<?= e(json_encode($weather, JSON_THROW_ON_ERROR)) ?>"></canvas>
<p class="muted">Vert : température maximale (°C) · Bleu : pluie (mm). Valeurs détaillées dans Prévisions.</p><?php elseif ($office === 'admin'): ?><p>Choisissez une parcelle dans l’espace agriculteur pour afficher son graphique.</p><?php else: ?><p>Aucune prévision disponible.</p><?php endif; ?></div>
</section>
<section class="card">
<div class="card-header">
<h3>Smart Agro-Window</h3>
</div>
<div class="stack-list"><?php if (!$future): ?><p>Aucune prévision à venir.</p><?php endif; ?><?php foreach (array_slice($future, 0, 10) as $w): $status = calculerScoreFenetre($w); ?><div class="list-item"><span><?= e($w['parcelle_nom'] . ' · ' . $w['date_prev']) ?></span><span class="status-pill <?= e($status) ?>"><?= e($status) ?></span>
</div><?php endforeach; ?></div>
</section>
</div>
<section class="card dashboard-grid">
<div class="card-header">
<h3>Alertes actives</h3>
</div>
<div class="stack-list"><?php if (!$alerts): ?><p>Aucune alerte active.</p><?php endif; ?><?php foreach ($alerts as $a): ?><div class="alert-item <?= e($a['criticite']) ?>">
<div><strong><?= e($a['parcelle_nom'] . ' — ' . $a['type_alerte']) ?></strong>
<p><?= e($a['message']) ?></p>
</div><?php actionForm('alertes', (int)$a['id'], 'ack', 'Acquitter', 'btn-ack'); ?></div><?php endforeach; ?></div>
</section>
<?php else: $def = $definitions[$module]; $fields = $def['fields']; ?>
<section class="card">
<div class="card-header">
<h3><?= $editing ? 'Modifier' : 'Ajouter' ?> — <?= e($def['singular']) ?></h3>
</div>
<?php if ($errors): ?><div class="notice error" role="alert">Vérifiez les champs signalés. <?= e($errors['_global'] ?? '') ?></div><?php endif; ?>
<?php if ($module !== 'parcelles' && !$parcelles): ?><p class="stack-list">Créez d’abord une parcelle.</p><?php else: ?>
<form method="post" class="form-grid" data-validate data-entity="<?= e($module) ?>" novalidate>
<input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
<input type="hidden" name="entity" value="<?= e($module) ?>">
<input type="hidden" name="action" value="<?= $editing ? 'update' : 'create' ?>"><?php if ($editing): ?><input type="hidden" name="id" value="<?= $editing ?>"><?php endif; ?>
<?php foreach ($fields as $key => $field): $value = fieldValue($formValues, $key, $field, $parcel); $type = $field['type']; ?>
<label class="field" for="f-<?= e($key) ?>"><span><?= e($field['label']) ?></span>
<?php if ($type === 'select' || $type === 'parcel'): $options = $type === 'parcel' ? array_column($parcelles, 'nom', 'id') : choices($field); ?><select id="f-<?= e($key) ?>" name="<?= e($key) ?>" required aria-describedby="err-<?= e($key) ?>">
<option value="">Sélectionner</option><?php foreach ($options as $option => $label): ?><option value="<?= e($option) ?>" <?= (string)$option === $value ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select>
<?php elseif ($type === 'textarea'): ?><textarea id="f-<?= e($key) ?>" name="<?= e($key) ?>" required maxlength="<?= $field['max'] ?>" aria-describedby="err-<?= e($key) ?>" rows="3"><?= e($value) ?></textarea>
<?php else: ?><input id="f-<?= e($key) ?>" name="<?= e($key) ?>" type="<?= e($type) ?>" value="<?= e($value) ?>" required aria-describedby="err-<?= e($key) ?>" <?= isset($field['max']) && $type === 'text' ? 'maxlength="' . $field['max'] . '"' : '' ?> <?= $type === 'number' ? 'min="' . $field['min'] . '" max="' . $field['max'] . '" step="' . $field['step'] . '"' : '' ?> <?= $key === 'coords' ? 'placeholder="36.81, 10.18"' : '' ?>><?php endif; ?>
<span class="error-text" id="err-<?= e($key) ?>" aria-live="polite"><?= e($errors[$key] ?? '') ?></span>
</label><?php endforeach; ?>
<div class="form-actions">
<button class="btn-primary"><?= $editing ? 'Enregistrer les modifications' : 'Enregistrer' ?></button><?php if ($editing): ?><a class="btn-secondary" href="<?= e(officeUrl($module, $parcel)) ?>">Annuler</a><?php endif; ?></div>
</form>
<?php if ($module === 'planifications'): ?><div id="liveDiagnosticBox" class="diagnostic-box" role="status">Le diagnostic météo est calculé automatiquement. Sans prévision : vigilance.</div><?php endif; ?><?php endif; ?></section>
<section class="card dashboard-grid">
<div class="card-header">
<h3>Liste — <?= e($def['label']) ?> (<?= count($rows) ?>)</h3>
</div>
<div class="table-wrapper">
<table>
<thead>
<tr><?php foreach ($fields as $key => $field): ?><th scope="col"><?= e($field['label']) ?></th><?php endforeach; ?><?php if ($module === 'parcelles'): ?><th>Prévisions liées</th><?php elseif ($module === 'previsions'): ?><th>Fenêtre agro</th><?php elseif ($module === 'planifications'): ?><th>Diagnostic</th>
<th>Prévision liée</th><?php endif; ?><th>Actions</th>
</tr>
</thead>
<tbody>
<?php if (!$rows): ?><tr>
<td colspan="<?= count($fields) + 3 ?>">Aucun enregistrement.</td>
</tr><?php endif; ?>
<?php foreach ($rows as $row): ?><tr><?php foreach ($fields as $key => $field): ?><td><?= e($key === 'parcelle_id' ? $row['parcelle_nom'] : displayValue($key, $row[$key], $field)) ?></td><?php endforeach; ?>
<?php if ($module === 'parcelles'): ?><td><?= e($row['nb_previsions']) ?></td><?php elseif ($module === 'previsions'): $status = calculerScoreFenetre($row); ?><td><span class="status-pill <?= e($status) ?>"><?= e($status) ?></span>
</td><?php elseif ($module === 'planifications'): ?><td><span class="status-pill <?= e($row['statut']) ?>"><?= e($row['statut']) ?></span>
<p><?= e($row['justification']) ?></p>
</td>
<td><?= $row['prevision_id'] ? e('Pluie : ' . $row['pluie_prevue'] . ' mm · Vent : ' . $row['vent_prevu'] . ' km/h') : 'Non disponible' ?></td><?php endif; ?>
<td>
<div class="row-actions"><a class="btn-secondary" href="<?= e(officeUrl($module, $parcel, (int)$row['id'])) ?>">Modifier</a><?php actionForm($module, (int)$row['id'], 'delete', 'Supprimer', 'btn-danger'); ?><?php if ($module === 'alertes' && (int)$row['active'] === 1) actionForm($module, (int)$row['id'], 'ack', 'Acquitter', 'btn-ack'); ?></div>
</td>
</tr><?php endforeach; ?></tbody>
</table>
</div>
</section>
<?php endif; ?><footer class="footer-note">TerraConnect · Aide à la décision agricole — seuils indicatifs, à valider sur le terrain.</footer>
</main><script src="script.js"></script></body></html>

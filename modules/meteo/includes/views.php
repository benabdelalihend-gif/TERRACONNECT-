<?php
declare(strict_types=1);
require_once __DIR__ . '/icons.php';
function dateLabel(string $value): string {
    return date('d/m/Y', strtotime($value));
}
function statusLabel(string $value): string {
    return ['FAVORABLE'=>'Favorable', 'VIGILANCE'=>'Vigilance', 'DECONSEILLE'=>'Déconseillé'][$value] ?? $value;
}
function friendlyLabel(string $value): string {
    return ['GEL'=>'Gel','CANICULE'=>'Canicule','FORTE_PLUIE'=>'Forte pluie','VENT_FORT'=>'Vent fort','STRESS_HYDRIQUE'=>'Stress hydrique','FAIBLE'=>'Faible','MOYEN'=>'Moyen','ELEVE'=>'Élevé','CAPTEUR_IOT'=>'Capteur IoT (déclaré)','API_METEO'=>'API météo (déclarée)','SAISIE_MANUELLE'=>'Saisie manuelle'][$value] ?? $value;
}
function fieldValue(array $values, string $key, array $field, ?int $parcel): string {
    $value = $values[$key] ?? ($key === 'parcelle_id' ? ($parcel ?? '') : ($key === 'date_releve' ? date('Y-m-d\TH:i') : ($key === 'date_prev' ? date('Y-m-d') : ($key === 'active' ? '1' : ''))));
    return $field['type'] === 'datetime-local' ? substr(str_replace(' ', 'T', (string) $value), 0, 16) : (string) $value;
}
function displayValue(string $key, mixed $value, array $field): string {
    if ($field['type'] === 'select') return friendlyLabel((string) (choices($field)[$value] ?? $value));
    return (string) $value;
}
function actionForm(string $entity, int $id, string $action, string $label, string $class, ?int $parcel): void { ?>
    <form method="post" action="<?= e(officeUrl($entity, $parcel)) ?>" class="inline-form" <?= $action === 'delete' ? 'data-confirm="Confirmer la suppression ?"' : '' ?>>
        <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
<input type="hidden" name="entity" value="<?= e($entity) ?>">
<input type="hidden" name="id" value="<?= $id ?>">
<input type="hidden" name="action" value="<?= e($action) ?>">
<button type="submit" class="<?= e($class) ?>"><?= e($label) ?></button>
    </form><?php }
?>
<?php
$title = 'Météo agricole';
$active = 'meteo';
$h = 'e';
$csrfToken = (new AuthController($pdo))->getCsrfToken();
$extraCss = ['../modules/meteo/assets/meteo.css'];
$extraJs = ['../modules/meteo/assets/meteo.js'];
require __DIR__ . '/../../../php/views/partials/' . ($office === 'admin' ? 'admin_top.php' : 'front_top.php');
?>
<div class="meteo-module" id="meteo-module">
<header class="meteo-heading"><div><span class="eyebrow">TERRACONNECT / AGRO-MÉTÉO</span><h1>Météo agricole</h1><p><?= $office === 'admin' ? 'Supervisez les données météo de toutes les exploitations.' : 'Anticipez les conditions météo et organisez vos interventions.' ?></p></div><div class="hero-meta"><span class="role-pill"><?= meteoIcon($office==='admin'?'fa-shield-halved':'fa-seedling') ?> <?= $office === 'admin' ? 'Administration' : 'Espace agriculteur' ?></span><span class="hero-date"><?= e(dateLabel(date('Y-m-d'))) ?> · Heure tunisienne</span></div></header>
<?php $icons=['dashboard'=>'fa-gauge-high','parcelles'=>'fa-map-location-dot','previsions'=>'fa-cloud-sun','donnees_climatiques'=>'fa-temperature-half','planifications'=>'fa-calendar-days','alertes'=>'fa-bell']; ?>
<nav class="meteo-nav" aria-label="Navigation météo">
<?php foreach (['dashboard'=>['label'=>'Vue d’ensemble']]+$definitions as $key=>$def): ?><a class="nav-btn <?= $module === $key ? 'active' : '' ?>" href="<?= e(officeUrl($key,$parcel)) ?>" <?= $module === $key ? 'aria-current="page"' : '' ?>><?= meteoIcon($icons[$key]) ?><?= e($def['label']) ?></a><?php endforeach; ?>
</nav>
<div class="meteo-toolbar"><div><span class="eyebrow">ESPACE DE TRAVAIL</span><h2 class="meteo-section-title"><?= e($module === 'dashboard' ? 'Vue d’ensemble' : $definitions[$module]['label']) ?></h2></div>
<?php if ($parcelles && $module !== 'parcelles'): ?><form method="get" action="<?= e($page) ?>" class="meteo-filter"><input type="hidden" name="module" value="<?= e($module) ?>"><label for="parcel-filter">Parcelle</label><select id="parcel-filter" name="parcelle_id"><?php if ($office==='admin'): ?><option value="">Toutes les parcelles</option><?php endif; ?><?php foreach ($parcelles as $p): ?><option value="<?= e($p['id']) ?>" <?= (int)$p['id'] === $parcel ? 'selected' : '' ?>><?= e($p['nom'] . ' — ' . $p['culture']) ?></option><?php endforeach; ?></select><?php if ($module==='dashboard'): ?><label for="activity-filter">Activité</label><select name="activite" id="activity-filter"><?php foreach (ACTIVITES as $act): ?><option <?= $activity===$act?'selected':'' ?>><?= e($act) ?></option><?php endforeach; ?></select><?php endif; ?><button class="btn-primary" type="submit">Afficher</button></form><?php endif; ?></div>
<?php if ($flash): ?><div class="notice <?= e($flash[1]) ?>" role="status"><?= e($flash[0]) ?></div><?php endif; ?>
<?php if (!$parcelles): ?><div class="notice">Aucune parcelle. <a href="<?= e(officeUrl('parcelles')) ?>">Créer une parcelle</a> pour commencer.</div><?php endif; ?>
<?php if ($module === 'dashboard'): ?>
<p class="data-note"><?= meteoIcon('fa-circle-info') ?> Prévisions enregistrées dans TerraConnect · pas de flux météo en direct.</p>
<?php require __DIR__ . '/dashboard_view.php'; ?>
<?php else: $def = $definitions[$module]; $fields = $def['fields']; ?>
<section class="card" id="meteo-editor">
<div class="card-header">
<div><span class="eyebrow">GESTION DES DONNÉES</span><h3><?= $editing ? 'Modifier' : 'Ajouter' ?> — <?= e($def['singular']) ?></h3></div><span class="muted">Tous les champs sont obligatoires</span>
</div>
<?php if ($errors): ?><div class="notice error" role="alert"><?= e($errors['_global'] ?? 'Vérifiez les champs signalés.') ?></div><?php endif; ?>
<?php if ($module !== 'parcelles' && !$parcelles): ?><p class="stack-list">Créez d’abord une parcelle.</p><?php else: ?>
<form method="post" action="<?= e(officeUrl($module, $parcel, $editing)) ?>" class="form-grid" data-meteo-validate data-entity="<?= e($module) ?>" novalidate>
<input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
<input type="hidden" name="entity" value="<?= e($module) ?>">
<input type="hidden" name="action" value="<?= $editing ? 'update' : 'create' ?>"><?php if ($editing): ?><input type="hidden" name="id" value="<?= $editing ?>"><?php endif; ?>
<?php foreach ($fields as $key => $field): $value = fieldValue($formValues, $key, $field, $parcel); $type = $field['type']; ?>
<label class="field" for="f-<?= e($key) ?>"><span><?= e($field['label']) ?></span>
<?php if ($type === 'select' || $type === 'parcel'): $options = $type === 'parcel' ? array_column($parcelles, 'nom', 'id') : choices($field); ?><select id="f-<?= e($key) ?>" name="<?= e($key) ?>" required aria-describedby="err-<?= e($key) ?>" <?= isset($errors[$key]) ? 'aria-invalid="true"' : '' ?>>
<option value="">Sélectionner</option><?php foreach ($options as $option => $label): ?><option value="<?= e($option) ?>" <?= (string)$option === $value ? 'selected' : '' ?>><?= e(friendlyLabel((string)$label)) ?></option><?php endforeach; ?></select>
<?php elseif ($type === 'textarea'): ?><textarea id="f-<?= e($key) ?>" name="<?= e($key) ?>" required maxlength="<?= $field['max'] ?>" aria-describedby="err-<?= e($key) ?>" <?= isset($errors[$key]) ? 'aria-invalid="true"' : '' ?> rows="3"><?= e($value) ?></textarea>
<?php else: ?><input id="f-<?= e($key) ?>" name="<?= e($key) ?>" type="<?= e($type) ?>" value="<?= e($value) ?>" required aria-describedby="err-<?= e($key) ?>" <?= isset($errors[$key]) ? 'aria-invalid="true"' : '' ?> <?= isset($field['max']) && $type === 'text' ? 'maxlength="' . $field['max'] . '"' : '' ?> <?= $type === 'number' ? 'min="' . $field['min'] . '" max="' . $field['max'] . '" step="' . $field['step'] . '"' : '' ?> <?= $key === 'coords' ? 'placeholder="36.81, 10.18"' : '' ?>><?php endif; ?>
<span class="error-text" id="err-<?= e($key) ?>" aria-live="polite"><?= e($errors[$key] ?? '') ?></span>
</label><?php endforeach; ?>
<div class="form-actions">
<button type="submit" class="btn-primary"><?= $editing ? 'Enregistrer les modifications' : 'Enregistrer' ?></button><?php if ($editing): ?><a class="btn-secondary" href="<?= e(officeUrl($module, $parcel)) ?>">Annuler</a><?php endif; ?></div>
</form>
<?php if ($module === 'planifications'): ?><div id="liveDiagnosticBox" class="diagnostic-box" role="status">Le diagnostic météo est calculé automatiquement. Sans prévision : vigilance.</div><?php endif; ?><?php endif; ?></section>
<section class="card dashboard-grid">
<div class="card-header">
<div><span class="eyebrow">HISTORIQUE</span><h3><?= e($def['label']) ?> <span class="count-chip"><?= $totalRows ?></span></h3></div><a class="text-link" href="#meteo-editor">+ Nouvel enregistrement</a>
</div>
<form class="list-search" method="get" action="<?= e($page) ?>"><input type="hidden" name="module" value="<?= e($module) ?>"><?php if ($parcel !== null): ?><input type="hidden" name="parcelle_id" value="<?= $parcel ?>"><?php endif; ?><label for="meteo-search" class="sr-only">Rechercher dans les enregistrements</label><input id="meteo-search" type="search" name="q" value="<?= e($search) ?>" placeholder="Rechercher dans les enregistrements…" maxlength="100"><button type="submit" class="btn-primary"><?= meteoIcon('fa-magnifying-glass') ?> Rechercher</button><?php if ($search!==''): ?><a class="btn-secondary" href="<?= e(officeUrl($module,$parcel)) ?>">Effacer</a><?php endif; ?></form>
<details class="technical-info"><summary>Informations techniques</summary><p class="muted">Source : <?= e($databaseName . '.meteo_' . $module) ?><?= $databasePort !== null ? e(' · Port MySQL : ' . $databasePort) : '' ?></p></details>
<div class="table-wrapper">
<table>
<thead>
<tr><th scope="col">ID</th><?php foreach ($fields as $key => $field): ?><th scope="col"><?= e($field['label']) ?></th><?php endforeach; ?><?php if ($module === 'parcelles'): ?><th>Prévisions liées</th><?php elseif ($module === 'previsions'): ?><th>Fenêtre agro</th><?php elseif ($module === 'planifications'): ?><th>Diagnostic</th>
<th>Prévision liée</th><?php endif; ?><th>Actions</th>
</tr>
</thead>
<tbody>
<?php if (!$rows): ?><tr>
<td colspan="<?= count($fields) + ($module === 'planifications' ? 4 : (in_array($module, ['parcelles','previsions'], true) ? 3 : 2)) ?>"><?= $search !== '' ? 'Aucun résultat pour cette recherche.' : 'Aucun enregistrement. Utilisez le formulaire pour commencer.' ?></td>
</tr><?php endif; ?>
<?php foreach ($rows as $row): ?><tr><td><?= e($row['id']) ?></td><?php foreach ($fields as $key => $field): ?><td><?= e($key === 'parcelle_id' ? $row['parcelle_nom'] : displayValue($key, $row[$key], $field)) ?></td><?php endforeach; ?>
<?php if ($module === 'parcelles'): ?><td><?= e($row['nb_previsions']) ?></td><?php elseif ($module === 'previsions'): $status = calculerScoreFenetre($row); ?><td><span class="status-pill <?= e($status) ?>"><?= e(statusLabel($status)) ?></span>
</td><?php elseif ($module === 'planifications'): ?><td><span class="status-pill <?= e($row['statut']) ?>"><?= e(statusLabel($row['statut'])) ?></span>
<p><?= e($row['justification']) ?></p>
</td>
<td><?= $row['prevision_id'] ? e('Pluie : ' . $row['pluie_prevue'] . ' mm · Vent : ' . $row['vent_prevu'] . ' km/h') : 'Non disponible' ?></td><?php endif; ?>
<td>
<div class="row-actions"><a class="btn-secondary" href="<?= e(officeUrl($module, $parcel, (int)$row['id'])) ?>#meteo-editor">Modifier</a><?php actionForm($module, (int)$row['id'], 'delete', 'Supprimer', 'btn-danger', $parcel); ?><?php if ($module === 'alertes' && (int)$row['active'] === 1) actionForm($module, (int)$row['id'], 'ack', 'Acquitter', 'btn-ack', $parcel); ?></div>
</td>
</tr><?php endforeach; ?></tbody>
</table>
</div>
<div class="pagination"><span><?= $totalRows ? (($pageNumber-1)*$perPage+1).'–'.min($pageNumber*$perPage,$totalRows).' sur '.$totalRows : '0 résultat' ?></span><div><?php if ($pageNumber>1): ?><a class="btn-secondary" href="<?= e(officeUrl($module,$parcel,null,['q'=>$search,'p'=>$pageNumber-1])) ?>">← Précédent</a><?php endif; ?><span>Page <?= $pageNumber ?> / <?= $pageCount ?></span><?php if ($pageNumber<$pageCount): ?><a class="btn-secondary" href="<?= e(officeUrl($module,$parcel,null,['q'=>$search,'p'=>$pageNumber+1])) ?>">Suivant →</a><?php endif; ?></div></div>
</section>
<?php endif; ?><div class="footer-note">TerraConnect · Aide à la décision agricole — seuils indicatifs, à valider sur le terrain.</div>
</div>
<?php require __DIR__ . '/../../../php/views/partials/' . ($office === 'admin' ? 'admin_bottom.php' : 'front_bottom.php'); ?>

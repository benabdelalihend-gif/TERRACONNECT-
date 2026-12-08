<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/validation.php';
require_once __DIR__ . '/../includes/repository.php';

$count = 0;
function expect(bool $condition, string $label): void {
    global $count;
    if (!$condition) { fwrite(STDERR, "FAIL: $label\n"); exit(1); }
    $count++;
    echo "OK: $label\n";
}
function errorsFor(string $entity, array $data): array { return validateEntity($entity, $data, [1, 2])[1]; }
$parcel = ['nom'=>'Parcelle Test', 'culture'=>'Blé', 'superficie'=>'1.25', 'coords'=>'36.81° N, 10.18° E'];
expect(!errorsFor('parcelles', $parcel), 'Parcelle valide');
expect(!errorsFor('parcelles', array_replace($parcel, ['coords'=>'-36.81, -10.18'])), 'GPS décimal signé');
expect(isset(errorsFor('parcelles', array_replace($parcel, ['coords'=>'91, 10']))['coords']), 'Latitude invalide');
expect(isset(errorsFor('parcelles', array_replace($parcel, ['coords'=>'abc']))['coords']), 'GPS mal formé');
expect(isset(errorsFor('parcelles', array_replace($parcel, ['superficie'=>'0']))['superficie']), 'Superficie nulle');
expect(isset(errorsFor('parcelles', array_replace($parcel, ['nom'=>'  ']))['nom']), 'Texte vide');
expect(isset(errorsFor('parcelles', array_replace($parcel, ['nom'=>str_repeat('é', 101)]))['nom']), 'Longueur Unicode');
expect(isset(errorsFor('parcelles', array_replace($parcel, ['nom'=>['x']]))['nom']), 'Tableau injecté rejeté');
$weather = ['parcelle_id'=>'1', 'date_prev'=>'2028-02-29', 'temp_min'=>'10', 'temp_max'=>'24', 'pluie'=>'0', 'humidite'=>'55', 'vent'=>'12'];
expect(!errorsFor('previsions', $weather), 'Prévision valide');
foreach (['parcelle_id'=>'99','date_prev'=>'2027-02-29','temp_max'=>'-1','pluie'=>'-1','humidite'=>'101','vent'=>'401'] as $key=>$value) {
    expect(isset(errorsFor('previsions', array_replace($weather, [$key=>$value]))[$key]), "Prévision invalide : $key");
}
expect(isset(errorsFor('previsions', array_replace($weather, ['humidite'=>'33.5']))['humidite']), 'Humidité entière');
expect(isset(errorsFor('previsions', array_replace($weather, ['pluie'=>'1.234']))['pluie']), 'Précision décimale');
$reading = ['parcelle_id'=>'1','date_releve'=>'2026-12-08T15:30','source'=>'SAISIE_MANUELLE','temp'=>'12.5','pluie'=>'2','humidite_sol'=>'35'];
[$values, $errors] = validateEntity('donnees_climatiques', $reading, [1]);
expect(!$errors && $values['date_releve']==='2026-12-08 15:30:00', 'Conversion date relevé');
expect(isset(errorsFor('donnees_climatiques', array_replace($reading, ['source'=>'inconnue']))['source']), 'Source autorisée');
expect(isset(errorsFor('donnees_climatiques', array_replace($reading, ['humidite_sol'=>'101']))['humidite_sol']), 'Humidité sol limitée');
$plan = ['parcelle_id'=>'1','date_prev'=>'2026-12-09','activite'=>'Irrigation'];
expect(!errorsFor('planifications', $plan), 'Planification valide');
expect(isset(errorsFor('planifications', array_replace($plan,['activite'=>'inconnue']))['activite']), 'Activité autorisée');
$alert = ['parcelle_id'=>'1','type_alerte'=>'GEL','criticite'=>'MOYEN','message'=>'Surveiller la parcelle','active'=>'0'];
expect(!errorsFor('alertes', $alert), 'Alerte acquittée valide');
expect(isset(errorsFor('alertes', array_replace($alert,['active'=>'2']))['active']), 'État booléen');
expect(isset(errorsFor('alertes', array_replace($alert,['criticite'=>'URGENT']))['criticite']), 'Criticité autorisée');
expect(validId('1') === 1 && validId('0') === null && validId(['1']) === null, 'Validation identifiants');
expect(calculerScoreFenetre($weather) === 'FAVORABLE', 'Fenêtre favorable');
expect(calculerScoreFenetre(array_replace($weather,['pluie'=>3])) === 'VIGILANCE', 'Pluie modérée');
expect(calculerScoreFenetre(array_replace($weather,['vent'=>26])) === 'DECONSEILLE', 'Vent fort');
expect(calculerScoreFenetre(array_replace($weather,['temp_min'=>2])) === 'DECONSEILLE', 'Gel : seuil inclusif');
expect(evaluerActiviteSelonMeteo('Pulvérisation / Traitement', array_replace($weather,['pluie'=>3]))['statut'] === 'DECONSEILLE', 'Pulvérisation sensible à la pluie');
expect(evaluerActiviteSelonMeteo('Irrigation', array_replace($weather,['pluie'=>8]))['statut'] === 'DECONSEILLE', 'Irrigation pluie ≥ 8');
expect(evaluerActiviteSelonMeteo('Semis', null)['statut'] === 'VIGILANCE', 'Prévision manquante');
expect(evaluerActiviteSelonMeteo('Récolte', $weather)['statut'] === 'FAVORABLE', 'Récolte');
expect(storedValuesMatch('parcelles', ['superficie'=>'2.50','nom'=>'Nord'], ['superficie'=>'2.5','nom'=>'Nord']), 'Relecture SQL : décimales équivalentes');
expect(!storedValuesMatch('parcelles', ['superficie'=>'2.50'], ['superficie'=>'3.5']), 'Relecture SQL : valeur différente');
expect(!storedValuesMatch('parcelles', ['nom'=>'Nord'], ['nom'=>'Sud']), 'Relecture SQL : texte différent');
expect(!storedValuesMatch('parcelles', [], ['nom'=>'Nord']), 'Relecture SQL : champ absent');
expect(storedValuesMatch('alertes', ['active'=>0], ['active'=>'0']), 'Relecture SQL : statut numérique');
require_once __DIR__ . '/../includes/dashboard.php';
$start = new DateTimeImmutable('2026-12-08');
$weatherA = ['date_prev'=>'2026-12-08','parcelle_id'=>1,'pluie'=>0,'vent'=>10,'temp_min'=>9,'temp_max'=>19];
$weatherB = array_replace($weatherA,['date_prev'=>'2026-12-10','pluie'=>15]);
$summary = summarizeWeather([$weatherA,$weatherB], ACTIVITES[0]);
expect($summary['counts'] === ['FAVORABLE'=>1,'VIGILANCE'=>0,'DECONSEILLE'=>1], 'Répartition des diagnostics');
expect($summary['best']['date_prev'] === '2026-12-08', 'Première fenêtre favorable');
expect($summary['rain'] === 15.0, 'Cumul des précipitations enregistrées');
expect(summarizeWeather([], ACTIVITES[0])['best'] === null, 'Aucune recommandation inventée');
expect(summarizeWeather([$weatherB], ACTIVITES[0])['best'] === null, 'Pas de fenêtre favorable en cas de pluie forte');
$week=weatherCalendar($summary['days'],$start);
expect(count($week)===7 && $week[1]['forecast']===null && $week[2]['forecast']['pluie']===15, 'Sept jours et données manquantes');
expect($week[6]['date']==='2026-12-14', 'Fin exacte de l’horizon');
[, $from, , $params] = rowQuery('previsions',1,2,'test%_!');
expect(str_contains($from,'p.owner_id=:owner') && str_contains($from,'e.parcelle_id=:pid'), 'Recherche conserve le contrôle d’accès');
expect($params['search']==='%test!%!_!!%' && $params['pid']===1 && $params['owner']===2, 'Recherche LIKE littérale paramétrée');
expect(!str_contains($from,'test%_!'), 'Pas de saisie brute dans SQL');
try { rowQuery('invalide',null,null); expect(false,'Entité invalide refusée'); } catch (InvalidArgumentException) { expect(true,'Entité invalide refusée'); }
echo "\n$count tests réussis.\n";

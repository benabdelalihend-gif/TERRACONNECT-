<?php
require_once __DIR__ . '/config/db.php';
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
header('Content-Type: application/json; charset=utf-8');
if (empty($_SESSION['user_id'])) { http_response_code(401); echo json_encode(['error'=>'Connexion requise']); exit; }
$pid = (int)($_GET['parcelle_id'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM parcelles WHERE id=? AND user_id=?');
$stmt->execute([$pid, (int)$_SESSION['user_id']]);
$parcel = $stmt->fetch();
if (!$parcel || $parcel['latitude'] === null || $parcel['longitude'] === null) { http_response_code(404); echo json_encode(['error'=>'Parcelle introuvable ou coordonnées manquantes']); exit; }
$url = 'https://api.open-meteo.com/v1/forecast?'.http_build_query([
 'latitude'=>$parcel['latitude'], 'longitude'=>$parcel['longitude'],
 'daily'=>'weather_code,temperature_2m_max,temperature_2m_min,precipitation_sum,precipitation_probability_max,wind_speed_10m_max',
 'current'=>'temperature_2m,relative_humidity_2m,precipitation,wind_speed_10m,weather_code', 'forecast_days'=>7, 'timezone'=>'auto'
]);
$context = stream_context_create(['http'=>['timeout'=>12,'header'=>"User-Agent: TerraConnect/1.0\r\n"]]);
$json = @file_get_contents($url, false, $context);
if ($json === false) { http_response_code(502); echo json_encode(['error'=>'Impossible de joindre le service météo. Vérifiez Internet et réessayez.']); exit; }
$data = json_decode($json, true);
if (!$data || empty($data['daily']['time'])) { http_response_code(502); echo json_encode(['error'=>'Réponse météo invalide']); exit; }
$daily = $data['daily'];
$culture = strtolower((string)$parcel['culture']);
$isOlive = strpos($culture, 'oliv') !== false;
$isCereal = strpos($culture, 'bl') !== false;
$isSensitiveVeg = (strpos($culture, 'tomate') !== false || strpos($culture, 'pomme') !== false || strpos($culture, 'agrume') !== false);
$frostLimit = $isOlive ? -2 : ($isCereal ? 0 : 2);
$heatLimit = $isCereal ? 33 : ($isSensitiveVeg ? 35 : ($isOlive ? 38 : 36));
$dryRainLimit = $isOlive ? 5 : ($isCereal ? 8 : ($isSensitiveVeg ? 12 : 8));
$humidity = $data['current']['relative_humidity_2m'] ?? 0;
$pdo->beginTransaction();
try {
  $save = $pdo->prepare('INSERT INTO previsions (parcelle_id,date_prev,temp_min,temp_max,pluie,humidite,vent,probabilite_pluie,weather_code) VALUES (?,?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE temp_min=VALUES(temp_min),temp_max=VALUES(temp_max),pluie=VALUES(pluie),humidite=VALUES(humidite),vent=VALUES(vent),probabilite_pluie=VALUES(probabilite_pluie),weather_code=VALUES(weather_code)');
  $pdo->prepare('UPDATE alertes SET active=0 WHERE parcelle_id=?')->execute([$pid]);
  $alerts = [];
  foreach ($daily['time'] as $i=>$date) {
    $tmin=(float)$daily['temperature_2m_min'][$i]; $tmax=(float)$daily['temperature_2m_max'][$i];
    $rain=(float)$daily['precipitation_sum'][$i]; $wind=(float)$daily['wind_speed_10m_max'][$i];
    $prob=(int)($daily['precipitation_probability_max'][$i] ?? 0); $code=(int)$daily['weather_code'][$i];
    $save->execute([$pid,$date,$tmin,$tmax,$rain,(int)$humidity,$wind,$prob,$code]);
    $add = function($type,$level,$message) use (&$alerts,$date) { $alerts[]=['date'=>$date,'type'=>$type,'level'=>$level,'message'=>$message]; };
    if ($tmin <= $frostLimit) $add('GEL','ELEVE',"Risque de gel pour la culture {$parcel['culture']} le $date (min. {$tmin}°C). Vérifiez les mesures de protection adaptées.");
    if ($tmax >= $heatLimit) $add('CHALEUR_CULTURE','ELEVE',"Température élevée pour la culture {$parcel['culture']} le $date (max. {$tmax}°C). Surveillez le stress thermique et les besoins en eau.");
    if ($rain >= 20) $add('FORTE_PLUIE','ELEVE',"Pluie importante prévue le $date ({$rain} mm). Vérifiez le drainage de la parcelle.");
    if ($wind >= 40) $add('VENT_FORT','MOYEN',"Vent fort prévu le $date ({$wind} km/h). Adaptez les travaux agricoles.");
    if ($code === 95) $add('RISQUE_ORAGE','MOYEN',"Orage possible le $date selon les prévisions. Consultez les bulletins officiels.");
    if (in_array($code,[96,99],true)) $add('RISQUE_GRELE','ELEVE',"Orage avec grêle possible le $date selon le code météo. Ce signal reste indicatif : consultez les alertes officielles.");
  }
  // Simple 7-day rainfall indicator; this is not a soil-moisture measurement.
  $rain7 = array_sum(array_map('floatval',$daily['precipitation_sum']));
  if ($rain7 < $dryRainLimit) $alerts[]=['date'=>date('Y-m-d'),'type'=>'VIGILANCE_SECHERESSE','level'=>'MOYEN','message'=>"Pour la culture {$parcel['culture']}, le cumul de pluie prévu sur 7 jours est faible ({$rain7} mm). Vérifiez l'humidité réelle du sol et les besoins en eau."];
  $ins = $pdo->prepare('INSERT INTO alertes (parcelle_id,type_alerte,criticite,message,active) VALUES (?,?,?,?,1)');
  foreach ($alerts as $a) $ins->execute([$pid,$a['type'],$a['level'],$a['message']]);
  $pdo->commit();
} catch (Throwable $e) { $pdo->rollBack(); http_response_code(500); echo json_encode(['error'=>'Erreur pendant l’enregistrement des prévisions']); exit; }
echo json_encode(['success'=>true,'parcelle'=>$parcel['nom'],'daily'=>$daily,'humidity'=>$humidity,'current'=>($data['current']??[]),'alerts'=>$alerts,'rain_7_days'=>$rain7], JSON_UNESCAPED_UNICODE);

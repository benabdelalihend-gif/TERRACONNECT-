<?php
declare(strict_types=1);
// À exécuter uniquement sur une base de test neuve et vide, jamais sur les données réelles.
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/repository.php';
if (getenv('DB_NAME') !== 'terraconnect_test') { fwrite(STDERR, "Définissez DB_NAME=terraconnect_test.\n"); exit(1); }
$pdo = db();
if ((int)query($pdo, 'SELECT COUNT(*) FROM parcelles')->fetchColumn() !== 0) { fwrite(STDERR, "Base de test non vide.\n"); exit(1); }
function check(bool $value, string $label): void { if (!$value) throw new RuntimeException("FAIL: $label"); echo "OK: $label\n"; }
function lastId(PDO $pdo, string $table): int { return (int)query($pdo,"SELECT MAX(id) FROM $table")->fetchColumn(); }
$parcel = ['nom'=>'Test','culture'=>'Blé','superficie'=>'1.5','coords'=>'36.81, 10.18'];
saveRow($pdo,'parcelles',$parcel,null); $pid=lastId($pdo,'parcelles');
check(findRow($pdo,'parcelles',$pid)['nom']==='Test','Create/read parcelle');
saveRow($pdo,'parcelles',array_replace($parcel,['nom'=>'Test modifié']),$pid);
check(findRow($pdo,'parcelles',$pid)['nom']==='Test modifié','Update parcelle');
$forecast = ['parcelle_id'=>$pid,'date_prev'=>'2030-01-01','temp_min'=>10,'temp_max'=>22,'pluie'=>0,'humidite'=>50,'vent'=>10];
saveRow($pdo,'previsions',$forecast,null); $fid=lastId($pdo,'previsions');
check(listRows($pdo,'previsions',$pid)[0]['parcelle_nom']==='Test modifié','Jointure parcelle/prévision');
try { saveRow($pdo,'previsions',$forecast,null); throw new RuntimeException('Doublon accepté'); } catch (PDOException $e) { check((string)$e->getCode()==='23000','Doublon rejeté'); }
$plan = ['parcelle_id'=>$pid,'date_prev'=>'2030-01-01','activite'=>'Pulvérisation / Traitement'];
saveRow($pdo,'planifications',$plan,null); $planId=lastId($pdo,'planifications');
check(findRow($pdo,'planifications',$planId)['statut']==='FAVORABLE','Create planification et calcul');
saveRow($pdo,'previsions',array_replace($forecast,['pluie'=>15]),$fid);
check(findRow($pdo,'planifications',$planId)['statut']==='DECONSEILLE','Recalcul après update prévision');
check((int)listRows($pdo,'planifications',$pid)[0]['prevision_id']===$fid,'LEFT JOIN prévision/planification');
saveRow($pdo,'planifications',array_replace($plan,['activite'=>'Irrigation']),$planId);
check(findRow($pdo,'planifications',$planId)['activite']==='Irrigation','Update planification');
$reading=['parcelle_id'=>$pid,'date_releve'=>'2030-01-01 08:00:00','source'=>'SAISIE_MANUELLE','temp'=>15,'pluie'=>0,'humidite_sol'=>40];
saveRow($pdo,'donnees_climatiques',$reading,null); $rid=lastId($pdo,'donnees_climatiques');
saveRow($pdo,'donnees_climatiques',array_replace($reading,['temp'=>20]),$rid);
check((float)listRows($pdo,'donnees_climatiques',$pid)[0]['temp']===20.0,'Create/read/update relevé');
$alert=['parcelle_id'=>$pid,'type_alerte'=>'GEL','criticite'=>'MOYEN','message'=>'Test','active'=>1];
saveRow($pdo,'alertes',$alert,null); $aid=lastId($pdo,'alertes');
saveRow($pdo,'alertes',array_replace($alert,['active'=>0]),$aid);
check((int)listRows($pdo,'alertes',$pid)[0]['active']===0,'Create/read/update alerte');
try { deleteRow($pdo,'parcelles',$pid); throw new RuntimeException('Suppression dangereuse acceptée'); } catch (DomainException $e) { check(true,'Protection parcelle liée'); }
deleteRow($pdo,'previsions',$fid);
check(findRow($pdo,'previsions',$fid)===null && findRow($pdo,'planifications',$planId)['statut']==='VIGILANCE','Delete prévision + recalcul');
foreach (['planifications'=>$planId,'donnees_climatiques'=>$rid,'alertes'=>$aid,'parcelles'=>$pid] as $table=>$id) { deleteRow($pdo,$table,$id); check(findRow($pdo,$table,$id)===null,"Delete $table"); }
echo "Tests d’intégration réussis.\n";

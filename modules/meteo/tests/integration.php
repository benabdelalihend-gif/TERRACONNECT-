<?php
declare(strict_types=1);
// À exécuter uniquement sur une base de test neuve et vide, jamais sur les données réelles.
require_once __DIR__ . '/../includes/repository.php';
if (getenv('DB_NAME') !== 'terraconnect_test') { fwrite(STDERR, "Définissez DB_NAME=terraconnect_test.\n"); exit(1); }
$pdo = new PDO('mysql:host=' . (getenv('DB_HOST') ?: '127.0.0.1') . ';port=' . (getenv('DB_PORT') ?: '3306') . ';dbname=terraconnect_test;charset=utf8mb4', getenv('DB_USER') ?: 'root', getenv('DB_PASSWORD') ?: '', [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES=>false]);
if ((int)query($pdo, 'SELECT COUNT(*) FROM meteo_parcelles')->fetchColumn() !== 0) { fwrite(STDERR, "Base de test non vide.\n"); exit(1); }
function check(bool $value, string $label): void { if (!$value) throw new RuntimeException("FAIL: $label"); echo "OK: $label\n"; }
function lastId(PDO $pdo, string $table): int { return (int)query($pdo,"SELECT MAX(id) FROM meteo_$table")->fetchColumn(); }
// Les comptes sont créés dans la base de test exclusivement.
foreach (['meteo_test_a','meteo_test_b'] as $name) {
    query($pdo, "INSERT INTO users (username,email,password,role) VALUES (:n,:e,:p,'user')", ['n'=>$name,'e'=>$name.'@example.test','p'=>password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT)]);
}
$actor = (int)query($pdo, 'SELECT id FROM users WHERE username=:n',['n'=>'meteo_test_a'])->fetchColumn();
$other = (int)query($pdo, 'SELECT id FROM users WHERE username=:n',['n'=>'meteo_test_b'])->fetchColumn();
$parcel = ['nom'=>'Test','culture'=>'Blé','superficie'=>'1.5','coords'=>'36.81, 10.18'];
saveRow($pdo,'parcelles',$parcel,null,$actor,$actor); $pid=lastId($pdo,'parcelles');
check(findRow($pdo,'parcelles',$pid,$actor)['nom']==='Test','Create/read parcelle');
check(findRow($pdo,'parcelles',$pid,$other)===null && listRows($pdo,'parcelles',null,$other)===[],'Isolation entre utilisateurs');
check(findRow($pdo,'parcelles',$pid,null)!==null,'Accès global administrateur');
try { saveRow($pdo,'parcelles',$parcel,$pid,$other,$other); throw new RuntimeException('Modification étrangère acceptée'); } catch (DomainException $e) { check(true,'Modification étrangère refusée'); }
$modified = saveRow($pdo,'parcelles',array_replace($parcel,['nom'=>'Test modifié']),$pid,$actor,$actor);
check($modified === ['id'=>$pid,'changed'=>true], 'Résultat modification confirmée');
$unchanged = saveRow($pdo,'parcelles',array_replace($parcel,['nom'=>'Test modifié']),$pid,$actor,$actor);
check($unchanged === ['id'=>$pid,'changed'=>false], 'Résultat aucune modification');
check(findRow($pdo,'parcelles',$pid)['nom']==='Test modifié','Update parcelle');
$forecast = ['parcelle_id'=>$pid,'date_prev'=>'2030-01-01','temp_min'=>10,'temp_max'=>22,'pluie'=>0,'humidite'=>50,'vent'=>10];
saveRow($pdo,'previsions',$forecast,null,$actor,$actor); $fid=lastId($pdo,'previsions');
check(listRows($pdo,'previsions',$pid)[0]['parcelle_nom']==='Test modifié','Jointure parcelle/prévision');
check(countRows($pdo,'previsions',$pid,$actor,'Test modifié')===1,'Recherche avec jointure');
check(countRows($pdo,'previsions',$pid,$other,'Test modifié')===0,'Recherche isolée par utilisateur');
check(countRows($pdo,'previsions',$pid,$actor,'%')===0,'Recherche caractère spécial littéral');
check(count(listRows($pdo,'previsions',$pid,$actor,1,0))===1 && listRows($pdo,'previsions',$pid,$actor,1,1)===[],'Pagination SQL');
check(count(weatherPeriod($pdo,$pid,$actor,'2030-01-01','2030-01-07'))===1 && weatherPeriod($pdo,$pid,$actor,'2030-01-02','2030-01-07')===[],'Filtre horizon météo');
try { saveRow($pdo,'previsions',$forecast,null,$actor,$actor); throw new RuntimeException('Doublon accepté'); } catch (PDOException $e) { check((string)$e->getCode()==='23000','Doublon rejeté'); }
$plan = ['parcelle_id'=>$pid,'date_prev'=>'2030-01-01','activite'=>'Pulvérisation / Traitement'];
saveRow($pdo,'planifications',$plan,null,$actor,$actor); $planId=lastId($pdo,'planifications');
check(findRow($pdo,'planifications',$planId)['statut']==='FAVORABLE','Create planification et calcul');
saveRow($pdo,'previsions',array_replace($forecast,['pluie'=>15]),$fid,$actor,$actor);
check(findRow($pdo,'planifications',$planId)['statut']==='DECONSEILLE','Recalcul après update prévision');
check((int)listRows($pdo,'planifications',$pid)[0]['prevision_id']===$fid,'LEFT JOIN prévision/planification');
saveRow($pdo,'planifications',array_replace($plan,['activite'=>'Irrigation']),$planId,$actor,$actor);
check(findRow($pdo,'planifications',$planId)['activite']==='Irrigation','Update planification');
$reading=['parcelle_id'=>$pid,'date_releve'=>'2030-01-01 08:00:00','source'=>'SAISIE_MANUELLE','temp'=>15,'pluie'=>0,'humidite_sol'=>40];
saveRow($pdo,'donnees_climatiques',$reading,null,$actor,$actor); $rid=lastId($pdo,'donnees_climatiques');
saveRow($pdo,'donnees_climatiques',array_replace($reading,['temp'=>20]),$rid,$actor,$actor);
check((float)listRows($pdo,'donnees_climatiques',$pid)[0]['temp']===20.0,'Create/read/update relevé');
$alert=['parcelle_id'=>$pid,'type_alerte'=>'GEL','criticite'=>'MOYEN','message'=>'Test','active'=>1];
saveRow($pdo,'alertes',$alert,null,$actor,$actor); $aid=lastId($pdo,'alertes');
saveRow($pdo,'alertes',array_replace($alert,['active'=>0]),$aid,$actor,$actor);
check((int)listRows($pdo,'alertes',$pid)[0]['active']===0,'Create/read/update alerte');
try { deleteRow($pdo,'parcelles',$pid,$actor); throw new RuntimeException('Suppression dangereuse acceptée'); } catch (DomainException $e) { check(true,'Protection parcelle liée'); }
deleteRow($pdo,'previsions',$fid,$actor);
check(findRow($pdo,'previsions',$fid)===null && findRow($pdo,'planifications',$planId)['statut']==='VIGILANCE','Delete prévision + recalcul');
foreach (['planifications'=>$planId,'donnees_climatiques'=>$rid,'alertes'=>$aid,'parcelles'=>$pid] as $table=>$id) { deleteRow($pdo,$table,$id,$actor); check(findRow($pdo,$table,$id)===null,"Delete $table"); }
query($pdo, 'DELETE FROM users WHERE id IN (:a,:b)', ['a'=>$actor,'b'=>$other]);
echo "Tests d’intégration réussis.\n";

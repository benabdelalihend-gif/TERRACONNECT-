<?php
header('Content-Type: application/json; charset=utf-8');
session_start();
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/agro_logic.php';
if (empty($_SESSION['user_id'])) { http_response_code(401); echo json_encode(['error'=>'Connexion requise']); exit; }
$pid=(int)($_GET['parcelle_id']??0); $date=$_GET['date_prev']??''; $activity=$_GET['activite']??'Pulvérisation / Traitement';
$own=$pdo->prepare('SELECT id FROM parcelles WHERE id=? AND user_id=?');$own->execute([$pid,(int)$_SESSION['user_id']]);
if(!$own->fetch()){http_response_code(404);echo json_encode(['error'=>'Parcelle introuvable']);exit;}
$stmt=$pdo->prepare('SELECT * FROM previsions WHERE parcelle_id=? AND date_prev=? LIMIT 1');$stmt->execute([$pid,$date]);
echo json_encode(evaluerActiviteSelonMeteo($activity,$stmt->fetch()?:null),JSON_UNESCAPED_UNICODE);

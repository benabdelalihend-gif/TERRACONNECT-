<?php
$hosts = ['127.0.0.1', 'localhost'];
$ports = [3306, 3307];
$dbname = 'terraconnect';
$username = 'root';
$password = '';
$options = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_TIMEOUT => 3];
$pdo = null; $lastError = '';
foreach ($hosts as $host) {
    foreach ($ports as $port) {
        try {
            $serverPdo = new PDO("mysql:host=$host;port=$port;charset=utf8mb4", $username, $password, $options);
            $serverPdo->exec("CREATE DATABASE IF NOT EXISTS `$dbname` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            $pdo = new PDO("mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4", $username, $password, $options);
            break 2;
        } catch (PDOException $e) { $lastError = $e->getMessage(); }
    }
}
if (!$pdo) {
    http_response_code(500);
    die('<div style="font-family:Arial;max-width:700px;margin:40px auto;padding:22px;background:#fff1f2;border:1px solid #fecdd3;border-radius:12px;color:#881337"><h2>Connexion MySQL impossible</h2><p>Démarrez MySQL depuis XAMPP, puis actualisez la page.</p><small>'.htmlspecialchars($lastError).'</small></div>');
}

// Safe, non-destructive schema setup: existing records are not dropped.
$pdo->exec("CREATE TABLE IF NOT EXISTS users (
 id INT AUTO_INCREMENT PRIMARY KEY, nom VARCHAR(120) NOT NULL, email VARCHAR(190) NOT NULL UNIQUE,
 password_hash VARCHAR(255) NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$pdo->exec("CREATE TABLE IF NOT EXISTS parcelles (
 id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NULL, nom VARCHAR(100) NOT NULL, culture VARCHAR(100) NOT NULL,
 superficie DECIMAL(8,2) NOT NULL, coords VARCHAR(100) NULL, latitude DECIMAL(10,7) NULL, longitude DECIMAL(10,7) NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, INDEX(user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$columns = $pdo->query("SHOW COLUMNS FROM parcelles")->fetchAll(PDO::FETCH_COLUMN);
if (!in_array('user_id', $columns, true)) $pdo->exec("ALTER TABLE parcelles ADD user_id INT NULL");
if (!in_array('latitude', $columns, true)) $pdo->exec("ALTER TABLE parcelles ADD latitude DECIMAL(10,7) NULL");
if (!in_array('longitude', $columns, true)) $pdo->exec("ALTER TABLE parcelles ADD longitude DECIMAL(10,7) NULL");
if (!in_array('created_at', $columns, true)) $pdo->exec("ALTER TABLE parcelles ADD created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP");
$pdo->exec("CREATE TABLE IF NOT EXISTS previsions (
 id INT AUTO_INCREMENT PRIMARY KEY, parcelle_id INT NOT NULL, date_prev DATE NOT NULL,
 temp_min DECIMAL(4,1) NOT NULL, temp_max DECIMAL(4,1) NOT NULL, pluie DECIMAL(5,1) NOT NULL DEFAULT 0,
 humidite INT NOT NULL DEFAULT 50, vent DECIMAL(5,1) NOT NULL DEFAULT 0,
 probabilite_pluie INT NULL, weather_code INT NULL,
 UNIQUE KEY uq_parcelle_date (parcelle_id,date_prev),
 FOREIGN KEY (parcelle_id) REFERENCES parcelles(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$prevCols = $pdo->query("SHOW COLUMNS FROM previsions")->fetchAll(PDO::FETCH_COLUMN);
if (!in_array('probabilite_pluie', $prevCols, true)) $pdo->exec("ALTER TABLE previsions ADD probabilite_pluie INT NULL");
if (!in_array('weather_code', $prevCols, true)) $pdo->exec("ALTER TABLE previsions ADD weather_code INT NULL");
// Add the unique key once; remove duplicate legacy forecasts only during this migration.
$idx = $pdo->query("SHOW INDEX FROM previsions WHERE Key_name='uq_parcelle_date'")->fetch();
if (!$idx) {
    $pdo->exec("DELETE p1 FROM previsions p1 INNER JOIN previsions p2 ON p1.parcelle_id=p2.parcelle_id AND p1.date_prev=p2.date_prev AND p1.id<p2.id");
    $pdo->exec("ALTER TABLE previsions ADD UNIQUE KEY uq_parcelle_date (parcelle_id,date_prev)");
}
$pdo->exec("CREATE TABLE IF NOT EXISTS donnees_climatiques (
 id INT AUTO_INCREMENT PRIMARY KEY, parcelle_id INT NOT NULL, date_releve DATETIME NOT NULL,
 source ENUM('CAPTEUR_IOT','API_METEO','SAISIE_MANUELLE') NOT NULL, temp DECIMAL(4,1) NOT NULL,
 pluie DECIMAL(5,1) NOT NULL DEFAULT 0, humidite_sol DECIMAL(5,1) NOT NULL DEFAULT 0,
 FOREIGN KEY (parcelle_id) REFERENCES parcelles(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$pdo->exec("CREATE TABLE IF NOT EXISTS planifications (
 id INT AUTO_INCREMENT PRIMARY KEY, parcelle_id INT NOT NULL, date_prev DATE NOT NULL, activite VARCHAR(100) NOT NULL,
 statut ENUM('FAVORABLE','VIGILANCE','DECONSEILLE') NOT NULL, justification TEXT NOT NULL,
 FOREIGN KEY (parcelle_id) REFERENCES parcelles(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$pdo->exec("CREATE TABLE IF NOT EXISTS alertes (
 id INT AUTO_INCREMENT PRIMARY KEY, parcelle_id INT NOT NULL,
 type_alerte VARCHAR(40) NOT NULL, criticite ENUM('FAIBLE','MOYEN','ELEVE') NOT NULL,
 message TEXT NOT NULL, active TINYINT(1) NOT NULL DEFAULT 1, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY (parcelle_id) REFERENCES parcelles(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$alertCols = $pdo->query("SHOW COLUMNS FROM alertes")->fetchAll(PDO::FETCH_COLUMN);
if (!in_array('created_at', $alertCols, true)) $pdo->exec("ALTER TABLE alertes ADD created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP");
$alertType = $pdo->query("SHOW COLUMNS FROM alertes LIKE 'type_alerte'")->fetch();
if ($alertType && stripos($alertType['Type'], 'varchar') !== 0) $pdo->exec("ALTER TABLE alertes MODIFY type_alerte VARCHAR(40) NOT NULL");

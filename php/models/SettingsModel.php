<?php
declare(strict_types=1);

/** Préférences d'un utilisateur (table user_settings, 1 ligne par utilisateur). */
final class SettingsModel
{
    public const THEMES = ['clair' => 'Clair', 'sombre' => 'Sombre', 'auto' => 'Automatique (selon l\'appareil)'];
    public const TAILLES = ['petit' => 'Petit', 'normal' => 'Normal', 'grand' => 'Grand'];
    public const ACCENTS = ['vert' => 'Vert', 'bleu' => 'Bleu', 'terre' => 'Terre'];
    public const LANGUES = ['fr' => 'Français', 'ar' => 'العربية', 'en' => 'English'];
    public const CANAUX = ['app' => 'Dans l\'application', 'email' => 'Par e-mail'];
    public const EXPLOITATIONS = ['jardin' => 'Jardin', 'serre' => 'Serre', 'champ' => 'Champ', 'verger' => 'Verger'];
    public const TEMPS = ['C' => '°C (Celsius)', 'F' => '°F (Fahrenheit)'];
    public const SURFACES = ['m2' => 'm² (mètres carrés)', 'ha' => 'ha (hectares)'];
    public const REGIONS = ['Ariana', 'Béja', 'Ben Arous', 'Bizerte', 'Gabès', 'Gafsa', 'Jendouba', 'Kairouan', 'Kasserine',
        'Kébili', 'Le Kef', 'Mahdia', 'La Manouba', 'Médenine', 'Monastir', 'Nabeul', 'Sfax', 'Sidi Bouzid', 'Siliana',
        'Sousse', 'Tataouine', 'Tozeur', 'Tunis', 'Zaghouan'];

    public const DEFAULTS = [
        'theme' => 'clair', 'taille' => 'normal', 'accent' => 'vert', 'langue' => 'fr',
        'notif_rappel' => 1, 'rappel_heure' => '08:00', 'notif_guerison' => 1, 'notif_admin' => 1, 'canal' => 'app',
        'region' => '', 'exploitation' => '', 'cultures' => '',
        'unite_temp' => 'C', 'unite_surface' => 'm2', 'profil_public' => 1,
    ];

    public function __construct(private PDO $db)
    {
        $this->ensureTable();
    }

    /** Crée la table au premier accès (base déjà installée sans re-importer schema.sql). */
    private function ensureTable(): void
    {
        $this->db->exec("CREATE TABLE IF NOT EXISTS user_settings (
            user_id INT UNSIGNED NOT NULL PRIMARY KEY,
            theme ENUM('clair','sombre','auto') NOT NULL DEFAULT 'clair',
            taille ENUM('petit','normal','grand') NOT NULL DEFAULT 'normal',
            accent ENUM('vert','bleu','terre') NOT NULL DEFAULT 'vert',
            langue ENUM('fr','ar','en') NOT NULL DEFAULT 'fr',
            notif_rappel TINYINT(1) NOT NULL DEFAULT 1,
            rappel_heure CHAR(5) NOT NULL DEFAULT '08:00',
            notif_guerison TINYINT(1) NOT NULL DEFAULT 1,
            notif_admin TINYINT(1) NOT NULL DEFAULT 1,
            canal ENUM('app','email') NOT NULL DEFAULT 'app',
            region VARCHAR(40) NOT NULL DEFAULT '',
            exploitation VARCHAR(20) NOT NULL DEFAULT '',
            cultures VARCHAR(255) NOT NULL DEFAULT '',
            unite_temp ENUM('C','F') NOT NULL DEFAULT 'C',
            unite_surface ENUM('m2','ha') NOT NULL DEFAULT 'm2',
            profil_public TINYINT(1) NOT NULL DEFAULT 1,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            CONSTRAINT fk_settings_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB");
    }

    /** Préférences de l'utilisateur ; valeurs par défaut s'il n'a rien enregistré. */
    public function get(int $userId): array
    {
        $st = $this->db->prepare('SELECT * FROM user_settings WHERE user_id = :id');
        $st->execute(['id' => $userId]);
        $row = $st->fetch();
        $s = self::DEFAULTS;
        if ($row) {
            foreach ($s as $k => $_) {
                $s[$k] = $row[$k];
            }
        }
        foreach (['notif_rappel', 'notif_guerison', 'notif_admin', 'profil_public'] as $k) {
            $s[$k] = (int) $s[$k];
        }
        return $s;
    }

    /** @param array $d valeurs déjà validées par le contrôleur */
    public function save(int $userId, array $d): void
    {
        $cols = array_keys(self::DEFAULTS);
        $sql = 'INSERT INTO user_settings (user_id, ' . implode(', ', $cols) . ') VALUES (:uid, :'
             . implode(', :', $cols) . ') ON DUPLICATE KEY UPDATE '
             . implode(', ', array_map(fn($c) => "$c = VALUES($c)", $cols));
        $p = ['uid' => $userId];
        foreach ($cols as $c) {
            $p[$c] = $d[$c];
        }
        $this->db->prepare($sql)->execute($p);
    }
}

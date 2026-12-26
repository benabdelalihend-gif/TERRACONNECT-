<?php
declare(strict_types=1);

require_once __DIR__ . '/SettingsModel.php';

/**
 * Préférences de l'utilisateur (Paramètres > Mon exploitation / Confidentialité) utilisables
 * par TOUS les modules (php/, plantations/, modules/meteo/) : lecture + formats d'affichage.
 * Les données restent stockées en °C et en hectares ; seule l'AFFICHAGE change.
 */
final class Preferences
{
    private static array $cache = [];

    public static function pour(PDO $db, int $userId): array
    {
        if ($userId < 1) {
            return SettingsModel::DEFAULTS;
        }
        if (!isset(self::$cache[$userId])) {
            try {
                self::$cache[$userId] = (new SettingsModel($db))->get($userId);
            } catch (Throwable $e) {
                self::$cache[$userId] = SettingsModel::DEFAULTS;
            }
        }
        return self::$cache[$userId];
    }

    /** 12.50 -> "12,5" ; 12.0 -> "12" */
    public static function nombre(float $v, int $dec = 1): string
    {
        $s = number_format($v, $dec, ',', ' ');
        return str_contains($s, ',') ? rtrim(rtrim($s, '0'), ',') : $s;
    }

    public static function enUnite(float $celsius, string $unite): float
    {
        return $unite === 'F' ? $celsius * 9 / 5 + 32 : $celsius;
    }

    /** « 21,5 °C » ou « 70,7 °F » */
    public static function temp($celsius, string $unite): string
    {
        return self::nombre(self::enUnite((float) $celsius, $unite)) . ' °' . ($unite === 'F' ? 'F' : 'C');
    }

    /** « 21,5° » (sans l'unité, pour les petites cartes) */
    public static function tempCourte($celsius, string $unite): string
    {
        return self::nombre(self::enUnite((float) $celsius, $unite)) . '°';
    }

    /** « 12–25 °C » */
    public static function plage($min, $max, string $unite): string
    {
        return self::nombre(self::enUnite((float) $min, $unite)) . '–' . self::nombre(self::enUnite((float) $max, $unite)) . ' °' . ($unite === 'F' ? 'F' : 'C');
    }

    /** Convertit « Température 5–20 °C » dans un texte déjà composé. */
    public static function texteTemp(string $texte, string $unite): string
    {
        if ($unite !== 'F') {
            return $texte;
        }
        return (string) preg_replace_callback(
            '/(-?\d+(?:[.,]\d+)?)\s*–\s*(-?\d+(?:[.,]\d+)?) °C/u',
            fn(array $m): string => self::plage(str_replace(',', '.', $m[1]), str_replace(',', '.', $m[2]), 'F'),
            $texte
        );
    }

    /** Surface stockée en hectares : « 1 500 m² » ou « 0,15 ha ». */
    public static function surface($hectares, string $unite): string
    {
        $ha = (float) $hectares;
        return $unite === 'ha' ? self::nombre($ha, 2) . ' ha' : self::nombre($ha * 10000, 0) . ' m²';
    }

    /** @return string[] slugs des cultures choisies */
    public static function cultures(array $prefs): array
    {
        $c = (string) ($prefs['cultures'] ?? '');
        return $c === '' ? [] : explode(',', $c);
    }

    /** Une culture (slug de la déclaration, ex. « tomate ») fait-elle partie de mes cultures ? */
    public static function aimeSlug(string $slug, array $prefs): bool
    {
        return in_array($slug, self::cultures($prefs), true);
    }

    /** Idem à partir du NOM d'une culture de la table categories_plantes (« Tomate », « Blé »...). */
    public static function aimeNom(string $nom, array $prefs): bool
    {
        $n = self::normaliser($nom);
        foreach (self::cultures($prefs) as $slug) {
            $s = str_replace('-', ' ', $slug);
            $motif = str_contains($slug, '-') ? $s : substr($s, 0, 5);
            if ($motif !== '' && str_contains($n, $motif)) {
                return true;
            }
        }
        return false;
    }

    private static function normaliser(string $t): string
    {
        $t = mb_strtolower($t, 'UTF-8');
        return strtr($t, ['é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e', 'à' => 'a', 'â' => 'a', 'î' => 'i', 'ï' => 'i',
            'ô' => 'o', 'ö' => 'o', 'ù' => 'u', 'û' => 'u', 'ü' => 'u', 'ç' => 'c', '-' => ' ']);
    }

    /** Lieu proposé par défaut dans « Où pousse la plante ? » selon le type d'exploitation. */
    public static function lieuPour(string $exploitation): ?string
    {
        return ['jardin' => 'Jardin', 'serre' => 'Serre', 'champ' => 'Champ', 'verger' => 'Champ'][$exploitation] ?? null;
    }
}

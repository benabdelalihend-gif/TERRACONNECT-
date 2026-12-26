<?php
declare(strict_types=1);

/**
 * Règles métiers du module « Plantes malades ».
 * Toutes les règles sont regroupées ici pour être faciles à présenter et à tester.
 *
 * RÈGLES SIMPLES
 *  R1  La date de plantation ne peut pas être après la date de déclaration.
 *  R2  On ne peut pas déclarer une maladie dans le futur.
 *  R3  « Malade depuis X jours » ne peut pas dépasser l'âge de la plante.
 *  R4  Pas de doublon : même plante, même jour, même utilisateur (sauf plante guérie).
 *  R5  Maximum 10 déclarations actives (non guéries) par utilisateur.
 *  R6  Un utilisateur ne modifie / supprime que SES déclarations.
 *  R7  La maladie choisie doit appartenir à la plante déclarée.
 *  R8  Statut : à traiter -> en traitement -> guérie (pas de retour arrière, sauf l'admin).
 *  R9  On ne peut pas démarrer le traitement sans avoir choisi la maladie (diagnostic).
 *
 * RÈGLES AVANCÉES
 *  A1  Niveau d'urgence calculé (gravité + voisines touchées + délai + traitement).
 *  A2  Maladie probable suggérée à partir des symptômes cochés.
 *  A3  Alerte « foyer » : une maladie déclarée au moins 3 fois en 30 jours.
 *  A4  Statistiques Back Office (par statut, par maladie, taux de guérison).
 *
 * SUIVI DU TRAITEMENT
 *  S1  On ne suit que ses propres plantes, déjà diagnostiquées, et pas encore guéries.
 *  S2  Le jour de suivi est compris entre 1 et la durée de suivi de la maladie.
 *  S3  La date du suivi n'est pas dans le futur et pas avant la date de déclaration.
 *  S4  Un seul suivi par jour calendaire (et un seul par numéro de jour).
 *  S5  Premier suivi : « à traiter » devient « en traitement » ; état « Guérie » : la déclaration devient « guérie ».
 *  S6  Alerte Back Office : plante qui s'aggrave, ou en traitement sans suivi depuis 3 jours ou plus.
 */
final class ReglesMetier
{
    public const MAX_ACTIVES = 10;
    public const SEUIL_FOYER = 3;
    public const ETATS = ['aggrave' => "S'aggrave", 'stable' => 'Stable', 'ameliore' => "S'améliore", 'guerie' => 'Guérie'];
    public const RETARD_JOURS = 3;
    public const STATUTS = ['a_traiter' => 'À traiter', 'en_traitement' => 'En traitement', 'guerie' => 'Guérie'];

    /** @return string[] erreurs R1, R2, R3 */
    public static function validerDates(string $plantation, string $declaration, int $jours): array
    {
        $errors = [];
        $p = DateTime::createFromFormat('!Y-m-d', $plantation);
        $d = DateTime::createFromFormat('!Y-m-d', $declaration);
        if (!$p || !$d || $p->format('Y-m-d') !== $plantation || $d->format('Y-m-d') !== $declaration) {
            return ['Dates invalides.'];
        }
        if ($p > $d) {
            $errors[] = "La date de plantation ne peut pas être après la date de déclaration.";          // R1
        }
        if ($d > new DateTime('today')) {
            $errors[] = "La date de déclaration ne peut pas être dans le futur.";                          // R2
        }
        if ($p <= $d) {
            $age = (int) $p->diff($d)->days;
            if ($jours > $age) {
                $errors[] = "« Malade depuis » ($jours jours) dépasse l'âge de la plante ($age jours).";   // R3
            }
        }
        return $errors;
    }

    /** R8 + R9 : le changement de statut est-il autorisé ? Retourne null si OK, sinon le message. */
    public static function verifierTransition(string $de, string $vers, bool $aUneMaladie, bool $admin, ?string $dernierEtat = null): ?string
    {
        if (!isset(self::STATUTS[$vers])) {
            return 'Statut invalide.';
        }
        if ($de === $vers) {
            return null;
        }
        if ($vers !== 'a_traiter' && !$aUneMaladie) {
            return "Choisis d'abord la maladie (diagnostic) avant de commencer le traitement.";           // R9
        }
        $autorises = ['a_traiter' => ['en_traitement'], 'en_traitement' => ['guerie'], 'guerie' => []];
        if ($dernierEtat !== 'guerie') {
            $autorises['guerie'] = ['en_traitement'];       // « Marquer guérie » par erreur : on peut reprendre le suivi
        }
        if ($admin) {
            $autorises['guerie'] = ['en_traitement'];       // l'admin peut rouvrir une déclaration
            $autorises['en_traitement'][] = 'a_traiter';
        }
        if (!in_array($vers, $autorises[$de] ?? [], true)) {
            return "Changement de statut non autorisé (" . self::STATUTS[$de] . " → " . self::STATUTS[$vers] . ").";  // R8
        }
        return null;
    }

    /**
     * A1 : niveau d'urgence. Score = gravité (1-5) + 2 si voisines touchées
     * + 1 si pas encore traitée + 1 si malade depuis 7 jours ou plus. (max 9)
     * @return array{score:int,label:string,color:string}
     */
    public static function urgence(array $d): array
    {
        if (($d['statut'] ?? '') === 'guerie') {
            return ['score' => 0, 'label' => 'Résolue', 'color' => '#276749'];
        }
        $score = (int) $d['gravite']
            + ((int) $d['voisines'] === 1 ? 2 : 0)
            + ((int) $d['traitee'] === 0 ? 1 : 0)
            + ((int) $d['jours'] >= 7 ? 1 : 0);
        if ($score >= 7) {
            return ['score' => $score, 'label' => 'Urgente', 'color' => '#c0392b'];
        }
        if ($score >= 5) {
            return ['score' => $score, 'label' => 'Moyenne', 'color' => '#c0733a'];
        }
        return ['score' => $score, 'label' => 'Faible', 'color' => '#4a7c59'];
    }

    /**
     * S1 à S4 : un suivi peut-il être enregistré ?
     * @param array $decl déclaration (avec maladie_id, statut, date_declaration)
     * @return string[] erreurs
     */
    public static function validerSuivi(array $decl, int $jour, string $date, string $etat, int $duree, bool $dateDejaSuivie, bool $jourExiste): array
    {
        $errors = [];
        if ($decl['maladie_id'] === null) {
            return ["Choisis d'abord la maladie (diagnostic) avant de suivre le traitement."];             // S1
        }
        if ($decl['statut'] === 'guerie') {
            return ["Cette plante est déjà guérie : le suivi est terminé."];                               // S1
        }
        if (!isset(self::ETATS[$etat])) {
            $errors[] = "État de la plante invalide.";
        }
        if ($jour < 1 || $jour > $duree) {
            $errors[] = "Le suivi est terminé : $duree jours maximum pour cette maladie.";                // S2
        }
        $d = DateTime::createFromFormat('!Y-m-d', $date);
        if (!$d || $d->format('Y-m-d') !== $date) {
            $errors[] = "Date de suivi invalide.";
        } else {
            if ($d > new DateTime('today')) {
                $errors[] = "La date du suivi ne peut pas être dans le futur.";                            // S3
            }
            if ($d < new DateTime((string) $decl['date_declaration'])) {
                $errors[] = "La date du suivi ne peut pas être avant la date de déclaration.";             // S3
            }
        }
        if ($dateDejaSuivie || $jourExiste) {
            $errors[] = "Tu as déjà enregistré le suivi d'aujourd'hui. Reviens demain pour le suivant.";                                           // S4
        }
        return $errors;
    }

    /**
     * S6 : alertes d'une ligne de suivi (statut, dernier_etat, dernier_date, date_declaration).
     * @return array{retard:?int,aggrave:bool}
     */
    public static function alerteSuivi(array $row): array
    {
        if (($row['statut'] ?? '') !== 'en_traitement') {
            return ['retard' => null, 'aggrave' => false];
        }
        $ref = new DateTime((string) ($row['dernier_date'] ?: $row['date_declaration']));
        $jours = (int) $ref->diff(new DateTime('today'))->format('%r%a');
        return [
            'retard' => $jours >= self::RETARD_JOURS ? $jours : null,
            'aggrave' => ($row['dernier_etat'] ?? '') === 'aggrave',
        ];
    }
}

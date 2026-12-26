<?php
declare(strict_types=1);

function calculerScoreFenetre(array $prev): string
{
    if ((float)$prev['pluie'] > 10 || (float)$prev['vent'] > 25 || (float)$prev['temp_min'] <= 2) return 'DECONSEILLE';
    if ((float)$prev['pluie'] > 2 || (float)$prev['vent'] > 18 || (float)$prev['temp_max'] > 33) return 'VIGILANCE';
    return 'FAVORABLE';
}

function evaluerActiviteSelonMeteo(string $activite, ?array $prev): array
{
    if (!$prev) return ['statut' => 'VIGILANCE', 'justification' => 'Aucune prévision enregistrée : vérification manuelle requise.'];
    $pluie = (float)$prev['pluie'];
    $vent = (float)$prev['vent'];
    $min = (float)$prev['temp_min'];
    $max = (float)$prev['temp_max'];
    $score = calculerScoreFenetre($prev);
    if ($activite === 'Pulvérisation / Traitement' && ($pluie > 2 || $vent > 20)) {
        return ['statut' => 'DECONSEILLE', 'justification' => "Risque de lessivage ou de dérive : pluie {$pluie} mm, vent {$vent} km/h."];
    }
    if ($activite === 'Irrigation' && $pluie >= 8) {
        return ['statut' => 'DECONSEILLE', 'justification' => "Pluie prévue ({$pluie} mm) : réévaluer le besoin en eau avant d’irriguer."];
    }
    $detail = "Température {$min}–{$max} °C, pluie {$pluie} mm, vent {$vent} km/h.";
    if ($activite === 'Irrigation') $detail .= ' Vérifier également l’humidité du sol et les besoins de la culture.';
    if ($activite === 'Pulvérisation / Traitement') $detail .= ' Respecter les conditions d’utilisation du produit.';
    return ['statut' => $score, 'justification' => $detail];
}

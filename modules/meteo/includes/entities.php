<?php
declare(strict_types=1);

const ACTIVITES = ['Pulvérisation / Traitement', 'Irrigation', 'Semis', 'Récolte'];

// Les clés et les noms SQL proviennent uniquement de cette liste interne.
function entities(): array
{
    $text = fn(string $label, int $max) => ['label' => $label, 'type' => 'text', 'max' => $max];
    $num = fn(string $label, float $min, float $max, string $step = '0.1') =>
        ['label' => $label, 'type' => 'number', 'min' => $min, 'max' => $max, 'step' => $step];
    $choice = fn(string $label, array $options) => ['label' => $label, 'type' => 'select', 'options' => $options];
    $parcel = ['label' => 'Parcelle', 'type' => 'parcel'];
    return [
        'parcelles' => ['label' => 'Parcelles', 'singular' => 'parcelle', 'fields' => [
            'nom' => $text('Nom', 100), 'culture' => $text('Culture', 100),
            'superficie' => $num('Superficie (ha)', 0.01, 9999.99, '0.01'), 'coords' => $text('Coordonnées GPS', 100),
        ]],
        'previsions' => ['label' => 'Prévisions météo', 'singular' => 'prévision', 'fields' => [
            'parcelle_id' => $parcel, 'date_prev' => ['label' => 'Date prévue', 'type' => 'date'],
            'temp_min' => $num('Température min. (°C)', -60, 60), 'temp_max' => $num('Température max. (°C)', -60, 60),
            'pluie' => $num('Pluie (mm)', 0, 9999.9), 'humidite' => $num('Humidité (%)', 0, 100, '1'),
            'vent' => $num('Vent (km/h)', 0, 400),
        ]],
        'donnees_climatiques' => ['label' => 'Relevés climatiques', 'singular' => 'relevé', 'fields' => [
            'parcelle_id' => $parcel, 'date_releve' => ['label' => 'Date et heure du relevé', 'type' => 'datetime-local'],
            'source' => $choice('Source déclarée', ['CAPTEUR_IOT', 'API_METEO', 'SAISIE_MANUELLE']),
            'temp' => $num('Température (°C)', -60, 60), 'pluie' => $num('Pluie (mm)', 0, 9999.9),
            'humidite_sol' => $num('Humidité du sol (%)', 0, 100),
        ]],
        'planifications' => ['label' => 'Planification', 'singular' => 'activité', 'fields' => [
            'parcelle_id' => $parcel, 'date_prev' => ['label' => 'Date prévue', 'type' => 'date'],
            'activite' => $choice('Activité', ACTIVITES),
        ]],
        'alertes' => ['label' => 'Alertes météo', 'singular' => 'alerte', 'fields' => [
            'parcelle_id' => $parcel, 'type_alerte' => $choice('Type', ['GEL', 'CANICULE', 'FORTE_PLUIE', 'VENT_FORT', 'STRESS_HYDRIQUE']),
            'criticite' => $choice('Criticité', ['FAIBLE', 'MOYEN', 'ELEVE']),
            'message' => ['label' => 'Message', 'type' => 'textarea', 'max' => 1000],
            'active' => $choice('État', ['1' => 'Active', '0' => 'Acquittée']),
        ]],
    ];
}

function choices(array $field): array
{
    $options = $field['options'];
    return array_is_list($options) ? array_combine($options, $options) : $options;
}

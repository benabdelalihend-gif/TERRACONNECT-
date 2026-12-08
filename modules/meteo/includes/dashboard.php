<?php
declare(strict_types=1);
require_once __DIR__ . '/agro_logic.php';

/** Summary of recorded forecasts, not a prediction engine. */
function summarizeWeather(array $weather, string $activity): array
{
    $counts = ['FAVORABLE'=>0, 'VIGILANCE'=>0, 'DECONSEILLE'=>0];
    $rain = 0.0;
    $best = null;
    $evaluated = [];
    foreach ($weather as $day) {
        $evaluation = evaluerActiviteSelonMeteo($activity, $day);
        $counts[$evaluation['statut']]++;
        $rain += (float)$day['pluie'];
        $item = $day + $evaluation;
        $evaluated[] = $item;
        if ($best === null && $evaluation['statut'] === 'FAVORABLE') $best = $item;
    }
    return ['counts'=>$counts, 'rain'=>$rain, 'best'=>$best, 'days'=>$evaluated];
}

function weatherCalendar(array $days, DateTimeImmutable $start): array
{
    $byDate = array_column($days, null, 'date_prev');
    $result = [];
    for ($i = 0; $i < 7; $i++) {
        $date = $start->modify("+$i days")->format('Y-m-d');
        $result[] = ['date'=>$date, 'forecast'=>$byDate[$date] ?? null];
    }
    return $result;
}

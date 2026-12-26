<?php
declare(strict_types=1);

/** Small local icon library: no CDN is needed by the weather module. */
function meteoIcon(string $name): string
{
    $paths = [
        'fa-gauge-high' => '<path d="M4 17a8 8 0 1 1 16 0M12 13l4-4M5 17h14"/><circle cx="12" cy="14" r="1.3"/>',
        'fa-map-location-dot' => '<path d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/>',
        'fa-cloud-sun' => '<path d="M6 7a4 4 0 0 1 8-1M10 1v2M3 4l2 2M16 3l-2 2M3 10H1M7 19a4 4 0 0 1 0-8 6 6 0 0 1 11 1 3.5 3.5 0 1 1 0 7Z"/>',
        'fa-cloud' => '<path d="M6 18a4 4 0 0 1 0-8 6 6 0 0 1 11.5 1A3.5 3.5 0 1 1 18 18Z"/>',
        'fa-cloud-rain' => '<path d="M6 15a4 4 0 0 1 0-8 6 6 0 0 1 11.5 1A3.5 3.5 0 1 1 18 15ZM8 18l-1 3m6-3-1 3m6-3-1 3"/>',
        'fa-cloud-showers-heavy' => '<path d="M6 13a4 4 0 0 1 0-8 6 6 0 0 1 11.5 1A3.5 3.5 0 1 1 18 13ZM6 16l-2 4m7-4-2 4m7-4-2 4m7-4-2 4"/>',
        'fa-temperature-half' => '<path d="M9 14V5a3 3 0 0 1 6 0v9a5 5 0 1 1-6 0ZM12 8v9"/><circle cx="12" cy="18" r="1"/>',
        'fa-calendar-days' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 3v4m10-4v4M3 10h18M8 14h2m4 0h2m-8 3h2m4 0h2"/>',
        'fa-bell' => '<path d="M18 8a6 6 0 1 0-12 0c0 7-2 7-2 9h16c0-2-2-2-2-9M10 21h4"/>',
        'fa-droplet' => '<path d="M12 3c-3 5-7 8-7 12a7 7 0 0 0 14 0c0-4-4-7-7-12Z"/>',
        'fa-seedling' => '<path d="M12 21v-9M12 15C4 15 3 9 3 5c7 0 9 5 9 10ZM12 12c0-6 4-9 9-9 0 6-3 9-9 9Z"/>',
        'fa-wind' => '<path d="M3 8h13a3 3 0 1 0-3-3M3 12h17a2 2 0 1 1-2 2M3 16h9a3 3 0 1 1-3 3"/>',
        'fa-arrow-right' => '<path d="M4 12h15m-6-6 6 6-6 6"/>',
        'fa-shield-halved' => '<path d="m12 3 8 3v6c0 5-8 9-8 9s-8-4-8-9V6Zm0 0v18"/>',
        'fa-chart-line' => '<path d="M4 4v16h16M7 15l5-5 4 3 5-7"/>',
        'fa-circle-check' => '<circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/>',
        'fa-circle-info' => '<circle cx="12" cy="12" r="9"/><path d="M12 11v5m0-8h.01"/>',
        'fa-magnifying-glass' => '<circle cx="10" cy="10" r="6"/><path d="m15 15 5 5"/>',
    ];
    return '<svg class="meteo-icon" viewBox="0 0 24 24" width="1em" height="1em" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . ($paths[$name] ?? '') . '</svg>';
}

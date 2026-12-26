<?php
declare(strict_types=1);
require_once __DIR__ . '/entities.php';

function validId(mixed $value): ?int
{
    if (!is_scalar($value)) return null;
    $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 2147483647]]);
    return $id === false ? null : $id;
}

function validDate(string $value, string $format = 'Y-m-d'): bool
{
    $date = DateTimeImmutable::createFromFormat('!' . $format, $value);
    return $date !== false && $date->format($format) === $value && (int) $date->format('Y') >= 1000;
}

function validateEntity(string $entity, array $input, array $parcelIds): array
{
    $fields = entities()[$entity]['fields'] ?? throw new InvalidArgumentException('Module inconnu.');
    $values = [];
    $errors = [];
    foreach ($fields as $name => $field) {
        $raw = $input[$name] ?? '';
        $value = is_scalar($raw) ? trim((string) $raw) : '';
        $type = $field['type'];
        $error = null;
        if ($value === '') {
            $error = 'Ce champ est obligatoire.';
        } elseif ($type === 'number') {
            if (!is_numeric($value) || !is_finite((float) $value) || (float) $value < $field['min'] || (float) $value > $field['max']) {
                $error = "Valeur attendue entre {$field['min']} et {$field['max']}.";
            } else {
                $scaled = (float) $value / (float) $field['step'];
                if (abs($scaled - round($scaled)) > 0.000001) $error = 'Précision numérique incorrecte.';
            }
        } elseif ($type === 'parcel') {
            if (!in_array(validId($value), $parcelIds, true)) $error = 'Parcelle inexistante.';
        } elseif ($type === 'select') {
            if (!array_key_exists($value, choices($field))) $error = 'Option non autorisée.';
        } elseif ($type === 'date' || $type === 'datetime-local') {
            $format = $type === 'date' ? 'Y-m-d' : 'Y-m-d\TH:i';
            if (!validDate($value, $format)) $error = 'Date invalide.';
            elseif ($type === 'datetime-local') $value = str_replace('T', ' ', $value) . ':00';
        } else {
            $length = preg_match_all('/./us', $value);
            if ($length === false || $length > $field['max']) $error = "Maximum {$field['max']} caractères.";
        }
        if ($error !== null) $errors[$name] = $error;
        $values[$name] = $value;
    }
    if ($entity === 'previsions' &&
        !isset($errors['temp_min']) && !isset($errors['temp_max']) && (float) $values['temp_min'] > (float) $values['temp_max']) {
        $errors['temp_max'] = 'La température maximale doit être supérieure ou égale à la minimale.';
    }
    if ($entity === 'parcelles' && !isset($errors['coords'])) {
        // Format simple décimal ou format GPS original avec points cardinaux.
        $v = $values['coords'];
        $decimal = preg_match('/^([+-]?\d+(?:\.\d+)?)\s*,\s*([+-]?\d+(?:\.\d+)?)$/D', $v, $m);
        $cardinal = !$decimal && preg_match('/^(\d+(?:\.\d+)?)\s*°\s*[NS]\s*,\s*(\d+(?:\.\d+)?)\s*°\s*[EOW]$/Du', $v, $m);
        if ((!$decimal && !$cardinal) || abs((float) $m[1]) > 90 || abs((float) $m[2]) > 180) {
            $errors['coords'] = 'GPS attendu : 36.81, 10.18 ou 36.81° N, 10.18° E.';
        }
    }
    return [$values, $errors];
}

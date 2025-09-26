<?php
function matches_channel(string $channel, array $config): bool {
    // Prefijo por tech
    $okTech = false;
    foreach ($config['techs'] as $t) {
        if (stripos($channel, $t . '/') === 0) { $okTech = true; break; }
    }
    if (!$okTech) return false;

    $includes = $config['channel_filter']['includes'] ?? [];
    if (empty($includes)) return true; // sin filtros => cualquier canal de esas techs

    foreach ($includes as $needle) {
        if ($needle !== '' && stripos($channel, $needle) !== false) return true;
    }
    return false;
}

function sanitize_digits(string $s): string {
    return preg_replace('/[^0-9*#+]/', '', $s);
}


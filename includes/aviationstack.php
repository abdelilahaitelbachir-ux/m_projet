<?php
require_once __DIR__ . '/../config/api_keys.php';

/** Aéroports proposés (code IATA => libellé). */
function live_airports(): array {
    return [
        'AGA' => 'Agadir (AGA)', 'CMN' => 'Casablanca (CMN)', 'RAK' => 'Marrakech (RAK)',
        'RBA' => 'Rabat (RBA)', 'TNG' => 'Tanger (TNG)', 'FEZ' => 'Fès (FEZ)',
        'CDG' => 'Paris CDG (CDG)', 'MAD' => 'Madrid (MAD)', 'IST' => 'Istanbul (IST)',
    ];
}

/**
 * Départs d'un aéroport via Aviationstack, avec cache disque.
 * Retourne ['ok'=>bool, 'flights'=>array, 'error'=>string, 'cached_at'=>int|null]
 * La clé n'apparaît jamais dans les messages renvoyés.
 */
function aviationstack_departures(string $iata): array {
    if (!isset(live_airports()[$iata])) return ['ok' => false, 'flights' => [], 'error' => 'Aéroport inconnu.', 'cached_at' => null];
    if (AVIATIONSTACK_KEY === '') {
        return ['ok' => false, 'flights' => [], 'error' => 'Clé Aviationstack non configurée (config/api_keys.php).', 'cached_at' => null];
    }

    $cacheFile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'airfly_av_' . $iata . '.json';
    $cached = null;
    if (is_file($cacheFile)) {
        $cached = json_decode((string)file_get_contents($cacheFile), true);
        if (is_array($cached) && (time() - ($cached['t'] ?? 0)) < AVIATIONSTACK_CACHE_TTL) {
            return ['ok' => true, 'flights' => $cached['flights'], 'error' => '', 'cached_at' => $cached['t']];
        }
    }

    // HTTPS obligatoire : la clé d'accès est envoyée dans la query string.
    // Si votre abonnement Aviationstack ne propose pas HTTPS, désactivez l'intégration plutôt que d'exposer la clé en clair.
    $url = 'https://api.aviationstack.com/v1/flights?' . http_build_query([
        'access_key' => AVIATIONSTACK_KEY, 'dep_iata' => $iata, 'limit' => 100,
    ]);
    $body = false; $code = 0;
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15, CURLOPT_CONNECTTIMEOUT => 8]);
        $body = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
    } else {
        $body = @file_get_contents($url, false, stream_context_create(['http' => ['timeout' => 15]]));
        $code = $body === false ? 0 : 200;
    }

    $json = is_string($body) ? json_decode($body, true) : null;
    if (!is_array($json) || isset($json['error']) || empty($json['data'])) {
        error_log('Aviationstack: échec pour ' . $iata . ' (HTTP ' . $code . ')'); // sans l'URL (contient la clé)
        // En cas d'échec, on réutilise l'ancien cache s'il existe
        if (is_array($cached) && !empty($cached['flights'])) {
            return ['ok' => true, 'flights' => $cached['flights'], 'error' => '', 'cached_at' => $cached['t']];
        }
        $msg = is_array($json) && isset($json['error']['message']) ? (string)$json['error']['message'] : 'Service indisponible.';
        return ['ok' => false, 'flights' => [], 'error' => 'Aviationstack : ' . $msg, 'cached_at' => null];
    }

    $flights = [];
    foreach ($json['data'] as $f) {
        $flights[] = [
            'date'      => $f['flight_date'] ?? '',
            'status'    => $f['flight_status'] ?? 'unknown',
            'airline'   => $f['airline']['name'] ?? '—',
            'number'    => $f['flight']['iata'] ?? ($f['flight']['number'] ?? '—'),
            'dep_iata'  => $f['departure']['iata'] ?? $iata,
            'dep_time'  => $f['departure']['scheduled'] ?? '',
            'dep_est'   => $f['departure']['estimated'] ?? '',
            'terminal'  => $f['departure']['terminal'] ?? '',
            'gate'      => $f['departure']['gate'] ?? '',
            'arr_airport' => $f['arrival']['airport'] ?? '—',
            'arr_iata'  => $f['arrival']['iata'] ?? '',
            'arr_time'  => $f['arrival']['scheduled'] ?? '',
        ];
    }
    usort($flights, fn($a, $b) => strcmp($a['dep_time'], $b['dep_time']));
    @file_put_contents($cacheFile, json_encode(['t' => time(), 'flights' => $flights]));
    return ['ok' => true, 'flights' => $flights, 'error' => '', 'cached_at' => time()];
}

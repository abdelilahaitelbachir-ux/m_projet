<?php
/**
 * AirFly - OAG Flight Instances integration.
 * Uses the existing project-root .env file and native cURL (no Composer required).
 */

function airfly_oag_airport_code(string $value): ?string
{
    $value = trim($value);
    if ($value === '') {
        return null;
    }

    $code = strtoupper($value);
    if (preg_match('/^[A-Z]{3}$/', $code)) {
        return $code;
    }

    $normal = strtolower(strtr($value, [
        'à'=>'a','â'=>'a','ä'=>'a','á'=>'a','ã'=>'a',
        'ç'=>'c','é'=>'e','è'=>'e','ê'=>'e','ë'=>'e',
        'î'=>'i','ï'=>'i','ì'=>'i','ô'=>'o','ö'=>'o',
        'ù'=>'u','û'=>'u','ü'=>'u','ÿ'=>'y'
    ]));

    $airports = [
        'agadir' => 'AGA',
        'casablanca' => 'CMN',
        'casa' => 'CMN',
        'marrakech' => 'RAK',
        'marakech' => 'RAK',
        'rabat' => 'RBA',
        'sale' => 'RBA',
        'fes' => 'FEZ',
        'fez' => 'FEZ',
        'tanger' => 'TNG',
        'tangier' => 'TNG',
        'oujda' => 'OUD',
        'nador' => 'NDR',
        'tetouan' => 'TTU',
        'laayoune' => 'EUN',
        'dakhla' => 'VIL',
        'essaouira' => 'ESU',
        'errachidia' => 'ERH',
        'paris' => 'CDG',
        'marseille' => 'MRS',
        'milan' => 'MXP',
        'rome' => 'FCO',
        'madrid' => 'MAD',
        'barcelone' => 'BCN',
        'barcelona' => 'BCN',
        'istanbul' => 'IST',
        'medine' => 'MED',
        'medina' => 'MED',
        'jeddah' => 'JED',
        'londres' => 'LHR',
        'london' => 'LHR',
        'bruxelles' => 'BRU',
        'amsterdam' => 'AMS',
        'lisbonne' => 'LIS',
        'francfort' => 'FRA',
        'frankfurt' => 'FRA',
        'lyon' => 'LYS',
        'bordeaux' => 'BOD',
        'nantes' => 'NTE',
        'nice' => 'NCE',
        'toulouse' => 'TLS'
    ];

    return $airports[$normal] ?? null;
}

function airfly_oag_airport_name(string $code): string
{
    $names = [
        'AGA' => 'Agadir', 'CMN' => 'Casablanca', 'RAK' => 'Marrakech',
        'RBA' => 'Rabat', 'FEZ' => 'Fès', 'TNG' => 'Tanger',
        'OUD' => 'Oujda', 'NDR' => 'Nador', 'TTU' => 'Tétouan',
        'EUN' => 'Laâyoune', 'VIL' => 'Dakhla', 'ESU' => 'Essaouira',
        'ERH' => 'Errachidia', 'CDG' => 'Paris (CDG)', 'ORY' => 'Paris (ORY)',
        'MRS' => 'Marseille', 'MXP' => 'Milan (Malpensa)', 'FCO' => 'Rome',
        'MAD' => 'Madrid', 'BCN' => 'Barcelone', 'IST' => 'Istanbul',
        'MED' => 'Médine', 'JED' => 'Djeddah', 'LHR' => 'Londres',
        'BRU' => 'Bruxelles', 'AMS' => 'Amsterdam', 'LIS' => 'Lisbonne',
        'FRA' => 'Francfort', 'LYS' => 'Lyon', 'BOD' => 'Bordeaux',
        'NTE' => 'Nantes', 'NCE' => 'Nice', 'TLS' => 'Toulouse'
    ];

    return $names[$code] ?? $code;
}

function airfly_oag_time_matches(string $time, string $timeKey): bool
{
    if ($timeKey === '') {
        return true;
    }

    $hour = (int) substr($time, 0, 2);
    switch ($timeKey) {
        case 'morning':   return $hour >= 5 && $hour <= 11;
        case 'afternoon': return $hour >= 12 && $hour <= 17;
        case 'evening':   return $hour >= 18 && $hour <= 22;
        case 'night':     return $hour >= 23 || $hour <= 4;
        default:          return true;
    }
}

/**
 * @return array{flights: array, error: ?string, searched: bool}
 */
function airfly_oag_search(string $origin, string $destination, string $date, string $timeKey = ''): array
{
    $originCode = airfly_oag_airport_code($origin);
    $destinationCode = $destination !== '' ? airfly_oag_airport_code($destination) : null;

    if (!$originCode) {
        return ['flights' => [], 'error' => 'Pour rechercher les vols OAG, indiquez une ville reconnue ou un code IATA (ex. Agadir ou AGA).', 'searched' => false];
    }
    if ($destination !== '' && !$destinationCode) {
        return ['flights' => [], 'error' => 'Destination non reconnue par la recherche OAG. Essayez un nom de ville ou un code IATA à 3 lettres.', 'searched' => false];
    }

    $envFile = dirname(__DIR__) . DIRECTORY_SEPARATOR . '.env';
    if (!is_file($envFile) || !is_readable($envFile)) {
        return ['flights' => [], 'error' => 'Fichier .env introuvable ou illisible à la racine du projet.', 'searched' => false];
    }

    $env = @parse_ini_file($envFile);
    $apiKey = is_array($env) ? trim((string)($env['OAG_API_KEY'] ?? '')) : '';
    if ($apiKey === '') {
        return ['flights' => [], 'error' => 'La clé OAG_API_KEY est absente du fichier .env.', 'searched' => false];
    }

    $query = [
        'version' => 'v2',
        'DepartureDateTime' => $date,
        'DepartureAirport' => $originCode,
        'CodeType' => 'IATA',
        'Limit' => 10
    ];
    if ($destinationCode) {
        $query['ArrivalAirport'] = $destinationCode;
    }

    $url = 'https://api.oag.com/flight-instances/?' . http_build_query($query);
    $cacheFile = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'airfly_oag_' . md5($url) . '.json';

    $response = false;
    if (is_file($cacheFile) && (time() - filemtime($cacheFile)) < 600) {
        $cached = file_get_contents($cacheFile);
        if ($cached !== false) {
            $response = $cached;
        }
    }

    if ($response === false) {
        if (!function_exists('curl_init')) {
            return ['flights' => [], 'error' => 'L’extension PHP cURL n’est pas activée dans XAMPP.', 'searched' => false];
        }

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
                'Subscription-Key: ' . $apiKey,
                'Accept: application/json'
            ],
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 30
        ]);

        $response = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($response === false) {
            return ['flights' => [], 'error' => 'Erreur de connexion OAG : ' . $curlError, 'searched' => true];
        }
        if ($httpCode < 200 || $httpCode >= 300) {
            return ['flights' => [], 'error' => 'OAG a retourné le statut HTTP ' . $httpCode . '. Vérifiez votre abonnement et votre clé API.', 'searched' => true];
        }

        @file_put_contents($cacheFile, $response, LOCK_EX);
    }

    $decoded = json_decode((string)$response, true);
    if (!is_array($decoded) || !isset($decoded['data']) || !is_array($decoded['data'])) {
        return ['flights' => [], 'error' => 'La réponse OAG n’a pas le format JSON attendu.', 'searched' => true];
    }

    $flights = [];
    $seen = [];

    foreach ($decoded['data'] as $item) {
        if (!is_array($item)) {
            continue;
        }

        // Ignore marketing/codeshare records; keep the operating flight record.
        $codeshare = $item['codeshare'] ?? [];
        if (!empty($codeshare['operatingFlight'])) {
            continue;
        }

        $carrier = strtoupper((string)($item['carrier']['iata'] ?? ''));
        $number = (string)($item['flightNumber'] ?? '');
        $depCode = strtoupper((string)($item['departure']['airport']['iata'] ?? ''));
        $arrCode = strtoupper((string)($item['arrival']['airport']['iata'] ?? ''));
        $depDate = (string)($item['departure']['date']['local'] ?? '');
        $depTime = (string)($item['departure']['time']['local'] ?? '');
        $arrDate = (string)($item['arrival']['date']['local'] ?? '');
        $arrTime = (string)($item['arrival']['time']['local'] ?? '');

        if ($carrier === '' || $number === '' || $depCode === '' || $arrCode === '' ||
            !preg_match('/^\d{4}-\d{2}-\d{2}$/', $depDate) ||
            !preg_match('/^\d{2}:\d{2}$/', $depTime) ||
            !preg_match('/^\d{4}-\d{2}-\d{2}$/', $arrDate) ||
            !preg_match('/^\d{2}:\d{2}$/', $arrTime)) {
            continue;
        }

        if ($destinationCode && $arrCode !== $destinationCode) {
            continue;
        }
        if (!airfly_oag_time_matches($depTime, $timeKey)) {
            continue;
        }

        $dedupeKey = $carrier . '|' . $number . '|' . $depDate . '|' . $depTime . '|' . $depCode . '|' . $arrCode;
        if (isset($seen[$dedupeKey])) {
            continue;
        }
        $seen[$dedupeKey] = true;

        $flights[] = [
            'carrier' => $carrier,
            'flight_number' => $carrier . ' ' . $number,
            'origin_code' => $depCode,
            'destination_code' => $arrCode,
            'origin' => airfly_oag_airport_name($depCode),
            'destination' => airfly_oag_airport_name($arrCode),
            'departure_date' => $depDate,
            'departure_time' => $depTime,
            'arrival_date' => $arrDate,
            'arrival_time' => $arrTime,
            'duration' => max(0, (int)($item['elapsedTime'] ?? 0)),
            'aircraft' => (string)($item['aircraftType']['iata'] ?? ''),
            'terminal' => (string)($item['departure']['terminal'] ?? ''),
            'arrival_terminal' => (string)($item['arrival']['terminal'] ?? '')
        ];
    }

    return ['flights' => $flights, 'error' => null, 'searched' => true];
}

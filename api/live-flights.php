<?php
// GET /api/live-flights.php?airport=AGA  → départs réels (Aviationstack, avec cache). Connexion requise pour protéger le quota.
require_once __DIR__ . '/_bootstrap.php';
require_once __DIR__ . '/../includes/aviationstack.php';
api_require_method('GET');
api_require_login();

$iata = strtoupper(trim($_GET['airport'] ?? 'AGA'));
$res = aviationstack_departures($iata);
if (!$res['ok']) json_out(['error' => $res['error']], 502);
json_out(['airport' => $iata, 'cached_at' => $res['cached_at'], 'count' => count($res['flights']), 'flights' => $res['flights']]);

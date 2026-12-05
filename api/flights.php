<?php
// GET /api/flights.php?origin=Agadir&destination=Paris&date=2026-12-20&passengers=2
require_once __DIR__ . '/_bootstrap.php';
api_require_method('GET');

$origin = trim($_GET['origin'] ?? '');
$destination = trim($_GET['destination'] ?? '');
$date = trim($_GET['date'] ?? '');
$passengers = max(1, min(6, (int)($_GET['passengers'] ?? 1)));
$d = DateTime::createFromFormat('Y-m-d', $date);
if (!$d || $d->format('Y-m-d') !== $date) $date = '';

$sql = "SELECT f.id,f.origin,f.destination,f.departure_at,f.arrival_at,f.base_price,
 (SELECT COUNT(*) FROM seats s WHERE s.flight_id=f.id AND s.status='available') AS available_seats
 FROM flights f WHERE f.status='active' AND f.departure_at >= NOW()";
$params = [];
if ($origin !== '') { $sql .= " AND f.origin LIKE ?"; $params[] = '%' . $origin . '%'; }
if ($destination !== '') { $sql .= " AND f.destination LIKE ?"; $params[] = '%' . $destination . '%'; }
if ($date !== '') { $sql .= " AND f.departure_at >= ?"; $params[] = $date; } // à partir de cette date
$sql .= " HAVING available_seats >= ? ORDER BY f.departure_at";
$params[] = $passengers;

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$flights = array_map(function ($f) {
    $f['id'] = (int)$f['id'];
    $f['available_seats'] = (int)$f['available_seats'];
    $f['base_price'] = (float)$f['base_price'];
    return $f;
}, $stmt->fetchAll());

json_out(['count' => count($flights), 'flights' => $flights]);

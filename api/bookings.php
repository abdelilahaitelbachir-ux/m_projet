<?php
// GET /api/bookings.php  → réservations de l'utilisateur connecté
require_once __DIR__ . '/_bootstrap.php';
api_require_method('GET');
api_require_login();

$stmt = $pdo->prepare("SELECT b.id,b.booking_reference,b.total_price,b.status,b.created_at,
 f.origin,f.destination,f.departure_at,f.arrival_at,
 GROUP_CONCAT(s.seat_number ORDER BY s.seat_number SEPARATOR ',') AS seats
 FROM bookings b JOIN flights f ON f.id=b.flight_id
 LEFT JOIN booking_seats bs ON bs.booking_id=b.id
 LEFT JOIN seats s ON s.id=bs.seat_id
 WHERE b.user_id=? GROUP BY b.id ORDER BY b.created_at DESC");
$stmt->execute([$_SESSION['user']['id']]);

$out = array_map(function ($b) {
    $b['id'] = (int)$b['id'];
    $b['total_price'] = (float)$b['total_price'];
    $b['seats'] = $b['seats'] ? explode(',', $b['seats']) : [];
    return $b;
}, $stmt->fetchAll());

json_out(['count' => count($out), 'bookings' => $out, 'csrf_token' => csrf_token()]);

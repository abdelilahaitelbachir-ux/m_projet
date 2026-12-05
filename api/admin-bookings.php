<?php
// GET /api/admin-bookings.php  → toutes les réservations (admin)
require_once __DIR__ . '/_bootstrap.php';
api_require_method('GET');
api_require_admin();

$rows = $pdo->query("SELECT b.booking_reference,b.total_price,b.status,b.created_at,u.name,u.email,
    f.origin,f.destination,f.departure_at,GROUP_CONCAT(s.seat_number ORDER BY s.seat_number SEPARATOR ',') AS seats
    FROM bookings b JOIN users u ON u.id=b.user_id JOIN flights f ON f.id=b.flight_id
    LEFT JOIN booking_seats bs ON bs.booking_id=b.id LEFT JOIN seats s ON s.id=bs.seat_id
    GROUP BY b.id ORDER BY b.created_at DESC")->fetchAll();
foreach ($rows as &$r) { $r['total_price'] = (float)$r['total_price']; $r['seats'] = $r['seats'] ? explode(',', $r['seats']) : []; }
unset($r);
json_out(['count' => count($rows), 'bookings' => $rows]);

<?php
// GET /api/seats.php?flight_id=1  → plan des sièges d'un vol (public)
require_once __DIR__ . '/_bootstrap.php';
api_require_method('GET');

$flightId = (int)($_GET['flight_id'] ?? 0);
if($flightId<1)json_out(['error'=>'Identifiant de vol invalide.'],422);
$f = $pdo->prepare("SELECT id,origin,destination,departure_at,arrival_at,base_price FROM flights WHERE id=? AND status='active'");
$f->execute([$flightId]);
$flight = $f->fetch();
if (!$flight) json_out(['error' => 'Vol introuvable.'], 404);

$s = $pdo->prepare("SELECT id,seat_number,`row_number`,seat_letter,class,position,price,status
    FROM seats WHERE flight_id=? ORDER BY FIELD(class,'business','economy'), `row_number`, seat_letter");
$s->execute([$flightId]);
$seats = array_map(function ($x) {
    $x['id'] = (int)$x['id']; $x['row_number'] = (int)$x['row_number']; $x['price'] = (float)$x['price'];
    return $x;
}, $s->fetchAll());

json_out(['flight' => $flight, 'available' => count(array_filter($seats, fn($x) => $x['status'] === 'available')), 'seats' => $seats]);

<?php
// Admin uniquement.
// GET  /api/admin-flights.php                                  → tous les vols
// POST /api/admin-flights.php  {"action":"add","origin":"Agadir","destination":"Paris",
//        "departure_at":"2026-12-20T10:00","arrival_at":"2026-12-20T14:30","base_price":1200}
// POST /api/admin-flights.php  {"action":"deactivate","flight_id":3}
// POST : en-tête X-CSRF-Token requis (récupérable via api/bookings.php ou la balise meta csrf-token)
require_once __DIR__ . '/_bootstrap.php';
api_require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $rows = $pdo->query("SELECT f.*, (SELECT COUNT(*) FROM seats s WHERE s.flight_id=f.id AND s.status='available') AS available_seats
        FROM flights f ORDER BY f.departure_at DESC")->fetchAll();
    json_out(['count' => count($rows), 'flights' => $rows]);
}

api_require_method('POST');
api_verify_csrf();
$in = api_json_body();
$action = $in['action'] ?? '';

if ($action === 'add') {
    $origin = trim((string)($in['origin'] ?? ''));
    $destination = trim((string)($in['destination'] ?? ''));
    $dep = (string)($in['departure_at'] ?? '');
    $arr = (string)($in['arrival_at'] ?? '');
    $price = (float)($in['base_price'] ?? 0);
    if ($origin === '' || $destination === '' || $origin === $destination || !strtotime($dep) || strtotime($arr) <= strtotime($dep) || $price <= 0) {
        json_out(['error' => 'Informations du vol invalides.'], 422);
    }
    try {
        $id = create_flight_with_seats($pdo, $origin, $destination, $dep, $arr, $price);
        json_out(['ok' => true, 'flight_id' => $id], 201);
    } catch (Throwable $e) {
        error_log('Add flight error: ' . $e->getMessage());
        json_out(['error' => 'Erreur serveur.'], 500);
    }
}

if ($action === 'deactivate') {
    $st = $pdo->prepare("UPDATE flights SET status='cancelled' WHERE id=?");
    $st->execute([(int)($in['flight_id'] ?? 0)]);
    if ($st->rowCount() === 0) json_out(['error' => 'Vol introuvable ou déjà désactivé.'], 404);
    json_out(['ok' => true]);
}

json_out(['error' => 'Action inconnue.'], 422);

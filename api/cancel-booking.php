<?php
// POST /api/cancel-booking.php   body JSON : {"booking_reference":"AF12345678"}
// En-tête requis : X-CSRF-Token
require_once __DIR__ . '/_bootstrap.php';
api_require_method('POST');
api_require_login();
api_verify_csrf();

$input = json_decode(file_get_contents('php://input'), true);
$ref = is_array($input) ? trim((string)($input['booking_reference'] ?? '')) : '';
if ($ref === '') json_out(['error' => 'Référence manquante.'], 422);

try {
    $pdo->beginTransaction();
    $stmt = $pdo->prepare("SELECT b.id,b.status,f.departure_at FROM bookings b
        JOIN flights f ON f.id=b.flight_id
        WHERE b.booking_reference=? AND b.user_id=? FOR UPDATE");
    $stmt->execute([$ref, $_SESSION['user']['id']]);
    $b = $stmt->fetch();

    if (!$b) { $pdo->rollBack(); json_out(['error' => 'Réservation introuvable.'], 404); }
    if ($b['status'] !== 'confirmed') { $pdo->rollBack(); json_out(['error' => 'Réservation déjà annulée.'], 409); }
    if (strtotime($b['departure_at']) <= time()) { $pdo->rollBack(); json_out(['error' => 'Le vol est déjà parti.'], 409); }

    // Libère les sièges, puis marque la réservation comme annulée
    $pdo->prepare("UPDATE seats SET status='available'
        WHERE id IN (SELECT seat_id FROM booking_seats WHERE booking_id=?)")->execute([$b['id']]);
    $pdo->prepare("DELETE FROM booking_seats WHERE booking_id=?")->execute([$b['id']]);
    $pdo->prepare("UPDATE bookings SET status='cancelled' WHERE id=?")->execute([$b['id']]);
    $pdo->commit();

    json_out(['ok' => true, 'booking_reference' => $ref, 'status' => 'cancelled']);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('Cancel error: ' . $e->getMessage());
    json_out(['error' => 'Erreur serveur.'], 500);
}

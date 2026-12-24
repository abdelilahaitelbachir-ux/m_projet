<?php
// Export CSV de toutes les réservations (admin). Ouvrable dans Excel (séparateur « ; », UTF-8 avec BOM).
require_once '../config/database.php';
require_once '../includes/functions.php';
require_login();
if (!is_admin()) { http_response_code(403); exit('Accès interdit.'); }
require_once '../vendor/autoload.php';require_once '../src/Services/AuditLogger.php';
try{(new \AirFly\Services\AuditLogger($pdo))->log((int)$_SESSION['user']['id'],'booking.exported','booking',null,['format'=>'csv']);}catch(Throwable $auditError){error_log('Export audit failed: '.$auditError->getMessage());}

$rows = $pdo->query("SELECT b.booking_reference,b.status,b.total_price,b.created_at,u.name,u.email,
    f.origin,f.destination,f.departure_at,GROUP_CONCAT(s.seat_number ORDER BY s.seat_number SEPARATOR ' ') AS seats
    FROM bookings b JOIN users u ON u.id=b.user_id JOIN flights f ON f.id=b.flight_id
    LEFT JOIN booking_seats bs ON bs.booking_id=b.id LEFT JOIN seats s ON s.id=bs.seat_id
    GROUP BY b.id,b.booking_reference,b.status,b.total_price,b.created_at,u.name,u.email,f.origin,f.destination,f.departure_at ORDER BY b.created_at DESC")->fetchAll();

// Neutralise les formules Excel (CSV injection) dans les champs saisis par les utilisateurs
function csv_cell($v): string {
    $v = (string)$v;
    return ($v !== '' && strpos("=+-@\t\r", $v[0]) !== false) ? "'" . $v : $v;
}

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="reservations-' . date('Y-m-d') . '.csv"');
$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF");
fputcsv($out, ['Référence', 'Statut', 'Total (MAD)', 'Créée le', 'Client', 'Email', 'Départ', 'Destination', 'Date du vol', 'Sièges'], ';', '"', '\\');
foreach ($rows as $r) {
    fputcsv($out, array_map('csv_cell', [
        $r['booking_reference'], $r['status'], number_format((float)$r['total_price'], 2, '.', ''), $r['created_at'],
        $r['name'], $r['email'], $r['origin'], $r['destination'], $r['departure_at'], $r['seats'],
    ]), ';', '"', '\\');
}
fclose($out);

<?php
require_once '../config/database.php';
require_once '../includes/functions.php';
require_login();
if (($_SESSION['user']['role'] ?? '') !== 'admin') { http_response_code(403); exit('Accès interdit.'); }
$rows = $pdo->query("SELECT b.booking_reference,b.total_price,b.status,b.created_at,u.name,u.email,f.origin,f.destination,GROUP_CONCAT(s.seat_number SEPARATOR ', ') seats FROM bookings b JOIN users u ON u.id=b.user_id JOIN flights f ON f.id=b.flight_id LEFT JOIN booking_seats bs ON bs.booking_id=b.id LEFT JOIN seats s ON s.id=bs.seat_id GROUP BY b.id ORDER BY b.created_at DESC")->fetchAll();
$pageTitle = 'Toutes les réservations';
require '../includes/header.php';
?>
<section class="page-heading"><p class="eyebrow">ADMINISTRATION</p><h1>Réservations</h1><p><a href="admin/export.php" style="color:#d5b16a">⬇ Exporter en CSV</a></p></section>
<div class="flight-list"><?php foreach ($rows as $r): ?><article class="booking-card"><div><small>RÉFÉRENCE</small><h3><?= e($r['booking_reference']) ?></h3><p><?= e($r['name']) ?> · <?= e($r['email']) ?></p></div><div><small>TRAJET</small><strong><?= e($r['origin']) ?> → <?= e($r['destination']) ?></strong><p>Sièges : <?= e($r['seats']) ?></p></div><div><small>MONTANT</small><strong><?= money($r['total_price']) ?></strong><p><?= e($r['status']) ?></p></div></article><?php endforeach; ?></div>
<?php require '../includes/footer.php'; ?>

<?php
require_once 'config/database.php';
require_once 'includes/functions.php';
require_once 'includes/components.php';
require_login();
$stmt = $pdo->prepare("SELECT b.*, f.origin, f.destination, f.departure_at, f.arrival_at,
 GROUP_CONCAT(s.seat_number ORDER BY s.seat_number SEPARATOR ', ') AS seats
 FROM bookings b JOIN flights f ON f.id=b.flight_id
 LEFT JOIN booking_seats bs ON bs.booking_id=b.id
 LEFT JOIN seats s ON s.id=bs.seat_id
 WHERE b.user_id=? GROUP BY b.id ORDER BY b.created_at DESC");
$stmt->execute([$_SESSION['user']['id']]); $bookings = $stmt->fetchAll();

$receipt = null;
if (isset($_GET['success'])) {
    foreach ($bookings as $b) {
        if ($b['booking_reference'] === $_GET['success']) { $receipt = $b; break; }
    }
}
$pageTitle = 'Mes réservations';
require 'includes/header.php';
?>
<section class="page-heading"><p class="eyebrow">VOTRE ESPACE PERSONNEL</p><h1>Mes réservations</h1><p>Consultez vos voyages et vos références de réservation.</p></section>

<?php if ($receipt): ?>
<?= ui_receipt_printer([
    'title'    => 'AIRFLY',
    'subtitle' => 'Reçu de réservation',
    'lines'    => [
        'Référence' => $receipt['booking_reference'],
        'Vol'       => $receipt['origin'] . ' → ' . $receipt['destination'],
        'Départ'    => date('d/m/Y H:i', strtotime($receipt['departure_at'])),
        'Siège(s)'  => $receipt['seats'] ?: '—',
    ],
    'total'    => ['TOTAL', money($receipt['total_price'])],
    'footer'   => "Merci d'avoir choisi AirFly",
]) ?>
<?php elseif (isset($_GET['success'])): ?>
<div class="success">Réservation enregistrée ! Votre référence : <strong><?= e($_GET['success']) ?></strong></div>
<?php endif; ?>

<?php if (!$bookings): ?><div class="empty-state"><h2>Aucun voyage pour le moment</h2><p>Votre prochaine aventure commence ici.</p><a class="button button-gold" href="flights.php">Chercher un vol</a></div><?php endif; ?>

<div class="ticket-grid">
<?php foreach ($bookings as $b):
    $cancelled = $b['status'] === 'cancelled';
    $canCancel = !$cancelled && strtotime($b['departure_at']) > time();
    $body = '<div><small>DÉPART</small><div class="t-city">' . e($b['origin']) . '</div><div class="t-arrow" aria-hidden="true">✈</div>'
          . '<small>ARRIVÉE</small><div class="t-city">' . e($b['destination']) . '</div></div>'
          . '<div><div class="t-row"><small>DATE</small><strong>' . e(date('d/m/Y H:i', strtotime($b['departure_at']))) . '</strong></div>'
          . '<div class="t-row"><small>SIÈGE(S)</small><strong>' . e($b['seats'] ?: '—') . '</strong></div>'
          . '<div class="t-row"><small>TOTAL</small><strong>' . e(money($b['total_price'])) . '</strong></div></div>';
    $stub = '<small>RÉFÉRENCE</small><span class="t-ref">' . e($b['booking_reference']) . '</span><span class="t-status">' . e($b['status']) . '</span>';
?>
  <div>
    <?= ui_ticket([
        'body' => $body, 'stub' => $stub,
        'class' => $cancelled ? 'is-cancelled' : '',
        'aria_label' => 'Billet ' . $b['booking_reference'],
    ]) ?>
    <?php if (!$cancelled): ?>
    <div class="ticket-actions"><?= ui_tactile_button('Télécharger le billet', ['size' => 'sm', 'href' => 'ticket.php?ref=' . urlencode($b['booking_reference'])]) ?></div>
    <?php endif; ?>
    <?php if ($canCancel) echo ui_hold_button($b['booking_reference']); ?>
  </div>
<?php endforeach; ?>
</div>
<?php require 'includes/footer.php'; ?>

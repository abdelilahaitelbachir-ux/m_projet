<?php
require_once 'config/database.php';
require_once 'includes/functions.php';
require_login();

$flightId = (int)($_GET['flight_id'] ?? $_POST['flight_id'] ?? 0);
$passengers = max(1, min(6, (int)($_GET['passengers'] ?? $_POST['passengers'] ?? 1)));

$stmt = $pdo->prepare("SELECT id,flight_number,origin,destination,departure_at,arrival_at,base_price,status FROM flights WHERE id=? AND status='active' AND departure_at>UTC_TIMESTAMP()");
$stmt->execute([$flightId]);
$flight = $stmt->fetch();
if (!$flight) { http_response_code(404); exit('Vol introuvable ou déjà parti.'); }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $selected = $_POST['seats'] ?? [];
    $selected = is_array($selected) ? array_values(array_unique(array_filter(array_map('intval', $selected), fn($v) => $v > 0))) : [];
    if (count($selected) !== $passengers) {
        $error = "Sélectionnez exactement $passengers siège(s).";
    } else {
        // Vérifie que les sièges sont libres, puis passe au paiement
        $ph = implode(',', array_fill(0, count($selected), '?'));
        $chk = $pdo->prepare("SELECT COUNT(*) FROM seats WHERE flight_id=? AND status='available' AND id IN ($ph)");
        $chk->execute(array_merge([$flightId], $selected));
        if ((int)$chk->fetchColumn() !== $passengers) {
            $error = 'Un siège vient d’être réservé. Choisissez à nouveau.';
        } else {
            $_SESSION['checkout'] = ['flight_id' => $flightId, 'seats' => $selected, 'passengers' => $passengers];
            header('Location: payment.php');
            exit;
        }
    }
}

// ALL seats (booked ones included, shown as disabled)
$seatStmt = $pdo->prepare("SELECT id,flight_id,seat_number,`row_number`,seat_letter,class,position,price,status FROM seats WHERE flight_id=? ORDER BY FIELD(class,'business','economy'), `row_number`, seat_letter");
$seatStmt->execute([$flightId]);
$grouped = [];
foreach ($seatStmt->fetchAll() as $s) {
    $grouped[$s['class']][(int)$s['row_number']][$s['seat_letter']] = $s;
}

$positions = ['A' => 'Fenêtre', 'B' => 'Milieu', 'C' => 'Couloir', 'D' => 'Couloir', 'E' => 'Milieu', 'F' => 'Fenêtre'];

function render_seat(array $seat, string $class, array $positions): void {
    $booked = $seat['status'] !== 'available';
    $title = ($positions[$seat['seat_letter']] ?? '') . ($booked ? ' · Réservé' : '');
    ?>
    <label class="seat-option <?= $class === 'business' ? 'seat-vip' : '' ?> <?= $booked ? 'seat-booked' : '' ?>" title="<?= e($title) ?>">
        <input type="checkbox" name="seats[]" value="<?= (int)$seat['id'] ?>" data-price="<?= e($seat['price']) ?>" <?= $booked ? 'disabled' : '' ?>>
        <span><?= e($seat['seat_number']) ?></span>
    </label>
    <?php
}

$pageTitle = 'Choisir vos sièges';
require 'includes/header.php';
?>
<section class="page-heading"><p class="eyebrow">ÉTAPE 2 · SÉLECTION DU SIÈGE</p><h1>Votre place à bord</h1><p><?= e($flight['origin']) ?> → <?= e($flight['destination']) ?> · <?= date('d/m/Y H:i', strtotime($flight['departure_at'])) ?></p></section>
<?php if ($error): ?><div class="alert"><?= e($error) ?></div><?php endif; ?>
<form method="post" class="seat-layout" id="seatForm" data-max="<?= $passengers ?>">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="flight_id" value="<?= $flightId ?>">
    <input type="hidden" name="passengers" value="<?= $passengers ?>">
    <div class="seat-top"><span>AVANT DE L'AVION</span><span>Choisissez <?= $passengers ?> siège(s)</span></div>
    <div class="seat-legend"><span><i class="available"></i> Disponible</span><span><i class="selected"></i> Sélectionné</span><span><i class="booked"></i> Réservé</span><span><i class="vip"></i> Business / VIP</span></div>
    <p class="muted">A et F : fenêtre · B et E : milieu · C et D : couloir</p>
    <div class="plane-cabin">
    <?php foreach (['business' => 'BUSINESS CLASS · VIP', 'economy' => 'ECONOMY CLASS'] as $class => $label): ?>
        <h3 class="cabin-title"><?= $label ?></h3>
        <?php if (empty($grouped[$class])): ?><p class="muted">Aucun siège dans cette classe.</p><?php endif; ?>
        <?php foreach ($grouped[$class] ?? [] as $rowNumber => $rowSeats): ?>
            <div class="seat-row">
                <span class="row-number"><?= $rowNumber ?></span>
                <?php foreach (['A','B','C'] as $l): ?>
                    <?php if (isset($rowSeats[$l])) render_seat($rowSeats[$l], $class, $positions); else echo '<span class="seat-option seat-empty"></span>'; ?>
                <?php endforeach; ?>
                <span class="aisle"></span>
                <?php foreach (['D','E','F'] as $l): ?>
                    <?php if (isset($rowSeats[$l])) render_seat($rowSeats[$l], $class, $positions); else echo '<span class="seat-option seat-empty"></span>'; ?>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>
    <?php endforeach; ?>
    </div>
    <div class="selection-summary"><div><span class="muted">Sièges sélectionnés</span><strong id="selectedCount">0 / <?= $passengers ?></strong></div><div><span class="muted">Total</span><strong id="selectedTotal">0,00 MAD</strong></div></div>
    <button class="button button-gold full" type="submit">Continuer vers le paiement →</button>
    <p class="hint">Étape suivante : paiement fictif (prototype pédagogique, aucune vraie carte n’est débitée).</p>
</form>
<style>
.seat-booked{opacity:.35;cursor:not-allowed}
.seat-booked span{text-decoration:line-through}
.seat-empty{visibility:hidden}
</style>
<?php require 'includes/footer.php'; ?>
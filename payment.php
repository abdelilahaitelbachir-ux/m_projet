<?php
require_once 'config/database.php';
require_once 'includes/functions.php';
require_login();

$co = $_SESSION['checkout'] ?? null;
if (!$co) { header('Location: flights.php'); exit; }
$flightId = (int)$co['flight_id'];
$passengers = (int)$co['passengers'];
$seatIds = array_map('intval', $co['seats']);

$stmt = $pdo->prepare("SELECT * FROM flights WHERE id=? AND status='active' AND departure_at>NOW()");
$stmt->execute([$flightId]);
$flight = $stmt->fetch();
if (!$flight) { unset($_SESSION['checkout']); http_response_code(404); exit('Vol introuvable ou déjà parti.'); }

$ph = implode(',', array_fill(0, count($seatIds), '?'));
$ss = $pdo->prepare("SELECT seat_number,price FROM seats WHERE flight_id=? AND status='available' AND id IN ($ph) ORDER BY seat_number");
$ss->execute(array_merge([$flightId], $seatIds));
$seats = $ss->fetchAll();
if (count($seats) !== $passengers) {
    unset($_SESSION['checkout']);
    header('Location: booking.php?flight_id=' . $flightId . '&passengers=' . $passengers);
    exit;
}
$total = array_sum(array_column($seats, 'price'));

$error = '';
$old = ['holder' => '', 'number' => '', 'expiry' => ''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    // ⚠ Paiement FICTIF : les données de carte sont validées puis jetées, jamais stockées ni journalisées.
    $holder = trim($_POST['holder'] ?? '');
    $number = preg_replace('/\D/', '', $_POST['number'] ?? '');
    $expiry = trim($_POST['expiry'] ?? '');
    $cvv    = trim($_POST['cvv'] ?? '');
    $old = ['holder' => $holder, 'number' => '', 'expiry' => $expiry];

    $expOk = false;
    if (preg_match('#^(0[1-9]|1[0-2])\s*/\s*(\d{2})$#', $expiry, $m)) {
        $expOk = ((int)('20' . $m[2]) * 12 + (int)$m[1]) >= ((int)date('Y') * 12 + (int)date('n'));
    }

    if (mb_strlen($holder) < 3) $error = 'Nom du titulaire invalide.';
    elseif (!luhn_valid($number)) $error = 'Numéro de carte invalide (essayez 4242 4242 4242 4242).';
    elseif (!$expOk) $error = 'Date d’expiration invalide ou dépassée (format MM/AA).';
    elseif (!preg_match('/^\d{3,4}$/', $cvv)) $error = 'Code de sécurité invalide.';
    else {
        try {
            $ref = book_seats($pdo, (int)$_SESSION['user']['id'], $flightId, $seatIds, $passengers);
            unset($_SESSION['checkout']);
            header('Location: my-bookings.php?success=' . urlencode($ref));
            exit;
        } catch (BookingException $e) {
            $error = $e->getMessage();
        } catch (Throwable $e) {
            error_log('Payment/booking error: ' . $e->getMessage());
            $error = 'Une erreur est survenue. Veuillez réessayer.';
        }
    }
}

$pageTitle = 'Paiement';
require 'includes/header.php';
?>
<section class="page-heading"><p class="eyebrow">ÉTAPE 3 · PAIEMENT</p><h1>Finaliser la réservation</h1><p><?= e($flight['origin']) ?> → <?= e($flight['destination']) ?> · <?= date('d/m/Y H:i', strtotime($flight['departure_at'])) ?></p></section>
<?php if ($error): ?><div class="alert"><?= e($error) ?></div><?php endif; ?>
<div class="pay-wrap">
  <form method="post" class="auth-card pay-card" autocomplete="off">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <p class="hint" style="margin-top:0"><strong>Paiement fictif.</strong> N’entrez jamais une vraie carte. Utilisez la carte de test <code>4242 4242 4242 4242</code>, une date future (ex. 12/30) et n’importe quel code à 3 chiffres.</p>
    <label>Titulaire<input name="holder" value="<?= e($old['holder']) ?>" required maxlength="80" autocomplete="off"></label>
    <label>Numéro de carte<input name="number" inputmode="numeric" placeholder="4242 4242 4242 4242" required maxlength="23" autocomplete="off"></label>
    <div class="form-grid">
      <label>Expiration<input name="expiry" value="<?= e($old['expiry']) ?>" placeholder="MM/AA" required maxlength="7" autocomplete="off"></label>
      <label>CVV<input name="cvv" inputmode="numeric" placeholder="123" required maxlength="4" autocomplete="off"></label>
    </div>
    <button class="button button-gold full" type="submit">Payer <?= e(money($total)) ?></button>
    <p class="muted center"><a href="booking.php?flight_id=<?= $flightId ?>&passengers=<?= $passengers ?>">← Modifier mes sièges</a></p>
  </form>
  <aside class="pay-summary">
    <small class="muted">RÉCAPITULATIF</small>
    <?php foreach ($seats as $s): ?><div class="rp-line" style="font:14px 'DM Sans',sans-serif"><span>Siège <?= e($s['seat_number']) ?></span><span><?= e(money($s['price'])) ?></span></div><?php endforeach; ?>
    <hr style="border:0;border-top:1px solid var(--line);margin:14px 0">
    <div class="rp-line" style="font:600 18px 'DM Sans',sans-serif"><span>Total</span><span><?= e(money($total)) ?></span></div>
  </aside>
</div>
<?php require 'includes/footer.php'; ?>

<?php
// Billet imprimable : ouvrir puis « Imprimer / Enregistrer en PDF » (navigateur).
require_once 'config/database.php';
require_once 'includes/functions.php';
require_login();

$ref = trim($_GET['ref'] ?? '');
$stmt = $pdo->prepare("SELECT b.booking_reference,b.total_price,b.status,u.name,
    f.flight_number,f.origin,f.destination,f.departure_at,f.arrival_at,
    GROUP_CONCAT(s.seat_number ORDER BY s.seat_number SEPARATOR ', ') AS seats
    FROM bookings b JOIN users u ON u.id=b.user_id JOIN flights f ON f.id=b.flight_id
    LEFT JOIN booking_seats bs ON bs.booking_id=b.id LEFT JOIN seats s ON s.id=bs.seat_id
    WHERE b.booking_reference=? AND (b.user_id=? OR ?=1) GROUP BY b.id,b.booking_reference,b.total_price,b.status,u.name,f.flight_number,f.origin,f.destination,f.departure_at,f.arrival_at");
$stmt->execute([$ref, $_SESSION['user']['id'], is_admin() ? 1 : 0]);
$b = $stmt->fetch();
if (!$b || $b['status'] !== 'confirmed') { http_response_code(404); exit('Billet introuvable.'); }

// Motif décoratif dérivé de la référence (pas un code-barres standard)
$bits = '';
foreach (str_split(md5($b['booking_reference']), 2) as $byte) { $bits .= str_pad(decbin(hexdec($byte)), 8, '0', STR_PAD_LEFT); }
$x = 0; $bars = '';
foreach (str_split($bits) as $i => $bit) {
    $w = $bit === '1' ? 3 : 1.5;
    if ($i % 2 === 0) $bars .= '<rect x="' . $x . '" y="0" width="' . $w . '" height="60"/>';
    $x += $w + 1.5;
}
?>
<!DOCTYPE html>
<html lang="fr"><head>
<meta charset="UTF-8"><base href="<?= e(base_url()) ?>/">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Billet <?= e($b['booking_reference']) ?> | AirFly</title>
<style>
:root{--navy:#081727;--gold:#d5b16a;--ink:#172333;--muted:#77818d}
body{margin:0;background:#ece7dd;font-family:'DM Sans',Arial,sans-serif;color:var(--ink);padding:30px 16px}
.bar{max-width:760px;margin:0 auto 18px;display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap}
.bar a,.bar button{font:700 13px 'DM Sans',Arial,sans-serif;padding:12px 18px;border:0;border-radius:3px;cursor:pointer;text-decoration:none;background:var(--gold);color:#101c29}
.bar a{background:#fff}
.pass{max-width:760px;margin:0 auto;background:#fff;border-radius:14px;overflow:hidden;box-shadow:0 14px 40px rgb(8 23 39/15%)}
.pass-top{background:var(--navy);color:#fff;padding:22px 28px;display:flex;justify-content:space-between;align-items:center}
.brand{font-weight:700;letter-spacing:4px;font-size:22px}.brand span{color:var(--gold)}
.pass-body{display:grid;grid-template-columns:1fr auto 1fr;gap:20px;padding:30px 28px;align-items:center}
.city{font:600 34px Georgia,serif;line-height:1.1}
small{display:block;font-size:10px;letter-spacing:1.5px;color:var(--muted);margin-bottom:4px}
.plane{font-size:26px;color:var(--gold)}
.grid{display:grid;grid-template-columns:repeat(4,1fr);gap:18px;padding:0 28px 28px}
.grid strong{font-size:16px}
.pass-stub{border-top:2px dashed #cfc7b8;padding:22px 28px;display:flex;justify-content:space-between;align-items:center;gap:20px;flex-wrap:wrap}
.ref{font:700 22px ui-monospace,Menlo,Consolas,monospace;letter-spacing:2px}
@media(max-width:620px){.pass-body{grid-template-columns:1fr;text-align:center}.grid{grid-template-columns:1fr 1fr}}
@media print{body{background:#fff;padding:0}.bar{display:none}.pass{box-shadow:none;border:1px solid #ccc;-webkit-print-color-adjust:exact;print-color-adjust:exact}}
</style></head><body>
<div class="bar"><a href="my-bookings.php">← Mes réservations</a><button onclick="window.print()">Imprimer / Enregistrer en PDF</button></div>
<article class="pass" aria-label="Carte d'embarquement <?= e($b['booking_reference']) ?>">
  <div class="pass-top"><div class="brand">AIR<span>FLY</span></div><div>CARTE D'EMBARQUEMENT</div></div>
  <div class="pass-body">
    <div><small>DÉPART</small><div class="city"><?= e($b['origin']) ?></div><div><?= date('H:i', strtotime($b['departure_at'])) ?></div></div>
    <div class="plane" aria-hidden="true">✈</div>
    <div style="text-align:right"><small>ARRIVÉE</small><div class="city"><?= e($b['destination']) ?></div><div><?= date('H:i', strtotime($b['arrival_at'])) ?></div></div>
  </div>
  <div class="grid">
    <div><small>PASSAGER</small><strong><?= e($b['name']) ?></strong></div>
    <div><small>VOL</small><strong><?= e($b['flight_number']) ?></strong></div>
    <div><small>DATE</small><strong><?= date('d/m/Y', strtotime($b['departure_at'])) ?></strong></div>
    <div><small>SIÈGE(S)</small><strong><?= e($b['seats'] ?: '—') ?></strong></div>
    <div><small>TOTAL</small><strong><?= e(money($b['total_price'])) ?></strong></div>
  </div>
  <div class="pass-stub">
    <div><small>RÉFÉRENCE</small><div class="ref"><?= e($b['booking_reference']) ?></div></div>
    <svg width="<?= max(10, $x) ?>" height="60" viewBox="0 0 <?= max(10, $x) ?> 60" role="img" aria-label="Motif décoratif" fill="#171714"><?= $bars ?></svg>
  </div>
</article>
</body></html>

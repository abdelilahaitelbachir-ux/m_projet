<?php
require_once 'config/database.php';
require_once 'includes/functions.php';
require_once 'includes/components.php';
$origin = trim($_GET['origin'] ?? '');
$destination = trim($_GET['destination'] ?? '');
$date = trim($_GET['date'] ?? '');
$passengers = max(1, min(6, (int)($_GET['passengers'] ?? 1)));

$sortKey = $_GET['sort'] ?? 'departure';
$sortMap = ['departure' => 'f.departure_at', 'price' => 'f.base_price', 'duration' => 'TIMESTAMPDIFF(MINUTE,f.departure_at,f.arrival_at)'];
if (!isset($sortMap[$sortKey])) { $sortKey = 'departure'; }
$maxPrice = (float)($_GET['max_price'] ?? 0);
$timeKey = $_GET['time'] ?? '';
$timeRanges = ['morning' => [5, 11], 'afternoon' => [12, 17], 'evening' => [18, 22], 'night' => [23, 4]];
if (!isset($timeRanges[$timeKey])) { $timeKey = ''; }

$d = DateTime::createFromFormat('Y-m-d', $date);
if (!$d || $d->format('Y-m-d') !== $date) { $date = ''; }

$sql = "SELECT f.*,
 (SELECT COUNT(*) FROM seats s WHERE s.flight_id=f.id AND s.status='available') AS available_seats
 FROM flights f WHERE f.status='active' AND f.departure_at >= NOW()";
$params = [];
if ($origin !== '') { $sql .= " AND f.origin LIKE ?"; $params[] = '%' . $origin . '%'; }
if ($destination !== '') { $sql .= " AND f.destination LIKE ?"; $params[] = '%' . $destination . '%'; }
if ($date !== '') { $sql .= " AND f.departure_at >= ?"; $params[] = $date; } // à partir de cette date
if ($maxPrice > 0) { $sql .= " AND f.base_price <= ?"; $params[] = $maxPrice; }
if ($timeKey !== '') {
    [$h1, $h2] = $timeRanges[$timeKey];
    if ($h1 <= $h2) { $sql .= " AND HOUR(f.departure_at) BETWEEN ? AND ?"; }
    else { $sql .= " AND (HOUR(f.departure_at) >= ? OR HOUR(f.departure_at) <= ?)"; }
    $params[] = $h1; $params[] = $h2;
}
$sql .= " HAVING available_seats >= ? ORDER BY " . $sortMap[$sortKey] . ", f.departure_at";
$params[] = $passengers;
$stmt = $pdo->prepare($sql); $stmt->execute($params); $flights = $stmt->fetchAll();
$pageTitle = 'Vols disponibles';
require 'includes/header.php';
?>
<section class="page-heading"><p class="eyebrow">VOTRE PROCHAIN DÉPART</p><h1>Vols disponibles</h1><p>Choisissez votre itinéraire et préparez votre voyage.</p></section>
<form method="get">
<div class="filter-bar">
    <label>Départ<input name="origin" value="<?= e($origin) ?>" placeholder="Agadir"></label>
    <label>Destination<input name="destination" value="<?= e($destination) ?>" placeholder="Paris"></label>
    <label>À partir du<input type="date" name="date" value="<?= e($date) ?>"></label>
    <label>Voyageurs<input type="number" name="passengers" min="1" max="6" value="<?= $passengers ?>"></label>
</div>
<div class="filter-bar filter-extra">
    <label>Trier par<select name="sort">
        <option value="departure" <?= $sortKey === 'departure' ? 'selected' : '' ?>>Heure de départ</option>
        <option value="price" <?= $sortKey === 'price' ? 'selected' : '' ?>>Prix (croissant)</option>
        <option value="duration" <?= $sortKey === 'duration' ? 'selected' : '' ?>>Durée (la plus courte)</option>
    </select></label>
    <label>Prix maximum (MAD)<input type="number" name="max_price" min="0" step="50" value="<?= $maxPrice > 0 ? e($maxPrice) : '' ?>" placeholder="Illimité"></label>
    <label>Moment du départ<select name="time">
        <option value="">Toute la journée</option>
        <option value="morning" <?= $timeKey === 'morning' ? 'selected' : '' ?>>Matin (5h–11h)</option>
        <option value="afternoon" <?= $timeKey === 'afternoon' ? 'selected' : '' ?>>Après-midi (12h–17h)</option>
        <option value="evening" <?= $timeKey === 'evening' ? 'selected' : '' ?>>Soir (18h–22h)</option>
        <option value="night" <?= $timeKey === 'night' ? 'selected' : '' ?>>Nuit (23h–4h)</option>
    </select></label>
    <button class="button button-gold">Rechercher</button>
</div>
</form>
<?php if (!$flights): ?><div class="empty-state"><h2>Aucun vol trouvé</h2><p>Essayez une autre date ou un autre itinéraire. Des vols de démonstration sont inclus dans la base de données.</p></div><?php endif; ?>
<?= ui_scroll_fade_start() ?>
<div class="flight-list">
<?php foreach ($flights as $flight): ?>
    <article class="flight-card">
        <div class="flight-route"><div><small>DÉPART</small><strong><?= e($flight['origin']) ?></strong><span><?= date('H:i', strtotime($flight['departure_at'])) ?></span></div><div class="route-line">✈ ─────────</div><div><small>ARRIVÉE</small><strong><?= e($flight['destination']) ?></strong><span><?= date('H:i', strtotime($flight['arrival_at'])) ?></span></div></div>
        <div class="flight-meta"><span><?= date('d/m/Y', strtotime($flight['departure_at'])) ?></span><span>Durée <?= floor((strtotime($flight['arrival_at']) - strtotime($flight['departure_at'])) / 3600) ?>h<?= str_pad((string)(floor((strtotime($flight['arrival_at']) - strtotime($flight['departure_at'])) / 60) % 60), 2, '0', STR_PAD_LEFT) ?></span><span><?= (int)$flight['available_seats'] ?> sièges disponibles</span><strong><?= money($flight['base_price']) ?></strong></div>
        <a class="button button-dark" href="booking.php?flight_id=<?= (int)$flight['id'] ?>&passengers=<?= $passengers ?>">Choisir ce vol →</a>
    </article>
<?php endforeach; ?>
</div>
<?= ui_scroll_fade_end() ?>
<?php require 'includes/footer.php'; ?>
<?php
require_once 'config/database.php';
require_once 'includes/functions.php';
require_once 'includes/components.php';
require_once 'includes/oag.php';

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

$sql = "SELECT f.id,f.flight_number,f.origin,f.destination,f.departure_at,f.arrival_at,f.base_price,f.status,COUNT(s.id) AS available_seats
 FROM flights f LEFT JOIN seats s ON s.flight_id=f.id AND s.status='available' WHERE f.status='active' AND f.departure_at >= UTC_TIMESTAMP()";
$params = [];
if ($origin !== '') { $sql .= " AND f.origin LIKE ?"; $params[] = '%' . $origin . '%'; }
if ($destination !== '') { $sql .= " AND f.destination LIKE ?"; $params[] = '%' . $destination . '%'; }
if ($date !== '') {
    $dateStart = (new DateTimeImmutable($date . ' 00:00:00', new DateTimeZone((string)(getenv('APP_TIMEZONE') ?: 'Africa/Casablanca'))))
        ->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    $dateEnd = (new DateTimeImmutable($date . ' 00:00:00', new DateTimeZone((string)(getenv('APP_TIMEZONE') ?: 'Africa/Casablanca'))))
        ->modify('+1 day')->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    $sql .= " AND f.departure_at >= ? AND f.departure_at < ?";
    $params[] = $dateStart;
    $params[] = $dateEnd;
}
if ($maxPrice > 0) { $sql .= " AND f.base_price <= ?"; $params[] = $maxPrice; }
if ($timeKey !== '') {
    // Keep the existing AirFly database filtering behavior unchanged.
    [$h1, $h2] = $timeRanges[$timeKey];
    if ($h1 <= $h2) { $sql .= " AND HOUR(f.departure_at) BETWEEN ? AND ?"; }
    else { $sql .= " AND (HOUR(f.departure_at) >= ? OR HOUR(f.departure_at) <= ?)"; }
    $params[] = $h1;
    $params[] = $h2;
}
$sql .= " GROUP BY f.id,f.flight_number,f.origin,f.destination,f.departure_at,f.arrival_at,f.base_price,f.status HAVING COUNT(s.id) >= ? ORDER BY " . $sortMap[$sortKey] . ", f.departure_at";
$params[] = $passengers;
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$flights = $stmt->fetchAll();

/*
 * OAG search runs only after the visitor chooses a departure city and date.
 * OAG schedules are informational; they are not AirFly ticket inventory.
 */
$oagResult = ['flights' => [], 'error' => null, 'searched' => false];
if ($origin !== '' && $date !== '') {
    $oagResult = airfly_oag_search($origin, $destination, $date, $timeKey);
}
$oagFlights = $oagResult['flights'];

if ($sortKey === 'duration') {
    usort($oagFlights, fn($a, $b) => $a['duration'] <=> $b['duration']);
} else {
    usort($oagFlights, fn($a, $b) => strcmp($a['departure_time'], $b['departure_time']));
}

$pageTitle = 'Vols disponibles';
require 'includes/header.php';
?>
<section class="page-heading">
    <p class="eyebrow">VOTRE PROCHAIN DÉPART</p>
    <h1>Vols disponibles</h1>
    <p>Choisissez votre itinéraire et préparez votre voyage.</p>
</section>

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

<?php if (!$flights && !$oagFlights && !$oagResult['error']): ?>
    <div class="empty-state">
        <h2>Aucun vol trouvé</h2>
        <p>Essayez une autre date ou un autre itinéraire. Des vols de démonstration sont inclus dans la base de données.</p>
    </div>
<?php endif; ?>

<?= ui_scroll_fade_start() ?>
<div class="flight-list">
<?php foreach ($flights as $flight): ?>
    <article class="flight-card">
        <div class="flight-route">
            <div><small>DÉPART</small><strong><?= e($flight['origin']) ?></strong><span><?= date('H:i', strtotime($flight['departure_at'])) ?></span></div>
            <div class="route-line">✈ ─────────</div>
            <div><small>ARRIVÉE</small><strong><?= e($flight['destination']) ?></strong><span><?= date('H:i', strtotime($flight['arrival_at'])) ?></span></div>
        </div>
        <div class="flight-meta">
            <span><?= date('d/m/Y', strtotime($flight['departure_at'])) ?></span>
            <span>Durée <?= floor((strtotime($flight['arrival_at']) - strtotime($flight['departure_at'])) / 3600) ?>h<?= str_pad((string)(floor((strtotime($flight['arrival_at']) - strtotime($flight['departure_at'])) / 60) % 60), 2, '0', STR_PAD_LEFT) ?></span>
            <span><?= (int)$flight['available_seats'] ?> sièges disponibles</span>
            <strong><?= money($flight['base_price']) ?></strong>
        </div>
        <a class="button button-dark" href="booking.php?flight_id=<?= (int)$flight['id'] ?>&passengers=<?= $passengers ?>">Choisir ce vol →</a>
    </article>
<?php endforeach; ?>
</div>
<?= ui_scroll_fade_end() ?>

<section class="oag-results" style="margin-top: 2.5rem;">
    <div class="page-heading">
        <p class="eyebrow">HORAIRES DES COMPAGNIES</p>
        <h2>Vols réels — données OAG</h2>
        <p>Horaires fournis par OAG. Ces vols sont affichés à titre informatif et ne sont pas réservables dans AirFly.</p>
    </div>

    <?php if ($origin === '' || $date === ''): ?>
        <div class="empty-state">
            <h3>Rechercher les vols réels</h3>
            <p>Indiquez une ville de départ reconnue (par exemple Agadir) et une date, puis cliquez sur Rechercher.</p>
        </div>
    <?php elseif ($oagResult['error']): ?>
        <div class="empty-state">
            <h3>Recherche OAG indisponible</h3>
            <p><?= e($oagResult['error']) ?></p>
        </div>
    <?php elseif (!$oagFlights): ?>
        <div class="empty-state">
            <h3>Aucun vol réel trouvé</h3>
            <p>Essayez une autre destination ou une autre date.</p>
        </div>
    <?php else: ?>
        <p class="flight-meta"><?= count($oagFlights) ?> vol(s) trouvé(s) via OAG. Les horaires affichés sont les heures locales des aéroports.</p>
        <div class="flight-list">
        <?php foreach ($oagFlights as $flight): ?>
            <article class="flight-card oag-flight-card">
                <div class="flight-meta" style="margin-bottom:.75rem;">
                    <strong><?= e($flight['flight_number']) ?></strong>
                    <span>Compagnie <?= e($flight['carrier']) ?></span>
                    <span>Vol réel · OAG</span>
                </div>
                <div class="flight-route">
                    <div>
                        <small>DÉPART</small>
                        <strong><?= e($flight['origin']) ?> (<?= e($flight['origin_code']) ?>)</strong>
                        <span><?= e($flight['departure_time']) ?></span>
                    </div>
                    <div class="route-line">✈ ─────────</div>
                    <div>
                        <small>ARRIVÉE</small>
                        <strong><?= e($flight['destination']) ?> (<?= e($flight['destination_code']) ?>)</strong>
                        <span><?= e($flight['arrival_time']) ?></span>
                    </div>
                </div>
                <div class="flight-meta">
                    <span><?= e(date('d/m/Y', strtotime($flight['departure_date']))) ?></span>
                    <span>Durée <?= floor($flight['duration'] / 60) ?>h<?= str_pad((string)($flight['duration'] % 60), 2, '0', STR_PAD_LEFT) ?></span>
                    <?php if ($flight['aircraft'] !== ''): ?><span>Avion <?= e($flight['aircraft']) ?></span><?php endif; ?>
                    <strong>Prix non fourni par OAG</strong>
                </div>
                <p class="caption">Information de vol uniquement — aucun siège ni billet AirFly n’est réservé.</p>
            </article>
        <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<?php require 'includes/footer.php'; ?>

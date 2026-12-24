<?php
require_once '../config/database.php';
require_once '../includes/functions.php';
require_login();
if (($_SESSION['user']['role'] ?? '') !== 'admin') { http_response_code(403); exit('Accès interdit.'); }
$stats = [
    'vols' => (int)$pdo->query("SELECT COUNT(*) FROM flights")->fetchColumn(),
    'clients' => (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='customer'")->fetchColumn(),
    'reservations' => (int)$pdo->query("SELECT COUNT(*) FROM bookings")->fetchColumn()
];
$revenue = (float)$pdo->query("SELECT COALESCE(SUM(total_price),0) FROM bookings WHERE status='confirmed'")->fetchColumn();
$cancelled = (int)$pdo->query("SELECT COUNT(*) FROM bookings WHERE status='cancelled'")->fetchColumn();
$fill = $pdo->query("SELECT f.id,f.origin,f.destination,f.departure_at,COUNT(s.id) AS total,COALESCE(SUM(s.status='booked'),0) AS booked
    FROM flights f LEFT JOIN seats s ON s.flight_id=f.id
    WHERE f.status='active' AND f.departure_at>=UTC_TIMESTAMP() GROUP BY f.id ORDER BY f.departure_at LIMIT 10")->fetchAll();
$pageTitle = 'Administration';
require '../includes/header.php';
?>
<section class="page-heading"><p class="eyebrow">AIRFLY CONTROL</p><h1>Administration</h1><p>Vue d'ensemble de la plateforme.</p></section>
<div class="stats-grid">
    <div class="stat-card"><small>VOLS</small><strong><?= $stats['vols'] ?></strong></div>
    <div class="stat-card"><small>CLIENTS</small><strong><?= $stats['clients'] ?></strong></div>
    <div class="stat-card"><small>RÉSERVATIONS</small><strong><?= $stats['reservations'] ?></strong></div>
</div>
<div class="stats-grid">
    <div class="stat-card"><small>REVENUS (RÉSERVATIONS CONFIRMÉES)</small><strong style="font-size:30px"><?= e(money($revenue)) ?></strong></div>
    <div class="stat-card"><small>RÉSERVATIONS ANNULÉES</small><strong><?= $cancelled ?></strong></div>
</div>
<section class="panel">
    <h2>Taux de remplissage · prochains vols</h2>
    <?php if (!$fill): ?><p class="muted">Aucun vol à venir.</p><?php endif; ?>
    <?php foreach ($fill as $r): $pct = $r['total'] > 0 ? (int)round($r['booked'] * 100 / $r['total']) : 0; ?>
    <div class="fill-row">
        <div><strong><?= e($r['origin']) ?> → <?= e($r['destination']) ?></strong><br><span class="muted"><?= date('d/m/Y H:i', strtotime($r['departure_at'])) ?></span></div>
        <div class="fill-bar" role="img" aria-label="<?= $pct ?> % rempli"><i style="width:<?= $pct ?>%"></i></div>
        <strong><?= $pct ?> %</strong>
    </div>
    <?php endforeach; ?>
</section>
<div class="admin-links"><a class="button button-gold" href="flights.php">Gérer les vols</a><a class="button button-dark" href="bookings.php">Voir les réservations</a><a class="button button-dark" href="admin/export.php">Exporter en CSV</a><a class="button button-dark" href="audit-logs.php">Journal d’audit</a></div>
<?php require '../includes/footer.php'; ?>

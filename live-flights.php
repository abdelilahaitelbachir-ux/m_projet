<?php
require_once 'config/database.php';
require_once 'includes/functions.php';
require_once 'includes/components.php';
require_once 'includes/aviationstack.php';

$airports = live_airports();
$iata = strtoupper(trim($_GET['airport'] ?? 'AGA'));
if (!isset($airports[$iata])) $iata = 'AGA';
$res = aviationstack_departures($iata);

$statusLabels = [
    'scheduled' => 'Prévu', 'active' => 'En vol', 'landed' => 'Atterri', 'cancelled' => 'Annulé',
    'incident' => 'Incident', 'diverted' => 'Dérouté', 'unknown' => 'Inconnu',
];
$pageTitle = 'Vols du jour';
require 'includes/header.php';
?>
<section class="page-heading"><p class="eyebrow">DONNÉES RÉELLES · AVIATIONSTACK</p><h1>Vols du jour</h1><p>Horaires et statuts réels des départs. Information uniquement : la réservation se fait sur les vols AirFly.</p></section>
<form method="get" class="filter-bar" style="grid-template-columns:1fr auto">
    <label>Aéroport de départ
        <select name="airport">
            <?php foreach ($airports as $code => $label): ?>
                <option value="<?= e($code) ?>" <?= $code === $iata ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <button class="button button-gold">Afficher</button>
</form>
<?php if (!$res['ok']): ?>
    <div class="alert"><?= e($res['error']) ?></div>
<?php else: ?>
    <p class="muted center">Données du <?= date('d/m/Y H:i', (int)$res['cached_at']) ?> (mises en cache pour économiser le quota gratuit).</p>
    <?= ui_scroll_fade_start() ?>
    <div class="flight-list">
    <?php foreach ($res['flights'] as $f): ?>
        <article class="flight-card">
            <div class="flight-route">
                <div><small>DÉPART</small><strong><?= e($f['dep_iata']) ?></strong><span><?= e(substr($f['dep_time'], 11, 5)) ?></span></div>
                <div class="route-line">✈ ─────────</div>
                <div><small>ARRIVÉE</small><strong><?= e($f['arr_iata'] ?: '—') ?></strong><span><?= e($f['arr_time'] ? substr($f['arr_time'], 11, 5) : '') ?></span></div>
            </div>
            <div class="flight-meta">
                <span><?= e($f['airline']) ?> · <strong style="font-size:14px"><?= e($f['number']) ?></strong></span>
                <span><?= e($f['arr_airport']) ?></span>
                <span><?= e($statusLabels[$f['status']] ?? $f['status']) ?><?= $f['terminal'] ? ' · Terminal ' . e($f['terminal']) : '' ?><?= $f['gate'] ? ' · Porte ' . e($f['gate']) : '' ?></span>
            </div>
        </article>
    <?php endforeach; ?>
    </div>
    <?= ui_scroll_fade_end() ?>
<?php endif; ?>
<?php require 'includes/footer.php'; ?>

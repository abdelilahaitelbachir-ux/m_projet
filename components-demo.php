<?php
require_once 'includes/functions.php';
require_once 'includes/components.php';
$pageTitle = 'Démo des composants';
require 'includes/header.php';

$items = [];
for ($i = 1; $i <= 14; $i++) $items[] = "Élément $i";
?>
<section class="page-heading"><p class="eyebrow">UI KIT</p><h1>Composants</h1><p>Ticket · Reçu · Maintenir pour confirmer · Liste avec fondus · Bouton tactile</p></section>

<h2 style="text-align:center;margin-top:40px">TactileButton</h2>
<div class="demo-box" style="max-width:700px;margin:0 auto"><?= ui_tactile_button('Continuer', ['size' => 'sm', 'icon' => '<span aria-hidden="true">→</span>']) ?></div>

<h2 style="text-align:center;margin-top:40px">Ticket</h2>
<div class="demo-box" style="max-width:700px;margin:0 auto">
<?= ui_ticket([
    'body' => '<div><small>VOL</small><div class="t-city">Agadir</div><div class="t-arrow">✈</div><div class="t-city">Paris</div></div>',
    'stub' => '<small>RÉFÉRENCE</small><span class="t-ref">AF1A2B3C4D</span>',
    'aria_label' => 'Billet de démonstration',
]) ?>
</div>

<h2 style="text-align:center;margin-top:40px">ReceiptPrinter</h2>
<?= ui_receipt_printer([
    'subtitle' => 'Reçu de démonstration',
    'lines' => ['Vol' => 'Agadir → Paris', 'Siège' => '3A'],
    'total' => ['TOTAL', '1 200,00 MAD'],
    'footer' => 'Merci !',
]) ?>

<h2 style="text-align:center;margin-top:40px">ScrollFadeList</h2>
<style>.demo-sfl .sfl-scroll{max-height:320px}</style>
<div class="demo-sfl" style="max-width:500px;margin:0 auto">
<?= ui_scroll_fade_start() ?>
<ul style="list-style:none;margin:0;padding:8px 22px;display:grid;gap:8px">
<?php foreach ($items as $it): ?><li style="background:#fff;padding:14px;border:1px solid var(--line)"><?= e($it) ?></li><?php endforeach; ?>
</ul>
<?= ui_scroll_fade_end() ?>
</div>
<?php require 'includes/footer.php'; ?>

<?php
require_once '../config/database.php';
require_once '../includes/functions.php';
require_login();
if (($_SESSION['user']['role'] ?? '') !== 'admin') { http_response_code(403); exit('Accès interdit.'); }
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'add') {
        $origin = trim($_POST['origin'] ?? '');
        $destination = trim($_POST['destination'] ?? '');
        $departure = $_POST['departure_at'] ?? '';
        $arrival = $_POST['arrival_at'] ?? '';
        $price = (float)($_POST['base_price'] ?? 0);
        if ($origin && $destination && $origin !== $destination && strtotime($departure) && strtotime($arrival) > strtotime($departure) && $price > 0) {
            $stmt = $pdo->prepare("INSERT INTO flights (origin,destination,departure_at,arrival_at,base_price,status) VALUES (?,?,?,?,?,'active')");
            $stmt->execute([$origin,$destination,$departure,$arrival,$price]);
            $flightId = (int)$pdo->lastInsertId();
            $insert = $pdo->prepare("INSERT INTO seats (flight_id,seat_number,`row_number`,seat_letter,class,position,price,status) VALUES (?,?,?,?,?,?,?,'available')");
            for ($r=1; $r<=8; $r++) {
                foreach (['A','B','C','D','E','F'] as $i=>$letter) {
                    $class = $r <= 2 ? 'business' : 'economy';
                    $position = in_array($letter,['A','F'],true) ? 'window' : (in_array($letter,['C','D'],true) ? 'aisle' : 'middle');
                    $seatPrice = $class === 'business' ? $price * 2.2 : $price;
                    $insert->execute([$flightId,$r.$letter,$r,$letter,$class,$position,$seatPrice]);
                }
            }
            $message = 'Vol ajouté avec ses sièges.';
        } else { $message = 'Vérifiez les informations du vol.'; }
    } elseif ($action === 'deactivate') {
        $stmt = $pdo->prepare("UPDATE flights SET status='cancelled' WHERE id=?");
        $stmt->execute([(int)$_POST['flight_id']]);
        $message = 'Vol désactivé.';
    }
}
$flights = $pdo->query("SELECT * FROM flights ORDER BY departure_at DESC")->fetchAll();
$pageTitle = 'Gestion des vols';
require '../includes/header.php';
?>
<section class="page-heading"><p class="eyebrow">ADMINISTRATION</p><h1>Gestion des vols</h1></section>
<?php if ($message): ?><div class="success"><?= e($message) ?></div><?php endif; ?>
<form class="admin-form" method="post">
    <h2>Ajouter un vol</h2><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="add">
    <div class="form-grid">
        <label>Départ<input name="origin" required placeholder="Agadir"></label>
        <label>Destination<input name="destination" required placeholder="Paris"></label>
        <label>Date et heure de départ<input type="datetime-local" name="departure_at" required></label>
        <label>Date et heure d'arrivée<input type="datetime-local" name="arrival_at" required></label>
        <label>Prix de base (MAD)<input type="number" name="base_price" min="1" step="0.01" required></label>
    </div><button class="button button-gold">Ajouter le vol</button>
</form>
<div class="flight-list"><?php foreach ($flights as $f): ?><article class="flight-card"><strong><?= e($f['origin']) ?> → <?= e($f['destination']) ?></strong><p><?= e($f['departure_at']) ?> · <?= money($f['base_price']) ?> · <?= e($f['status']) ?></p>
<?php if ($f['status']==='active'): ?><form method="post" onsubmit="return confirm('Désactiver ce vol ?')"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="deactivate"><input type="hidden" name="flight_id" value="<?= (int)$f['id'] ?>"><button class="button button-dark">Désactiver</button></form><?php endif; ?></article><?php endforeach; ?></div>
<?php require '../includes/footer.php'; ?>

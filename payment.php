<?php
declare(strict_types=1);
require_once __DIR__.'/config/database.php';
require_once __DIR__.'/includes/functions.php';
require_once __DIR__.'/vendor/autoload.php';
require_login();
$co=$_SESSION['checkout']??null;
if(!$co){header('Location: flights.php');exit;}
$flightId=(int)($co['flight_id']??0);$seatIds=array_values(array_unique(array_map('intval',$co['seats']??[])));
$passengers=max(1,min(6,(int)($co['passengers']??count($seatIds))));
if(!$seatIds || count($seatIds)!==$passengers){unset($_SESSION['checkout']);header('Location: flights.php');exit;}
$stmt=$pdo->prepare("SELECT id,flight_number,origin,destination,departure_at,arrival_at FROM flights WHERE id=? AND status='active' AND departure_at>UTC_TIMESTAMP()");$stmt->execute([$flightId]);$flight=$stmt->fetch();
if(!$flight||count($seatIds)!==$passengers){unset($_SESSION['checkout']);http_response_code(409);exit('Vol ou sélection de sièges invalide.');}
$ph=implode(',',array_fill(0,count($seatIds),'?'));
$ss=$pdo->prepare("SELECT id,seat_number,price FROM seats WHERE flight_id=? AND status='available' AND id IN ($ph) ORDER BY seat_number");$ss->execute(array_merge([$flightId],$seatIds));$seats=$ss->fetchAll();
if(count($seats)!==$passengers){unset($_SESSION['checkout']);header('Location: booking.php?flight_id='.$flightId.'&passengers='.$passengers);exit;}
$total=array_sum(array_column($seats,'price'));$error='';$createdHold=null;
if($_SERVER['REQUEST_METHOD']==='POST'){
    verify_csrf();
    try{
        $paymentService=new \AirFly\Services\StripePaymentService($pdo); // fail before reserving seats if no Stripe key
        $service=new \AirFly\Services\BookingService($pdo);
        $hold=$service->createPaymentHold((int)$_SESSION['user']['id'],$flightId,$seatIds);
        $base=rtrim((string)(getenv('APP_URL')?:base_url()),'/');
        $createdHold=$hold;$url=$paymentService->createCheckout($hold,$base,(string)$_SESSION['user']['email']);
        unset($_SESSION['checkout']);header('Location: '.$url, true, 303);exit;
    }catch(Throwable $e){error_log('Stripe checkout creation failed: '.$e->getMessage());$error=$createdHold?'La création du paiement n’a pas pu être confirmée. Vos sièges restent bloqués au maximum 35 minutes pour éviter une double vente. Vérifiez votre compte Stripe avant de réessayer.':'Impossible de créer le paiement. Vérifiez la configuration Stripe.';}
}
$pageTitle='Paiement sécurisé';require __DIR__.'/includes/header.php';
?>
<section class="page-heading"><p class="eyebrow">ÉTAPE 3 · PAIEMENT SÉCURISÉ</p><h1>Finaliser la réservation</h1><p><?= e($flight['origin']) ?> → <?= e($flight['destination']) ?> · <?= e(date('d/m/Y H:i',strtotime($flight['departure_at']))) ?></p></section>
<?php if($error):?><div class="alert"><?=e($error)?></div><?php endif;?>
<div class="pay-wrap"><form method="post" class="auth-card pay-card"><input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>"><p class="hint">Vous serez redirigé vers la page de paiement sécurisée de Stripe. AirFly ne reçoit et ne stocke jamais les numéros de carte.</p><div class="rp-line"><span>Nombre de sièges</span><strong><?=count($seats)?></strong></div><?php foreach($seats as $s):?><div class="rp-line"><span>Siège <?=e($s['seat_number'])?></span><span><?=e(money($s['price']))?></span></div><?php endforeach;?><hr><div class="rp-line"><strong>Total</strong><strong><?=e(money($total))?></strong></div><button class="button button-gold full" type="submit">Payer avec Stripe</button><p class="muted center">Les sièges sont réservés temporairement pendant 35 minutes.</p></form></div>
<?php require __DIR__.'/includes/footer.php'; ?>

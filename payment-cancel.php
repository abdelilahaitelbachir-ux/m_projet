<?php
require_once __DIR__.'/config/database.php';require_once __DIR__.'/includes/functions.php';require_once __DIR__.'/vendor/autoload.php';require_login();
$id=(int)($_GET['booking_id']??$_POST['booking_id']??0);
$q=$pdo->prepare('SELECT b.id,b.status,b.user_id,p.stripe_session_id FROM bookings b LEFT JOIN payments p ON p.booking_id=b.id WHERE b.id=? AND b.user_id=?');$q->execute([$id,(int)$_SESSION['user']['id']]);$b=$q->fetch();
if(!$b){http_response_code(404);exit('Réservation introuvable.');}
$paymentAlreadyCompleted=false;$cancelMessage='Le paiement Stripe a été interrompu. Votre réservation reste temporairement en attente.';
if($_SERVER['REQUEST_METHOD']==='POST'){
    verify_csrf();$safeToRelease=false;
    if($b['status']==='pending_payment' && !empty($b['stripe_session_id'])){
        try{
            \Stripe\Stripe::setApiKey((string)getenv('STRIPE_SECRET_KEY'));
            $session=\Stripe\Checkout\Session::retrieve($b['stripe_session_id']);
            if($session->status==='complete' && $session->payment_status==='paid')$paymentAlreadyCompleted=true;
            elseif($session->status==='open'){$session->expire();$safeToRelease=true;}
            elseif($session->status==='expired')$safeToRelease=true;
        }catch(Throwable $e){error_log('Stripe checkout cancellation failed: '.$e->getMessage());}
    }
    if($safeToRelease && !$paymentAlreadyCompleted){
        try{(new \AirFly\Services\BookingService($pdo))->releaseHold($id,'cancelled');$cancelMessage='La réservation temporaire a été annulée et les sièges ont été libérés.';}
        catch(Throwable $e){error_log('Booking hold release failed: '.$e->getMessage());$cancelMessage='Stripe a annulé la session, mais la libération des sièges est en attente. Réessayez dans quelques instants.';}
    }elseif($paymentAlreadyCompleted){$cancelMessage='Le paiement a été reçu. La confirmation du billet est en cours ; ne payez pas une seconde fois.';}
    else{$cancelMessage='La session Stripe n’a pas pu être vérifiée. Les sièges restent bloqués temporairement par sécurité.';}
}
$pageTitle='Paiement interrompu';require __DIR__.'/includes/header.php';?>
<section class="page-heading"><h1><?= $paymentAlreadyCompleted?'Paiement reçu':'Paiement interrompu' ?></h1><p><?=e($cancelMessage)?></p>
<?php if($b['status']==='pending_payment' && $_SERVER['REQUEST_METHOD']!=='POST'):?><form method="post" class="auth-card" style="max-width:520px;margin:24px auto"><input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>"><input type="hidden" name="booking_id" value="<?=$id?>"><p>Voulez-vous annuler définitivement cette tentative et libérer les sièges ?</p><button class="button button-gold full" type="submit">Annuler la réservation temporaire</button></form><?php endif;?>
<a class="button button-dark" href="my-bookings.php">Mes réservations</a> <a class="button button-gold" href="flights.php">Rechercher un autre vol</a></section><?php require __DIR__.'/includes/footer.php';?>

<?php
require_once __DIR__.'/_bootstrap.php';require_once __DIR__.'/../vendor/autoload.php';require_once __DIR__.'/../src/Helpers/Validator.php';
api_require_method('POST');api_require_login();api_verify_csrf();$in=api_json_body();$ref=trim((string)($in['booking_reference']??''));if(!preg_match('/^AF[A-F0-9]{10}$/',$ref))json_out(['error'=>'Référence invalide.'],422);
try{
 $pdo->beginTransaction();$q=$pdo->prepare('SELECT b.id,b.status,f.departure_at,p.status payment_status,p.stripe_payment_intent_id,p.stripe_session_id,p.id payment_id FROM bookings b JOIN flights f ON f.id=b.flight_id LEFT JOIN payments p ON p.booking_id=b.id WHERE b.booking_reference=? AND b.user_id=? FOR UPDATE');$q->execute([$ref,(int)$_SESSION['user']['id']]);$b=$q->fetch();
 if(!$b){$pdo->rollBack();json_out(['error'=>'Réservation introuvable.'],404);}if(!\AirFly\Helpers\Validator::bookingCanTransition($b['status'],'cancelled')){$pdo->rollBack();json_out(['error'=>'Cette réservation ne peut plus être annulée.'],409);}if(strtotime($b['departure_at'].' UTC')<=time()){$pdo->rollBack();json_out(['error'=>'Le vol est déjà parti.'],409);}
 if($b['status']==='pending_payment' && !empty($b['stripe_session_id'])){\Stripe\Stripe::setApiKey((string)getenv('STRIPE_SECRET_KEY'));$checkout=\Stripe\Checkout\Session::retrieve($b['stripe_session_id']);if($checkout->status==='complete')throw new RuntimeException('Payment completed; wait for webhook confirmation');if($checkout->status==='open')$checkout->expire();}
 if($b['status']==='confirmed'&&$b['payment_status']==='paid'){
  if(!$b['stripe_payment_intent_id'])throw new RuntimeException('Missing Stripe PaymentIntent');
  \Stripe\Stripe::setApiKey((string)getenv('STRIPE_SECRET_KEY'));
  $refund=\Stripe\Refund::create(['payment_intent'=>$b['stripe_payment_intent_id']],['idempotency_key'=>'airfly-refund-booking-'.$b['id']]);
  if(!in_array($refund->status,['succeeded','pending'],true))throw new RuntimeException('Stripe refund not accepted');
  $refundStatus=$refund->status==='succeeded'?'refunded':'refund_pending';
  $pdo->prepare('UPDATE payments SET status=?,stripe_refund_id=? WHERE booking_id=?')->execute([$refundStatus,$refund->id,$b['id']]);
 }
 $pdo->prepare("UPDATE seats s JOIN booking_seats bs ON bs.seat_id=s.id SET s.status='available' WHERE bs.booking_id=? AND s.status IN ('held','booked')")->execute([$b['id']]);$pdo->prepare('DELETE FROM booking_seats WHERE booking_id=?')->execute([$b['id']]);$pdo->prepare("UPDATE bookings SET status='cancelled',hold_expires_at=NULL WHERE id=?")->execute([$b['id']]);
 if($b['status']==='pending_payment')$pdo->prepare("UPDATE payments SET status='cancelled' WHERE booking_id=? AND status IN ('creating','pending')")->execute([$b['id']]);
 $pdo->commit();json_out(['booking_reference'=>$ref,'status'=>'cancelled','refund_initiated'=>$b['payment_status']==='paid'],200);
}catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();error_log('Booking cancellation failed: '.$e->getMessage());json_out(['error'=>'Impossible d’annuler la réservation. Contactez le support si le problème persiste.'],500);}

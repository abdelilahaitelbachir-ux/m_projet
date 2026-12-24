<?php
declare(strict_types=1);
namespace AirFly\Services;
use PDO;
use Stripe\Webhook;
use Stripe\Exception\SignatureVerificationException;
use UnexpectedValueException;
final class StripeWebhookHandler {
    public function __construct(private PDO $db) {}
    public function handle(string $payload,string $signature,string $secret): void {
        $event=Webhook::constructEvent($payload,$signature,$secret,300);
        $this->db->beginTransaction();
        try {
            try {$this->db->prepare('INSERT INTO stripe_webhook_events(event_id,event_type,received_at) VALUES(?,?,UTC_TIMESTAMP())')->execute([$event->id,$event->type]);}
            catch(\PDOException $e){if((string)$e->getCode()==='23000'){$this->db->commit();return;}throw $e;}
            $obj=$event->data->object;
            if(in_array($event->type,['checkout.session.completed','checkout.session.async_payment_succeeded'],true)){
                if(($obj->payment_status??'')==='paid') $this->markPaid($obj);
            } elseif($event->type==='checkout.session.expired') {
                $this->expire((int)($obj->metadata->booking_id??0),$obj->id);
            } elseif($event->type==='refund.failed') {
                $pi=(string)($obj->payment_intent??'');
                if($pi!=='')$this->db->prepare("UPDATE payments SET status='refund_failed' WHERE stripe_payment_intent_id=? AND status='refund_pending'")->execute([$pi]);
            } elseif($event->type==='charge.refunded') {
                $pi=(string)($obj->payment_intent??'');
                if($pi!=='')$this->db->prepare("UPDATE payments SET status='refunded' WHERE stripe_payment_intent_id=? AND status='refund_pending'")->execute([$pi]);
            } elseif($event->type==='payment_intent.payment_failed') {
                $bookingId=(int)($obj->metadata->booking_id??0);
                if($bookingId>0)$this->db->prepare("UPDATE payments SET status='failed',stripe_payment_intent_id=? WHERE booking_id=? AND status<>'paid'")->execute([$obj->id,$bookingId]);
            }
            $this->db->commit();
        }catch(\Throwable $e){if($this->db->inTransaction())$this->db->rollBack();throw $e;}
    }
    private function markPaid(object $session): void {
        $bookingId=(int)($session->metadata->booking_id??0); if($bookingId<1)throw new UnexpectedValueException('Missing booking metadata');
        $q=$this->db->prepare('SELECT b.id,b.status,b.total_price,p.id payment_id,p.amount,p.currency,p.stripe_session_id FROM bookings b JOIN payments p ON p.booking_id=b.id WHERE b.id=? FOR UPDATE');$q->execute([$bookingId]);$b=$q->fetch();
        if(!$b)throw new UnexpectedValueException('Booking not found');
        if ((int)($session->metadata->payment_id??0)!==(int)$b['payment_id']) throw new UnexpectedValueException('Payment metadata mismatch');
        if (!empty($b['stripe_session_id']) && !hash_equals((string)$b['stripe_session_id'], (string)$session->id)) throw new UnexpectedValueException('Checkout session mismatch');
        $currency=strtolower((string)($session->currency??''));
        $expected=(int)round((float)$b['amount']*100);
        if((int)($session->amount_total??-1)!==$expected || $currency!==strtolower((string)$b['currency'])) throw new UnexpectedValueException('Stripe amount/currency mismatch');
        if($b['status']==='confirmed')return;
        if($b['status']!=='pending_payment')throw new UnexpectedValueException('Invalid booking state for payment');
        $seatCountQ=$this->db->prepare('SELECT COUNT(*) FROM booking_seats WHERE booking_id=?');$seatCountQ->execute([$bookingId]);$seatCount=(int)$seatCountQ->fetchColumn();if($seatCount<1)throw new UnexpectedValueException('Booking has no reserved seats');
        $seatUpdate=$this->db->prepare("UPDATE seats s JOIN booking_seats bs ON bs.seat_id=s.id SET s.status='booked' WHERE bs.booking_id=? AND s.status='held'");$seatUpdate->execute([$bookingId]);
        if($seatUpdate->rowCount()!=$seatCount)throw new UnexpectedValueException('Seat state mismatch');
        $this->db->prepare("UPDATE bookings SET status='confirmed',hold_expires_at=NULL,paid_at=UTC_TIMESTAMP() WHERE id=?")->execute([$bookingId]);
        $this->db->prepare("UPDATE payments SET status='paid',stripe_payment_intent_id=?,paid_at=UTC_TIMESTAMP() WHERE booking_id=?")->execute([(string)($session->payment_intent??''),$bookingId]);
        $this->db->prepare("INSERT IGNORE INTO email_outbox(booking_id,message_type,status,created_at) VALUES(?,'ticket_confirmation','queued',UTC_TIMESTAMP())")->execute([$bookingId]);
    }
    private function expire(int $bookingId,string $sessionId): void {
        if($bookingId<1)return;
        $q=$this->db->prepare('SELECT b.status,p.stripe_session_id FROM bookings b JOIN payments p ON p.booking_id=b.id WHERE b.id=? FOR UPDATE');$q->execute([$bookingId]);$b=$q->fetch();
        if(!$b || $b['status']!=='pending_payment')return;
        if(!empty($b['stripe_session_id']) && !hash_equals((string)$b['stripe_session_id'],$sessionId))throw new UnexpectedValueException('Expired session mismatch');
        $this->db->prepare("UPDATE seats s JOIN booking_seats bs ON bs.seat_id=s.id SET s.status='available' WHERE bs.booking_id=? AND s.status='held'")->execute([$bookingId]);
        $this->db->prepare('DELETE FROM booking_seats WHERE booking_id=?')->execute([$bookingId]);
        $this->db->prepare("UPDATE bookings SET status='expired',hold_expires_at=NULL WHERE id=?")->execute([$bookingId]);
        $this->db->prepare("UPDATE payments SET status='expired' WHERE booking_id=? AND stripe_session_id=?")->execute([$bookingId,$sessionId]);
    }
}

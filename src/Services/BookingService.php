<?php
declare(strict_types=1);
namespace AirFly\Services;
use PDO;
use RuntimeException;
final class BookingService {
    public function __construct(private PDO $db) {}
    /** Atomically reserves seat rows for a short payment hold. */
    public function createPaymentHold(int $userId,int $flightId,array $seatIds): array {
        $seatIds=array_values(array_unique(array_map('intval',$seatIds)));
        if (!$seatIds || count($seatIds)>6 || min($seatIds)<1) throw new RuntimeException('Sélection de sièges invalide.');
        sort($seatIds);
        $this->db->beginTransaction();
        try {
            $f=$this->db->prepare("SELECT id,origin,destination,departure_at,arrival_at FROM flights WHERE id=? AND status='active' AND departure_at>UTC_TIMESTAMP() FOR UPDATE");
            $f->execute([$flightId]); $flight=$f->fetch();
            if (!$flight) throw new RuntimeException('Ce vol n’est plus disponible.');
            $ph=implode(',',array_fill(0,count($seatIds),'?'));
            $s=$this->db->prepare("SELECT id,seat_number,price,status FROM seats WHERE flight_id=? AND id IN ($ph) ORDER BY id FOR UPDATE");
            $s->execute(array_merge([$flightId],$seatIds)); $seats=$s->fetchAll();
            if (count($seats)!==count($seatIds)) throw new RuntimeException('Un siège ne correspond pas à ce vol.');
            foreach($seats as $seat) if($seat['status']!=='available') throw new RuntimeException('Un siège vient d’être réservé. Choisissez à nouveau.');
            $total=0; foreach($seats as $seat) $total+=(int)round((float)$seat['price']*100);
            $reference='AF'.strtoupper(bin2hex(random_bytes(5)));
            $this->db->prepare("INSERT INTO bookings(user_id,flight_id,booking_reference,total_price,status,hold_expires_at) VALUES(?,?,?,?, 'pending_payment',DATE_ADD(UTC_TIMESTAMP(),INTERVAL 35 MINUTE))")
                ->execute([$userId,$flightId,$reference,$total/100]);
            $bookingId=(int)$this->db->lastInsertId();
            $link=$this->db->prepare('INSERT INTO booking_seats(booking_id,seat_id) VALUES(?,?)');
            $up=$this->db->prepare("UPDATE seats SET status='held' WHERE id=? AND status='available'");
            foreach($seats as $seat){$up->execute([$seat['id']]);if($up->rowCount()!==1)throw new RuntimeException('Conflit de réservation.');$link->execute([$bookingId,$seat['id']]);}
            $this->db->prepare("INSERT INTO payments(booking_id,provider,status,amount,currency) VALUES(?,'stripe','creating',?,?)")->execute([$bookingId,$total/100,strtolower(getenv('STRIPE_CURRENCY') ?: 'mad')]);
            $paymentId=(int)$this->db->lastInsertId();
            $this->db->commit();
            return ['booking_id'=>$bookingId,'payment_id'=>$paymentId,'reference'=>$reference,'amount_minor'=>$total,'flight'=>$flight,'seats'=>$seats];
        } catch(\Throwable $e){if($this->db->inTransaction())$this->db->rollBack();throw $e;}
    }
    public function releaseHold(int $bookingId,string $status='payment_failed'): void {
        $this->db->beginTransaction();
        try {
            $q=$this->db->prepare('SELECT id,status FROM bookings WHERE id=? FOR UPDATE');$q->execute([$bookingId]);$b=$q->fetch();
            if(!$b || $b['status']!=='pending_payment'){$this->db->commit();return;}
            $this->db->prepare("UPDATE seats s JOIN booking_seats bs ON bs.seat_id=s.id SET s.status='available' WHERE bs.booking_id=? AND s.status='held'")->execute([$bookingId]);
            $this->db->prepare('DELETE FROM booking_seats WHERE booking_id=?')->execute([$bookingId]);
            $this->db->prepare('UPDATE bookings SET status=?,hold_expires_at=NULL WHERE id=?')->execute([$status,$bookingId]);
            $paymentStatus = $status === 'payment_failed' ? 'failed' : $status;
            $this->db->prepare('UPDATE payments SET status=? WHERE booking_id=? AND status IN (\'creating\',\'pending\')')->execute([$paymentStatus,$bookingId]);
            $this->db->commit();
        }catch(\Throwable $e){if($this->db->inTransaction())$this->db->rollBack();throw $e;}
    }
}

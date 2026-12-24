<?php
declare(strict_types=1);
namespace AirFly\Services;
use PHPMailer\PHPMailer\PHPMailer;
use PDO;
use RuntimeException;
final class Mailer {
    public function __construct(private PDO $db,private string $root) {}
    public function sendTicket(int $bookingId): void {
        $q=$this->db->prepare("SELECT b.booking_reference,u.name,u.email,f.flight_number,f.origin,f.destination,f.departure_at FROM bookings b JOIN users u ON u.id=b.user_id JOIN flights f ON f.id=b.flight_id WHERE b.id=? AND b.status='confirmed'");$q->execute([$bookingId]);$b=$q->fetch();if(!$b)throw new RuntimeException('Booking not eligible for ticket email');
        $pdf=(new TicketService($this->db,$this->root.'/storage/tickets'))->generate($bookingId);
        $m=new PHPMailer(true);$m->isSMTP();$m->Host=(string)getenv('MAIL_HOST');$m->SMTPAuth=true;$m->Username=(string)getenv('MAIL_USERNAME');$m->Password=(string)getenv('MAIL_PASSWORD');$m->Port=(int)(getenv('MAIL_PORT')?:587);
        $enc=strtolower((string)(getenv('MAIL_ENCRYPTION')?:'tls'));if($enc==='tls')$m->SMTPSecure=PHPMailer::ENCRYPTION_STARTTLS;elseif($enc==='ssl')$m->SMTPSecure=PHPMailer::ENCRYPTION_SMTPS;
        $m->CharSet='UTF-8';$m->MessageID='<airfly-ticket-'.$bookingId.'@airfly.local>';$m->setFrom((string)getenv('MAIL_FROM'),(string)(getenv('MAIL_FROM_NAME')?:'AirFly'));$m->addAddress($b['email'],$b['name']);$m->isHTML(true);$m->Subject='Votre billet AirFly '.$b['booking_reference'];
        $safe=htmlspecialchars($b['name'],ENT_QUOTES,'UTF-8');$m->Body='<p>Bonjour '.$safe.',</p><p>Votre réservation <strong>'.$b['booking_reference'].'</strong> est confirmée.</p><p>Trajet : '.htmlspecialchars($b['origin'].' → '.$b['destination'],ENT_QUOTES,'UTF-8').'</p><p>Vol : '.htmlspecialchars((string)$b['flight_number'],ENT_QUOTES,'UTF-8').'</p><p>Votre billet PDF est en pièce jointe.</p>';$m->AltBody='Votre réservation '.$b['booking_reference'].' est confirmée. Votre billet PDF est en pièce jointe.';$m->addAttachment($pdf,'AirFly-'.$b['booking_reference'].'.pdf');$m->send();
    }
}

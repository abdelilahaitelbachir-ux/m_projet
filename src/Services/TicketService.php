<?php
declare(strict_types=1);
namespace AirFly\Services;
use PDO;
use AirFly\Repositories\BookingRepository;
use Dompdf\Dompdf;
use Dompdf\Options;
use RuntimeException;
final class TicketService {
    public function __construct(private PDO $db,private string $storage) {}
    public function generate(int $bookingId): string {
        $b=(new BookingRepository($this->db))->findConfirmedTicket($bookingId);
        if(!$b)throw new RuntimeException('Ticket booking not found');
        $html='<!doctype html><html><head><meta charset="utf-8"><style>body{font-family:DejaVu Sans,sans-serif;color:#172033}.ticket{border:2px solid #c6a15b;border-radius:16px;padding:28px}.brand{font-size:25px;font-weight:bold;color:#b58b42}.muted{color:#687386}.grid{width:100%;margin-top:25px}.grid td{padding:12px;border-bottom:1px solid #ddd}.ref{font-size:24px;letter-spacing:3px;color:#a67b32}.total{font-size:20px;font-weight:bold}</style></head><body><div class="ticket"><div class="brand">AIRFLY</div><p class="muted">E-TICKET / BOARDING CONFIRMATION</p><p class="ref">'.htmlspecialchars($b['booking_reference'],ENT_QUOTES,'UTF-8').'</p><table class="grid"><tr><td>PASSENGER</td><td>'.htmlspecialchars($b['name'],ENT_QUOTES,'UTF-8').' · '.htmlspecialchars($b['email'],ENT_QUOTES,'UTF-8').'</td></tr><tr><td>FLIGHT NUMBER</td><td>'.htmlspecialchars((string)$b['flight_number'],ENT_QUOTES,'UTF-8').'</td></tr><tr><td>ROUTE</td><td>'.htmlspecialchars($b['origin'].' → '.$b['destination'],ENT_QUOTES,'UTF-8').'</td></tr><tr><td>DEPARTURE</td><td>'.htmlspecialchars($b['departure_at'],ENT_QUOTES,'UTF-8').'</td></tr><tr><td>ARRIVAL</td><td>'.htmlspecialchars($b['arrival_at'],ENT_QUOTES,'UTF-8').'</td></tr><tr><td>SEAT(S)</td><td>'.htmlspecialchars($b['seats'],ENT_QUOTES,'UTF-8').'</td></tr><tr><td>STATUS</td><td>CONFIRMED / PAID</td></tr><tr><td>TOTAL</td><td class="total">'.number_format((float)$b['total_price'],2).' MAD</td></tr></table><p class="muted">Please arrive at the airport early and carry valid travel documents.</p></div></body></html>';
        $options=new Options();$options->set('isRemoteEnabled',false);$options->set('defaultFont','DejaVu Sans');$pdf=new Dompdf($options);$pdf->loadHtml($html,'UTF-8');$pdf->setPaper('A4','portrait');$pdf->render();
        if(!is_dir($this->storage))mkdir($this->storage,0700,true);$path=$this->storage.'/ticket-'.$bookingId.'.pdf';file_put_contents($path,$pdf->output(),LOCK_EX);@chmod($path,0600);return $path;
    }
}

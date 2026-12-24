<?php
declare(strict_types=1);
namespace AirFly\Repositories;
use PDO;
final class BookingRepository {
    public function __construct(private PDO $db) {}
    /** Fetch only a paid, confirmed booking and its ticket fields. */
    public function findConfirmedTicket(int $bookingId): ?array {
        $sql="SELECT b.id,b.booking_reference,b.total_price,b.status,b.paid_at,u.name,u.email,f.flight_number,f.origin,f.destination,f.departure_at,f.arrival_at,GROUP_CONCAT(s.seat_number ORDER BY s.seat_number SEPARATOR ', ') AS seats FROM bookings b JOIN users u ON u.id=b.user_id JOIN flights f ON f.id=b.flight_id JOIN booking_seats bs ON bs.booking_id=b.id JOIN seats s ON s.id=bs.seat_id WHERE b.id=? AND b.status='confirmed' GROUP BY b.id,b.booking_reference,b.total_price,b.status,b.paid_at,u.name,u.email,f.flight_number,f.origin,f.destination,f.departure_at,f.arrival_at";
        $q=$this->db->prepare($sql);$q->execute([$bookingId]);$row=$q->fetch();return $row?:null;
    }
}

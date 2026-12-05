<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function e($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function is_logged_in(): bool {
    return isset($_SESSION['user']);
}

function require_login(): void {
    if (!is_logged_in()) {
        header('Location: ' . base_url() . '/login.php');
        exit;
    }
}

function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf(): void {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $sent = $_POST['csrf_token'] ?? '';
        if (!hash_equals(csrf_token(), $sent)) {
            http_response_code(403);
            exit('Requête invalide. Revenez en arrière et réessayez.');
        }
    }
}

function money($amount): string {
    return number_format((float)$amount, 2, ',', ' ') . ' MAD';
}

function is_admin(): bool {
    return is_logged_in() && (($_SESSION['user']['role'] ?? '') === 'admin');
}

/** Crée un vol + 8 rangées × 6 sièges (2 rangées business). Retourne l'id du vol. */
function create_flight_with_seats(PDO $pdo, string $origin, string $destination, string $departure, string $arrival, float $price): int {
    $pdo->beginTransaction();
    try {
        $pdo->prepare("INSERT INTO flights (origin,destination,departure_at,arrival_at,base_price,status) VALUES (?,?,?,?,?,'active')")
            ->execute([$origin, $destination, $departure, $arrival, $price]);
        $flightId = (int)$pdo->lastInsertId();
        $insert = $pdo->prepare("INSERT INTO seats (flight_id,seat_number,`row_number`,seat_letter,class,position,price,status) VALUES (?,?,?,?,?,?,?,'available')");
        for ($r = 1; $r <= 8; $r++) {
            foreach (['A','B','C','D','E','F'] as $letter) {
                $class = $r <= 2 ? 'business' : 'economy';
                $position = in_array($letter, ['A','F'], true) ? 'window' : (in_array($letter, ['C','D'], true) ? 'aisle' : 'middle');
                $insert->execute([$flightId, $r . $letter, $r, $letter, $class, $position, $class === 'business' ? $price * 2.2 : $price]);
            }
        }
        $pdo->commit();
        return $flightId;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
}

/** Chemin web de la racine du site (ex. "/airfly"), même depuis /admin. */
function base_url(): string {
    $dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
    $dir = preg_replace('#/(admin|api)$#', '', $dir);
    return rtrim($dir, '/');
}

if (!class_exists('BookingException')) { class BookingException extends Exception {} }

/** Validation Luhn (numéro de carte). */
function luhn_valid(string $number): bool {
    $number = preg_replace('/\D/', '', $number);
    $len = strlen($number);
    if ($len < 13 || $len > 19) return false;
    $sum = 0;
    for ($i = 0; $i < $len; $i++) {
        $d = (int)$number[$len - 1 - $i];
        if ($i % 2 === 1) { $d *= 2; if ($d > 9) $d -= 9; }
        $sum += $d;
    }
    return $sum % 10 === 0;
}

/**
 * Réserve les sièges dans une transaction. Retourne la référence.
 * Lance BookingException si un siège n'est plus disponible.
 */
function book_seats(PDO $pdo, int $userId, int $flightId, array $seatIds, int $passengers): string {
    $seatIds = array_values(array_unique(array_filter(array_map('intval', $seatIds), fn($v) => $v > 0)));
    if (count($seatIds) !== $passengers) throw new BookingException("Sélectionnez exactement $passengers siège(s).");
    try {
        $pdo->beginTransaction();
        $f = $pdo->prepare("SELECT id FROM flights WHERE id=? AND status='active' AND departure_at>NOW() FOR UPDATE");
        $f->execute([$flightId]);
        if (!$f->fetch()) throw new BookingException('Ce vol n’est plus disponible.');

        $ph = implode(',', array_fill(0, count($seatIds), '?'));
        $check = $pdo->prepare("SELECT id,seat_number,price FROM seats WHERE flight_id=? AND status='available' AND id IN ($ph) FOR UPDATE");
        $check->execute(array_merge([$flightId], $seatIds));
        $chosen = $check->fetchAll();
        if (count($chosen) !== $passengers) throw new BookingException('Un siège vient d’être réservé. Choisissez à nouveau.');

        $total = array_sum(array_column($chosen, 'price'));
        $ref = 'AF' . strtoupper(bin2hex(random_bytes(4)));
        $pdo->prepare("INSERT INTO bookings (user_id,flight_id,booking_reference,total_price,status) VALUES (?,?,?,?, 'confirmed')")
            ->execute([$userId, $flightId, $ref, $total]);
        $bookingId = (int)$pdo->lastInsertId();

        $up = $pdo->prepare("UPDATE seats SET status='booked' WHERE id=? AND status='available'");
        $link = $pdo->prepare("INSERT INTO booking_seats (booking_id,seat_id) VALUES (?,?)");
        foreach ($chosen as $seat) {
            $up->execute([$seat['id']]);
            if ($up->rowCount() !== 1) throw new BookingException('Ce siège n’est plus disponible.');
            $link->execute([$bookingId, $seat['id']]);
        }
        $pdo->commit();
        return $ref;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
}

<?php
if (session_status() === PHP_SESSION_NONE) {
    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>$https,'httponly'=>true,'samesite'=>'Lax']);
    ini_set('session.use_strict_mode','1');
    session_start();
}

function e($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function is_logged_in(): bool {
    static $checked = null;
    if ($checked !== null) return $checked;
    if (empty($_SESSION['user']['id'])) return $checked = false;
    // Password reset increments session_version, invalidating every older login.
    global $pdo;
    if (isset($pdo) && $pdo instanceof PDO) {
        try { $q=$pdo->prepare('SELECT session_version FROM users WHERE id=?'); $q->execute([(int)$_SESSION['user']['id']]); $v=$q->fetchColumn();
            if ($v===false || (int)$v !== (int)($_SESSION['user']['session_version'] ?? 1)) { unset($_SESSION['user']); return $checked = false; }
        } catch (Throwable $e) { error_log('Session version check failed: '.$e->getMessage()); return $checked = false; }
    }
    return $checked = true;
}

function require_login(): void {
    if (!is_logged_in()) {
        header('Location: ' . base_url() . '/login.php');
        exit;
    }
}

function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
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
    $localTz = new DateTimeZone((string)(getenv('APP_TIMEZONE') ?: 'Africa/Casablanca'));
    $utcTz = new DateTimeZone('UTC');
    $departureUtc = (new DateTimeImmutable($departure, $localTz))->setTimezone($utcTz)->format('Y-m-d H:i:s');
    $arrivalUtc = (new DateTimeImmutable($arrival, $localTz))->setTimezone($utcTz)->format('Y-m-d H:i:s');
    $pdo->beginTransaction();
    try {
        $pdo->prepare("INSERT INTO flights (origin,destination,departure_at,arrival_at,base_price,status) VALUES (?,?,?,?,?,'active')")
            ->execute([$origin, $destination, $departureUtc, $arrivalUtc, $price]);
        $flightId = (int)$pdo->lastInsertId();
        $pdo->prepare('UPDATE flights SET flight_number=? WHERE id=?')->execute(['AF' . str_pad((string)$flightId, 5, '0', STR_PAD_LEFT), $flightId]);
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

/** Store security events without retaining raw login identifiers. */
function log_security_event(PDO $pdo, string $type, ?string $identifierHash = null): void {
    try {
        $ipHash=hash('sha256',(string)($_SERVER['REMOTE_ADDR']??'0.0.0.0'));
        $recent=$pdo->prepare('SELECT 1 FROM security_events WHERE event_type=? AND identifier_hash <=> ? AND ip_hash=? AND created_at>DATE_SUB(UTC_TIMESTAMP(),INTERVAL 5 MINUTE) LIMIT 1');
        $recent->execute([$type,$identifierHash,$ipHash]);if($recent->fetchColumn())return;
        $stmt=$pdo->prepare('INSERT INTO security_events(event_type,identifier_hash,ip_hash,user_agent,created_at) VALUES(?,?,?,?,UTC_TIMESTAMP())');
        $stmt->execute([$type,$identifierHash,$ipHash,substr((string)($_SERVER['HTTP_USER_AGENT']??''),0,500)]);
    } catch (Throwable $e) { error_log('Security event logging failed: '.$e->getMessage()); }
}

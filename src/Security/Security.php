<?php
declare(strict_types=1);
namespace AirFly\Security;
final class Security {
    public static function startSession(): void {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
            session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>$https,'httponly'=>true,'samesite'=>'Lax']);
            ini_set('session.use_strict_mode','1');
            session_start();
        }
    }
    public static function csrf(): string { self::startSession(); return $_SESSION['csrf_token'] ??= bin2hex(random_bytes(32)); }
    public static function verifyCsrf(?string $token): void {
        self::startSession();
        if (!$token || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'],$token)) {
            http_response_code(403); exit('Jeton de sécurité invalide. Actualisez la page.');
        }
    }
    public static function requireUser(): array {
        self::startSession();
        if (empty($_SESSION['user']['id'])) { http_response_code(401); exit('Connexion requise.'); }
        return $_SESSION['user'];
    }
    public static function requireAdmin(): array {
        $u=self::requireUser(); if (($u['role']??'')!=='admin') { http_response_code(403); exit('Accès interdit.'); } return $u;
    }
    public static function ip(): string { return substr((string)($_SERVER['REMOTE_ADDR']??'0.0.0.0'),0,45); }
    public static function userAgent(): string { return substr((string)($_SERVER['HTTP_USER_AGENT']??''),0,500); }
}

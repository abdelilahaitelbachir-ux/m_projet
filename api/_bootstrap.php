<?php
// Helpers partagés par les endpoints JSON de /api
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

function json_out(array $data, int $status = 200): void {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function api_require_login(): void {
    if (!is_logged_in()) json_out(['error' => 'Authentification requise.'], 401);
}

function api_require_method(string $method): void {
    if ($_SERVER['REQUEST_METHOD'] !== $method) {
        header('Allow: ' . $method);
        json_out(['error' => 'Méthode non autorisée.'], 405);
    }
}

// Pour les requêtes qui modifient des données : jeton CSRF dans l'en-tête X-CSRF-Token
function api_verify_csrf(): void {
    $sent = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!hash_equals(csrf_token(), $sent)) json_out(['error' => 'Jeton CSRF invalide.'], 403);
}

function api_require_admin(): void {
    api_require_login();
    if (!is_admin()) json_out(['error' => 'Accès réservé aux administrateurs.'], 403);
}

function api_json_body(): array {
    $d = json_decode(file_get_contents('php://input'), true);
    return is_array($d) ? $d : [];
}

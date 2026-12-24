<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
header('Content-Type: application/json; charset=utf-8');header('X-Content-Type-Options: nosniff');header('Cache-Control: no-store');
function json_out(array $payload,int $status=200): never {
    http_response_code($status);$success=$status>=200&&$status<300;
    $message=(string)($payload['message']??$payload['error']??'');$errors=$payload['errors']??[];
    $data=$payload;unset($data['error'],$data['message'],$data['errors']);
    $out=['success'=>$success,'data'=>(object)$data,'message'=>$message,'errors'=>(object)$errors];
    // Keep legacy top-level fields during migration of existing frontend code.
    foreach($payload as $k=>$v)if(!array_key_exists($k,$out))$out[$k]=$v;
    if(isset($payload['error']))$out['error']=$payload['error'];
    echo json_encode($out,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_INVALID_UTF8_SUBSTITUTE);exit;
}
function api_require_login(): void {if(!is_logged_in())json_out(['error'=>'Authentification requise.'],401);}
function api_require_method(string $method): void {if($_SERVER['REQUEST_METHOD']!==$method){header('Allow: '.$method);json_out(['error'=>'Méthode non autorisée.'],405);}}
function api_verify_csrf(): void {$sent=$_SERVER['HTTP_X_CSRF_TOKEN']??'';if(!hash_equals(csrf_token(),$sent))json_out(['error'=>'Jeton CSRF invalide.'],403);}
function api_require_admin(): void {api_require_login();if(!is_admin())json_out(['error'=>'Accès réservé aux administrateurs.'],403);}
function api_json_body(): array {$len=(int)($_SERVER['CONTENT_LENGTH']??0);if($len>65536)json_out(['error'=>'Corps de requête trop volumineux.'],413);$raw=file_get_contents('php://input');$d=json_decode($raw,true);if(!is_array($d)||json_last_error()!==JSON_ERROR_NONE)json_out(['error'=>'JSON invalide.'],400);return $d;}

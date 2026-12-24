<?php
declare(strict_types=1);
require_once __DIR__.'/../vendor/autoload.php';
require_once __DIR__.'/../config/database.php';
require_once __DIR__.'/../config/env.php';
require_once __DIR__.'/../src/Services/StripeWebhookHandler.php';
header('Content-Type: application/json'); header('Cache-Control: no-store');
$secret=getenv('STRIPE_WEBHOOK_SECRET')?:'';
if($secret==='' || !str_starts_with($secret,'whsec_')){http_response_code(503);echo '{"received":false,"error":"Webhook not configured"}';exit;}
$payload=file_get_contents('php://input');$signature=$_SERVER['HTTP_STRIPE_SIGNATURE']??'';
try{(new \AirFly\Services\StripeWebhookHandler($pdo))->handle($payload,$signature,$secret);http_response_code(200);echo '{"received":true}';}
catch(\Stripe\Exception\SignatureVerificationException|\UnexpectedValueException $e){error_log('Stripe webhook rejected: '.$e->getMessage());http_response_code(400);echo '{"received":false}';}
catch(Throwable $e){error_log('Stripe webhook processing failed: '.$e->getMessage());http_response_code(500);echo '{"received":false}';}

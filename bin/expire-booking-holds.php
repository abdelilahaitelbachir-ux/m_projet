<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require_once dirname(__DIR__).'/vendor/autoload.php';require_once dirname(__DIR__).'/config/database.php';require_once dirname(__DIR__).'/src/Services/BookingService.php';
$rows=$pdo->query("SELECT b.id,p.stripe_session_id FROM bookings b LEFT JOIN payments p ON p.booking_id=b.id WHERE b.status='pending_payment' AND b.hold_expires_at<UTC_TIMESTAMP() ORDER BY b.hold_expires_at LIMIT 200")->fetchAll();
$service=new \AirFly\Services\BookingService($pdo);$expired=0;
foreach($rows as $row){
 try{
  if(!empty($row['stripe_session_id'])){\Stripe\Stripe::setApiKey((string)getenv('STRIPE_SECRET_KEY'));$session=\Stripe\Checkout\Session::retrieve($row['stripe_session_id']);if($session->status==='complete'&&$session->payment_status==='paid'){continue;}if($session->status==='open')$session->expire();}
  $service->releaseHold((int)$row['id'],'expired');$expired++;
 }catch(Throwable $e){error_log('Hold expiry deferred for booking '.$row['id'].': '.$e->getMessage());}
}
$pdo->exec('DELETE FROM login_throttles WHERE last_failed_at<DATE_SUB(UTC_TIMESTAMP(),INTERVAL 30 DAY)');
$pdo->exec('DELETE FROM security_events WHERE created_at<DATE_SUB(UTC_TIMESTAMP(),INTERVAL 180 DAY)');
$pdo->exec('DELETE FROM password_reset_requests WHERE requested_at<DATE_SUB(UTC_TIMESTAMP(),INTERVAL 7 DAY)');
$pdo->exec('DELETE FROM password_reset_tokens WHERE expires_at<DATE_SUB(UTC_TIMESTAMP(),INTERVAL 7 DAY) OR used_at<DATE_SUB(UTC_TIMESTAMP(),INTERVAL 7 DAY)');
echo 'Expired '.$expired." holds\n";

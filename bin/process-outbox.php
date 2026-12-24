<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require_once dirname(__DIR__).'/vendor/autoload.php';require_once dirname(__DIR__).'/config/database.php';require_once dirname(__DIR__).'/config/env.php';require_once dirname(__DIR__).'/src/Services/TicketService.php';require_once dirname(__DIR__).'/src/Services/Mailer.php';
$mailer=new \AirFly\Services\Mailer($pdo,dirname(__DIR__));
$pdo->exec("UPDATE email_outbox SET status='queued',locked_at=NULL WHERE status='processing' AND locked_at<DATE_SUB(UTC_TIMESTAMP(),INTERVAL 10 MINUTE)");
for($i=0;$i<20;$i++){
 $pdo->beginTransaction();$q=$pdo->query("SELECT id,booking_id FROM email_outbox WHERE status IN ('queued','failed') AND attempts<5 ORDER BY created_at LIMIT 1 FOR UPDATE");$job=$q->fetch();if(!$job){$pdo->commit();break;}$pdo->prepare("UPDATE email_outbox SET status='processing',attempts=attempts+1,locked_at=UTC_TIMESTAMP() WHERE id=?")->execute([$job['id']]);$pdo->commit();
 try{$mailer->sendTicket((int)$job['booking_id']);$pdo->prepare("UPDATE email_outbox SET status='sent',sent_at=UTC_TIMESTAMP(),locked_at=NULL,last_error=NULL WHERE id=?")->execute([$job['id']]);}
 catch(Throwable $e){error_log('Outbox email failed: '.$e->getMessage());$pdo->prepare("UPDATE email_outbox SET status='failed',locked_at=NULL,last_error=? WHERE id=?")->execute([substr($e->getMessage(),0,500),$job['id']]);}
}

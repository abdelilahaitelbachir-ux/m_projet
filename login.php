<?php
require_once 'config/database.php';require_once 'includes/functions.php';
if(is_logged_in()){header('Location: index.php');exit;}
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();$email=strtolower(trim((string)($_POST['email']??'')));$password=(string)($_POST['password']??'');$ip=(string)($_SERVER['REMOTE_ADDR']??'0.0.0.0');
 $ih=hash('sha256',$email);$ph=hash('sha256',$ip);
 $q=$pdo->prepare('SELECT failed_count,blocked_until,last_failed_at FROM login_throttles WHERE identifier_hash=? AND ip_hash=?');$q->execute([$ih,$ph]);$th=$q->fetch();
 if($th && strtotime($th['last_failed_at'].' UTC')<time()-900){$pdo->prepare('DELETE FROM login_throttles WHERE identifier_hash=? AND ip_hash=?')->execute([$ih,$ph]);$th=false;}
 $ipQ=$pdo->prepare('SELECT COALESCE(SUM(failed_count),0) FROM login_throttles WHERE ip_hash=? AND last_failed_at>DATE_SUB(UTC_TIMESTAMP(),INTERVAL 15 MINUTE)');$ipQ->execute([$ph]);$ipFailed=(int)$ipQ->fetchColumn();
 $accountQ=$pdo->prepare('SELECT COALESCE(SUM(failed_count),0) FROM login_throttles WHERE identifier_hash=? AND last_failed_at>DATE_SUB(UTC_TIMESTAMP(),INTERVAL 15 MINUTE)');$accountQ->execute([$ih]);$accountFailed=(int)$accountQ->fetchColumn();
 $blocked=($th && $th['blocked_until'] && strtotime($th['blocked_until'].' UTC')>time()) || $ipFailed>=25 || $accountFailed>=15;
 $stmt=$pdo->prepare('SELECT id,name,email,password,role,session_version FROM users WHERE email=?');$stmt->execute([$email]);$user=$stmt->fetch();
 $dummy='$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';$valid=password_verify($password,$user['password']??$dummy)&&$user;
 if(!$blocked && $valid){$pdo->prepare('DELETE FROM login_throttles WHERE identifier_hash=? AND ip_hash=?')->execute([$ih,$ph]);session_regenerate_id(true);unset($user['password']);$_SESSION['user']=$user;$_SESSION['csrf_token']=bin2hex(random_bytes(32));if($user['role']==='admin'){try{require_once __DIR__.'/vendor/autoload.php';require_once __DIR__.'/src/Services/AuditLogger.php';(new \AirFly\Services\AuditLogger($pdo))->log((int)$user['id'],'admin.login','session',null,[]);}catch(Throwable $auditError){error_log('Admin login audit failed: '.$auditError->getMessage());}}header('Location: index.php');exit;}
 if($blocked){log_security_event($pdo,'login_blocked',$ih);}
 if(!$blocked){$count=(int)($th['failed_count']??0)+1;$delay=$count>=5?min(900,30*(2**min(5,$count-5))):0;$blockedUntil=$delay?gmdate('Y-m-d H:i:s',time()+$delay):null;
  $pdo->prepare("INSERT INTO login_throttles(identifier_hash,ip_hash,failed_count,first_failed_at,last_failed_at,blocked_until) VALUES(?,?,1,UTC_TIMESTAMP(),UTC_TIMESTAMP(),NULL) ON DUPLICATE KEY UPDATE failed_count=failed_count+1,last_failed_at=UTC_TIMESTAMP(),blocked_until=VALUES(blocked_until)")->execute([$ih,$ph]);
  if($delay){$pdo->prepare('UPDATE login_throttles SET blocked_until=? WHERE identifier_hash=? AND ip_hash=?')->execute([$blockedUntil,$ih,$ph]);log_security_event($pdo,'login_lockout',$ih);}
 }
 $error='E-mail ou mot de passe incorrect. Si les tentatives sont trop nombreuses, réessayez plus tard.';
}
$pageTitle='Connexion';require 'includes/header.php';?>
<section class="auth-wrap"><form class="auth-card" method="post"><p class="eyebrow">VOTRE ESPACE AIRFLY</p><h1>Connexion</h1><?php if($error):?><div class="alert"><?=e($error)?></div><?php endif;?><input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>"><label>Adresse e-mail<input type="email" name="email" required maxlength="190" autocomplete="username"></label><label>Mot de passe<input type="password" name="password" required autocomplete="current-password"></label><button class="button button-gold full">Se connecter</button><p class="muted center"><a href="forgot-password.php">Mot de passe oublié ?</a></p><p class="muted center">Pas encore de compte ? <a href="register.php">Créer un compte</a></p></form></section><?php require 'includes/footer.php';?>

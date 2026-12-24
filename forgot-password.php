<?php
require_once 'config/database.php';require_once 'includes/functions.php';require_once 'vendor/autoload.php';
$message='Si cette adresse correspond à un compte, un lien de réinitialisation sera envoyé.';
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();$email=strtolower(trim((string)($_POST['email']??'')));
 if(filter_var($email,FILTER_VALIDATE_EMAIL)){
  $emailHash=hash('sha256',$email);$ipHash=hash('sha256',(string)($_SERVER['REMOTE_ADDR']??'0.0.0.0'));$lim=$pdo->prepare('SELECT COUNT(*) FROM password_reset_requests WHERE (email_hash=? OR ip_hash=?) AND requested_at>DATE_SUB(UTC_TIMESTAMP(),INTERVAL 1 HOUR)');$lim->execute([$emailHash,$ipHash]);$allowed=(int)$lim->fetchColumn()<5;if($allowed)$pdo->prepare('INSERT INTO password_reset_requests(email_hash,ip_hash,requested_at) VALUES(?,?,UTC_TIMESTAMP())')->execute([$emailHash,$ipHash]);
  $q=$pdo->prepare('SELECT id,name,email FROM users WHERE email=?');$q->execute([$email]);$u=$q->fetch();
  if($u&&$allowed){$token=bin2hex(random_bytes(32));$hash=hash('sha256',$token);$pdo->prepare('UPDATE password_reset_tokens SET used_at=UTC_TIMESTAMP() WHERE user_id=? AND used_at IS NULL')->execute([$u['id']]);$pdo->prepare('INSERT INTO password_reset_tokens(user_id,token_hash,expires_at) VALUES(?,?,DATE_ADD(UTC_TIMESTAMP(),INTERVAL 30 MINUTE))')->execute([$u['id'],$hash]);
   try{$m=new PHPMailer\PHPMailer\PHPMailer(true);$m->isSMTP();$m->Host=(string)getenv('MAIL_HOST');$m->SMTPAuth=true;$m->Username=(string)getenv('MAIL_USERNAME');$m->Password=(string)getenv('MAIL_PASSWORD');$m->Port=(int)(getenv('MAIL_PORT')?:587);$enc=strtolower((string)(getenv('MAIL_ENCRYPTION')?:'tls'));if($enc==='tls')$m->SMTPSecure=PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;elseif($enc==='ssl')$m->SMTPSecure=PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS;$m->setFrom((string)getenv('MAIL_FROM'),(string)(getenv('MAIL_FROM_NAME')?:'AirFly'));$m->addAddress($u['email'],$u['name']);$url=rtrim((string)getenv('APP_URL'),'/').'/reset-password.php?token='.urlencode($token);$m->isHTML(true);$m->Subject='Réinitialisation du mot de passe AirFly';$m->Body='<p>Bonjour '.e($u['name']).',</p><p><a href="'.e($url).'">Réinitialiser mon mot de passe</a></p><p>Ce lien expire dans 30 minutes et ne peut être utilisé qu’une fois.</p>';$m->AltBody='Réinitialisez votre mot de passe dans les 30 minutes : '.$url;$m->send();}catch(Throwable $e){error_log('Password reset email failed: '.$e->getMessage());}
  }
 }
}
$pageTitle='Mot de passe oublié';require 'includes/header.php';?>
<section class="auth-wrap"><form class="auth-card" method="post"><h1>Mot de passe oublié</h1><p><?=e($message)?></p><input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>"><label>Adresse e-mail<input type="email" name="email" required maxlength="190"></label><button class="button button-gold full">Envoyer le lien</button><p class="muted center"><a href="login.php">Retour à la connexion</a></p></form></section><?php require 'includes/footer.php';?>

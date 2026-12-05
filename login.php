<?php
require_once 'config/database.php';
require_once 'includes/functions.php';
if (is_logged_in()) { header('Location: index.php'); exit; }

const MAX_ATTEMPTS = 5;
const LOCK_MINUTES = 15;

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = strtolower(trim($_POST['email'] ?? ''));
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';

    $cnt = $pdo->prepare("SELECT COUNT(*) FROM login_attempts WHERE (email=? OR ip=?) AND attempted_at > (NOW() - INTERVAL " . LOCK_MINUTES . " MINUTE)");
    $cnt->execute([$email, $ip]);
    if ((int)$cnt->fetchColumn() >= MAX_ATTEMPTS) {
        $error = 'Trop de tentatives. Réessayez dans ' . LOCK_MINUTES . ' minutes.';
    } else {
        $stmt = $pdo->prepare('SELECT id,name,email,password,role FROM users WHERE email=?');
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        // Run a hash check even when the user doesn't exist (limits timing differences)
        $hash = $user['password'] ?? '$2y$10$usesomesillystringforsalt$2y$10$abcdefghijklmnopqrstuv';
        if (password_verify($_POST['password'] ?? '', $hash) && $user) {
            $pdo->prepare("DELETE FROM login_attempts WHERE email=? OR ip=?")->execute([$email, $ip]);
            session_regenerate_id(true);
            unset($user['password']);
            $_SESSION['user'] = $user;
            header('Location: index.php'); exit;
        }
        $pdo->prepare("INSERT INTO login_attempts (email,ip) VALUES (?,?)")->execute([$email, $ip]);
        $error = 'E-mail ou mot de passe incorrect.';
    }
}
$pageTitle = 'Connexion';
require 'includes/header.php';
?>
<section class="auth-wrap"><form class="auth-card" method="post">
    <p class="eyebrow">VOTRE ESPACE AIRFLY</p><h1>Connexion</h1>
    <?php if ($error): ?><div class="alert"><?= e($error) ?></div><?php endif; ?>
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <label>Adresse e-mail<input type="email" name="email" required></label>
    <label>Mot de passe<input type="password" name="password" required></label>
    <button class="button button-gold full">Se connecter</button>
    <p class="muted center">Pas encore de compte ? <a href="register.php">Créer un compte</a></p>
</form></section>
<?php require 'includes/footer.php'; ?>
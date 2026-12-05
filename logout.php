<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
    header('Location: index.php');
    exit;
}
// GET: a confirmation page, so another site can't log the user out silently
$pageTitle = 'Déconnexion';
require 'includes/header.php';
?>
<section class="auth-wrap"><form class="auth-card" method="post" action="logout.php">
    <p class="eyebrow">À BIENTÔT</p><h1>Se déconnecter ?</h1>
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <button class="button button-gold full">Oui, me déconnecter</button>
    <p class="muted center"><a href="index.php">Annuler</a></p>
</form></section>
<?php require 'includes/footer.php'; ?>
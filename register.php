<?php
require_once 'config/database.php';
require_once 'includes/functions.php';
if (is_logged_in()) { header('Location: index.php'); exit; }
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = trim($_POST['name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    if ($name === '' || mb_strlen($name) > 120 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 12 || strlen($password) > 72 || !preg_match('/[A-Z]/', $password) || !preg_match('/[a-z]/', $password) || !preg_match('/[0-9]/', $password)) {
        $error = 'Vérifiez les champs. Le mot de passe doit contenir 12 à 72 caractères, avec majuscule, minuscule et chiffre.';
    } else {
        try {
            $stmt = $pdo->prepare('INSERT INTO users (name,email,password) VALUES (?,?,?)');
            $stmt->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT)]);
            session_regenerate_id(true);
            $_SESSION['user'] = ['id' => (int)$pdo->lastInsertId(), 'name' => $name, 'email' => $email, 'role' => 'customer', 'session_version' => 1];
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            header('Location: index.php'); exit;
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $error = 'Cette adresse e-mail est déjà utilisée.';
            } else {
                error_log('Register error: ' . $e->getMessage());
                $error = 'Une erreur est survenue. Veuillez réessayer.';
            }
        }
    }
}
$pageTitle = 'Créer un compte';
require 'includes/header.php';
?>
<section class="auth-wrap"><form class="auth-card" method="post">
    <p class="eyebrow">BIENVENUE CHEZ AIRFLY</p><h1>Créer un compte</h1>
    <?php if ($error): ?><div class="alert"><?= e($error) ?></div><?php endif; ?>
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <label>Nom complet<input name="name" required maxlength="120" value="<?= e($_POST['name'] ?? '') ?>"></label>
    <label>Adresse e-mail<input type="email" name="email" required value="<?= e($_POST['email'] ?? '') ?>"></label>
    <label>Mot de passe<input type="password" name="password" minlength="12" maxlength="72" required></label>
    <button class="button button-gold full">Créer mon compte</button>
    <p class="muted center">Déjà inscrit ? <a href="login.php">Se connecter</a></p>
</form></section>
<?php require 'includes/footer.php'; ?>
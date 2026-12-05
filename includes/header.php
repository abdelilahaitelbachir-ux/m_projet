<?php
require_once __DIR__ . '/functions.php';
$pageTitle = $pageTitle ?? 'AirFly';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <base href="<?= e(base_url()) ?>/">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> | AirFly</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/components.css">
    <?php if (is_logged_in()): ?><meta name="csrf-token" content="<?= e(csrf_token()) ?>"><?php endif; ?>
</head>
<body>
<header class="site-header">
    <a class="brand" href="index.php">AIR<span>FLY</span></a>
    <nav>
        <a href="index.php">Accueil</a>
        <a href="flights.php">Vols</a>
        <a href="live-flights.php">Vols du jour</a>
        <?php if (is_logged_in()): ?>
            <a href="my-bookings.php">Mes réservations</a>
            <?php if (($_SESSION['user']['role'] ?? '') === 'admin'): ?>
                <a href="admin/dashboard.php">Administration</a>
            <?php endif; ?>
            <a class="nav-cta" href="logout.php">Déconnexion</a>
        <?php else: ?>
            <a href="login.php">Connexion</a>
            <a class="nav-cta" href="register.php">Créer un compte</a>
        <?php endif; ?>
    </nav>
</header>
<main class="container">

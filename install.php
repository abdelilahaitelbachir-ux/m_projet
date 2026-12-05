<?php
// Installateur local : exécute database/airfly.sql et affiche l'erreur exacte s'il y en a une.
// ⚠ SUPPRIMEZ ce fichier après usage. Ouvrez : http://localhost/<dossier>/install.php
header('Content-Type: text/html; charset=utf-8');
$host = 'localhost'; $username = 'root'; $password = '';   // mêmes valeurs que config/database.php

echo '<meta charset="utf-8"><body style="font-family:Arial;max-width:760px;margin:40px auto;line-height:1.6">';
echo '<h2>Installation AirFly</h2>';
try {
    $pdo = new PDO("mysql:host=$host;charset=utf8mb4", $username, $password, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
} catch (PDOException $e) {
    exit('<p style="color:#b00">❌ Connexion MySQL impossible : ' . htmlspecialchars($e->getMessage()) . '<br>Vérifiez que MySQL est démarré dans XAMPP.</p>');
}

$sql = file_get_contents(__DIR__ . '/database/airfly.sql');
if ($sql === false) exit('<p style="color:#b00">❌ database/airfly.sql introuvable.</p>');

// Supprime les commentaires de ligne puis découpe sur « ; » en fin de ligne
$sql = preg_replace('/^\s*--.*$/m', '', $sql);
$statements = preg_split('/;\s*(?:\r?\n|$)/', $sql);

$ok = 0;
foreach ($statements as $stmt) {
    $stmt = trim($stmt);
    if ($stmt === '') continue;
    try {
        $pdo->exec($stmt);
        $ok++;
    } catch (PDOException $e) {
        echo '<p style="color:#b00">❌ Erreur : ' . htmlspecialchars($e->getMessage()) . '</p>';
        echo '<pre style="background:#f4f4f4;padding:10px;overflow:auto">' . htmlspecialchars(mb_substr($stmt, 0, 400)) . '</pre>';
        exit('<p>Copiez ce message et envoyez-le pour qu\'on corrige.</p>');
    }
}
$pdo->exec('USE airfly');
$f = (int)$pdo->query('SELECT COUNT(*) FROM flights')->fetchColumn();
$s = (int)$pdo->query('SELECT COUNT(*) FROM seats')->fetchColumn();
echo "<p style='color:#27623b'>✅ $ok requêtes exécutées. Vols : <b>$f</b> · Sièges : <b>$s</b></p>";
echo '<p><a href="index.php">→ Ouvrir le site</a></p><p><b>Supprimez maintenant install.php.</b></p>';

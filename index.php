<?php
require_once 'config/database.php';
require_once 'includes/functions.php';
$pageTitle = 'Voyagez autrement';
$origins = $pdo->query("SELECT DISTINCT origin FROM flights WHERE status='active' ORDER BY origin")->fetchAll(PDO::FETCH_COLUMN);
$destinations = $pdo->query("SELECT DISTINCT destination FROM flights WHERE status='active' ORDER BY destination")->fetchAll(PDO::FETCH_COLUMN);
require 'includes/header.php';
?>
<section class="hero">
    <div class="hero-copy">
        <p class="eyebrow">L'EXCELLENCE DU VOYAGE</p>
        <h1>Le monde vous<br><span>attend.</span></h1>
        <p class="hero-text">Découvrez votre prochaine destination avec une expérience de réservation simple et élégante.</p>
    </div>
    <form class="search-panel" action="flights.php" method="get">
        <div class="search-title"><span>✦</span> Trouvez votre prochain vol</div>
        <div class="form-grid">
            <label>Départ
                <select name="origin" required>
                    <option value="">Choisir une ville</option>
                    <?php foreach ($origins as $city): ?><option value="<?= e($city) ?>"><?= e($city) ?></option><?php endforeach; ?>
                </select>
            </label>
            <label>Destination
                <select name="destination" required>
                    <option value="">Choisir une ville</option>
                    <?php foreach ($destinations as $city): ?><option value="<?= e($city) ?>"><?= e($city) ?></option><?php endforeach; ?>
                </select>
            </label>
            <label>Date de départ
                <input type="date" name="date" min="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d', strtotime('+1 day')) ?>" required>
            </label>
            <label>Voyageurs
                <select name="passengers"><option>1</option><option>2</option><option>3</option><option>4</option></select>
            </label>
        </div>
        <button class="button button-gold full" type="submit">Rechercher les vols <span>→</span></button>
    </form>
</section>
<section class="intro-row">
    <div><p class="eyebrow">AIRFLY EXPERIENCE</p><h2>Chaque voyage mérite<br>une attention particulière.</h2></div>
    <p>Comparez les vols disponibles, choisissez votre classe et sélectionnez votre siège — fenêtre, milieu ou couloir.</p>
</section>
<section class="feature-grid">
    <article class="feature-card"><div class="feature-icon">✈</div><h3>Choix de vols</h3><p>Consultez les horaires et les tarifs disponibles.</p></article>
    <article class="feature-card"><div class="feature-icon">◈</div><h3>Votre siège, votre choix</h3><p>Choisissez une place côté fenêtre, milieu ou couloir.</p></article>
    <article class="feature-card"><div class="feature-icon">♧</div><h3>Réservation suivie</h3><p>Retrouvez vos réservations depuis votre espace personnel.</p></article>
</section>
<?php require 'includes/footer.php'; ?>

# AirFly — prototype PHP / MySQL

## Installation
1. Décompressez le dossier `airfly` dans `C:\xampp\htdocs\`.
2. Ouvrez XAMPP et démarrez Apache et MySQL.
3. Ouvrez `http://localhost/phpmyadmin`.
4. Importez le fichier `airfly/database/airfly.sql` dans l'onglet Importer.
   Le script crée la base `airfly`, ses tables et des vols de démonstration.
5. Vérifiez `airfly/config/database.php` (par défaut : utilisateur `root`, mot de passe vide).
6. Ouvrez `http://localhost/airfly/`.

## Compte administrateur de démonstration
- E-mail : admin@airfly.test
- Mot de passe : Admin123!

## Parcours de test
1. Créez un compte client.
2. Sur la page d'accueil, cherchez un vol.
3. Choisissez un vol, puis exactement le nombre de sièges demandé.
4. Confirmez la réservation.
5. Consultez « Mes réservations ».
6. Connectez-vous comme administrateur pour ajouter des vols et consulter les réservations.

## Notes importantes
- C'est un prototype pédagogique local. Aucun vrai paiement bancaire n'est effectué.
- Les réservations sont confirmées localement pour tester le parcours.
- Les vols et sièges sont des données de démonstration, pas des horaires réels.
- Avant toute mise en ligne : changer le compte admin, ajouter validation renforcée, e-mails, journalisation, HTTPS, gestion de remboursement et intégrer un prestataire de paiement conforme.

--- Ajouts ---
* Paiement fictif : payment.php (carte de test 4242 4242 4242 4242, date future, CVV 3 chiffres). Aucune donnée de carte n'est stockée.
* Billet imprimable / PDF : ticket.php?ref=... (bouton "Imprimer / Enregistrer en PDF").
* Filtres et tri des vols : prix max, moment du départ, tri par heure/prix/durée.
* Admin : revenus, taux de remplissage, export CSV (admin/export.php).
* API JSON : voir api/README.md. Démo des composants : components-demo.php.
* Installation de la base : install.php (à supprimer ensuite).
* Vols réels (informatif) : live-flights.php via Aviationstack. Mettez votre clé dans config/api_keys.php (compte gratuit sur aviationstack.com). Cache de 6 h pour économiser le quota.

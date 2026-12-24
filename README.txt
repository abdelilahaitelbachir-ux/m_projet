AIRFLY — BUILD SÉCURISÉ + STRIPE CHECKOUT
========================================

STRUCTURE
- config/ : configuration et variables d’environnement
- src/Services/ : réservation, paiement Stripe, webhook, audit, cache, email, PDF
- src/Repositories/ : lectures SQL spécialisées
- src/Security/ et src/Helpers/ : sécurité, validation
- api/ : handlers JSON et webhook Stripe
- assets/ : CSS/JavaScript
- database/ : schéma et migration
- bin/ : tâches CLI de nettoyage et d’envoi

PRÉREQUIS
- PHP 8.2+ avec extensions pdo_mysql, curl, mbstring, openssl, fileinfo
- MySQL 8+ ou MariaDB récent (InnoDB)
- Composer 2
- Apache/XAMPP

INSTALLATION LOCALE
1) Décompressez le dossier airfly dans C:\xampp\htdocs\airfly.
2) Démarrez Apache et MySQL dans XAMPP.
3) Dans phpMyAdmin, importez database/airfly.sql (installation neuve).
4) Importez ensuite database/production_upgrade.sql. Pour une base existante, faites une sauvegarde puis importez uniquement production_upgrade.sql.
5) Copiez .env.example vers .env et remplissez DB_HOST, DB_NAME, DB_USER, DB_PASS, APP_URL.
6) Dans un terminal ouvert dans C:\xampp\htdocs\airfly, exécutez : composer install --no-dev --optimize-autoloader
7) Donnez à PHP le droit d'écrire dans storage/cache, storage/logs et storage/tickets.
8) Ouvrez http://localhost/airfly/.

STRIPE
- Renseignez STRIPE_SECRET_KEY=sk_test_... et STRIPE_WEBHOOK_SECRET=whsec_... dans .env. Ne mettez jamais ces clés dans le JavaScript, Git ou un ZIP partagé. IMPORTANT : l’archive d’origine contenait une clé Aviationstack en clair ; révoquez-la immédiatement dans le tableau de bord Aviationstack et créez une nouvelle clé dans .env.
- Devise par défaut : MAD. Stripe documente MAD comme devise de paiement (2 décimales). Les dates des vols sont stockées en UTC et les saisies administrateur sont converties depuis APP_TIMEZONE. La devise de présentation ne signifie pas que votre entreprise peut ouvrir un compte Stripe dans son pays.
- Configurez un endpoint Stripe webhook vers https://VOTRE-DOMAINE/airfly/api/stripe-webhook.php. Événements à écouter : checkout.session.completed, checkout.session.async_payment_succeeded, checkout.session.expired, payment_intent.payment_failed, charge.refunded, refund.failed.
- En local, utilisez Stripe CLI : stripe listen --forward-to localhost/airfly/api/stripe-webhook.php puis copiez le whsec_ affiché dans .env.
- Le retour success du navigateur n'active jamais un billet : seul le webhook signé, vérifié et idempotent confirme le paiement.

STRIPE ET LE MAROC — À LIRE
La liste officielle actuelle des pays où Stripe permet d'ouvrir un compte marchand ne comprend pas le Maroc. Une entreprise immatriculée au Maroc ne peut donc pas ouvrir directement un compte Stripe marocain à ce jour. Pour utiliser Stripe, vous devez disposer légalement d'une entité et d'un compte bancaire dans un pays pris en charge, avec les justificatifs exigés par Stripe et en respectant les règles de change applicables. Ne fournissez pas de fausses adresses ou de faux documents. Consultez https://stripe.com/global et https://support.stripe.com/questions/requirements-to-open-a-stripe-account-in-another-country.

EMAIL ET PDF
- Configurez MAIL_HOST, MAIL_PORT, MAIL_USERNAME, MAIL_PASSWORD, MAIL_ENCRYPTION, MAIL_FROM.
- Après paiement, le webhook ajoute un message dans email_outbox. Configurez une tâche cron (chaque minute) : php /chemin/airfly/bin/process-outbox.php
- Le PDF est généré avec Dompdf et attaché à l'e-mail. Le client peut aussi le télécharger depuis ticket-pdf.php.

NETTOYAGE DES HOLDS
Configurez une tâche cron (chaque minute) : php /chemin/airfly/bin/expire-booking-holds.php
Les holds Stripe expirent après 35 minutes. Le script libère les réservations restées en attente.

COMPTE ADMIN DE DÉMO
Email : admin@airfly.test
Mot de passe initial : Admin123!
Changez-le immédiatement et supprimez les comptes de démonstration avant production.

SÉCURITÉ / PRODUCTION
- Le dossier install.php est désactivé. Importez SQL via phpMyAdmin.
- Utilisez HTTPS en production et APP_URL avec https://.
- Placez .env hors du document root si possible. Le .htaccess bloque aussi les dossiers sensibles.
- Créez un utilisateur SQL applicatif avec privilèges minimaux. Pour admin_audit_logs, accordez SELECT et INSERT seulement; les triggers bloquent UPDATE/DELETE.
- Configurez des sauvegardes chiffrées et une rotation de logs.
- Ne stockez jamais de données de carte bancaire. Stripe Checkout hébergé prend en charge la saisie.
- L'annulation d'un billet payé lance un remboursement Stripe idempotent. Les remboursements en attente passent à refund_pending; le webhook les finalise.

LIMITES À CONNAÎTRE
- Le code a passé le contrôle de syntaxe PHP. Il n'a pas été exécuté contre votre base MySQL réelle, votre compte Stripe, votre SMTP ni un navigateur XAMPP dans cet environnement. Effectuez d'abord des paiements sandbox.
- Le contenu initial du ZIP s'arrête avant la fin de la section de paiement de votre cahier des charges; cette version couvre les exigences visibles et ajoute les états failed/expired/refund_pending.
- Les opérations de vol commercial réel (inventaire fournisseur, PNR compagnie, émission GDS) nécessitent une API de réservation aérienne dédiée; les vols actuels restent gérés par la base AirFly.

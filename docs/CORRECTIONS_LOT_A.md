# AirFly — Lot A de corrections (sans risque financier)

Ce lot corrige les problèmes **de configuration, d'affichage et de sécurité** identifiés dans l'audit.
Il ne modifie ni le paiement Stripe, ni le webhook, ni la logique des sièges (ces points font l'objet du lot B, après validation).

## Ce qui change

| Réf. audit | Correction | Fichiers |
|---|---|---|
| E1 | Liens du tableau de bord admin corrigés (`admin/flights.php`, `admin/bookings.php`, `admin/audit-logs.php`, `admin/export.php`) | `admin/dashboard.php`, `admin/bookings.php` |
| E2 | Fichiers de diagnostic publics retirés du site (archivés) | `archive/` |
| E3 | Toutes les heures sont affichées en **heure locale** (APP_TIMEZONE). La base reste en UTC. Billets, listes, CSV et API incluent l'heure locale. | `includes/functions.php` (`local_datetime`), pages `*.php`, `src/Services/TicketService.php`, `api/flights.php` |
| E4 | Script de mise à niveau compatible MySQL 8 et MariaDB | `database/production_upgrade.sql` |
| E5 | Script ré-exécutable (chaque étape vérifie son état) | `database/production_upgrade.sql` |
| E6 | Les scripts SQL ne fixent plus le nom de base : vous choisissez la base à l'import | `database/airfly.sql`, `database/refresh_demo_flights.sql` |
| C3 | Archive livrée sans `.env`, sans PDF de billet personnel | — |
| M2 | Texte « paiement fictif » remplacé | `booking.php` |
| M3 | Reçu imprimé seulement pour une réservation confirmée ; statuts en français | `my-bookings.php`, `assets/js/components.js` |
| M6 | Déconnexion automatique après 2 h d'inactivité | `includes/functions.php` |
| M9 | `.htaccess` : bloque `AUDIT_REPORT.md`, `README*`, `*.md`, `*.txt`, `*.bak`, `*.sql`, `includes/`, `docs/`, `archive/`, `vendor/` | `.htaccess`, `vendor/.htaccess`, `archive/.htaccess` |
| M12 | Démo : `NOW()` remplacé par `UTC_TIMESTAMP()`, numéros de vol générés | `database/refresh_demo_flights.sql` |
| M13 | Filtre « moment de la journée » appliqué à l'heure locale | `flights.php` |

## Installation sur Windows / XAMPP (ligne de commande CMD)

Remplacez `airfly.1` par le nom de **votre** base si différent (valeur de `DB_NAME` dans `.env`).

1. **Sauvegarde** (obligatoire) :

```
mkdir C:\sauvegardes
"C:\xampp\mysql\bin\mysqldump.exe" -u root airfly.1 > C:\sauvegardes\airfly1_avant_lot_A.sql
```

2. **Copie des fichiers** (sans écraser votre `.env`) :

```
robocopy "C:\chemin\vers\dossier_dezippe\airfly.1" "C:\xampp\htdocs\airfly.1" /E /XF .env
```

3. **Mise à niveau de la base** (ré-exécutable sans risque) :

```
"C:\xampp\mysql\bin\mysql.exe" -u root airfly.1 < "C:\xampp\htdocs\airfly.1\database\production_upgrade.sql"
```

Ou dans phpMyAdmin : sélectionnez la base `airfly.1`, onglet **SQL**, collez le contenu du fichier, puis **Exécuter**.

4. **Vérification** :

```
"C:\xampp\mysql\bin\mysql.exe" -u root airfly.1 -e "SHOW TRIGGERS; SELECT COUNT(*) AS vols_sans_numero FROM flights WHERE flight_number IS NULL;"
```

Vous devez voir deux triggers (`trg_audit_no_update`, `trg_audit_no_delete`) et `vols_sans_numero = 0`.

5. **Pas de redémarrage requis.** PHP lit les nouveaux fichiers immédiatement.

## Tests à faire dans le navigateur

- `http://localhost/airfly.1/admin/dashboard.php` : les 4 boutons ouvrent les bonnes pages.
- `http://localhost/airfly.1/test_db.php` : doit afficher « Page introuvable ».
- `http://localhost/airfly.1/AUDIT_REPORT.md` : doit afficher « Forbidden ».
- Liste des vols admin : les heures portent la mention « (heure locale) ».
- Billet d'une réservation confirmée : `DEPARTURE (LOCAL)` correspond à l'heure saisie dans l'administration.

## Retour arrière

Ce lot n'**efface** aucune donnée et ne supprime aucune table ou colonne. Le nouveau schéma reste compatible avec l'ancien code.
Pour revenir en arrière : recopiez l'ancienne version des fichiers, et restaurez la sauvegarde SQL seulement si nécessaire.

## Reste à faire (lot B, après validation)

Paiement tardif après expiration (webhook), limite de réservations par compte, suivi des remboursements faits depuis Stripe, sortie des appels Stripe des transactions SQL, politique d'annulation, Content-Security-Policy, nettoyage des dépendances `vendor/`.

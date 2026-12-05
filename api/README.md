# AirFly API (JSON)
| Méthode | URL | Accès | Description |
|---|---|---|---|
| GET | api/flights.php?origin=&destination=&date=YYYY-MM-DD&passengers=1 | public | Recherche de vols |
| GET | api/seats.php?flight_id=1 | public | Plan des sièges |
| GET | api/bookings.php | connecté | Mes réservations (+ csrf_token) |
| POST | api/cancel-booking.php `{"booking_reference":"AF..."}` | connecté + CSRF | Annuler une réservation |
| GET | api/live-flights.php?airport=AGA | connecté | Départs réels (Aviationstack, cache) |
| GET | api/admin-flights.php | admin | Liste des vols |
| POST | api/admin-flights.php `{"action":"add"\|"deactivate",...}` | admin + CSRF | Ajouter / désactiver un vol |
| GET | api/admin-bookings.php | admin | Toutes les réservations |

POST : envoyer l'en-tête `X-CSRF-Token` (valeur de `<meta name="csrf-token">`), `Content-Type: application/json`, cookies de session inclus.

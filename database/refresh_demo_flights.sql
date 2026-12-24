USE `airfly.1`;

-- Ajoute de nouveaux vols de démonstration à partir de MAINTENANT (à relancer quand les vols sont passés)
INSERT INTO flights (origin,destination,departure_at,arrival_at,base_price,status) VALUES
('Agadir','Paris',          DATE_ADD(NOW(), INTERVAL 3 DAY),  DATE_ADD(NOW(), INTERVAL 3 DAY)  + INTERVAL 3 HOUR,1800,'active'),
('Agadir','Casablanca',     DATE_ADD(NOW(), INTERVAL 4 DAY),  DATE_ADD(NOW(), INTERVAL 4 DAY)  + INTERVAL 1 HOUR,450, 'active'),
('Casablanca','Istanbul',   DATE_ADD(NOW(), INTERVAL 5 DAY),  DATE_ADD(NOW(), INTERVAL 5 DAY)  + INTERVAL 4 HOUR,2200,'active'),
('Marrakech','Madrid',      DATE_ADD(NOW(), INTERVAL 7 DAY),  DATE_ADD(NOW(), INTERVAL 7 DAY)  + INTERVAL 2 HOUR,1250,'active'),
('Agadir','Madrid',         DATE_ADD(NOW(), INTERVAL 10 DAY), DATE_ADD(NOW(), INTERVAL 10 DAY) + INTERVAL 3 HOUR,1500,'active'),
('Casablanca','Paris',      DATE_ADD(NOW(), INTERVAL 14 DAY), DATE_ADD(NOW(), INTERVAL 14 DAY) + INTERVAL 3 HOUR,1700,'active');

-- Génère les sièges (8 rangées × 6) pour tout vol qui n'en a pas encore
INSERT INTO seats (flight_id,seat_number,`row_number`,seat_letter,class,position,price,status)
SELECT f.id, CONCAT(r.row_num,l.letter), r.row_num, l.letter,
       IF(r.row_num <= 2,'business','economy'),
       CASE WHEN l.letter IN ('A','F') THEN 'window'
            WHEN l.letter IN ('C','D') THEN 'aisle'
            ELSE 'middle' END,
       IF(r.row_num <= 2,f.base_price*2.2,f.base_price),
       'available'
FROM flights f
CROSS JOIN (SELECT 1 row_num UNION SELECT 2 UNION SELECT 3 UNION SELECT 4 UNION SELECT 5 UNION SELECT 6 UNION SELECT 7 UNION SELECT 8) r
CROSS JOIN (SELECT 'A' letter UNION SELECT 'B' UNION SELECT 'C' UNION SELECT 'D' UNION SELECT 'E' UNION SELECT 'F') l
WHERE NOT EXISTS (SELECT 1 FROM seats s WHERE s.flight_id=f.id);

-- Vérification : chaque vol futur doit avoir available_seats > 0
SELECT f.id,f.origin,f.destination,f.departure_at,f.status,
       (SELECT COUNT(*) FROM seats s WHERE s.flight_id=f.id AND s.status='available') AS available_seats
FROM flights f ORDER BY f.departure_at;

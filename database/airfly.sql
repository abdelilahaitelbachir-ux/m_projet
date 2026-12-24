CREATE DATABASE IF NOT EXISTS `airfly.1` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `airfly.1`;

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    email VARCHAR(190) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('customer','admin') NOT NULL DEFAULT 'customer',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS flights (
    id INT AUTO_INCREMENT PRIMARY KEY,
    origin VARCHAR(100) NOT NULL,
    destination VARCHAR(100) NOT NULL,
    departure_at DATETIME NOT NULL,
    arrival_at DATETIME NOT NULL,
    base_price DECIMAL(10,2) NOT NULL,
    status ENUM('active','cancelled') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_flight_search (origin,destination,departure_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS seats (
    id INT AUTO_INCREMENT PRIMARY KEY,
    flight_id INT NOT NULL,
    seat_number VARCHAR(5) NOT NULL,
    `row_number` INT NOT NULL,
    seat_letter CHAR(1) NOT NULL,
    class ENUM('business','economy') NOT NULL,
    position ENUM('window','middle','aisle') NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    status ENUM('available','held','booked') NOT NULL DEFAULT 'available',
    UNIQUE KEY unique_seat_flight (flight_id,seat_number),
    CONSTRAINT fk_seat_flight FOREIGN KEY (flight_id) REFERENCES flights(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS bookings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    flight_id INT NOT NULL,
    booking_reference VARCHAR(20) NOT NULL UNIQUE,
    total_price DECIMAL(10,2) NOT NULL,
    status ENUM('confirmed','cancelled') NOT NULL DEFAULT 'confirmed',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_booking_user FOREIGN KEY (user_id) REFERENCES users(id),
    CONSTRAINT fk_booking_flight FOREIGN KEY (flight_id) REFERENCES flights(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS booking_seats (
    booking_id INT NOT NULL,
    seat_id INT NOT NULL,
    PRIMARY KEY (booking_id,seat_id),
    UNIQUE KEY unique_booked_seat (seat_id),
    CONSTRAINT fk_bs_booking FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE,
    CONSTRAINT fk_bs_seat FOREIGN KEY (seat_id) REFERENCES seats(id)
) ENGINE=InnoDB;


-- Limite de tentatives de connexion
CREATE TABLE IF NOT EXISTS login_attempts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(190) NOT NULL,
  ip VARCHAR(45) NOT NULL,
  attempted_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_email_time (email, attempted_at),
  INDEX idx_ip_time (ip, attempted_at)
) ENGINE=InnoDB;

-- Compte administrateur de démonstration :
-- email: admin@airfly.test
-- mot de passe: Admin123!
-- À changer avant toute mise en ligne réelle.
INSERT IGNORE INTO users (name,email,password,role) VALUES
('AirFly Admin','admin@airfly.test','$2y$12$UGKz4RlVz/c2ncmquJ/itucQ4/HX3vkNLBDbCcr.tPwjqtuWWUJz2','admin');

-- Vols de démonstration. Dates futures relatives à la date d'importation.
INSERT INTO flights (origin,destination,departure_at,arrival_at,base_price,status) VALUES
('Agadir','Paris',          DATE_ADD(UTC_TIMESTAMP(), INTERVAL 3 DAY),  DATE_ADD(UTC_TIMESTAMP(), INTERVAL 3 DAY)  + INTERVAL 3 HOUR,1800,'active'),
('Agadir','Casablanca',     DATE_ADD(UTC_TIMESTAMP(), INTERVAL 4 DAY),  DATE_ADD(UTC_TIMESTAMP(), INTERVAL 4 DAY)  + INTERVAL 1 HOUR,450, 'active'),
('Casablanca','Istanbul',   DATE_ADD(UTC_TIMESTAMP(), INTERVAL 5 DAY),  DATE_ADD(UTC_TIMESTAMP(), INTERVAL 5 DAY)  + INTERVAL 4 HOUR,2200,'active'),
('Marrakech','Madrid',      DATE_ADD(UTC_TIMESTAMP(), INTERVAL 7 DAY),  DATE_ADD(UTC_TIMESTAMP(), INTERVAL 7 DAY)  + INTERVAL 2 HOUR,1250,'active'),
('Agadir','Madrid',         DATE_ADD(UTC_TIMESTAMP(), INTERVAL 10 DAY), DATE_ADD(UTC_TIMESTAMP(), INTERVAL 10 DAY) + INTERVAL 3 HOUR,1500,'active'),
('Casablanca','Paris',      DATE_ADD(UTC_TIMESTAMP(), INTERVAL 14 DAY), DATE_ADD(UTC_TIMESTAMP(), INTERVAL 14 DAY) + INTERVAL 3 HOUR,1700,'active');

-- Générer 8 rangées de 6 sièges pour chaque vol.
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

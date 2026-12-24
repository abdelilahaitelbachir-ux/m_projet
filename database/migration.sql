USE `airfly.1`;
-- Limite de tentatives de connexion
CREATE TABLE IF NOT EXISTS login_attempts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(190) NOT NULL,
  ip VARCHAR(45) NOT NULL,
  attempted_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_email_time (email, attempted_at),
  INDEX idx_ip_time (ip, attempted_at)
) ENGINE=InnoDB;

-- Un siège ne peut appartenir qu'à une seule réservation
-- (si ça échoue, il y a des doublons à nettoyer d'abord)
ALTER TABLE booking_seats ADD UNIQUE KEY uniq_seat (seat_id);

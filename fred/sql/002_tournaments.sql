-- Migration 002 : à exécuter UNE FOIS après 001_fred.sql dans la base de Greg.
-- Les compétitions existantes restent individuelles et hors tournoi.
CREATE TABLE fred_tournaments (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id INT UNSIGNED NOT NULL,
 name VARCHAR(150) NOT NULL,
 start_date DATE NOT NULL,
 end_date DATE NOT NULL,
 location VARCHAR(150) NOT NULL DEFAULT '',
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 INDEX (user_id, start_date),
 CONSTRAINT fred_tournament_owner FOREIGN KEY (user_id) REFERENCES fred_users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

ALTER TABLE fred_competitions
 ADD COLUMN tournament_id INT UNSIGNED NULL,
 ADD COLUMN competition_type VARCHAR(20) NOT NULL DEFAULT 'individual',
 ADD COLUMN organizer VARCHAR(150) NOT NULL DEFAULT '',
 ADD INDEX fred_competition_tournament (tournament_id),
 ADD CONSTRAINT fred_competition_tournament_fk FOREIGN KEY (tournament_id) REFERENCES fred_tournaments(id);

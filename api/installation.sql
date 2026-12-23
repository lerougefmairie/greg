CREATE TABLE IF NOT EXISTS api_client (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    application VARCHAR(100) NOT NULL,
    email VARCHAR(190) NOT NULL,
    usage_prevu VARCHAR(800) NOT NULL,
    creation DATETIME NOT NULL,
    statut ENUM('attente','accepte','actif','suspendu','refuse','revoque') NOT NULL DEFAULT 'attente',
    suivi CHAR(64) CHARACTER SET ascii UNIQUE,
    cle CHAR(64) CHARACTER SET ascii UNIQUE,
    competitions TINYINT NOT NULL DEFAULT 0,
    classements TINYINT NOT NULL DEFAULT 0,
    limite_minute INT UNSIGNED NOT NULL DEFAULT 10,
    limite_heure INT UNSIGNED NOT NULL DEFAULT 100,
    limite_jour INT UNSIGNED NOT NULL DEFAULT 500,
    derniere_requete BIGINT NOT NULL DEFAULT 0,
    total_minute INT UNSIGNED NOT NULL DEFAULT 0,
    total_heure INT UNSIGNED NOT NULL DEFAULT 0,
    total_jour INT UNSIGNED NOT NULL DEFAULT 0,
    INDEX (statut,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS api_limite_ip (
    identifiant CHAR(64) CHARACTER SET ascii PRIMARY KEY,
    fin BIGINT NOT NULL,
    total INT UNSIGNED NOT NULL,
    INDEX (fin)
) ENGINE=InnoDB;

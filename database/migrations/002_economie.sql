CREATE TABLE IF NOT EXISTS categorii (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nume VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS tranzactii (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    cont_id BIGINT UNSIGNED NOT NULL,
    categorie_id BIGINT UNSIGNED NOT NULL,
    tip ENUM('venit', 'cheltuiala') NOT NULL,
    suma DECIMAL(15,2) NOT NULL CHECK (suma > 0),
    data DATE NOT NULL,
    INDEX idx_tranzactii_cont_data (cont_id, data),
    FOREIGN KEY (cont_id) REFERENCES conturi(id),
    FOREIGN KEY (categorie_id) REFERENCES categorii(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS bugete (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    cont_id BIGINT UNSIGNED NOT NULL,
    categorie_id BIGINT UNSIGNED NOT NULL,
    luna DATE NOT NULL CHECK (DAYOFMONTH(luna) = 1),
    plafon DECIMAL(15,2) NOT NULL CHECK (plafon >= 0),
    UNIQUE (cont_id, categorie_id, luna),
    FOREIGN KEY (cont_id) REFERENCES conturi(id),
    FOREIGN KEY (categorie_id) REFERENCES categorii(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS obiective (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    cont_id BIGINT UNSIGNED NOT NULL,
    nume VARCHAR(100) NOT NULL,
    tinta DECIMAL(15,2) NOT NULL CHECK (tinta > 0),
    economisit DECIMAL(15,2) NOT NULL DEFAULT 0 CHECK (economisit >= 0),
    FOREIGN KEY (cont_id) REFERENCES conturi(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS cursuri_valutare (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    data DATE NOT NULL,
    moneda CHAR(3) NOT NULL,
    nominal INT UNSIGNED NOT NULL CHECK (nominal > 0),
    curs_mdl DECIMAL(18,8) NOT NULL CHECK (curs_mdl > 0),
    UNIQUE (data, moneda)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

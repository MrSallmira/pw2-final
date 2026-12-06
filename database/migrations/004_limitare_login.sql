CREATE TABLE IF NOT EXISTS incercari_login (
    cheie CHAR(64) NOT NULL,
    interval_id BIGINT NOT NULL,
    numar INT NOT NULL,
    PRIMARY KEY (interval_id, cheie)
) ENGINE=InnoDB;

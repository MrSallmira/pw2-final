INSERT INTO categorii (nume) VALUES ('Alimente'), ('Transport'), ('Locuință'), ('Altele')
ON DUPLICATE KEY UPDATE nume = VALUES(nume);

CREATE TABLE type_remise (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    libelle TEXT NOT NULL UNIQUE,
    CHECK (libelle IN ('LONGUE_DUREE', 'FIDELITE'))
);

CREATE TABLE remise (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    id_type_remise INTEGER NOT NULL REFERENCES type_remise(id),
    seuil       INTEGER NOT NULL CHECK (seuil > 0),
    pourcentage INTEGER NOT NULL CHECK (
        pourcentage > 0 AND pourcentage <= 100
    ),
    UNIQUE(id_type_remise, seuil)
);

ALTER TABLE reservation ADD COLUMN remise_id INTEGER REFERENCES remise(id);

INSERT INTO type_remise (libelle) VALUES
('LONGUE_DUREE'),
('FIDELITE');

INSERT INTO remise (id_type_remise, seuil, pourcentage)
VALUES
(1, 7, 10),
(1, 14, 15),
(2, 2, 5),
(2, 5, 8);
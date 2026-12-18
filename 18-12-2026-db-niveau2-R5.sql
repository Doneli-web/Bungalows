PRAGMA foreign_keys = ON;

CREATE TABLE IF NOT EXISTS pourcentage (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    libelle TEXT NOT NULL UNIQUE,
    pourcentage REAL NOT NULL CHECK (pourcentage >= 0.0)
);

CREATE TABLE IF NOT EXISTS saison (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    pourcentage_id INTEGER NOT NULL,
    date_arrivee TEXT NOT NULL,
    date_depart TEXT NOT NULL,
    FOREIGN KEY (pourcentage_id) REFERENCES pourcentage(id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,
    CHECK (date(date_depart) > date(date_arrivee)),
    CHECK (date_arrivee GLOB '[0-9][0-9][0-9][0-9]-[0-1][0-9]-[0-3][0-9]'),
    CHECK (date_depart GLOB '[0-9][0-9][0-9][0-9]-[0-1][0-9]-[0-3][0-9]')
);

CREATE INDEX IF NOT EXISTS idx_saison_dates
    ON saison (date_arrivee, date_depart);

-- data


INSERT INTO pourcentage (libelle, pourcentage) VALUES
    ('basse',   100.0),
    ('moyenne', 120.0),
    ('haute',   150.0);

INSERT INTO saison (pourcentage_id, date_arrivee, date_depart)
SELECT p.id, v.date_arrivee, v.date_depart
FROM (
    -- Basse saison (100 %) : 6 janvier au 30 avril, puis 1er au 14 décembre
    SELECT 'basse' AS libelle, '2026-01-06' AS date_arrivee, '2026-04-30' AS date_depart
    UNION ALL
    SELECT 'basse', '2026-12-01', '2026-12-14'

    -- Moyenne saison (120 %) : 1er mai au 14 juillet, puis 16 septembre au 30 novembre
    UNION ALL
    SELECT 'moyenne', '2026-05-01', '2026-07-14'
    UNION ALL
    SELECT 'moyenne', '2026-09-16', '2026-11-30'

    -- Haute saison (150 %) : 15 juillet au 15 septembre, puis 15 décembre au 5 janvier (N+1)
    UNION ALL
    SELECT 'haute', '2026-07-15', '2026-09-15'
    UNION ALL
    SELECT 'haute', '2026-12-15', '2027-01-05'
) AS v
JOIN pourcentage AS p ON p.libelle = v.libelle;

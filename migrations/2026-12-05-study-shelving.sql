CREATE TABLE IF NOT EXISTS study_shelving (
    study_id INT UNSIGNED PRIMARY KEY,
    shelf_id INT UNSIGNED NOT NULL,
    position SMALLINT UNSIGNED NOT NULL,
    UNIQUE (shelf_id, position),
    FOREIGN KEY (study_id) REFERENCES studies(id) ON DELETE CASCADE,
    FOREIGN KEY (shelf_id) REFERENCES shelves(id) ON DELETE RESTRICT,
    CHECK (position BETWEEN 1 AND 99)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

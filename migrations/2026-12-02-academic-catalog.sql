ALTER TABLE studies
    MODIFY COLUMN study_type ENUM('Thesis', 'Capstone', 'Book', 'Research', 'Practicum', 'Report', 'Feasibility Study', 'Unclassified') NOT NULL DEFAULT 'Thesis',
    ADD COLUMN catalog_code VARCHAR(80) NULL AFTER cover_url,
    ADD COLUMN reported_copy_count SMALLINT UNSIGNED NULL AFTER catalog_code,
    ADD COLUMN catalog_import_key CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NULL AFTER reported_copy_count,
    ADD UNIQUE INDEX catalog_import_identity (catalog_import_key);

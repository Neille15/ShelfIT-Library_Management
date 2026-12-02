ALTER TABLE studies
    MODIFY COLUMN academic_year SMALLINT UNSIGNED NULL,
    MODIFY COLUMN study_type ENUM('Thesis', 'Capstone', 'Book') NOT NULL DEFAULT 'Thesis',
    ADD COLUMN record_kind ENUM('study', 'book') NOT NULL DEFAULT 'study' AFTER summary,
    ADD COLUMN isbn VARCHAR(20) NOT NULL DEFAULT '' AFTER record_kind,
    ADD COLUMN publisher VARCHAR(255) NOT NULL DEFAULT '' AFTER isbn,
    ADD COLUMN publication_year SMALLINT UNSIGNED NULL AFTER publisher,
    ADD COLUMN cover_url VARCHAR(500) NOT NULL DEFAULT '' AFTER publication_year;

CREATE TABLE student_users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(254) NOT NULL UNIQUE,
    display_name VARCHAR(120) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE saved_studies (
    student_id INT UNSIGNED NOT NULL,
    study_id INT UNSIGNED NOT NULL,
    saved_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (student_id, study_id),
    FOREIGN KEY (student_id) REFERENCES student_users(id) ON DELETE CASCADE,
    FOREIGN KEY (study_id) REFERENCES studies(id) ON DELETE CASCADE,
    INDEX saved_order (student_id, saved_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

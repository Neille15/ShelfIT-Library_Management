CREATE TABLE IF NOT EXISTS studies (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    authors VARCHAR(500) NOT NULL,
    adviser VARCHAR(255) NOT NULL DEFAULT '',
    program VARCHAR(120) NOT NULL,
    academic_year SMALLINT UNSIGNED NULL,
    study_type ENUM('Thesis', 'Capstone', 'Book', 'Research', 'Practicum', 'Report', 'Feasibility Study', 'Unclassified') NOT NULL DEFAULT 'Thesis',
    summary TEXT NOT NULL,
    record_kind ENUM('study', 'book') NOT NULL DEFAULT 'study',
    isbn VARCHAR(20) NOT NULL DEFAULT '',
    publisher VARCHAR(255) NOT NULL DEFAULT '',
    publication_year SMALLINT UNSIGNED NULL,
    cover_url VARCHAR(500) NOT NULL DEFAULT '',
    catalog_code VARCHAR(80) NULL,
    reported_copy_count SMALLINT UNSIGNED NULL,
    catalog_import_key CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NULL,
    archived_at DATETIME NULL,
    INDEX catalog_order (archived_at, academic_year, id),
    UNIQUE INDEX catalog_import_identity (catalog_import_key),
    CHECK (academic_year BETWEEN 1900 AND 2199)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Legacy borrower data retained for compatibility with existing catalogs.
CREATE TABLE IF NOT EXISTS student_users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(254) NOT NULL UNIQUE,
    display_name VARCHAR(120) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS saved_studies (
    student_id INT UNSIGNED NOT NULL,
    study_id INT UNSIGNED NOT NULL,
    saved_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (student_id, study_id),
    FOREIGN KEY (student_id) REFERENCES student_users(id) ON DELETE CASCADE,
    FOREIGN KEY (study_id) REFERENCES studies(id) ON DELETE CASCADE,
    INDEX saved_order (student_id, saved_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS tags (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS study_tags (
    study_id INT UNSIGNED NOT NULL,
    tag_id INT UNSIGNED NOT NULL,
    PRIMARY KEY (study_id, tag_id),
    FOREIGN KEY (study_id) REFERENCES studies(id) ON DELETE CASCADE,
    FOREIGN KEY (tag_id) REFERENCES tags(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS sections (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    label VARCHAR(100) NOT NULL UNIQUE,
    sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS cabinets (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    section_id INT UNSIGNED NOT NULL,
    label VARCHAR(100) NOT NULL,
    sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    UNIQUE (section_id, label),
    FOREIGN KEY (section_id) REFERENCES sections(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS shelves (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    cabinet_id INT UNSIGNED NOT NULL,
    label VARCHAR(100) NOT NULL,
    sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    UNIQUE (cabinet_id, label),
    FOREIGN KEY (cabinet_id) REFERENCES cabinets(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS study_shelving (
    study_id INT UNSIGNED PRIMARY KEY,
    shelf_id INT UNSIGNED NOT NULL,
    position SMALLINT UNSIGNED NOT NULL,
    UNIQUE (shelf_id, position),
    FOREIGN KEY (study_id) REFERENCES studies(id) ON DELETE CASCADE,
    FOREIGN KEY (shelf_id) REFERENCES shelves(id) ON DELETE RESTRICT,
    CHECK (position BETWEEN 1 AND 99)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS copies (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    study_id INT UNSIGNED NOT NULL,
    copy_code VARCHAR(80) NOT NULL UNIQUE,
    shelf_id INT UNSIGNED NULL,
    FOREIGN KEY (study_id) REFERENCES studies(id) ON DELETE RESTRICT,
    FOREIGN KEY (shelf_id) REFERENCES shelves(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS staff_users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(64) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Demo accounts for a fresh local/academic installation.
-- Change these credentials before exposing a deployment beyond localhost.
INSERT IGNORE INTO staff_users (username, password_hash)
VALUES ('shelfit_librarian_demo', '$2y$10$cPEqjHpQYjW6akGkfstSbOMp.xs4nhmFHBP2pHDlw/FIBCAJ99nbG');

-- Seed catalog records are fictional examples for demonstrating the UI.
-- The NOT EXISTS condition keeps this section safe to rerun.
INSERT INTO studies (
    title, authors, adviser, program, academic_year, study_type, summary,
    record_kind, isbn, publisher, publication_year
)
SELECT sample.title, sample.authors, sample.adviser, sample.program,
       sample.academic_year, sample.study_type, sample.summary,
       sample.record_kind, sample.isbn, sample.publisher, sample.publication_year
FROM (
    SELECT 'Designing Accessible Learning Spaces' AS title, 'Maya Santos, Luis Reyes' AS authors, 'Dr. Elena Cruz' AS adviser, 'Information Technology' AS program, 2025 AS academic_year, 'Capstone' AS study_type, 'A fictional capstone exploring accessible study-space booking for campus libraries.' AS summary, 'study' AS record_kind, '' AS isbn, '' AS publisher, NULL AS publication_year
    UNION ALL SELECT 'Campus Commute Companion', 'Nina Dela Cruz, Paolo Garcia', 'Prof. Marco Lim', 'Computer Science', 2025, 'Capstone', 'A sample mobile guide that helps students compare campus shuttle routes and schedules.', 'study', '', '', NULL
    UNION ALL SELECT 'Smart Garden Monitoring System', 'Andrea Flores, Miguel Ramos', 'Dr. Sofia Navarro', 'Information Technology', 2024, 'Thesis', 'A fictional sensor dashboard for monitoring a small educational garden.', 'study', '', '', NULL
    UNION ALL SELECT 'Digital Heritage Archive for Local Stories', 'Bea Mendoza, Carlo Villanueva', 'Prof. Teresa Bautista', 'Information Systems', 2024, 'Capstone', 'A sample searchable archive for documenting community stories and photographs.', 'study', '', '', NULL
    UNION ALL SELECT 'Queue Assist for Student Services', 'Jules Aquino, Faith Castillo', 'Dr. Rafael Tan', 'Computer Science', 2024, 'Capstone', 'A demonstration project for estimating wait times at student service counters.', 'study', '', '', NULL
    UNION ALL SELECT 'Water Use Dashboard for Campus Buildings', 'Samira Lopez, Enzo Flores', 'Prof. Isabel Mendoza', 'Information Technology', 2023, 'Thesis', 'A fictional dashboard that presents building-level water use trends for learning purposes.', 'study', '', '', NULL
    UNION ALL SELECT 'Community Pantry Inventory Tracker', 'Rina Garcia, Noel Torres', 'Dr. Victor Santos', 'Information Systems', 2025, 'Capstone', 'A sample inventory tool for recording donated goods and pantry stock levels.', 'study', '', '', NULL
    UNION ALL SELECT 'Study Group Match', 'Leah Ramos, Anton Reyes', 'Prof. Carmen Diaz', 'Computer Science', 2023, 'Capstone', 'A fictional matching service that helps students find peers with shared study goals.', 'study', '', '', NULL
    UNION ALL SELECT 'Campus Plant Field Guide', 'Ella Navarro, Mark Bautista', 'Dr. Daniel Lim', 'Information Technology', 2024, 'Thesis', 'A sample field guide for identifying plants found around a university campus.', 'study', '', '', NULL
    UNION ALL SELECT 'Library Seat Availability Display', 'Toni Villanueva, Cris Aquino', 'Prof. Marisol Cruz', 'Information Systems', 2025, 'Capstone', 'A demonstration interface for showing approximate library seat availability.', 'study', '', '', NULL
    UNION ALL SELECT 'Emergency Supply Readiness Map', 'Ivy Torres, Paolo Mendoza', 'Dr. Gabriel Flores', 'Computer Science', 2023, 'Thesis', 'A fictional map for reviewing emergency supply points across a campus.', 'study', '', '', NULL
    UNION ALL SELECT 'Local Food Producers Directory', 'Mika Castillo, Andre Lopez', 'Prof. Julia Garcia', 'Information Technology', 2024, 'Capstone', 'A sample directory connecting campus communities with nearby food producers.', 'study', '', '', NULL
    UNION ALL SELECT 'A Friendly Guide to Web Accessibility', 'Jamie Rivera' AS authors, '' AS adviser, 'General Collection' AS program, NULL AS academic_year, 'Book' AS study_type, 'A fictional introductory handbook about building more accessible websites.' AS summary, 'book' AS record_kind, '9780000000001' AS isbn, 'ShelfIT Sample Press' AS publisher, 2022 AS publication_year
    UNION ALL SELECT 'Practical JavaScript Projects', 'Alex Morgan', '', 'General Collection', NULL, 'Book', 'A sample project-based introduction to JavaScript for beginning developers.', 'book', '9780000000002', 'ShelfIT Sample Press', 2021
    UNION ALL SELECT 'The Small Library Handbook', 'Morgan Lee', '', 'General Collection', NULL, 'Book', 'A fictional guide to organizing a welcoming small library collection.', 'book', '9780000000003', 'ShelfIT Sample Press', 2020
    UNION ALL SELECT 'Visual Thinking for Students', 'Riley Santos', '', 'General Collection', NULL, 'Book', 'A sample workbook introducing diagrams and visual notes for study.', 'book', '9780000000004', 'ShelfIT Sample Press', 2023
    UNION ALL SELECT 'Everyday Data Literacy', 'Jordan Reyes', '', 'General Collection', NULL, 'Book', 'A fictional primer on reading charts, asking questions, and interpreting data.', 'book', '9780000000005', 'ShelfIT Sample Press', 2024
    UNION ALL SELECT 'Building Better Study Habits', 'Casey Flores', '', 'General Collection', NULL, 'Book', 'A sample collection of practical routines for focused and balanced study.', 'book', '9780000000006', 'ShelfIT Sample Press', 2022
    UNION ALL SELECT 'Introduction to Human-Centered Design', 'Avery Garcia', '', 'General Collection', NULL, 'Book', 'A fictional overview of research and design methods centered on people.', 'book', '9780000000007', 'ShelfIT Sample Press', 2021
    UNION ALL SELECT 'Web Development Field Notes', 'Taylor Navarro', '', 'General Collection', NULL, 'Book', 'A sample reference for planning, building, and maintaining small web projects.', 'book', '9780000000008', 'ShelfIT Sample Press', 2025
    UNION ALL SELECT 'A Pocket Guide to Research Methods', 'Cameron Diaz', '', 'General Collection', NULL, 'Book', 'A fictional quick reference to common methods used in student research.', 'book', '9780000000009', 'ShelfIT Sample Press', 2020
    UNION ALL SELECT 'Learning with Open Data', 'Dakota Lim', '', 'General Collection', NULL, 'Book', 'A sample introduction to finding and exploring public datasets responsibly.', 'book', '9780000000010', 'ShelfIT Sample Press', 2023
    UNION ALL SELECT 'Designing Calm Digital Products', 'Skyler Cruz', '', 'General Collection', NULL, 'Book', 'A fictional design guide about clear interfaces and low-distraction experiences.', 'book', '9780000000011', 'ShelfIT Sample Press', 2024
    UNION ALL SELECT 'The Curious Student’s Notebook', 'Parker Bautista', '', 'General Collection', NULL, 'Book', 'A sample notebook of prompts for observation, reflection, and independent learning.', 'book', '9780000000012', 'ShelfIT Sample Press', 2022
) AS sample
WHERE NOT EXISTS (
    SELECT 1 FROM studies existing
    WHERE existing.record_kind = sample.record_kind
      AND existing.title = sample.title
);

-- Sample physical locations and copies make the shelf finder demonstrable.
INSERT IGNORE INTO sections (label, sort_order) VALUES ('Demo Collection', 90);
INSERT IGNORE INTO cabinets (section_id, label, sort_order)
SELECT id, 'A', 90 FROM sections WHERE label = 'Demo Collection';
INSERT IGNORE INTO cabinets (section_id, label, sort_order)
SELECT id, 'B', 91 FROM sections WHERE label = 'Demo Collection';
INSERT IGNORE INTO shelves (cabinet_id, label, sort_order)
SELECT id, '1', 1 FROM cabinets WHERE label IN ('A', 'B')
  AND section_id = (SELECT id FROM sections WHERE label = 'Demo Collection');
INSERT IGNORE INTO shelves (cabinet_id, label, sort_order)
SELECT id, '2', 2 FROM cabinets WHERE label IN ('A', 'B')
  AND section_id = (SELECT id FROM sections WHERE label = 'Demo Collection');
INSERT IGNORE INTO shelves (cabinet_id, label, sort_order)
SELECT id, '3', 3 FROM cabinets WHERE label IN ('A', 'B')
  AND section_id = (SELECT id FROM sections WHERE label = 'Demo Collection');

INSERT IGNORE INTO copies (study_id, copy_code, shelf_id)
SELECT study.id, sample.copy_code, shelf.id
FROM (
    SELECT 'Designing Accessible Learning Spaces' AS title, 'study' AS record_kind, 'DEMO-001' AS copy_code, 'A' AS cabinet, '1' AS shelf
    UNION ALL SELECT 'Campus Commute Companion', 'study', 'DEMO-002', 'A', '1'
    UNION ALL SELECT 'Smart Garden Monitoring System', 'study', 'DEMO-003', 'A', '1'
    UNION ALL SELECT 'Digital Heritage Archive for Local Stories', 'study', 'DEMO-004', 'A', '1'
    UNION ALL SELECT 'Queue Assist for Student Services', 'study', 'DEMO-005', 'A', '2'
    UNION ALL SELECT 'Water Use Dashboard for Campus Buildings', 'study', 'DEMO-006', 'A', '2'
    UNION ALL SELECT 'Community Pantry Inventory Tracker', 'study', 'DEMO-007', 'A', '2'
    UNION ALL SELECT 'Study Group Match', 'study', 'DEMO-008', 'A', '2'
    UNION ALL SELECT 'Campus Plant Field Guide', 'study', 'DEMO-009', 'A', '3'
    UNION ALL SELECT 'Library Seat Availability Display', 'study', 'DEMO-010', 'A', '3'
    UNION ALL SELECT 'Emergency Supply Readiness Map', 'study', 'DEMO-011', 'A', '3'
    UNION ALL SELECT 'Local Food Producers Directory', 'study', 'DEMO-012', 'A', '3'
    UNION ALL SELECT 'A Friendly Guide to Web Accessibility', 'book', 'DEMO-013', 'B', '1'
    UNION ALL SELECT 'Practical JavaScript Projects', 'book', 'DEMO-014', 'B', '1'
    UNION ALL SELECT 'The Small Library Handbook', 'book', 'DEMO-015', 'B', '1'
    UNION ALL SELECT 'Visual Thinking for Students', 'book', 'DEMO-016', 'B', '1'
    UNION ALL SELECT 'Everyday Data Literacy', 'book', 'DEMO-017', 'B', '2'
    UNION ALL SELECT 'Building Better Study Habits', 'book', 'DEMO-018', 'B', '2'
    UNION ALL SELECT 'Introduction to Human-Centered Design', 'book', 'DEMO-019', 'B', '2'
    UNION ALL SELECT 'Web Development Field Notes', 'book', 'DEMO-020', 'B', '2'
    UNION ALL SELECT 'A Pocket Guide to Research Methods', 'book', 'DEMO-021', 'B', '3'
    UNION ALL SELECT 'Learning with Open Data', 'book', 'DEMO-022', 'B', '3'
    UNION ALL SELECT 'Designing Calm Digital Products', 'book', 'DEMO-023', 'B', '3'
    UNION ALL SELECT 'The Curious Student’s Notebook', 'book', 'DEMO-024', 'B', '3'
) AS sample
JOIN studies AS study
  ON study.title = sample.title AND study.record_kind = sample.record_kind
JOIN sections AS section ON section.label = 'Demo Collection'
JOIN cabinets AS cabinet
  ON cabinet.section_id = section.id AND cabinet.label = sample.cabinet
JOIN shelves AS shelf
  ON shelf.cabinet_id = cabinet.id AND shelf.label = sample.shelf;

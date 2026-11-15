-- ============================================================
-- Kolej Laundry Room Machine Board
-- Final Schema (Part A)
-- ============================================================

DROP DATABASE IF EXISTS kolej_laundry;
CREATE DATABASE kolej_laundry
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;
USE kolej_laundry;

-- ------------------------------------------------------------
-- Table: user
-- ------------------------------------------------------------
CREATE TABLE user (
    user_id        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_fullname  VARCHAR(150) NOT NULL,
    user_email     VARCHAR(254) NOT NULL UNIQUE,
    user_pass      VARCHAR(255) NOT NULL,
    user_role      ENUM('student','admin') NOT NULL DEFAULT 'student',
    user_create    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    user_update    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
                   ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_user_role (user_role)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Table: machine
-- ------------------------------------------------------------
CREATE TABLE machine (
    machine_id     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    machine_label  VARCHAR(100) NOT NULL UNIQUE,
    machine_status ENUM('available','out_of_order','maintenance')
                   NOT NULL DEFAULT 'available',
    machine_create DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    machine_update DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
                   ON UPDATE CURRENT_TIMESTAMP,
    machine_delete DATETIME NULL,
    INDEX idx_machine_status (machine_status),
    INDEX idx_machine_delete (machine_delete)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Table: laundry
-- ------------------------------------------------------------
CREATE TABLE laundry (
    laundry_id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    laundry_user_id         INT UNSIGNED NOT NULL,
    laundry_machine_id      INT UNSIGNED NOT NULL,
    laundry_start           DATETIME NOT NULL,
    laundry_expected_end    DATETIME NOT NULL,
    laundry_end             DATETIME NULL,
    laundry_status          ENUM('active','completed','force_ended','expired')
                            NOT NULL DEFAULT 'active',
    laundry_ended_by_user_id INT UNSIGNED NULL,
    laundry_end_reason      VARCHAR(255) NULL,
    laundry_active_marker   TINYINT
                            GENERATED ALWAYS AS (
                              CASE
                                WHEN laundry_status IN ('active','expired')
                                THEN 1
                                ELSE NULL
                              END
                            ) STORED,
    laundry_create          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    laundry_update          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
                            ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT fk_laundry_user
        FOREIGN KEY (laundry_user_id) REFERENCES user(user_id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_laundry_machine
        FOREIGN KEY (laundry_machine_id) REFERENCES machine(machine_id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_laundry_ended_by
        FOREIGN KEY (laundry_ended_by_user_id) REFERENCES user(user_id)
        ON DELETE SET NULL ON UPDATE CASCADE,

    INDEX idx_laundry_status (laundry_status),
    UNIQUE KEY uq_active_machine (laundry_machine_id, laundry_active_marker)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Table: issue
-- ------------------------------------------------------------
CREATE TABLE issue (
    issue_id                   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    issue_machine_id           INT UNSIGNED NULL,
    issue_session_id           INT UNSIGNED NULL,
    issue_user_id              INT UNSIGNED NOT NULL,
    issue_type                 ENUM('faulty_machine','unattended_machine','other')
                               NOT NULL,
    issue_description          TEXT NOT NULL,
    issue_status               ENUM('open','in_progress','resolved','dismissed')
                               NOT NULL DEFAULT 'open',
    issue_resolved_by_user_id  INT UNSIGNED NULL,
    issue_resolved_at          DATETIME NULL,
    issue_resolution_notes     TEXT NULL,
    issue_create               DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    issue_update               DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
                               ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT fk_issue_machine
        FOREIGN KEY (issue_machine_id) REFERENCES machine(machine_id)
        ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_issue_session
        FOREIGN KEY (issue_session_id) REFERENCES laundry(laundry_id)
        ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_issue_user
        FOREIGN KEY (issue_user_id) REFERENCES user(user_id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_issue_resolved_by
        FOREIGN KEY (issue_resolved_by_user_id) REFERENCES user(user_id)
        ON DELETE SET NULL ON UPDATE CASCADE,

    INDEX idx_issue_type (issue_type),
    INDEX idx_issue_status (issue_status)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Seed: 6 machines
-- ------------------------------------------------------------
INSERT INTO machine (machine_label, machine_status) VALUES
('Mesin 1', 'available'),
('Mesin 2', 'available'),
('Mesin 3', 'available'),
('Mesin 4', 'available'),
('Mesin 5', 'available'),
('Mesin 6', 'available');

-- ------------------------------------------------------------
-- Seed: admin + 2 students
-- Password untuk semua akaun seed: Password123!
-- Hash di bawah dijana guna password_hash('Password123!', PASSWORD_BCRYPT)
-- ------------------------------------------------------------
INSERT INTO user (user_fullname, user_email, user_pass, user_role) VALUES
('Admin Kolej',
 'admin@kolej.local',
 '$2y$10$e0MYzXyjpJS7Pd0RVvHwHe1HcVsx9F9F8Qz0dQ0t3y5kq6rP8G2uK',
 'admin'),
('Aina Student',
 'aina@kolej.local',
 '$2y$10$e0MYzXyjpJS7Pd0RVvHwHe1HcVsx9F9F8Qz0dQ0t3y5kq6rP8G2uK',
 'student'),
('Ben Student',
 'ben@kolej.local',
 '$2y$10$e0MYzXyjpJS7Pd0RVvHwHe1HcVsx9F9F8Qz0dQ0t3y5kq6rP8G2uK',
 'student');
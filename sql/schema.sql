-- WebBlast | Kolej Laundry Room Machine Board
-- Part B, Phase 1.4 | Final relational schema (proposal Section 8)
-- Select the target database in phpMyAdmin before importing.
-- No DROP DATABASE or USE statement: suitable for local and hosted databases.

CREATE TABLE `user` (
    user_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_fullname VARCHAR(150) NOT NULL,
    user_email VARCHAR(254) NOT NULL,
    user_pass VARCHAR(255) NOT NULL,
    user_role ENUM('student', 'admin') NOT NULL DEFAULT 'student',
    user_create DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    user_update DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id),
    UNIQUE KEY uq_user_email (user_email),
    KEY idx_user_role (user_role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `machine` (
    machine_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    machine_label VARCHAR(100) NOT NULL,
    machine_status ENUM('available', 'out_of_order', 'maintenance') NOT NULL DEFAULT 'available',
    machine_create DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    machine_update DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    machine_delete DATETIME NULL DEFAULT NULL,
    PRIMARY KEY (machine_id),
    UNIQUE KEY uq_machine_label (machine_label),
    KEY idx_machine_status (machine_status),
    KEY idx_machine_delete (machine_delete)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `laundry` (
    laundry_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    laundry_user_id INT UNSIGNED NOT NULL,
    laundry_machine_id INT UNSIGNED NOT NULL,
    laundry_start DATETIME NOT NULL,
    laundry_expected_end DATETIME NOT NULL,
    laundry_end DATETIME NULL DEFAULT NULL,
    laundry_status ENUM('active', 'completed', 'force_ended', 'expired') NOT NULL DEFAULT 'active',
    laundry_ended_by_user_id INT UNSIGNED NULL DEFAULT NULL,
    laundry_end_reason VARCHAR(100) NULL DEFAULT NULL,
    -- Active and expired sessions occupy a machine; closed sessions do not.
    laundry_active_marker TINYINT GENERATED ALWAYS AS (
        CASE WHEN laundry_status IN ('active', 'expired') THEN 1 ELSE NULL END
    ) STORED,
    laundry_create DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    laundry_update DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (laundry_id),
    UNIQUE KEY uq_laundry_machine_active (laundry_machine_id, laundry_active_marker),
    KEY idx_laundry_user (laundry_user_id),
    KEY idx_laundry_status (laundry_status),
    KEY idx_laundry_ended_by (laundry_ended_by_user_id),
    CONSTRAINT fk_laundry_user FOREIGN KEY (laundry_user_id)
        REFERENCES `user` (user_id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_laundry_machine FOREIGN KEY (laundry_machine_id)
        REFERENCES `machine` (machine_id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_laundry_ended_by FOREIGN KEY (laundry_ended_by_user_id)
        REFERENCES `user` (user_id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `issue` (
    issue_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    issue_machine_id INT UNSIGNED NULL DEFAULT NULL,
    issue_session_id INT UNSIGNED NULL DEFAULT NULL,
    issue_user_id INT UNSIGNED NOT NULL,
    issue_type ENUM('faulty_machine', 'unattended_machine', 'other') NOT NULL,
    issue_description TEXT NOT NULL,
    issue_status ENUM('open', 'in_progress', 'resolved', 'dismissed') NOT NULL DEFAULT 'open',
    issue_resolved_by_user_id INT UNSIGNED NULL DEFAULT NULL,
    issue_resolved_at DATETIME NULL DEFAULT NULL,
    issue_resolution_notes TEXT NULL,
    issue_create DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    issue_update DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (issue_id),
    KEY idx_issue_machine (issue_machine_id),
    KEY idx_issue_session (issue_session_id),
    KEY idx_issue_user (issue_user_id),
    KEY idx_issue_type (issue_type),
    KEY idx_issue_status (issue_status),
    KEY idx_issue_resolved_by (issue_resolved_by_user_id),
    CONSTRAINT fk_issue_machine FOREIGN KEY (issue_machine_id)
        REFERENCES `machine` (machine_id) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_issue_session FOREIGN KEY (issue_session_id)
        REFERENCES `laundry` (laundry_id) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_issue_user FOREIGN KEY (issue_user_id)
        REFERENCES `user` (user_id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_issue_resolved_by FOREIGN KEY (issue_resolved_by_user_id)
        REFERENCES `user` (user_id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

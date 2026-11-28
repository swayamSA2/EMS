<?php
// Shared database connection for Event Management System
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

function get_connection() {
    // Modify host, username, password, database name, and port if your MySQL setup differs
    $conn = new mysqli("localhost", "root", "", "event_management", 3306);
    $conn->set_charset("utf8mb4");

    // Automatically ensure newly required columns exist on the database
    static $schema_checked = false;
    if (!$schema_checked) {
        try {
            // Check category on events
            $res = $conn->query("SHOW COLUMNS FROM events LIKE 'category'");
            if ($res && $res->num_rows === 0) {
                $conn->query("ALTER TABLE events ADD COLUMN category VARCHAR(50) NOT NULL DEFAULT 'General' AFTER title");
            }
            // Check image_path on events
            $res_img = $conn->query("SHOW COLUMNS FROM events LIKE 'image_path'");
            if ($res_img && $res_img->num_rows === 0) {
                $conn->query("ALTER TABLE events ADD COLUMN image_path VARCHAR(255) DEFAULT NULL AFTER category");
            }
            // Check is_deleted on events
            $res_del = $conn->query("SHOW COLUMNS FROM events LIKE 'is_deleted'");
            if ($res_del && $res_del->num_rows === 0) {
                $conn->query("ALTER TABLE events ADD COLUMN is_deleted TINYINT(1) NOT NULL DEFAULT 0 AFTER end_date");
            }
            // Check phone on booking
            $res_phone = $conn->query("SHOW COLUMNS FROM booking LIKE 'phone'");
            if ($res_phone && $res_phone->num_rows === 0) {
                $conn->query("ALTER TABLE booking ADD COLUMN phone VARCHAR(20) DEFAULT NULL AFTER event_id");
            }
            // Check gender on booking
            $res_gender = $conn->query("SHOW COLUMNS FROM booking LIKE 'gender'");
            if ($res_gender && $res_gender->num_rows === 0) {
                $conn->query("ALTER TABLE booking ADD COLUMN gender VARCHAR(20) DEFAULT NULL AFTER phone");
            }
        } catch (Exception $e) {
            // Silently ignore if already migrated or during non-critical checks
        }
        $schema_checked = true;
    }

    return $conn;
}

<?php
// Delete Event handler (Admin only)
require_once "auth_check.php";
require_once "db.php";

require_role('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: event_display.php");
    exit;
}

$submitted_token = $_POST['token'] ?? '';
if (!verify_csrf_token($submitted_token)) {
    header("Location: event_display.php?msg=not_found");
    exit;
}

$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
if ($id <= 0) {
    header("Location: event_display.php?msg=not_found");
    exit;
}

$conn = get_connection();
$ps = $conn->prepare("UPDATE events SET is_deleted = 1 WHERE id = ?");
$ps->bind_param("i", $id);
$ps->execute();

if ($ps->affected_rows > 0) {
    $ps->close();
    $conn->close();
    header("Location: event_display.php?msg=deleted");
    exit;
} else {
    $ps->close();
    $conn->close();
    header("Location: event_display.php?msg=not_found");
    exit;
}

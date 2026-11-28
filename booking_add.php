<?php
// booking_add.php: AJAX endpoint for event booking
require_once "auth_check.php";
require_once "db.php";

header('Content-Type: application/json; charset=utf-8');

// Verify request method
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Method not allowed']);
    exit;
}

// Verify user is logged in
if (empty($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Please log in to register for events.']);
    exit;
}

// Verify role is 'user'
if (($_SESSION['role'] ?? 'guest') !== 'user') {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'Only registered users can book events.']);
    exit;
}

// Verify CSRF token
$submitted_token = $_POST['token'] ?? '';
if (!verify_csrf_token($submitted_token)) {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'Invalid session token. Please reload the page.']);
    exit;
}

// Verify positive event ID
$event_id = isset($_POST['event_id']) ? (int)$_POST['event_id'] : 0;
if ($event_id <= 0) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Invalid event selected.']);
    exit;
}

$user_id = (int)$_SESSION['user_id'];
$conn = get_connection();

try {
    // Inserts only if the event exists, is not cancelled, and end_date >= CURRENT_DATE
    $sql = "INSERT INTO booking (user_id, event_id)
            SELECT ?, id FROM events
            WHERE id = ? AND end_date >= CURRENT_DATE AND (is_deleted = 0 OR is_deleted IS NULL)";
    $ps = $conn->prepare($sql);
    $ps->bind_param("ii", $user_id, $event_id);
    $ps->execute();

    if ($ps->affected_rows === 1) {
        $ps->close();
        $conn->close();
        echo json_encode(['status' => 'success', 'message' => 'Registered successfully']);
        exit;
    } else {
        $ps->close();
        $conn->close();
        // Zero rows affected means event is either missing or has ended
        echo json_encode(['status' => 'error', 'message' => 'Event is not available for registration or has ended.']);
        exit;
    }
} catch (mysqli_sql_exception $e) {
    $conn->close();
    // Catch MySQL duplicate key error 1062
    if ($e->getCode() === 1062) {
        echo json_encode(['status' => 'already', 'message' => 'Already registered']);
        exit;
    }
    echo json_encode(['status' => 'error', 'message' => 'Could not complete registration. Please try again.']);
    exit;
}

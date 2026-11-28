<?php
// Shared authentication, session management, and CSRF token handling
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Generate CSRF token if not already set
if (empty($_SESSION['token'])) {
    $_SESSION['token'] = bin2hex(random_bytes(32));
}

// Validate a submitted CSRF token
function verify_csrf_token($submitted_token) {
    if (empty($_SESSION['token']) || empty($submitted_token)) {
        return false;
    }
    return hash_equals($_SESSION['token'], (string)$submitted_token);
}

// Enforce login for protected pages
function require_login() {
    if (empty($_SESSION['user_id'])) {
        header("Location: login.php");
        exit;
    }
}

// Enforce specific role (e.g. 'admin' or 'user')
function require_role($required_role) {
    require_login();
    $role = ($_SESSION['role'] ?? 'guest');
    if ($role !== $required_role) {
        if ($role === 'admin') {
            header("Location: admin_dashboard.php");
        } else {
            header("Location: events.php");
        }
        exit;
    }
}

// Derive event status relative to today's date
function get_event_status($start_date, $end_date) {
    $today = date('Y-m-d');
    if ($start_date > $today) {
        return 'Upcoming';
    } elseif ($end_date >= $today) {
        return 'Ongoing';
    } else {
        return 'Past';
    }
}

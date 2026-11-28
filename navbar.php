<?php
// navbar.php outputs doctype, lang, charset, viewport, stylesheet, opening body and navbar.
require_once "auth_check.php";

$current_role = ($_SESSION['role'] ?? 'guest');
$page_title = $page_title ?? 'Event Management System';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?></title>
    <!-- Local Bootstrap 5.3.8 CSS -->
    <link rel="stylesheet" href="assets/bootstrap.min.css">
    <!-- Local Custom CSS -->
    <link rel="stylesheet" href="assets/custom.css">
    <!-- Local jQuery 4.0.0 (loaded in head so $ is available on all pages) -->
    <script src="assets/jquery-4.0.0.min.js"></script>
</head>
<body>
<nav class="navbar navbar-expand-md navbar-dark bg-dark">
    <div class="container">
        <?php if ($current_role === 'admin'): ?>
            <a class="navbar-brand" href="admin_dashboard.php">BookMyEvent</a>
        <?php elseif ($current_role === 'user'): ?>
            <a class="navbar-brand" href="events.php">BookMyEvent</a>
        <?php else: ?>
            <a class="navbar-brand" href="index.php">BookMyEvent</a>
        <?php endif; ?>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarContent" aria-controls="navbarContent" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarContent">
            <!-- Left-hand navigation links depending on role -->
            <ul class="navbar-nav me-auto mb-2 mb-md-0">
                <?php if ($current_role === 'admin'): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="admin_dashboard.php">Dashboard</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="event_add.php">Add New Event</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="event_display.php">Display Events</a>
                    </li>
                <?php elseif ($current_role === 'user'): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="events.php">Events</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="my_booking.php">My Booking</a>
                    </li>
                <?php else: ?>
                    <li class="nav-item">
                        <a class="nav-link" href="index.php#home">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="index.php#events">Event</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="index.php#contact">Contact</a>
                    </li>
                <?php endif; ?>
            </ul>

            <!-- Right-hand links container -->
            <ul class="navbar-nav ms-auto">
                <?php if ($current_role === 'admin'): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="logout.php">Logout</a>
                    </li>
                <?php elseif ($current_role === 'user'): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="profile.php">Profile</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="logout.php">Logout</a>
                    </li>
                <?php else: ?>
                    <li class="nav-item">
                        <a class="nav-link" href="login.php">Login</a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>

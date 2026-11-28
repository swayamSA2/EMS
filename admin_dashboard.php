<?php
// Admin Dashboard: summary of ongoing and upcoming events
require_once "auth_check.php";
require_once "db.php";

require_role('admin');

$page_title = "Admin Dashboard - Event Management System";
$conn = get_connection();

// Ongoing events
$ongoing_sql = "SELECT id, title, description, venue, start_date, end_date 
                FROM events 
                WHERE (is_deleted = 0 OR is_deleted IS NULL) AND start_date <= CURRENT_DATE AND end_date >= CURRENT_DATE 
                ORDER BY start_date ASC, id ASC";
$ps = $conn->prepare($ongoing_sql);
$ps->execute();
$ongoing_rs = $ps->get_result();

// Upcoming events
$upcoming_sql = "SELECT id, title, description, venue, start_date, end_date 
                 FROM events 
                 WHERE (is_deleted = 0 OR is_deleted IS NULL) AND start_date > CURRENT_DATE 
                 ORDER BY start_date ASC, id ASC";
$ps = $conn->prepare($upcoming_sql);
$ps->execute();
$upcoming_rs = $ps->get_result();

include_once "navbar.php";
?>

<main class="container py-4">
    <!-- <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 fw-bold">Admin Dashboard</h1>
            <p class="text-muted mb-0">Overview of ongoing and upcoming college events.</p>
        </div>
        <div>
            <a href="event_add.php" class="btn btn-primary me-2">Add New Event</a>
            <a href="event_display.php" class="btn btn-outline-secondary">Display All Events</a>
        </div>
    </div> -->

    <!-- Ongoing Events -->
    <section class="mb-5">
        <h2 class="h4 fw-bold text-success border-bottom pb-2 mb-3">Ongoing Events</h2>
        <?php if ($ongoing_rs->num_rows === 0): ?>
            <p class="text-muted">No ongoing events at the moment.</p>
        <?php else: ?>
            <div class="row g-3">
                <?php while ($event = $ongoing_rs->fetch_assoc()): ?>
                    <div class="col-12 col-md-4">
                        <div class="card h-100 shadow-sm border-0">
                            <div class="card-body d-flex flex-column">
                                <span class="badge bg-success align-self-start mb-2">Ongoing</span>
                                <h5 class="card-title text-primary fw-bold"><?php echo htmlspecialchars($event['title']); ?></h5>
                                <p class="card-text text-muted mb-2">
                                    <strong>Dates:</strong> 
                                    <?php 
                                    if ($event['start_date'] === $event['end_date']) {
                                        echo htmlspecialchars($event['start_date']);
                                    } else {
                                        echo htmlspecialchars($event['start_date'] . ' to ' . $event['end_date']);
                                    }
                                    ?>
                                </p>
                                <div class="mt-auto">
                                    <a href="event_details.php?id=<?php echo (int)$event['id']; ?>" class="btn btn-outline-primary w-100">View Details & Attendees</a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php endif; ?>
    </section>

    <!-- Upcoming Events -->
    <section class="mb-4">
        <h2 class="h4 fw-bold text-primary border-bottom pb-2 mb-3">Upcoming Events</h2>
        <?php if ($upcoming_rs->num_rows === 0): ?>
            <p class="text-muted">No upcoming events at the moment.</p>
        <?php else: ?>
            <div class="row g-3">
                <?php while ($event = $upcoming_rs->fetch_assoc()): ?>
                    <div class="col-12 col-md-4">
                        <div class="card h-100 shadow-sm border-0">
                            <div class="card-body d-flex flex-column">
                                <span class="badge bg-primary align-self-start mb-2">Upcoming</span>
                                <h5 class="card-title text-primary fw-bold"><?php echo htmlspecialchars($event['title']); ?></h5>
                                <p class="card-text text-muted mb-2">
                                    <strong>Dates:</strong> 
                                    <?php 
                                    if ($event['start_date'] === $event['end_date']) {
                                        echo htmlspecialchars($event['start_date']);
                                    } else {
                                        echo htmlspecialchars($event['start_date'] . ' to ' . $event['end_date']);
                                    }
                                    ?>
                                </p>
                                <div class="mt-auto">
                                    <a href="event_details.php?id=<?php echo (int)$event['id']; ?>" class="btn btn-outline-primary w-100">View Details & Attendees</a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php endif; ?>
    </section>
</main>

<?php
$conn->close();
include_once "footer.php";
?>

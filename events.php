<?php
// User events dashboard: displays ongoing and upcoming events with category filter
require_once "auth_check.php";
require_once "db.php";

require_login();

$page_title = "Events - Event Management System";
$conn = get_connection();

// Read category filter from GET
$category_filter = trim($_GET['category'] ?? 'All');

$categories = [
    'All'        => 'All Categories',
    'Technical'  => 'Technical',
    'Workshop'   => 'Workshop',
    'Symposium'  => 'Symposium',
    'Hackathon'  => 'Hackathon',
    'Cultural'   => 'Cultural',
    'Sports'     => 'Sports',
    'Seminar'    => 'Seminar',
    'General'    => 'General'
];

if (!array_key_exists($category_filter, $categories)) {
    $category_filter = 'All';
}

function get_events($conn, $date_condition, $category) {
    $sql = "SELECT id, title, category, image_path, description, venue, start_date, end_date
            FROM events WHERE (is_deleted = 0 OR is_deleted IS NULL) AND (" . $date_condition . ")";
    if ($category !== 'All') {
        $sql .= " AND category = ?";
    }
    $ps = $conn->prepare($sql . " ORDER BY start_date ASC, id ASC");
    if ($category !== 'All') {
        $ps->bind_param("s", $category);
    }
    $ps->execute();
    return $ps->get_result();
}

$ongoing_rs = get_events($conn, "start_date <= CURRENT_DATE AND end_date >= CURRENT_DATE", $category_filter);
$upcoming_rs = get_events($conn, "start_date > CURRENT_DATE", $category_filter);

include_once "navbar.php";
?>

<main class="container py-4">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">Explore Events</h1>
            <p class="text-muted mb-0">Browse ongoing events happening today and upcoming events scheduled soon.</p>
        </div>
    </div>

    <!-- User Category Filter Bar -->
    <div class="card shadow-sm border-0 mb-4 bg-white">
        <div class="card-body p-3">
            <form method="get" action="events.php" class="row g-3 align-items-center">
                <div class="col-auto">
                    <label for="category" class="form-label fw-bold mb-0">Filter by Event Type:</label>
                </div>
                <div class="col-auto">
                    <select name="category" id="category" class="form-select">
                        <?php foreach ($categories as $val => $label): ?>
                            <option value="<?php echo htmlspecialchars($val); ?>" <?php echo ($category_filter === $val) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($label); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-auto">
                    <button type="submit" class="btn btn-primary">Filter</button>
                    <?php if ($category_filter !== 'All'): ?>
                        <a href="events.php" class="btn btn-outline-secondary ms-1">Reset</a>
                    <?php endif; ?>
                </div>
                <?php if ($category_filter !== 'All'): ?>
                    <div class="col-12 col-md-auto ms-md-auto text-muted small">
                        Showing events in: <span class="badge bg-primary fs-6"><?php echo htmlspecialchars($category_filter); ?></span>
                    </div>
                <?php endif; ?>
            </form>
        </div>
    </div>

    <!-- Ongoing Events Section -->
    <section class="mb-5">
        <div class="d-flex justify-content-between align-items-center border-bottom pb-2 mb-3">
            <h2 class="h4 fw-bold text-success mb-0">Ongoing Events</h2>
            <span class="badge bg-success-subtle text-success border border-success"><?php echo $ongoing_rs->num_rows; ?> Active</span>
        </div>

        <?php if ($ongoing_rs->num_rows === 0): ?>
            <div class="alert alert-light border text-muted">
                <?php if ($category_filter !== 'All'): ?>
                    No ongoing events found in the <strong><?php echo htmlspecialchars($category_filter); ?></strong> category.
                <?php else: ?>
                    No ongoing events at the moment.
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="row g-3">
                <?php while ($event = $ongoing_rs->fetch_assoc()): 
                    if (!empty($event['image_path']) && file_exists(__DIR__ . '/' . $event['image_path'])) {
                        $card_img = $event['image_path'];
                    } else {
                        $card_img = "https://images.unsplash.com/photo-1540575467063-178a50c2df87?auto=format&fit=crop&w=600&q=80";
                    }
                ?>
                    <div class="col-12 col-md-4">
                        <div class="card h-100 shadow-sm border-0 overflow-hidden">
                            <img src="<?php echo htmlspecialchars($card_img); ?>" class="card-img-top" alt="<?php echo htmlspecialchars($event['title']); ?>" style="height: 170px; object-fit: cover;">
                            <div class="card-body d-flex flex-column">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="badge bg-success">Ongoing</span>
                                    <span class="badge bg-light text-dark border"><?php echo htmlspecialchars($event['category'] ?? 'General'); ?></span>
                                </div>
                                <h5 class="card-title text-primary fw-bold"><?php echo htmlspecialchars($event['title']); ?></h5>
                                <p class="card-text text-muted mb-2">
                                    <strong>Venue:</strong> <?php echo htmlspecialchars($event['venue']); ?>
                                </p>
                                <p class="card-text text-muted mb-3">
                                    <strong>Date:</strong> 
                                    <?php 
                                    if ($event['start_date'] === $event['end_date']) {
                                        echo htmlspecialchars($event['start_date']);
                                    } else {
                                        echo htmlspecialchars($event['start_date'] . ' to ' . $event['end_date']);
                                    }
                                    ?>
                                </p>
                                <div class="mt-auto d-flex gap-2">
                                    <a href="event_details.php?id=<?php echo (int)$event['id']; ?>" class="btn btn-outline-secondary w-50">Details</a>
                                    <a href="event_register.php?id=<?php echo (int)$event['id']; ?>" class="btn btn-primary w-50">Register</a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php endif; ?>
    </section>

    <!-- Upcoming Events Section -->
    <section class="mb-4">
        <div class="d-flex justify-content-between align-items-center border-bottom pb-2 mb-3">
            <h2 class="h4 fw-bold text-primary mb-0">Upcoming Events</h2>
            <span class="badge bg-primary-subtle text-primary border border-primary"><?php echo $upcoming_rs->num_rows; ?> Scheduled</span>
        </div>

        <?php if ($upcoming_rs->num_rows === 0): ?>
            <div class="alert alert-light border text-muted">
                <?php if ($category_filter !== 'All'): ?>
                    No upcoming events found in the <strong><?php echo htmlspecialchars($category_filter); ?></strong> category.
                <?php else: ?>
                    No upcoming events at the moment.
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="row g-3">
                <?php while ($event = $upcoming_rs->fetch_assoc()): 
                    if (!empty($event['image_path']) && file_exists(__DIR__ . '/' . $event['image_path'])) {
                        $card_img = $event['image_path'];
                    } else {
                        $card_img = "https://images.unsplash.com/photo-1523580494863-6f3031224c94?auto=format&fit=crop&w=600&q=80";
                    }
                ?>
                    <div class="col-12 col-md-4">
                        <div class="card h-100 shadow-sm border-0 overflow-hidden">
                            <img src="<?php echo htmlspecialchars($card_img); ?>" class="card-img-top" alt="<?php echo htmlspecialchars($event['title']); ?>" style="height: 170px; object-fit: cover;">
                            <div class="card-body d-flex flex-column">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="badge bg-primary">Upcoming</span>
                                    <span class="badge bg-light text-dark border"><?php echo htmlspecialchars($event['category'] ?? 'General'); ?></span>
                                </div>
                                <h5 class="card-title text-primary fw-bold"><?php echo htmlspecialchars($event['title']); ?></h5>
                                <p class="card-text text-muted mb-2">
                                    <strong>Venue:</strong> <?php echo htmlspecialchars($event['venue']); ?>
                                </p>
                                <p class="card-text text-muted mb-3">
                                    <strong>Date:</strong> 
                                    <?php 
                                    if ($event['start_date'] === $event['end_date']) {
                                        echo htmlspecialchars($event['start_date']);
                                    } else {
                                        echo htmlspecialchars($event['start_date'] . ' to ' . $event['end_date']);
                                    }
                                    ?>
                                </p>
                                <div class="mt-auto d-flex gap-2">
                                    <a href="event_details.php?id=<?php echo (int)$event['id']; ?>" class="btn btn-outline-secondary w-50">Details</a>
                                    <a href="event_register.php?id=<?php echo (int)$event['id']; ?>" class="btn btn-primary w-50">Register</a>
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

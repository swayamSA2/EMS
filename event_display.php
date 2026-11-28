<?php
// Display Events (Admin management table with filter)
require_once "auth_check.php";
require_once "db.php";

require_role('admin');

$page_title = "Display Events - Event Management System";

// Read status and category filters from GET form
$status_filter = $_GET['status'] ?? 'All';
$category_filter = $_GET['category'] ?? 'All';

$conn = get_connection();

// Build dynamic WHERE conditions
$where_clauses = ["(is_deleted = 0 OR is_deleted IS NULL)"];
if ($status_filter === 'Ongoing') {
    $where_clauses[] = "start_date <= CURRENT_DATE AND end_date >= CURRENT_DATE";
} elseif ($status_filter === 'Upcoming') {
    $where_clauses[] = "start_date > CURRENT_DATE";
} elseif ($status_filter === 'Past') {
    $where_clauses[] = "end_date < CURRENT_DATE";
}

$filter_by_category = $category_filter !== 'All' && !empty($category_filter);
if ($filter_by_category) {
    $where_clauses[] = "category = ?";
}

$sql = "SELECT id, title, category, description, venue, start_date, end_date FROM events ";
if (!empty($where_clauses)) {
    $sql .= "WHERE " . implode(" AND ", $where_clauses) . " ";
}
$sql .= "ORDER BY start_date ASC, id ASC";

$ps = $conn->prepare($sql);
if ($filter_by_category) {
    $ps->bind_param("s", $category_filter);
}
$ps->execute();
$rs = $ps->get_result();

$message = "";
if (isset($_GET['msg'])) {
    if ($_GET['msg'] === 'added') {
        $message = "Event successfully added.";
    } elseif ($_GET['msg'] === 'updated') {
        $message = "Event successfully updated.";
    } elseif ($_GET['msg'] === 'deleted') {
        $message = "Event and its linked bookings successfully deleted.";
    } elseif ($_GET['msg'] === 'not_found') {
        $message = "Event not found.";
    }
}

include_once "navbar.php";
?>

<main class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h3 fw-bold mb-0">All Events</h1>
        <!-- <a href="event_add.php" class="btn btn-primary">Add New Event</a> -->
    </div>

    <?php if (!empty($message)): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?php echo htmlspecialchars($message); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <!-- Filter Form -->
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body">
            <form method="get" action="event_display.php" class="row g-3 align-items-center">
                <div class="col-auto">
                    <label for="status" class="form-label fw-bold mb-0">Status:</label>
                </div>
                <div class="col-auto">
                    <select name="status" id="status" class="form-select">
                        <option value="All" <?php echo ($status_filter === 'All') ? 'selected' : ''; ?>>All Statuses</option>
                        <option value="Ongoing" <?php echo ($status_filter === 'Ongoing') ? 'selected' : ''; ?>>Ongoing</option>
                        <option value="Upcoming" <?php echo ($status_filter === 'Upcoming') ? 'selected' : ''; ?>>Upcoming</option>
                        <option value="Past" <?php echo ($status_filter === 'Past') ? 'selected' : ''; ?>>Past</option>
                    </select>
                </div>

                <div class="col-auto ms-md-2">
                    <label for="category" class="form-label fw-bold mb-0">Category:</label>
                </div>
                <div class="col-auto">
                    <select name="category" id="category" class="form-select">
                        <option value="All" <?php echo ($category_filter === 'All') ? 'selected' : ''; ?>>All Categories</option>
                        <option value="Technical" <?php echo ($category_filter === 'Technical') ? 'selected' : ''; ?>>Technical</option>
                        <option value="Workshop" <?php echo ($category_filter === 'Workshop') ? 'selected' : ''; ?>>Workshop</option>
                        <option value="Symposium" <?php echo ($category_filter === 'Symposium') ? 'selected' : ''; ?>>Symposium</option>
                        <option value="Hackathon" <?php echo ($category_filter === 'Hackathon') ? 'selected' : ''; ?>>Hackathon</option>
                        <option value="Cultural" <?php echo ($category_filter === 'Cultural') ? 'selected' : ''; ?>>Cultural</option>
                        <option value="Sports" <?php echo ($category_filter === 'Sports') ? 'selected' : ''; ?>>Sports</option>
                        <option value="Seminar" <?php echo ($category_filter === 'Seminar') ? 'selected' : ''; ?>>Seminar</option>
                        <option value="General" <?php echo ($category_filter === 'General') ? 'selected' : ''; ?>>General</option>
                    </select>
                </div>

                <div class="col-auto">
                    <button type="submit" class="btn btn-secondary">Filter</button>
                    <?php if ($status_filter !== 'All' || $category_filter !== 'All'): ?>
                        <a href="event_display.php" class="btn btn-outline-secondary ms-1">Reset</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <!-- Table of Events -->
    <?php if ($rs->num_rows === 0): ?>
        <div class="alert alert-info">No matching events.</div>
    <?php else: ?>
        <div class="table-responsive shadow-sm rounded">
            <table class="table table-striped table-bordered align-middle mb-0 bg-white">
                <thead class="table-primary">
                    <tr>
                        <th>Event</th>
                        <th>Category</th>
                        <th>Venue</th>
                        <th>Start Date</th>
                        <th>End Date</th>
                        <th>Status</th>
                        <th style="min-width: 220px;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($event = $rs->fetch_assoc()): 
                        $status = get_event_status($event['start_date'], $event['end_date']);
                    ?>
                        <tr>
                            <td class="fw-bold"><?php echo htmlspecialchars($event['title']); ?></td>
                            <td>
                                <span class="badge bg-light text-dark border"><?php echo htmlspecialchars($event['category'] ?? 'General'); ?></span>
                            </td>
                            <td><?php echo htmlspecialchars($event['venue']); ?></td>
                            <td><?php echo htmlspecialchars($event['start_date']); ?></td>
                            <td><?php echo htmlspecialchars($event['end_date']); ?></td>
                            <td>
                                <?php if ($status === 'Upcoming'): ?>
                                    <span class="badge bg-primary">Upcoming</span>
                                <?php elseif ($status === 'Ongoing'): ?>
                                    <span class="badge bg-success">Ongoing</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">Past</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <a href="event_details.php?id=<?php echo (int)$event['id']; ?>" class="btn btn-sm btn-info text-white me-1">View</a>
                                <a href="event_update.php?id=<?php echo (int)$event['id']; ?>" class="btn btn-sm btn-warning text-dark me-1">Update</a>
                                
                                <form method="post" action="event_delete.php" class="d-inline" onsubmit="return confirm('Delete this event and its bookings?');">
                                    <input type="hidden" name="id" value="<?php echo (int)$event['id']; ?>">
                                    <input type="hidden" name="token" value="<?php echo htmlspecialchars($_SESSION['token']); ?>">
                                    <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</main>

<?php
$conn->close();
include_once "footer.php";
?>

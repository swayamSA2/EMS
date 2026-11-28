<?php
// my_booking.php: Displays current user's registered events
require_once "auth_check.php";
require_once "db.php";

require_role('user');

$page_title = "My Bookings - Event Management System";
$user_id = (int)$_SESSION['user_id'];

$conn = get_connection();
$sql = "SELECT e.id, e.title, e.venue, e.start_date, e.end_date, e.is_deleted
        FROM booking b 
        JOIN events e ON e.id = b.event_id
        WHERE b.user_id = ?
        ORDER BY e.start_date DESC, e.id DESC";
$ps = $conn->prepare($sql);
$ps->bind_param("i", $user_id);
$ps->execute();
$rs = $ps->get_result();

include_once "navbar.php";
?>

<main class="container py-4">
    <div class="mb-4">
        <h1 class="h3 fw-bold">My Bookings</h1>
        <p class="text-muted">Here are all the events you have registered for, including ongoing, upcoming, and past events.</p>
    </div>

    <?php if ($rs->num_rows === 0): ?>
        <div class="alert alert-info py-4 text-center">
            <p class="mb-2 fs-5">You have no bookings yet.</p>
            <a href="events.php" class="btn btn-primary mt-2">Browse Events</a>
        </div>
    <?php else: ?>
        <div class="table-responsive shadow-sm rounded">
            <table class="table table-striped table-bordered align-middle mb-0 bg-white">
                <thead class="table-primary">
                    <tr>
                        <th>Event</th>
                        <th>Venue</th>
                        <th>Dates</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($event = $rs->fetch_assoc()): 
                        $is_cancelled = !empty($event['is_deleted']);
                        $status = get_event_status($event['start_date'], $event['end_date']);
                    ?>
                        <tr>
                            <td class="fw-bold"><?php echo htmlspecialchars($event['title']); ?></td>
                            <td><?php echo htmlspecialchars($event['venue']); ?></td>
                            <td>
                                <?php 
                                if ($event['start_date'] === $event['end_date']) {
                                    echo htmlspecialchars($event['start_date']);
                                } else {
                                    echo htmlspecialchars($event['start_date'] . ' to ' . $event['end_date']);
                                }
                                ?>
                            </td>
                            <td>
                                <?php if ($is_cancelled): ?>
                                    <span class="badge bg-danger">Cancelled</span>
                                <?php elseif ($status === 'Upcoming'): ?>
                                    <span class="badge bg-primary">Upcoming</span>
                                <?php elseif ($status === 'Ongoing'): ?>
                                    <span class="badge bg-success">Ongoing</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">Past</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <a href="event_details.php?id=<?php echo (int)$event['id']; ?>" class="btn btn-sm btn-outline-primary">View Details</a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</main>

<?php
$ps->close();
$conn->close();
include_once "footer.php";
?>

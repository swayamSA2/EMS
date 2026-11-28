<?php
// Event details page (for guests, users and admins)
require_once "auth_check.php";
require_once "db.php";

// Protect the event detail URL itself: guests must log in
require_login();

$page_title = "Event Details - Event Management System";
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$event = null;

if ($id > 0) {
    $conn = get_connection();
    $ps = $conn->prepare("SELECT * FROM events WHERE id = ?");
    $ps->bind_param("i", $id);
    $ps->execute();
    $event = $ps->get_result()->fetch_assoc();
    $ps->close();
}

$current_role = ($_SESSION['role'] ?? 'guest');
$user_id = $_SESSION['user_id'];
$is_registered = false;
$attendees = [];

if ($event) {
    $page_title = htmlspecialchars($event['title']) . " - Details";
    $status = get_event_status($event['start_date'], $event['end_date']);
    $is_cancelled = !empty($event['is_deleted']);

    if ($current_role === 'user') {
        // Check if the current user is already registered for this event
        $check_booking = $conn->prepare("SELECT id FROM booking WHERE user_id = ? AND event_id = ?");
        $check_booking->bind_param("ii", $user_id, $id);
        $check_booking->execute();
        $is_registered = ($check_booking->get_result()->num_rows > 0);
        $check_booking->close();
    } elseif ($current_role === 'admin') {
        // Admin attendee list with contact and gender details
        $attendee_sql = "SELECT u.name, u.email, b.phone, b.gender 
                         FROM booking b 
                         JOIN user u ON u.id = b.user_id 
                         WHERE b.event_id = ? 
                         ORDER BY u.name, u.id";
        $ps_att = $conn->prepare($attendee_sql);
        $ps_att->bind_param("i", $id);
        $ps_att->execute();
        $attendees = $ps_att->get_result()->fetch_all(MYSQLI_ASSOC);
        $ps_att->close();
    }
    $conn->close();
}

include_once "navbar.php";
?>

<main class="container py-4">
    <?php if (!$event): ?>
        <div class="alert alert-warning">
            Event not found. <a href="<?php echo ($current_role === 'admin') ? 'event_display.php' : 'events.php'; ?>">Return to events</a>
        </div>
    <?php else: ?>
        <?php if (isset($_GET['msg'])): ?>
            <?php if ($_GET['msg'] === 'registered_success'): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <strong>Success!</strong> You have successfully registered for this event.
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php elseif ($_GET['msg'] === 'already'): ?>
                <div class="alert alert-info alert-dismissible fade show" role="alert">
                    You are already registered for this event.
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php elseif ($_GET['msg'] === 'ended'): ?>
                <div class="alert alert-warning alert-dismissible fade show" role="alert">
                    This event has already ended.
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <div class="card shadow-sm border-0 mb-4 overflow-hidden">
            <?php if (!empty($event['image_path']) && file_exists(__DIR__ . '/' . $event['image_path'])): ?>
                <img src="<?php echo htmlspecialchars($event['image_path']); ?>" alt="<?php echo htmlspecialchars($event['title']); ?>" style="max-height: 320px; width: 100%; object-fit: cover;">
            <?php endif; ?>
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <div>
                        <span class="badge bg-info text-dark fs-6 mb-2"><?php echo htmlspecialchars($event['category'] ?? 'General'); ?></span>
                        <h1 class="h3 fw-bold text-primary mb-0"><?php echo htmlspecialchars($event['title']); ?></h1>
                    </div>
                    <?php if ($is_cancelled): ?>
                        <span class="badge bg-danger fs-6">Cancelled</span>
                    <?php elseif ($status === 'Upcoming'): ?>
                        <span class="badge bg-primary fs-6">Upcoming</span>
                    <?php elseif ($status === 'Ongoing'): ?>
                        <span class="badge bg-success fs-6">Ongoing</span>
                    <?php else: ?>
                        <span class="badge bg-secondary fs-6">Past</span>
                    <?php endif; ?>
                </div>

                <div class="row mb-3">
                    <div class="col-12 col-md-6 mb-2">
                        <strong class="text-secondary">Venue:</strong>
                        <p class="fs-5 mb-0"><?php echo htmlspecialchars($event['venue']); ?></p>
                    </div>
                    <div class="col-12 col-md-6 mb-2">
                        <strong class="text-secondary">Dates:</strong>
                        <p class="fs-5 mb-0">
                            <?php 
                            if ($event['start_date'] === $event['end_date']) {
                                echo htmlspecialchars($event['start_date']);
                            } else {
                                echo htmlspecialchars($event['start_date'] . ' to ' . $event['end_date']);
                            }
                            ?>
                        </p>
                    </div>
                </div>

                <div class="mb-4">
                    <strong class="text-secondary">Description:</strong>
                    <div class="mt-2 text-secondary" style="white-space: pre-line; line-height: 1.6;">
                        <?php echo htmlspecialchars($event['description']); ?>
                    </div>
                </div>

                <!-- Registration flow for standard users -->
                <?php if ($current_role === 'user'): ?>
                    <hr class="my-4">
                    <div class="booking-section">
                        <?php if ($is_registered): ?>
                            <button class="btn btn-secondary px-4 py-2" disabled>Already Registered</button>
                            <?php if ($is_cancelled): ?>
                                <p class="mt-2 text-danger fw-bold">This event is cancelled.</p>
                            <?php else: ?>
                                <p class="mt-2 text-success fw-bold">You are registered for this event.</p>
                            <?php endif; ?>
                        <?php elseif ($is_cancelled): ?>
                            <div class="alert alert-danger mb-0">This event has been cancelled by the admin.</div>
                        <?php elseif ($status === 'Past'): ?>
                            <div class="alert alert-warning mb-0">This event has already ended. Registration is closed.</div>
                        <?php else: ?>
                            <a href="event_register.php?id=<?php echo (int)$event['id']; ?>" class="btn btn-primary px-4 py-2">
                                Register for Event
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Admin Attendee Information -->
        <?php if ($current_role === 'admin'): ?>
            <div class="card shadow-sm border-0 mt-4">
                <div class="card-body p-4">
                    <h2 class="h4 fw-bold mb-3">Registered Users</h2>
                    <?php if (empty($attendees)): ?>
                        <p class="text-muted mb-0">No registrations yet.</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-striped table-bordered mb-0">
                                <thead class="table-primary">
                                    <tr>
                                        <th>Name</th>
                                        <th>Email</th>
                                        <th>Phone</th>
                                        <th>Gender</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($attendees as $att): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($att['name']); ?></td>
                                            <td><?php echo htmlspecialchars($att['email']); ?></td>
                                            <td><?php echo htmlspecialchars($att['phone'] ?? 'N/A'); ?></td>
                                            <td><?php echo htmlspecialchars($att['gender'] ?? 'N/A'); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>

        <div class="mt-3">
            <?php if ($current_role === 'admin'): ?>
                <a href="event_display.php" class="btn btn-outline-secondary">&larr; Back to Events List</a>
            <?php else: ?>
                <a href="events.php" class="btn btn-outline-secondary">&larr; Back to Events</a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</main>

<script>
$("#bookingForm").on("submit", function (e) {
    e.preventDefault();
    let form = $(this);
    $.ajax({
        url: form.attr("action"),
        type: "POST",
        data: form.serialize(),
        dataType: "json",
        success: function (reply) {
            $("#bookingMessage").text(reply.message);
            if (reply.status === "success" || reply.status === "already") {
                form.find("button").prop("disabled", true).text("Registered");
            }
        },
        error: function (xhr) {
            let msg = "Could not register. Please try again.";
            if (xhr.responseJSON && xhr.responseJSON.message) {
                msg = xhr.responseJSON.message;
            }
            $("#bookingMessage").text(msg);
        }
    });
});
</script>

<?php include_once "footer.php"; ?>

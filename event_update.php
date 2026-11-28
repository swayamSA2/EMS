<?php
// Update Event page (Admin only)
require_once "auth_check.php";
require_once "db.php";

require_role('admin');

$page_title = "Update Event - Event Management System";
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {
    header("Location: event_display.php?msg=not_found");
    exit;
}

$conn = get_connection();

// Fetch existing event
$ps = $conn->prepare("SELECT * FROM events WHERE id = ?");
$ps->bind_param("i", $id);
$ps->execute();
$event = $ps->get_result()->fetch_assoc();
$ps->close();

if (!$event) {
    $conn->close();
    header("Location: event_display.php?msg=not_found");
    exit;
}

$title = $event['title'];
$category = $event['category'] ?? 'General';
$image_path = $event['image_path'] ?? null;
$description = $event['description'];
$venue = $event['venue'];
$start_date = $event['start_date'];
$end_date = $event['end_date'];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submitted_token = $_POST['token'] ?? '';
    if (!verify_csrf_token($submitted_token)) {
        $errors['general'] = "Invalid session token. Please try again.";
    }

    $title = trim($_POST['title'] ?? '');
    $category = trim($_POST['category'] ?? 'General');
    $description = trim($_POST['description'] ?? '');
    $venue = trim($_POST['venue'] ?? '');
    $start_date = trim($_POST['start_date'] ?? '');
    $end_date = trim($_POST['end_date'] ?? '');

    // Validation
    if ($title === '') {
        $errors['title'] = "Title is required.";
    }

    if ($category === '') {
        $category = 'General';
    }

    if ($description === '') {
        $errors['description'] = "Description is required.";
    }

    if ($venue === '') {
        $errors['venue'] = "Venue is required.";
    }

    if ($start_date === '') {
        $errors['start_date'] = "Start date is required.";
    } elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $start_date)) {
        $errors['start_date'] = "Start date must be in YYYY-MM-DD format.";
    }

    if ($end_date === '') {
        $errors['end_date'] = "End date is required.";
    } elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $end_date)) {
        $errors['end_date'] = "End date must be in YYYY-MM-DD format.";
    }

    if (empty($errors['start_date']) && empty($errors['end_date'])) {
        if ($end_date < $start_date) {
            $errors['end_date'] = "End date cannot be earlier than start date.";
        }
    }

    // Process new image upload if provided
    if (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
        if ($_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $tmp_name = $_FILES['image']['tmp_name'];
            $file_name = basename($_FILES['image']['name']);
            $ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
            $allowed = ['jpg', 'jpeg', 'png', 'webp', 'gif'];

            if (!in_array($ext, $allowed)) {
                $errors['image'] = "Only JPG, PNG, WEBP, and GIF images are allowed.";
            } else {
                $upload_dir = __DIR__ . '/assets/uploads/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0755, true);
                }
                $new_filename = 'event_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                $destination = $upload_dir . $new_filename;
                if (move_uploaded_file($tmp_name, $destination)) {
                    $image_path = 'assets/uploads/' . $new_filename;
                } else {
                    $errors['image'] = "Failed to upload image.";
                }
            }
        } else {
            $errors['image'] = "Error uploading file. Code: " . $_FILES['image']['error'];
        }
    }

    if (empty($errors)) {
        $update_sql = "UPDATE events 
                       SET title = ?, category = ?, image_path = ?, description = ?, venue = ?, start_date = ?, end_date = ? 
                       WHERE id = ?";
        $update_ps = $conn->prepare($update_sql);
        $update_ps->bind_param("sssssssi", $title, $category, $image_path, $description, $venue, $start_date, $end_date, $id);
        $update_ps->execute();
        $update_ps->close();
        $conn->close();

        header("Location: event_display.php?msg=updated");
        exit;
    }
}

$conn->close();
include_once "navbar.php";
?>

<main class="container py-4">
    <div class="row justify-content-center">
        <div class="col-12 col-md-8 col-lg-7">
            <div class="card shadow-sm border-0">
                <div class="card-body p-4">
                    <h2 class="h4 card-title fw-bold mb-4">Update Event</h2>

                    <?php if (!empty($errors['general'])): ?>
                        <div class="alert alert-danger"><?php echo htmlspecialchars($errors['general']); ?></div>
                    <?php endif; ?>

                    <form id="eventForm" method="post" action="event_update.php?id=<?php echo (int)$id; ?>" enctype="multipart/form-data" novalidate>
                        <input type="hidden" name="token" value="<?php echo htmlspecialchars($_SESSION['token']); ?>">

                        <div class="mb-3">
                            <label for="title" class="form-label">Event Title</label>
                            <input type="text" class="form-control" id="title" name="title" value="<?php echo htmlspecialchars($title); ?>" required>
                            <div id="titleError" class="field-error"><?php echo htmlspecialchars($errors['title'] ?? ''); ?></div>
                        </div>

                        <div class="mb-3">
                            <label for="category" class="form-label">Event Category</label>
                            <select class="form-select" id="category" name="category" required>
                                <option value="General" <?php echo ($category === 'General') ? 'selected' : ''; ?>>General</option>
                                <option value="Technical" <?php echo ($category === 'Technical') ? 'selected' : ''; ?>>Technical</option>
                                <option value="Workshop" <?php echo ($category === 'Workshop') ? 'selected' : ''; ?>>Workshop</option>
                                <option value="Symposium" <?php echo ($category === 'Symposium') ? 'selected' : ''; ?>>Symposium</option>
                                <option value="Hackathon" <?php echo ($category === 'Hackathon') ? 'selected' : ''; ?>>Hackathon</option>
                                <option value="Cultural" <?php echo ($category === 'Cultural') ? 'selected' : ''; ?>>Cultural</option>
                                <option value="Sports" <?php echo ($category === 'Sports') ? 'selected' : ''; ?>>Sports</option>
                                <option value="Seminar" <?php echo ($category === 'Seminar') ? 'selected' : ''; ?>>Seminar</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="image" class="form-label">Event Banner / Poster Image</label>
                            <?php if (!empty($image_path)): ?>
                                <div class="mb-2">
                                    <img src="<?php echo htmlspecialchars($image_path); ?>" alt="Current Event Image" class="rounded border" style="height: 100px; width: 160px; object-fit: cover;">
                                    <span class="text-muted small ms-2 d-block d-sm-inline">Current Image</span>
                                </div>
                            <?php endif; ?>
                            <input type="file" class="form-control" id="image" name="image" accept="image/jpeg,image/png,image/webp,image/gif">
                            <div class="form-text text-muted small">Upload a new image to replace the current one (JPG, PNG, WEBP, GIF).</div>
                            <div id="imageError" class="field-error"><?php echo htmlspecialchars($errors['image'] ?? ''); ?></div>
                        </div>

                        <div class="mb-3">
                            <label for="description" class="form-label">Description</label>
                            <textarea class="form-control" id="description" name="description" rows="4" required><?php echo htmlspecialchars($description); ?></textarea>
                            <div id="descriptionError" class="field-error"><?php echo htmlspecialchars($errors['description'] ?? ''); ?></div>
                        </div>

                        <div class="mb-3">
                            <label for="venue" class="form-label">Venue</label>
                            <input type="text" class="form-control" id="venue" name="venue" value="<?php echo htmlspecialchars($venue); ?>" required>
                            <div id="venueError" class="field-error"><?php echo htmlspecialchars($errors['venue'] ?? ''); ?></div>
                        </div>

                        <div class="row">
                            <div class="col-12 col-md-6 mb-3">
                                <label for="start_date" class="form-label">Start Date</label>
                                <input type="date" class="form-control" id="start_date" name="start_date" value="<?php echo htmlspecialchars($start_date); ?>" required>
                                <div id="startDateError" class="field-error"><?php echo htmlspecialchars($errors['start_date'] ?? ''); ?></div>
                            </div>
                            <div class="col-12 col-md-6 mb-3">
                                <label for="end_date" class="form-label">End Date</label>
                                <input type="date" class="form-control" id="end_date" name="end_date" value="<?php echo htmlspecialchars($end_date); ?>" required>
                                <div id="endDateError" class="field-error"><?php echo htmlspecialchars($errors['end_date'] ?? ''); ?></div>
                            </div>
                        </div>

                        <div class="d-flex justify-content-between mt-3">
                            <a href="event_display.php" class="btn btn-outline-secondary">Cancel</a>
                            <button type="submit" class="btn btn-primary px-4">Update Event</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</main>

<script src="assets/event_validation.js"></script>

<?php include_once "footer.php"; ?>

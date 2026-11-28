<?php
// Event Registration Form Page
require_once "auth_check.php";
require_once "db.php";

// Ensure user is logged in
require_login();

$user_id = (int)$_SESSION['user_id'];
$event_id = isset($_GET['id']) ? (int)$_GET['id'] : (isset($_POST['event_id']) ? (int)$_POST['event_id'] : 0);

if ($event_id <= 0) {
    header("Location: events.php");
    exit;
}

$conn = get_connection();

// Fetch event details
$ps = $conn->prepare("SELECT id, title, category, venue, start_date, end_date, is_deleted FROM events WHERE id = ?");
$ps->bind_param("i", $event_id);
$ps->execute();
$event = $ps->get_result()->fetch_assoc();
$ps->close();

if (!$event || !empty($event['is_deleted'])) {
    $conn->close();
    header("Location: event_details.php?id=" . $event_id);
    exit;
}

// Check if event has ended
$today = date('Y-m-d');
if ($event['end_date'] < $today) {
    $conn->close();
    header("Location: event_details.php?id=" . $event_id . "&msg=ended");
    exit;
}

// Check if already registered
$check_b = $conn->prepare("SELECT id FROM booking WHERE user_id = ? AND event_id = ?");
$check_b->bind_param("ii", $user_id, $event_id);
$check_b->execute();
$already_booked = ($check_b->get_result()->num_rows > 0);
$check_b->close();

if ($already_booked) {
    $conn->close();
    header("Location: event_details.php?id=" . $event_id . "&msg=already");
    exit;
}

// Fetch current user details for default prefill
$u_stmt = $conn->prepare("SELECT name, email FROM user WHERE id = ?");
$u_stmt->bind_param("i", $user_id);
$u_stmt->execute();
$current_user = $u_stmt->get_result()->fetch_assoc();
$u_stmt->close();

$name = $current_user['name'] ?? '';
$email = $current_user['email'] ?? '';
$phone = '';
$gender = '';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submitted_token = $_POST['token'] ?? '';
    if (!verify_csrf_token($submitted_token)) {
        $errors['general'] = "Invalid session token. Please try again.";
    }

    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $gender = trim($_POST['gender'] ?? '');
    $terms = isset($_POST['terms']);

    if ($name === '') {
        $errors['name'] = "Name is required.";
    }

    if ($email === '') {
        $errors['email'] = "Email is required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = "Please enter a valid email address.";
    }

    if ($phone === '') {
        $errors['phone'] = "Phone number is required.";
    }

    if ($gender === '') {
        $errors['gender'] = "Please select your gender.";
    }

    if (!$terms) {
        $errors['terms'] = "You must accept the terms and conditions to register.";
    }

    if (empty($errors)) {
        try {
            $insert_sql = "INSERT INTO booking (user_id, event_id, phone, gender) VALUES (?, ?, ?, ?)";
            $ins_stmt = $conn->prepare($insert_sql);
            $ins_stmt->bind_param("iiss", $user_id, $event_id, $phone, $gender);
            $ins_stmt->execute();
            $ins_stmt->close();
            $conn->close();

            header("Location: event_details.php?id=" . $event_id . "&msg=registered_success");
            exit;
        } catch (mysqli_sql_exception $e) {
            if ($e->getCode() === 1062) {
                $conn->close();
                header("Location: event_details.php?id=" . $event_id . "&msg=already");
                exit;
            } else {
                $errors['general'] = "Registration failed due to a database error. Please try again.";
            }
        }
    }
}

$conn->close();
$page_title = "Register for " . htmlspecialchars($event['title']);
include_once "navbar.php";
?>

<main class="container py-4">
    <div class="row justify-content-center">
        <div class="col-12 col-md-8 col-lg-6">
            <!-- Event Summary Header -->
            <div class="card shadow-sm border-0 mb-4 bg-primary text-white">
                <div class="card-body p-4">
                    <span class="badge bg-light text-primary mb-2"><?php echo htmlspecialchars($event['category'] ?? 'General'); ?></span>
                    <h1 class="h4 fw-bold mb-2"><?php echo htmlspecialchars($event['title']); ?></h1>
                    <p class="mb-1"><strong>Venue:</strong> <?php echo htmlspecialchars($event['venue']); ?></p>
                    <p class="mb-0">
                        <strong>Dates:</strong> 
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

            <!-- Registration Form Card -->
            <div class="card shadow-sm border-0">
                <div class="card-body p-4">
                    <h2 class="h4 fw-bold mb-3">Participant Registration Form</h2>
                    <p class="text-muted small mb-4">Please fill in your details below to confirm your registration for this event.</p>

                    <?php if (!empty($errors['general'])): ?>
                        <div class="alert alert-danger"><?php echo htmlspecialchars($errors['general']); ?></div>
                    <?php endif; ?>

                    <form id="regEventForm" method="post" action="event_register.php?id=<?php echo (int)$event_id; ?>" novalidate>
                        <input type="hidden" name="event_id" value="<?php echo (int)$event_id; ?>">
                        <input type="hidden" name="token" value="<?php echo htmlspecialchars($_SESSION['token']); ?>">

                        <!-- Name -->
                        <div class="mb-3">
                            <label for="name" class="form-label">Full Name</label>
                            <input type="text" class="form-control" id="name" name="name" value="<?php echo htmlspecialchars($name); ?>" required>
                            <div id="nameError" class="field-error"><?php echo htmlspecialchars($errors['name'] ?? ''); ?></div>
                        </div>

                        <!-- Email -->
                        <div class="mb-3">
                            <label for="email" class="form-label">Email Address</label>
                            <input type="email" class="form-control" id="email" name="email" value="<?php echo htmlspecialchars($email); ?>" required>
                            <div id="emailError" class="field-error"><?php echo htmlspecialchars($errors['email'] ?? ''); ?></div>
                        </div>

                        <!-- Phone -->
                        <div class="mb-3">
                            <label for="phone" class="form-label">Phone Number</label>
                            <input type="tel" class="form-control" id="phone" name="phone" placeholder="e.g. +1 (555) 019-2834" value="<?php echo htmlspecialchars($phone); ?>" required>
                            <div id="phoneError" class="field-error"><?php echo htmlspecialchars($errors['phone'] ?? ''); ?></div>
                        </div>

                        <!-- Gender -->
                        <div class="mb-3">
                            <label for="gender" class="form-label">Gender</label>
                            <select class="form-select" id="gender" name="gender" required>
                                <option value="" disabled <?php echo ($gender === '') ? 'selected' : ''; ?>>Select Gender</option>
                                <option value="Male" <?php echo ($gender === 'Male') ? 'selected' : ''; ?>>Male</option>
                                <option value="Female" <?php echo ($gender === 'Female') ? 'selected' : ''; ?>>Female</option>
                                <option value="Other" <?php echo ($gender === 'Other') ? 'selected' : ''; ?>>Other</option>
                                <option value="Prefer not to say" <?php echo ($gender === 'Prefer not to say') ? 'selected' : ''; ?>>Prefer not to say</option>
                            </select>
                            <div id="genderError" class="field-error"><?php echo htmlspecialchars($errors['gender'] ?? ''); ?></div>
                        </div>

                        <!-- Terms and Conditions Checkbox -->
                        <div class="form-check mb-4">
                            <input class="form-check-input" type="checkbox" id="terms" name="terms" value="1" required>
                            <label class="form-check-label small" for="terms">
                                I accept the terms and conditions and confirm that the details provided are accurate.
                            </label>
                            <div id="termsError" class="field-error"><?php echo htmlspecialchars($errors['terms'] ?? ''); ?></div>
                        </div>

                        <div class="d-flex justify-content-between align-items-center">
                            <a href="event_details.php?id=<?php echo (int)$event_id; ?>" class="btn btn-outline-secondary">Cancel</a>
                            <button type="submit" class="btn btn-primary px-4 py-2">Register</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</main>

<script src="assets/event_register_validation.js"></script>

<?php include_once "footer.php"; ?>

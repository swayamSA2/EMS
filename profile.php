<?php
// User profile page
require_once "auth_check.php";
require_once "db.php";

// Require login
require_login();

$user_id = $_SESSION['user_id'];
$page_title = "My Profile - Event Management System";
$errors = [];
$success_msg = "";
$pwd_errors = [];
$pwd_success_msg = "";

$conn = get_connection();

// AJAX endpoint to verify current password in real time
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax_check_password'])) {
    header('Content-Type: application/json');
    $submitted_token = $_POST['token'] ?? '';
    if (!verify_csrf_token($submitted_token)) {
        echo json_encode(['valid' => false, 'message' => 'Invalid session token.']);
        exit;
    }

    $current_password = $_POST['current_password'] ?? '';
    if ($current_password === '') {
        echo json_encode(['valid' => false, 'message' => 'Current password is required.']);
        exit;
    }

    $pwd_check = $conn->prepare("SELECT password_hash FROM user WHERE id = ?");
    $pwd_check->bind_param("i", $user_id);
    $pwd_check->execute();
    $user_rec = $pwd_check->get_result()->fetch_assoc();
    $pwd_check->close();

    $is_valid_pwd = false;
    if ($user_rec) {
        $is_valid_pwd = password_verify($current_password, $user_rec['password_hash'])
                        || ($current_password === $user_rec['password_hash'])
                        || (md5($current_password) === $user_rec['password_hash']);
    }

    if ($is_valid_pwd) {
        echo json_encode(['valid' => true, 'message' => '']);
    } else {
        echo json_encode(['valid' => false, 'message' => 'Current password is incorrect.']);
    }
    exit;
}

// Handle form submission before HTML output
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submitted_token = $_POST['token'] ?? '';
    if (!verify_csrf_token($submitted_token)) {
        $errors['general'] = "Invalid session token. Please try again.";
        $pwd_errors['general'] = "Invalid session token. Please try again.";
    } else {
        $action = $_POST['action'] ?? '';

        if ($action === 'update_password' || isset($_POST['update_password_btn'])) {
            $current_password = $_POST['current_password'] ?? '';
            $new_password = $_POST['new_password'] ?? '';
            $confirm_password = $_POST['confirm_password'] ?? '';

            // Current password validation
            if ($current_password === '') {
                $pwd_errors['current_password'] = "Current password is required.";
            } else {
                $pwd_check = $conn->prepare("SELECT password_hash FROM user WHERE id = ?");
                $pwd_check->bind_param("i", $user_id);
                $pwd_check->execute();
                $user_rec = $pwd_check->get_result()->fetch_assoc();
                $pwd_check->close();

                $is_valid_pwd = false;
                if ($user_rec) {
                    $is_valid_pwd = password_verify($current_password, $user_rec['password_hash'])
                                    || ($current_password === $user_rec['password_hash'])
                                    || (md5($current_password) === $user_rec['password_hash']);
                }

                if (!$is_valid_pwd) {
                    $pwd_errors['current_password'] = "Current password is incorrect.";
                }
            }

            // New password validation
            if ($new_password === '') {
                $pwd_errors['new_password'] = "New password is required.";
            } else {
                $len = strlen($new_password);
                if ($len < 6 || $len > 16) {
                    $pwd_errors['new_password'] = "Password must be 6 to 16 characters in length.";
                } elseif (!preg_match('/[a-z]/', $new_password)) {
                    $pwd_errors['new_password'] = "Password must include at least one lowercase letter.";
                } elseif (!preg_match('/[A-Z]/', $new_password)) {
                    $pwd_errors['new_password'] = "Password must include at least one uppercase letter.";
                } elseif (!preg_match('/[0-9]/', $new_password)) {
                    $pwd_errors['new_password'] = "Password must include at least one digit.";
                } elseif (!preg_match('/[!@#$%^&*]/', $new_password)) {
                    $pwd_errors['new_password'] = "Password must include at least one special character (!@#$%^&*).";
                }
            }

            // Confirm password validation
            if ($confirm_password === '') {
                $pwd_errors['confirm_password'] = "Please confirm your new password.";
            } elseif ($new_password !== $confirm_password) {
                $pwd_errors['confirm_password'] = "Passwords do not match.";
            }

            if (empty($pwd_errors)) {
                $new_hash = password_hash($new_password, PASSWORD_DEFAULT);
                $update_pwd = $conn->prepare("UPDATE user SET password_hash = ? WHERE id = ?");
                $update_pwd->bind_param("si", $new_hash, $user_id);
                $update_pwd->execute();
                $update_pwd->close();

                $pwd_success_msg = "Password updated successfully.";
            }
        } else {
            $name = trim($_POST['name'] ?? '');
            $email = trim($_POST['email'] ?? '');

            // Validation checks matching registration
            if ($name === '') {
                $errors['name'] = "Name is required.";
            }

            if ($email === '') {
                $errors['email'] = "Email is required.";
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors['email'] = "Please enter a valid email address.";
            }

            if (empty($errors)) {
                // Check if email is already taken by someone else
                $email_check = $conn->prepare("SELECT id FROM user WHERE email = ? AND id != ?");
                $email_check->bind_param("si", $email, $user_id);
                $email_check->execute();
                $email_check->store_result();

                if ($email_check->num_rows > 0) {
                    $errors['email'] = "This email is already in use by another account.";
                } else {
                    // Update name and email for this session user ID
                    $update_stmt = $conn->prepare("UPDATE user SET name = ?, email = ? WHERE id = ?");
                    $update_stmt->bind_param("ssi", $name, $email, $user_id);
                    $update_stmt->execute();
                    $update_stmt->close();

                    $_SESSION['name'] = $name;
                    $success_msg = "Profile updated.";
                }
                $email_check->close();
            }
        }
    }
}

// Fetch current user details
$ps = $conn->prepare("SELECT name, email FROM user WHERE id = ?");
$ps->bind_param("i", $user_id);
$ps->execute();
$current_user = $ps->get_result()->fetch_assoc();
$conn->close();

$name_value = $name ?? $current_user['name'];
$email_value = $email ?? $current_user['email'];
$show_password = (isset($action) && $action === 'update_password') || isset($_POST['update_password_btn']) || !empty($pwd_errors) || !empty($pwd_success_msg);

include_once "navbar.php";
?>

<main class="container py-4">
    <div class="row justify-content-center">
        <div class="col-12 col-md-6 col-lg-5">
            <div class="card shadow-sm border-0">
                <div class="card-body p-4">
                    <!-- Profile Update Section -->
                    <div id="profileSection" style="<?php echo $show_password ? 'display: none;' : ''; ?>">
                        <h2 class="h4 card-title text-center mb-4 fw-bold">Update Profile</h2>

                        <?php if (!empty($success_msg)): ?>
                            <div class="alert alert-success"><?php echo htmlspecialchars($success_msg); ?></div>
                        <?php endif; ?>

                        <?php if (!empty($errors['general'])): ?>
                            <div class="alert alert-danger"><?php echo htmlspecialchars($errors['general']); ?></div>
                        <?php endif; ?>

                        <form id="profileForm" method="post" action="profile.php" novalidate>
                            <input type="hidden" name="token" value="<?php echo htmlspecialchars($_SESSION['token']); ?>">
                            <input type="hidden" name="action" value="update_profile">

                            <div class="mb-3">
                                <label for="name" class="form-label">Full Name</label>
                                <input type="text" class="form-control" id="name" name="name" value="<?php echo htmlspecialchars($name_value); ?>" required>
                                <div id="nameError" class="field-error"><?php echo htmlspecialchars($errors['name'] ?? ''); ?></div>
                            </div>

                            <div class="mb-3">
                                <label for="email" class="form-label">Email Address</label>
                                <input type="email" class="form-control" id="email" name="email" value="<?php echo htmlspecialchars($email_value); ?>" required>
                                <div id="emailError" class="field-error"><?php echo htmlspecialchars($errors['email'] ?? ''); ?></div>
                            </div>

                            <div class="mb-3">
                                <button type="button" id="showPasswordBtn" onclick="document.getElementById('profileSection').style.display='none'; document.getElementById('passwordSection').style.display='block';" class="btn btn-outline-secondary w-100 py-2">Change Password</button>
                            </div>

                            <button type="submit" class="btn btn-primary w-100 py-2">Update Profile</button>
                        </form>
                    </div>

                    <!-- Password Update Section -->
                    <div id="passwordSection" style="<?php echo $show_password ? '' : 'display: none;'; ?>">
                        <h2 class="h4 card-title text-center mb-4 fw-bold">Update Password</h2>

                        <?php if (!empty($pwd_success_msg)): ?>
                            <div class="alert alert-success"><?php echo htmlspecialchars($pwd_success_msg); ?></div>
                        <?php endif; ?>

                        <?php if (!empty($pwd_errors['general'])): ?>
                            <div class="alert alert-danger"><?php echo htmlspecialchars($pwd_errors['general']); ?></div>
                        <?php endif; ?>

                        <form id="passwordForm" method="post" action="profile.php" novalidate>
                            <input type="hidden" name="token" value="<?php echo htmlspecialchars($_SESSION['token']); ?>">
                            <input type="hidden" name="action" value="update_password">

                            <div class="mb-3">
                                <label for="current_password" class="form-label">Current Password</label>
                                <input type="password" class="form-control" id="current_password" name="current_password" required>
                                <div id="currentPasswordError" class="field-error"><?php echo htmlspecialchars($pwd_errors['current_password'] ?? ''); ?></div>
                            </div>

                            <div class="mb-3">
                                <label for="new_password" class="form-label">New Password</label>
                                <input type="password" class="form-control" id="new_password" name="new_password" required>
                                <div class="form-text text-muted small">6–16 characters, with lowercase, uppercase, digit, and symbol (!@#$%^&*).</div>
                                <div id="newPasswordError" class="field-error"><?php echo htmlspecialchars($pwd_errors['new_password'] ?? ''); ?></div>
                            </div>

                            <div class="mb-3">
                                <label for="confirm_password" class="form-label">Confirm New Password</label>
                                <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                                <div id="confirmPasswordError" class="field-error"><?php echo htmlspecialchars($pwd_errors['confirm_password'] ?? ''); ?></div>
                            </div>

                            <button type="submit" name="update_password_btn" class="btn btn-primary w-100 py-2 mb-2">Update Password</button>
                            <button type="button" id="cancelPasswordBtn" onclick="document.getElementById('passwordSection').style.display='none'; document.getElementById('profileSection').style.display='block';" class="btn btn-outline-secondary w-100 py-2">Back to Profile</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<script>
document.addEventListener("DOMContentLoaded", function() {
    var showBtn = document.getElementById("showPasswordBtn");
    var cancelBtn = document.getElementById("cancelPasswordBtn");
    var profSec = document.getElementById("profileSection");
    var passSec = document.getElementById("passwordSection");

    if (showBtn) {
        showBtn.onclick = function() {
            if (profSec) profSec.style.display = "none";
            if (passSec) passSec.style.display = "block";
        };
    }
    if (cancelBtn) {
        cancelBtn.onclick = function() {
            if (passSec) passSec.style.display = "none";
            if (profSec) profSec.style.display = "block";
        };
    }
});
</script>

<script src="assets/profile_validation.js?v=<?php echo time(); ?>"></script>

<?php include_once "footer.php"; ?>

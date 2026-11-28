<?php
// User registration page
require_once "auth_check.php";
require_once "db.php";

// Redirect if already logged in
if (!empty($_SESSION['user_id'])) {
    if (($_SESSION['role'] ?? 'guest') === 'admin') {
        header("Location: admin_dashboard.php");
    } else {
        header("Location: events.php");
    }
    exit;
}

$page_title = "Register - Event Management System";
$name = "";
$email = "";
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submitted_token = $_POST['token'] ?? '';
    if (!verify_csrf_token($submitted_token)) {
        $errors['general'] = "Invalid session token. Please try again.";
    }

    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    // Name validation
    if ($name === '') {
        $errors['name'] = "Name is required.";
    }

    // Email validation
    if ($email === '') {
        $errors['email'] = "Email is required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = "Please enter a valid email address.";
    }

    // Password validation: 6-16 chars, 1 lowercase, 1 uppercase, 1 digit, 1 special (!@#$%^&*)
    if ($password === '') {
        $errors['password'] = "Password is required.";
    } else {
        $len = strlen($password);
        if ($len < 6 || $len > 16) {
            $errors['password'] = "Password must be 6 to 16 characters in length.";
        } elseif (!preg_match('/[a-z]/', $password)) {
            $errors['password'] = "Password must include at least one lowercase letter.";
        } elseif (!preg_match('/[A-Z]/', $password)) {
            $errors['password'] = "Password must include at least one uppercase letter.";
        } elseif (!preg_match('/[0-9]/', $password)) {
            $errors['password'] = "Password must include at least one digit.";
        } elseif (!preg_match('/[!@#$%^&*]/', $password)) {
            $errors['password'] = "Password must include at least one special character (!@#$%^&*).";
        }
    }

    // Confirm password validation
    if ($confirm_password === '') {
        $errors['confirm_password'] = "Please confirm your password.";
    } elseif ($password !== $confirm_password) {
        $errors['confirm_password'] = "Passwords do not match.";
    }

    // If validations pass, check email uniqueness and insert
    if (empty($errors)) {
        $conn = get_connection();
        
        // Check duplicate email
        $check_stmt = $conn->prepare("SELECT id FROM user WHERE email = ?");
        $check_stmt->bind_param("s", $email);
        $check_stmt->execute();
        $check_stmt->store_result();
        
        if ($check_stmt->num_rows > 0) {
            $errors['email'] = "This email is already registered. Please log in or use another email.";
            $check_stmt->close();
            $conn->close();
        } else {
            $check_stmt->close();
            
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            $role = 'user'; // Hardcoded role; never accept role from form

            try {
                $insert_stmt = $conn->prepare("INSERT INTO user (name, email, password_hash, role) VALUES (?, ?, ?, ?)");
                $insert_stmt->bind_param("ssss", $name, $email, $password_hash, $role);
                $insert_stmt->execute();
                $insert_stmt->close();
                $conn->close();

                // Redirect to login with success message
                header("Location: login.php?registered=1");
                exit;
            } catch (mysqli_sql_exception $e) {
                if ($e->getCode() === 1062) {
                    $errors['email'] = "This email is already registered.";
                } else {
                    $errors['general'] = "Registration failed due to a database error. Please try again.";
                }
                $conn->close();
            }
        }
    }
}

include_once "navbar.php";
?>

<main class="container py-4">
    <div class="row justify-content-center">
        <div class="col-12 col-md-6 col-lg-5">
            <div class="card shadow-sm border-0">
                <div class="card-body p-4">
                    <h2 class="h4 card-title text-center mb-4 fw-bold">Create an Account</h2>

                    <?php if (!empty($errors['general'])): ?>
                        <div class="alert alert-danger"><?php echo htmlspecialchars($errors['general']); ?></div>
                    <?php endif; ?>

                    <form id="regForm" method="post" action="reg.php" novalidate>
                        <input type="hidden" name="token" value="<?php echo htmlspecialchars($_SESSION['token']); ?>">

                        <div class="mb-3">
                            <label for="name" class="form-label">Full Name</label>
                            <input type="text" class="form-control" id="name" name="name" value="<?php echo htmlspecialchars($name); ?>" required>
                            <div id="nameError" class="field-error"><?php echo htmlspecialchars($errors['name'] ?? ''); ?></div>
                        </div>

                        <div class="mb-3">
                            <label for="email" class="form-label">Email Address</label>
                            <input type="email" class="form-control" id="email" name="email" value="<?php echo htmlspecialchars($email); ?>" required>
                            <div id="emailError" class="field-error"><?php echo htmlspecialchars($errors['email'] ?? ''); ?></div>
                        </div>

                        <div class="mb-3">
                            <label for="password" class="form-label">Password</label>
                            <input type="password" class="form-control" id="password" name="password" required>
                            <div class="form-text text-muted small">6–16 characters, with lowercase, uppercase, digit, and symbol (!@#$%^&*).</div>
                            <div id="passwordError" class="field-error"><?php echo htmlspecialchars($errors['password'] ?? ''); ?></div>
                        </div>

                        <div class="mb-3">
                            <label for="confirm_password" class="form-label">Confirm Password</label>
                            <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                            <div id="confirmPasswordError" class="field-error"><?php echo htmlspecialchars($errors['confirm_password'] ?? ''); ?></div>
                        </div>

                        <button type="submit" class="btn btn-primary w-100 py-2">Register</button>
                    </form>

                    <div class="text-center mt-3">
                        <span class="text-muted">Already have an account?</span> 
                        <a href="login.php" class="text-decoration-none">Login here</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<script src="assets/reg_validation.js"></script>

<?php include_once "footer.php"; ?>

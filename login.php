<?php
// Login page
require_once "auth_check.php";
require_once "db.php";

// Redirect if already authenticated
if (!empty($_SESSION['user_id'])) {
    if (($_SESSION['role'] ?? 'guest') === 'admin') {
        header("Location: admin_dashboard.php");
    } else {
        header("Location: events.php");
    }
    exit;
}

$page_title = "Login - Event Management System";
$email = "";
$error = "";
$success_msg = "";

if (isset($_GET['registered']) && $_GET['registered'] === '1') {
    $success_msg = "Registration successful. Please log in with your email and password.";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submitted_token = $_POST['token'] ?? '';
    if (!verify_csrf_token($submitted_token)) {
        $error = "Invalid session token. Please try again.";
    } else {
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($email === '' || $password === '') {
            $error = "Invalid email or password.";
        } else {
            $conn = get_connection();
            $ps = $conn->prepare("SELECT id, name, email, password_hash, role FROM user WHERE email = ?");
            $ps->bind_param("s", $email);
            $ps->execute();
            $result = $ps->get_result();

            if ($user = $result->fetch_assoc()) {
                if (password_verify($password, $user['password_hash'])) {
                    // Valid credentials: start authenticated session
                    session_regenerate_id(true);
                    $_SESSION['user_id'] = (int)$user['id'];
                    $_SESSION['role'] = $user['role'];
                    $_SESSION['name'] = $user['name'];

                    $conn->close();

                    // Redirect directly to the appropriate dashboard
                    if ($user['role'] === 'admin') {
                        header("Location: admin_dashboard.php");
                    } else {
                        header("Location: events.php");
                    }
                    exit;
                } else {
                    $error = "Invalid email or password.";
                }
            } else {
                $error = "Invalid email or password.";
            }
            $conn->close();
        }
    }
}

include_once "navbar.php";
?>

<main class="container py-4">
    <div class="row justify-content-center">
        <div class="col-12 col-md-6 col-lg-4">
            <div class="card shadow-sm border-0">
                <div class="card-body p-4">
                    <h2 class="h4 card-title text-center mb-4 fw-bold">Sign In</h2>

                    <?php if (!empty($success_msg)): ?>
                        <div class="alert alert-success"><?php echo htmlspecialchars($success_msg); ?></div>
                    <?php endif; ?>

                    <?php if (!empty($error)): ?>
                        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                    <?php endif; ?>

                    <form method="post" action="login.php">
                        <input type="hidden" name="token" value="<?php echo htmlspecialchars($_SESSION['token']); ?>">

                        <div class="mb-3">
                            <label for="email" class="form-label">Email Address</label>
                            <input type="email" class="form-control" id="email" name="email" value="<?php echo htmlspecialchars($email); ?>" required autofocus>
                        </div>

                        <div class="mb-3">
                            <label for="password" class="form-label">Password</label>
                            <input type="password" class="form-control" id="password" name="password" required>
                        </div>

                        <button type="submit" class="btn btn-primary w-100 py-2">Log In</button>
                    </form>

                    <div class="text-center mt-3">
                        <span class="text-muted">Don't have an account?</span> 
                        <a href="reg.php" class="text-decoration-none">Register here</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<?php include_once "footer.php"; ?>

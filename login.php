<?php
require __DIR__ . '/config.php';

if (is_logged()) {
    header('Location: ' . BASE_URL . '/index.php');
    exit;
}

$pageTitle = 'Login';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        set_flash('danger', 'Email and password are required.');
    } else {
        $stmt = $db->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);

            $_SESSION['user_id'] = $user['id'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['name'] = $user['name'];
            $_SESSION['grade'] = $user['grade'];

            if ($user['role'] === 'admin') {
                header('Location: ' . BASE_URL . '/admin/dashboard.php');
            } else {
                header('Location: ' . BASE_URL . '/student/dashboard.php');
            }
            exit;
        } else {
            set_flash('danger', 'Invalid email or password.');
        }
    }
}

include __DIR__ . '/partials/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">
        <div class="quiz-card p-4">
            <h3 class="fw-bold mb-3 text-center">Login</h3>

            <form method="post">
                <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">

                <div class="mb-3">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-control" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Password</label>
                    <input type="password" name="password" class="form-control" required>
                </div>

                <button type="submit" class="btn btn-primary w-100">Login</button>
            </form>

            <p class="text-center mt-3 mb-0">
                New student?
                <a href="<?= BASE_URL ?>/register.php">Register here</a>
            </p>
        </div>
    </div>
</div>

<?php include __DIR__ . '/partials/footer.php'; ?>
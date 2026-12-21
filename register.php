<?php
require __DIR__ . '/config.php';

if (is_logged()) {
    header('Location: ' . BASE_URL . '/index.php');
    exit;
}

$pageTitle = 'Student Registration';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $grade = (int)($_POST['grade'] ?? 0);

    if ($name === '' || $email === '' || $password === '') {
        set_flash('danger', 'All fields are required.');
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        set_flash('danger', 'Please enter a valid email address.');
    } elseif (strlen($password) < 6) {
        set_flash('danger', 'Password must be at least 6 characters.');
    } elseif ($grade < 1 || $grade > 12) {
        set_flash('danger', 'Please select a valid grade.');
    } else {
        $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);

        if ($stmt->fetch()) {
            set_flash('danger', 'Email is already registered.');
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);

            $stmt = $db->prepare("
                INSERT INTO users (name, email, password, role, grade)
                VALUES (?, ?, ?, 'student', ?)
            ");
            $stmt->execute([$name, $email, $hash, $grade]);

            set_flash('success', 'Registration successful. Please login.');
            header('Location: ' . BASE_URL . '/login.php');
            exit;
        }
    }
}

include __DIR__ . '/partials/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">
        <div class="quiz-card p-4">
            <h3 class="fw-bold mb-3 text-center">Student Registration</h3>

            <form method="post">
                <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">

                <div class="mb-3">
                    <label class="form-label">Full Name</label>
                    <input type="text" name="name" class="form-control" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-control" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Password</label>
                    <input type="password" name="password" class="form-control" minlength="6" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Grade</label>
                    <select name="grade" class="form-select" required>
                        <option value="">Select Grade</option>
                        <?php for ($g = 1; $g <= 12; $g++): ?>
                            <option value="<?= $g ?>">Grade <?= $g ?></option>
                        <?php endfor; ?>
                    </select>
                </div>

                <button type="submit" class="btn btn-primary w-100">Register</button>
            </form>

            <p class="text-center mt-3 mb-0">
                Already registered?
                <a href="<?= BASE_URL ?>/login.php">Login here</a>
            </p>
        </div>
    </div>
</div>

<?php include __DIR__ . '/partials/footer.php'; ?>
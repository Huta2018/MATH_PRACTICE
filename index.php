<?php
require __DIR__ . '/config.php';

if (is_logged()) {
    if (($_SESSION['role'] ?? '') === 'admin') {
        header('Location: ' . BASE_URL . '/admin/dashboard.php');
    } else {
        header('Location: ' . BASE_URL . '/student/dashboard.php');
    }
    exit;
}

$pageTitle = 'Home';
include __DIR__ . '/partials/header.php';
?>

<div class="hero-card text-center">
    <h1 class="fw-bold mb-3">Online Quiz & Exam System</h1>
    <p class="text-muted mb-4">
        Register as a student, take subject-wise exams for your grade,
        and view your results instantly.
    </p>

    <a href="<?= BASE_URL ?>/register.php" class="btn btn-primary btn-lg me-2">
        Register as Student
    </a>
    <a href="<?= BASE_URL ?>/login.php" class="btn btn-outline-primary btn-lg">
        Login
    </a>
</div>

<?php include __DIR__ . '/partials/footer.php'; ?>
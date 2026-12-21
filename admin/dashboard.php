<?php
require __DIR__ . '/../config.php';
require_admin();

$pageTitle = 'Admin Dashboard';
include __DIR__ . '/../partials/header.php';

$studentCount = (int)$db->query("SELECT COUNT(*) FROM users WHERE role = 'student'")->fetchColumn();
$subjectCount = (int)$db->query("SELECT COUNT(*) FROM subjects")->fetchColumn();
$questionCount = (int)$db->query("SELECT COUNT(*) FROM questions")->fetchColumn();
$resultCount = (int)$db->query("SELECT COUNT(*) FROM results")->fetchColumn();

$recentResults = $db->query("
    SELECT r.id, r.score, r.total, r.created_at,
           u.name AS student_name, s.name AS subject_name
    FROM results r
    JOIN users u ON u.id = r.user_id
    JOIN subjects s ON s.id = r.subject_id
    ORDER BY r.created_at DESC
    LIMIT 8
")->fetchAll();
?>

<h2 class="fw-bold mb-4">Admin Dashboard</h2>

<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="quiz-card p-4 text-center">
            <h3 class="fw-bold mb-1"><?= $studentCount ?></h3>
            <p class="text-muted mb-0">Registered Students</p>
        </div>
    </div>
    <div class="col-md-3">
        <div class="quiz-card p-4 text-center">
            <h3 class="fw-bold mb-1"><?= $subjectCount ?></h3>
            <p class="text-muted mb-0">Subjects</p>
        </div>
    </div>
    <div class="col-md-3">
        <div class="quiz-card p-4 text-center">
            <h3 class="fw-bold mb-1"><?= $questionCount ?></h3>
            <p class="text-muted mb-0">Questions</p>
        </div>
    </div>
    <div class="col-md-3">
        <div class="quiz-card p-4 text-center">
            <h3 class="fw-bold mb-1"><?= $resultCount ?></h3>
            <p class="text-muted mb-0">Exam Attempts</p>
        </div>
    </div>
</div>

<div class="quiz-card p-4 mb-4">
    <h4 class="fw-bold mb-3">Quick Actions</h4>
    <a href="<?= BASE_URL ?>/admin/subjects.php" class="btn btn-primary me-2">Add Subject</a>
    <a href="<?= BASE_URL ?>/admin/questions.php" class="btn btn-success me-2">Add Question</a>
    <a href="<?= BASE_URL ?>/admin/results.php" class="btn btn-outline-primary">View All Results</a>
</div>

<div class="quiz-card p-4">
    <h4 class="fw-bold mb-3">Recent Student Results</h4>

    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    <th>Student</th>
                    <th>Subject</th>
                    <th>Score</th>
                    <th>Date</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$recentResults): ?>
                    <tr>
                        <td colspan="5" class="text-center text-muted">No results yet.</td>
                    </tr>
                <?php endif; ?>

                <?php foreach ($recentResults as $result): ?>
                    <tr>
                        <td><?= h($result['student_name']) ?></td>
                        <td><?= h($result['subject_name']) ?></td>
                        <td><?= (int)$result['score'] ?> / <?= (int)$result['total'] ?></td>
                        <td><?= h($result['created_at']) ?></td>
                        <td>
                            <a href="<?= BASE_URL ?>/student/result.php?id=<?= (int)$result['id'] ?>"
                               class="btn btn-outline-primary btn-sm">
                                View
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/../partials/footer.php'; ?>
<?php
require __DIR__ . '/../config.php';
require_student();

$pageTitle = 'Student Dashboard';
include __DIR__ . '/../partials/header.php';

$studentId = (int)$_SESSION['user_id'];
$grade = (int)$_SESSION['grade'];

$stmt = $db->prepare("
    SELECT s.id, s.name, COUNT(q.id) AS total_questions
    FROM subjects s
    LEFT JOIN questions q ON q.subject_id = s.id AND q.grade = ?
    GROUP BY s.id, s.name
    ORDER BY s.name
");
$stmt->execute([$grade]);
$subjects = $stmt->fetchAll();

$stmt = $db->prepare("
    SELECT r.id, r.score, r.total, r.created_at, s.name AS subject_name
    FROM results r
    JOIN subjects s ON s.id = r.subject_id
    WHERE r.user_id = ?
    ORDER BY r.created_at DESC
    LIMIT 5
");
$stmt->execute([$studentId]);
$recentResults = $stmt->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="fw-bold mb-1">Student Dashboard</h2>
        <p class="text-muted mb-0">
            Welcome, <?= h($_SESSION['name']) ?> — Grade <?= h($grade) ?>
        </p>
    </div>
</div>

<div class="quiz-card p-4 mb-4">
    <h4 class="fw-bold mb-3">Available Subjects</h4>

    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    <th>Subject</th>
                    <th>Questions for Your Grade</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$subjects): ?>
                    <tr>
                        <td colspan="3" class="text-center text-muted">No subjects available.</td>
                    </tr>
                <?php endif; ?>

                <?php foreach ($subjects as $subject): ?>
                    <tr>
                        <td class="fw-semibold"><?= h($subject['name']) ?></td>
                        <td><?= (int)$subject['total_questions'] ?></td>
                        <td>
                            <?php if ((int)$subject['total_questions'] > 0): ?>
                                <a href="<?= BASE_URL ?>/student/exam.php?subject_id=<?= (int)$subject['id'] ?>"
                                   class="btn btn-primary btn-sm">
                                    Start Exam
                                </a>
                            <?php else: ?>
                                <button class="btn btn-secondary btn-sm" disabled>No Questions</button>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="quiz-card p-4">
    <h4 class="fw-bold mb-3">Recent Results</h4>

    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    <th>Subject</th>
                    <th>Score</th>
                    <th>Date</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$recentResults): ?>
                    <tr>
                        <td colspan="4" class="text-center text-muted">No exam attempts yet.</td>
                    </tr>
                <?php endif; ?>

                <?php foreach ($recentResults as $result): ?>
                    <tr>
                        <td><?= h($result['subject_name']) ?></td>
                        <td><?= (int)$result['score'] ?> / <?= (int)$result['total'] ?></td>
                        <td><?= h($result['created_at']) ?></td>
                        <td>
                            <a href="<?= BASE_URL ?>/student/result.php?id=<?= (int)$result['id'] ?>"
                               class="btn btn-outline-primary btn-sm">
                                View Result
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/../partials/footer.php'; ?>
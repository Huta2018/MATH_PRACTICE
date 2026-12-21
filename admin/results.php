<?php
require __DIR__ . '/../config.php';
require_admin();

$pageTitle = 'All Student Results';
include __DIR__ . '/../partials/header.php';

$results = $db->query("
    SELECT r.*, u.name AS student_name, u.email, s.name AS subject_name
    FROM results r
    JOIN users u ON u.id = r.user_id
    JOIN subjects s ON s.id = r.subject_id
    ORDER BY r.created_at DESC
")->fetchAll();
?>

<h2 class="fw-bold mb-4">All Student Results</h2>

<div class="quiz-card p-4">
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Student</th>
                    <th>Email</th>
                    <th>Subject</th>
                    <th>Grade</th>
                    <th>Score</th>
                    <th>Date</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$results): ?>
                    <tr>
                        <td colspan="8" class="text-center text-muted">No results found.</td>
                    </tr>
                <?php endif; ?>

                <?php foreach ($results as $result): ?>
                    <tr>
                        <td><?= (int)$result['id'] ?></td>
                        <td class="fw-semibold"><?= h($result['student_name']) ?></td>
                        <td><?= h($result['email']) ?></td>
                        <td><?= h($result['subject_name']) ?></td>
                        <td><?= (int)$result['grade'] ?></td>
                        <td>
                            <?= (int)$result['score'] ?> / <?= (int)$result['total'] ?>
                        </td>
                        <td><?= h($result['created_at']) ?></td>
                        <td>
                            <a href="<?= BASE_URL ?>/student/result.php?id=<?= (int)$result['id'] ?>"
                               class="btn btn-outline-primary btn-sm">
                                View Details
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/../partials/footer.php'; ?>
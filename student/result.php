<?php
require __DIR__ . '/../config.php';
require_login();

$resultId = (int)($_GET['id'] ?? 0);

$stmt = $db->prepare("
    SELECT r.*, u.name AS student_name, u.email, s.name AS subject_name
    FROM results r
    JOIN users u ON u.id = r.user_id
    JOIN subjects s ON s.id = r.subject_id
    WHERE r.id = ?
");
$stmt->execute([$resultId]);
$result = $stmt->fetch();

if (!$result) {
    set_flash('danger', 'Result not found.');
    header('Location: ' . BASE_URL . '/index.php');
    exit;
}

if (
    ($_SESSION['role'] ?? '') === 'student' &&
    (int)$result['user_id'] !== (int)$_SESSION['user_id']
) {
    set_flash('danger', 'You are not allowed to view this result.');
    header('Location: ' . BASE_URL . '/student/dashboard.php');
    exit;
}

$stmt = $db->prepare("
    SELECT ra.*, q.question_text, q.option_a, q.option_b, q.option_c, q.option_d,
           q.correct_option, q.difficulty
    FROM result_answers ra
    JOIN questions q ON q.id = ra.question_id
    WHERE ra.result_id = ?
    ORDER BY ra.id
");
$stmt->execute([$resultId]);
$answers = $stmt->fetchAll();

$percentage = $result['total'] > 0
    ? round(($result['score'] / $result['total']) * 100)
    : 0;

$pageTitle = 'Exam Result';
include __DIR__ . '/../partials/header.php';
?>

<div class="quiz-card p-4 mb-4">
    <div class="d-flex justify-content-between align-items-start flex-wrap gap-3">
        <div>
            <h2 class="fw-bold mb-1">Exam Result</h2>
            <p class="text-muted mb-0">
                <?= h($result['student_name']) ?> — <?= h($result['subject_name']) ?> — Grade <?= h($result['grade']) ?>
            </p>
        </div>

        <div class="text-end">
            <h1 class="fw-bold text-primary mb-0">
                <?= (int)$result['score'] ?> / <?= (int)$result['total'] ?>
            </h1>
            <p class="text-muted mb-0"><?= h($percentage) ?>%</p>
        </div>
    </div>

    <div class="progress mt-3" style="height: 12px;">
        <div class="progress-bar bg-success" style="width: <?= (int)$percentage ?>%"></div>
    </div>
</div>

<div class="quiz-card p-4">
    <h4 class="fw-bold mb-3">Answer Review</h4>

    <?php foreach ($answers as $index => $answer): ?>
        <?php
        $selected = $answer['selected_option'];
        $correct = $answer['correct_option'];

        $selectedText = $selected
            ? strtoupper($selected) . '. ' . $answer['option_' . $selected]
            : 'Not answered';

        $correctText = strtoupper($correct) . '. ' . $answer['option_' . $correct];
        ?>

        <div class="border rounded-3 p-3 mb-3">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <h5 class="fw-semibold mb-0">
                    Q<?= $index + 1 ?>. <?= h($answer['question_text']) ?>
                </h5>

                <span class="badge badge-<?= h($answer['difficulty']) ?>">
                    <?= ucfirst(h($answer['difficulty'])) ?>
                </span>
            </div>

            <p class="mb-1">
                <strong>Your Answer:</strong>
                <span class="<?= $answer['is_correct'] ? 'text-success' : 'text-danger' ?>">
                    <?= h($selectedText) ?>
                </span>
            </p>

            <?php if (!$answer['is_correct']): ?>
                <p class="mb-0">
                    <strong>Correct Answer:</strong>
                    <span class="text-success"><?= h($correctText) ?></span>
                </p>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>

    <a href="<?= ($_SESSION['role'] ?? '') === 'admin'
        ? BASE_URL . '/admin/results.php'
        : BASE_URL . '/student/dashboard.php' ?>"
       class="btn btn-secondary">
        Back
    </a>
</div>

<?php include __DIR__ . '/../partials/footer.php'; ?>
<?php
require __DIR__ . '/../config.php';
require_student();

$studentId = (int)$_SESSION['user_id'];
$grade = (int)$_SESSION['grade'];

$subjectId = (int)($_POST['subject_id'] ?? $_GET['subject_id'] ?? 0);

$stmt = $db->prepare("SELECT * FROM subjects WHERE id = ?");
$stmt->execute([$subjectId]);
$subject = $stmt->fetch();

if (!$subject) {
    set_flash('danger', 'Subject not found.');
    header('Location: ' . BASE_URL . '/student/dashboard.php');
    exit;
}

/*
|--------------------------------------------------------------------------
| Get questions: up to 4 easy, 3 medium, 3 hard for this subject & grade
|--------------------------------------------------------------------------
*/
$sql = "
    (SELECT * FROM questions
     WHERE subject_id = ? AND grade = ? AND difficulty = 'easy'
     ORDER BY RAND() LIMIT 4)

    UNION ALL

    (SELECT * FROM questions
     WHERE subject_id = ? AND grade = ? AND difficulty = 'medium'
     ORDER BY RAND() LIMIT 3)

    UNION ALL

    (SELECT * FROM questions
     WHERE subject_id = ? AND grade = ? AND difficulty = 'hard'
     ORDER BY RAND() LIMIT 3)
";

$stmt = $db->prepare($sql);
$stmt->execute([
    $subjectId, $grade,
    $subjectId, $grade,
    $subjectId, $grade
]);

$questions = $stmt->fetchAll();

if (!$questions) {
    set_flash('warning', 'No questions are available for this subject and your grade.');
    header('Location: ' . BASE_URL . '/student/dashboard.php');
    exit;
}

$difficultyRank = ['easy' => 1, 'medium' => 2, 'hard' => 3];

usort($questions, function ($a, $b) use ($difficultyRank) {
    return $difficultyRank[$a['difficulty']] <=> $difficultyRank[$b['difficulty']];
});

/*
|--------------------------------------------------------------------------
| Handle exam submission
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $answers = $_POST['answers'] ?? [];
    $score = 0;
    $details = [];

    foreach ($questions as $question) {
        $selected = $answers[$question['id']] ?? null;

        if (!in_array($selected, ['a', 'b', 'c', 'd'], true)) {
            $selected = null;
        }

        $isCorrect = ($selected !== null && $selected === $question['correct_option']);

        if ($isCorrect) {
            $score++;
        }

        $details[] = [
            'question_id' => (int)$question['id'],
            'selected' => $selected,
            'is_correct' => $isCorrect ? 1 : 0
        ];
    }

    $total = count($questions);

    try {
        $db->beginTransaction();

        $stmt = $db->prepare("
            INSERT INTO results (user_id, subject_id, grade, score, total)
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->execute([$studentId, $subjectId, $grade, $score, $total]);

        $resultId = (int)$db->lastInsertId();

        $stmt = $db->prepare("
            INSERT INTO result_answers (result_id, question_id, selected_option, is_correct)
            VALUES (?, ?, ?, ?)
        ");

        foreach ($details as $detail) {
            $stmt->execute([
                $resultId,
                $detail['question_id'],
                $detail['selected'],
                $detail['is_correct']
            ]);
        }

        $db->commit();

        header('Location: ' . BASE_URL . '/student/result.php?id=' . $resultId);
        exit;

    } catch (Exception $e) {
        $db->rollBack();
        set_flash('danger', 'Could not save your result. Please try again.');
    }
}

$pageTitle = 'Exam - ' . $subject['name'];
include __DIR__ . '/../partials/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="fw-bold mb-1"><?= h($subject['name']) ?> Exam</h2>
        <p class="text-muted mb-0">Grade <?= h($grade) ?></p>
    </div>

    <div id="timer" class="badge bg-dark fs-6 p-3">10:00</div>
</div>

<form id="examForm" method="post">
    <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
    <input type="hidden" name="subject_id" value="<?= (int)$subjectId ?>">

    <?php foreach ($questions as $index => $question): ?>
        <div class="quiz-card question-card p-4 mb-3">
            <div class="d-flex justify-content-between align-items-start mb-3">
                <h5 class="fw-semibold mb-0">
                    Q<?= $index + 1 ?>. <?= h($question['question_text']) ?>
                </h5>

                <span class="badge badge-<?= h($question['difficulty']) ?>">
                    <?= ucfirst(h($question['difficulty'])) ?>
                </span>
            </div>

            <?php foreach (['a', 'b', 'c', 'd'] as $option): ?>
                <div class="form-check mb-2">
                    <input
                        class="form-check-input"
                        type="radio"
                        name="answers[<?= (int)$question['id'] ?>]"
                        id="q<?= (int)$question['id'] ?><?= $option ?>"
                        value="<?= $option ?>"
                    >
                    <label class="form-check-label" for="q<?= (int)$question['id'] ?><?= $option ?>">
                        <?= strtoupper($option) ?>. <?= h($question['option_' . $option]) ?>
                    </label>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endforeach; ?>

    <button type="submit" class="btn btn-primary btn-lg w-100">
        Submit Exam
    </button>
</form>

<script>
let remainingSeconds = 600; // 10 minutes
const timerElement = document.getElementById('timer');
const examForm = document.getElementById('examForm');

const countdown = setInterval(function () {
    const minutes = String(Math.floor(remainingSeconds / 60)).padStart(2, '0');
    const seconds = String(remainingSeconds % 60).padStart(2, '0');

    timerElement.textContent = minutes + ':' + seconds;

    if (remainingSeconds <= 0) {
        clearInterval(countdown);
        examForm.submit();
    }

    remainingSeconds--;
}, 1000);
</script>

<?php include __DIR__ . '/../partials/footer.php'; ?>
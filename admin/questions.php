<?php
require __DIR__ . '/../config.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $subjectId = (int)($_POST['subject_id'] ?? 0);
    $grade = (int)($_POST['grade'] ?? 0);
    $difficulty = $_POST['difficulty'] ?? '';
    $questionText = trim($_POST['question_text'] ?? '');
    $optionA = trim($_POST['option_a'] ?? '');
    $optionB = trim($_POST['option_b'] ?? '');
    $optionC = trim($_POST['option_c'] ?? '');
    $optionD = trim($_POST['option_d'] ?? '');
    $correctOption = $_POST['correct_option'] ?? '';

    if (
        $subjectId <= 0 ||
        $grade < 1 || $grade > 12 ||
        !in_array($difficulty, ['easy', 'medium', 'hard'], true) ||
        $questionText === '' ||
        $optionA === '' ||
        $optionB === '' ||
        $optionC === '' ||
        $optionD === '' ||
        !in_array($correctOption, ['a', 'b', 'c', 'd'], true)
    ) {
        set_flash('danger', 'Please fill all fields correctly.');
    } else {
        $stmt = $db->prepare("
            INSERT INTO questions
            (subject_id, grade, difficulty, question_text, option_a, option_b, option_c, option_d, correct_option)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");

        $stmt->execute([
            $subjectId,
            $grade,
            $difficulty,
            $questionText,
            $optionA,
            $optionB,
            $optionC,
            $optionD,
            $correctOption
        ]);

        set_flash('success', 'Question added successfully.');
    }

    header('Location: ' . BASE_URL . '/admin/questions.php');
    exit;
}

$subjects = $db->query("SELECT * FROM subjects ORDER BY name")->fetchAll();

$filterSubject = (int)($_GET['subject_id'] ?? 0);

$sql = "
    SELECT q.*, s.name AS subject_name
    FROM questions q
    JOIN subjects s ON s.id = q.subject_id
";

if ($filterSubject > 0) {
    $sql .= " WHERE q.subject_id = ? ";
}

$sql .= " ORDER BY q.id DESC LIMIT 100 ";

$stmt = $db->prepare($sql);
if ($filterSubject > 0) {
    $stmt->execute([$filterSubject]);
} else {
    $stmt->execute();
}

$questions = $stmt->fetchAll();

$pageTitle = 'Manage Questions';
include __DIR__ . '/../partials/header.php';
?>

<h2 class="fw-bold mb-4">Manage Questions</h2>

<div class="quiz-card p-4 mb-4">
    <h4 class="fw-bold mb-3">Add Question</h4>

    <?php if (!$subjects): ?>
        <div class="alert alert-warning mb-0">
            Please add a subject first from
            <a href="<?= BASE_URL ?>/admin/subjects.php">Manage Subjects</a>.
        </div>
    <?php else: ?>

        <form method="post">
            <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">

            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">Subject</label>
                    <select name="subject_id" class="form-select" required>
                        <option value="">Select Subject</option>
                        <?php foreach ($subjects as $subject): ?>
                            <option value="<?= (int)$subject['id'] ?>">
                                <?= h($subject['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Grade</label>
                    <select name="grade" class="form-select" required>
                        <option value="">Select Grade</option>
                        <?php for ($g = 1; $g <= 12; $g++): ?>
                            <option value="<?= $g ?>">Grade <?= $g ?></option>
                        <?php endfor; ?>
                    </select>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Difficulty</label>
                    <select name="difficulty" class="form-select" required>
                        <option value="easy">Easy</option>
                        <option value="medium">Medium</option>
                        <option value="hard">Hard</option>
                    </select>
                </div>

                <div class="col-12">
                    <label class="form-label">Question</label>
                    <textarea name="question_text" class="form-control" rows="2" required></textarea>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Option A</label>
                    <input type="text" name="option_a" class="form-control" required>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Option B</label>
                    <input type="text" name="option_b" class="form-control" required>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Option C</label>
                    <input type="text" name="option_c" class="form-control" required>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Option D</label>
                    <input type="text" name="option_d" class="form-control" required>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Correct Option</label>
                    <select name="correct_option" class="form-select" required>
                        <option value="">Select</option>
                        <option value="a">A</option>
                        <option value="b">B</option>
                        <option value="c">C</option>
                        <option value="d">D</option>
                    </select>
                </div>

                <div class="col-md-8 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary">Add Question</button>
                </div>
            </div>
        </form>

    <?php endif; ?>
</div>

<div class="quiz-card p-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="fw-bold mb-0">Question List</h4>

        <form method="get" class="d-flex gap-2">
            <select name="subject_id" class="form-select form-select-sm">
                <option value="0">All Subjects</option>
                <?php foreach ($subjects as $subject): ?>
                    <option value="<?= (int)$subject['id'] ?>"
                        <?= $filterSubject === (int)$subject['id'] ? 'selected' : '' ?>>
                        <?= h($subject['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <button class="btn btn-sm btn-outline-primary">Filter</button>
        </form>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Subject</th>
                    <th>Grade</th>
                    <th>Difficulty</th>
                    <th>Question</th>
                    <th>Correct</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$questions): ?>
                    <tr>
                        <td colspan="6" class="text-center text-muted">No questions found.</td>
                    </tr>
                <?php endif; ?>

                <?php foreach ($questions as $question): ?>
                    <tr>
                        <td><?= (int)$question['id'] ?></td>
                        <td><?= h($question['subject_name']) ?></td>
                        <td><?= (int)$question['grade'] ?></td>
                        <td>
                            <span class="badge badge-<?= h($question['difficulty']) ?>">
                                <?= ucfirst(h($question['difficulty'])) ?>
                            </span>
                        </td>
                        <td><?= h($question['question_text']) ?></td>
                        <td><?= strtoupper(h($question['correct_option'])) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/../partials/footer.php'; ?>
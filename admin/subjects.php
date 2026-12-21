<?php
require __DIR__ . '/../config.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $name = trim($_POST['name'] ?? '');

    if ($name === '') {
        set_flash('danger', 'Subject name is required.');
    } else {
        try {
            $stmt = $db->prepare("INSERT INTO subjects (name) VALUES (?)");
            $stmt->execute([$name]);
            set_flash('success', 'Subject added successfully.');
        } catch (PDOException $e) {
            set_flash('danger', 'Subject already exists.');
        }
    }

    header('Location: ' . BASE_URL . '/admin/subjects.php');
    exit;
}

$pageTitle = 'Manage Subjects';
include __DIR__ . '/../partials/header.php';

$subjects = $db->query("SELECT * FROM subjects ORDER BY name")->fetchAll();
?>

<h2 class="fw-bold mb-4">Manage Subjects</h2>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="quiz-card p-4">
            <h4 class="fw-bold mb-3">Add Subject</h4>

            <form method="post">
                <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">

                <div class="mb-3">
                    <label class="form-label">Subject Name</label>
                    <input type="text" name="name" class="form-control" required>
                </div>

                <button type="submit" class="btn btn-primary w-100">Add Subject</button>
            </form>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="quiz-card p-4">
            <h4 class="fw-bold mb-3">Subject List</h4>

            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Subject</th>
                            <th>Created</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!$subjects): ?>
                            <tr>
                                <td colspan="3" class="text-center text-muted">No subjects added yet.</td>
                            </tr>
                        <?php endif; ?>

                        <?php foreach ($subjects as $subject): ?>
                            <tr>
                                <td><?= (int)$subject['id'] ?></td>
                                <td class="fw-semibold"><?= h($subject['name']) ?></td>
                                <td><?= h($subject['created_at']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../partials/footer.php'; ?>
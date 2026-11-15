<?php

declare(strict_types=1);

session_start();

require __DIR__ . '/config/config.php';
require __DIR__ . '/src/Database.php';
require __DIR__ . '/src/helpers.php';

$title = 'Student Details';

try {
    $pdo = db();
} catch (RuntimeException $e) {
    include __DIR__ . '/partials/header.php';
    ?>
    <section class="error-card">
        <h2>Database unavailable</h2>
        <p>We could not connect to MySQL. Please start the MySQL server in XAMPP and refresh this page.</p>
        <a href="index.php" class="btn btn-primary">Back to student list</a>
    </section>
    <?php
    include __DIR__ . '/partials/footer.php';
    exit;
}

$studentId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$studentId) {
    $student = false;
} else {
    $stmt = $pdo->prepare('SELECT * FROM students WHERE id = :id LIMIT 1');
    $stmt->execute(['id' => $studentId]);
    $student = $stmt->fetch();
}

if (!$student) {
    http_response_code(404);
    $title = 'Student Not Found';
    include __DIR__ . '/partials/header.php';
    ?>
    <section class="error-card">
        <h2>Student not found</h2>
        <p>The requested student record does not exist.</p>
        <a href="index.php" class="btn btn-primary">Back to student list</a>
    </section>
    <?php
    include __DIR__ . '/partials/footer.php';
    exit;
}

include __DIR__ . '/partials/header.php';
?>
<section class="card">
    <div class="header-row">
        <h2><?php echo e($student['first_name'] . ' ' . $student['last_name']); ?></h2>
        <div class="action-group">
            <a href="edit.php?id=<?php echo (int) $student['id']; ?>" class="btn btn-primary">Edit student</a>
            <a href="index.php" class="btn btn-secondary">Back to list</a>
        </div>
    </div>

    <div class="table-wrap">
        <table>
            <tbody>
                <tr>
                    <th scope="row">Email</th>
                    <td><?php echo e($student['email']); ?></td>
                </tr>
                <tr>
                    <th scope="row">Phone</th>
                    <td><?php echo e($student['phone'] ?: 'Not provided'); ?></td>
                </tr>
                <tr>
                    <th scope="row">Course</th>
                    <td><?php echo e($student['course']); ?></td>
                </tr>
                <tr>
                    <th scope="row">Enrolled on</th>
                    <td><?php echo e(date('d M Y', strtotime((string) $student['enrolled_on']))); ?></td>
                </tr>
                <tr>
                    <th scope="row">Created</th>
                    <td><?php echo e(date('d M Y H:i', strtotime((string) $student['created_at']))); ?></td>
                </tr>
                <tr>
                    <th scope="row">Last updated</th>
                    <td><?php echo e(date('d M Y H:i', strtotime((string) $student['updated_at']))); ?></td>
                </tr>
            </tbody>
        </table>
    </div>
</section>
<?php include __DIR__ . '/partials/footer.php'; ?>

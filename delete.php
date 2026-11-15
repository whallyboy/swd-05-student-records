<?php

declare(strict_types=1);

session_start();

require __DIR__ . '/config/config.php';
require __DIR__ . '/src/Database.php';
require __DIR__ . '/src/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Method not allowed.');
}

if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
    flash('error', 'Security validation failed. Please try again.');
    redirect('index.php');
}

$studentId = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if (!$studentId || $studentId < 1) {
    flash('error', 'Invalid student ID.');
    redirect('index.php');
}

try {
    $pdo = db();
} catch (RuntimeException $e) {
    $title = 'Database Unavailable';
    include __DIR__ . '/partials/header.php';
    ?>
    <section class="error-card">
        <h2>Database unavailable</h2>
        <p>We could not connect to MySQL. Please start the MySQL server in XAMPP and try again.</p>
        <a href="index.php" class="btn btn-primary">Back to student list</a>
    </section>
    <?php
    include __DIR__ . '/partials/footer.php';
    exit;
}

$stmt = $pdo->prepare('DELETE FROM students WHERE id = :id');
$stmt->execute(['id' => $studentId]);

if ($stmt->rowCount() > 0) {
    flash('success', 'Student deleted successfully.');
} else {
    flash('error', 'Student not found.');
}

redirect('index.php');

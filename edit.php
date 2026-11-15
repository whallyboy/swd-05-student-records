<?php

declare(strict_types=1);

session_start();

require __DIR__ . '/config/config.php';
require __DIR__ . '/src/Database.php';
require __DIR__ . '/src/helpers.php';

$title = 'Edit Student';

try {
    $pdo = db();
} catch (RuntimeException $e) {
    include __DIR__ . '/partials/header.php';
    ?>
    <section class="error-card">
        <h2>Database unavailable</h2>
        <p>We could not connect to MySQL. Please start the MySQL server in XAMPP and refresh this page.</p>
        <a href="index.php" class="btn btn-primary">Try again</a>
    </section>
    <?php
    include __DIR__ . '/partials/footer.php';
    exit;
}

$studentId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$allowedCourses = [
    'Web Development',
    'Software Engineering',
    'Data Analysis',
    'UI/UX Design',
];

if ($_SERVER['REQUEST_METHOD'] !== 'GET' && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: GET, POST');
    exit('Method not allowed.');
}

if (!$studentId) {
    $student = false;
} else {
    $studentQuery = $pdo->prepare('SELECT * FROM students WHERE id = :id LIMIT 1');
    $studentQuery->execute(['id' => $studentId]);
    $student = $studentQuery->fetch();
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

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        flash('error', 'Security validation failed. Please try again.');
        redirect('edit.php?id=' . $studentId);
    }

    $student = [
        'id' => $studentId,
        'first_name' => trim((string) ($_POST['first_name'] ?? '')),
        'last_name' => trim((string) ($_POST['last_name'] ?? '')),
        'email' => trim((string) ($_POST['email'] ?? '')),
        'phone' => trim((string) ($_POST['phone'] ?? '')),
        'course' => trim((string) ($_POST['course'] ?? '')),
        'enrolled_on' => trim((string) ($_POST['enrolled_on'] ?? '')),
    ];

    foreach (['first_name', 'last_name'] as $field) {
        $value = $student[$field];
        if ($value === '') {
            $errors[$field] = 'This field is required.';
            continue;
        }

        if (strlen($value) < 2 || strlen($value) > 60 || !preg_match('/^[A-Za-z]+(?:[ -][A-Za-z]+)*$/', $value)) {
            $errors[$field] = 'Use 2–60 letters only, with spaces or hyphens allowed.';
        }
    }

    if ($student['email'] === '') {
        $errors['email'] = 'Email is required.';
    } elseif (!filter_var($student['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Please enter a valid email address.';
    } else {
        $emailStmt = $pdo->prepare('SELECT id FROM students WHERE email = :email AND id != :id LIMIT 1');
        $emailStmt->execute([
            'email' => strtolower($student['email']),
            'id' => $studentId,
        ]);

        if ($emailStmt->fetch()) {
            $errors['email'] = 'This email address is already in use.';
        }
    }

    if ($student['phone'] !== '' && !preg_match('/^0[789][01]\d{8}$/', $student['phone'])) {
        $errors['phone'] = 'Phone must match 0[789][01]XXXXXXXX.';
    }

    if ($student['course'] === '') {
        $errors['course'] = 'Please select a course.';
    } elseif (!in_array($student['course'], $allowedCourses, true)) {
        $errors['course'] = 'Please choose a valid course.';
    }

    if ($student['enrolled_on'] === '') {
        $errors['enrolled_on'] = 'Enrolled date is required.';
    } else {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $student['enrolled_on']);

        if ($date === false || $date->format('Y-m-d') !== $student['enrolled_on']) {
            $errors['enrolled_on'] = 'Please enter a valid date in the format YYYY-MM-DD.';
        } elseif ($date > new DateTimeImmutable('today')) {
            $errors['enrolled_on'] = 'Enrolled date cannot be in the future.';
        }
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare(
            'UPDATE students
             SET first_name = :first_name,
                 last_name = :last_name,
                 email = :email,
                 phone = :phone,
                 course = :course,
                 enrolled_on = :enrolled_on,
                 updated_at = NOW()
             WHERE id = :id'
        );

        $stmt->execute([
            'first_name' => $student['first_name'],
            'last_name' => $student['last_name'],
            'email' => strtolower($student['email']),
            'phone' => $student['phone'],
            'course' => $student['course'],
            'enrolled_on' => $student['enrolled_on'],
            'id' => $studentId,
        ]);

        flash('success', 'Student updated');
        redirect('index.php');
    }
}

$action = 'edit';

include __DIR__ . '/partials/header.php';

$flash = getFlash();
if ($flash) {
    echo '<div class="flash ' . e($flash['type']) . '">' . e($flash['msg']) . '</div>';
}

include __DIR__ . '/partials/student-form.php';
include __DIR__ . '/partials/footer.php';

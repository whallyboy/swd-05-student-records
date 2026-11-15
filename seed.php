<?php

declare(strict_types=1);

session_start();

require __DIR__ . '/config/config.php';
require __DIR__ . '/src/Database.php';
require __DIR__ . '/src/helpers.php';

$title = 'Seed Test Students';
$confirmed = ($_GET['confirm'] ?? '') === 'yes';
$inserted = false;

if ($confirmed && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        http_response_code(400);
        $error = 'Security validation failed. Reload this page and try again.';
    } else {
        try {
            $pdo = db();
        } catch (RuntimeException $e) {
            $error = 'Unable to connect to MySQL. Start the XAMPP MySQL server and try again.';
        }

        if (isset($pdo)) {
            try {
                $pdo->beginTransaction();

                $firstNames = [
                    'Amina', 'Chinedu', 'Ngozi', 'Tunde', 'Zainab',
                    'Emeka', 'Adaeze', 'Ibrahim', 'Bisi', 'Oluwaseun',
                ];
                $lastNames = [
                    'Okafor', 'Bello', 'Adeyemi', 'Eze', 'Abubakar',
                ];
                $courses = [
                    'Web Development',
                    'Software Engineering',
                    'Data Analysis',
                    'UI/UX Design',
                ];
                $emailBatch = bin2hex(random_bytes(5));
                $stmt = $pdo->prepare(
                    'INSERT INTO students (first_name, last_name, email, phone, course, enrolled_on, created_at, updated_at)
                     VALUES (:first_name, :last_name, :email, :phone, :course, :enrolled_on, NOW(), NOW())'
                );

                for ($index = 0; $index < 50; $index++) {
                    $number = $index + 1;
                    $enrolledOn = (new DateTimeImmutable('today'))
                        ->modify('-' . (($index * 7) % 500) . ' days')
                        ->format('Y-m-d');

                    $stmt->execute([
                        'first_name' => $firstNames[$index % count($firstNames)],
                        'last_name' => $lastNames[intdiv($index, count($firstNames))],
                        'email' => sprintf('seed.%s.%02d@example.test', $emailBatch, $number),
                        'phone' => sprintf('080%08d', 70000000 + $number),
                        'course' => $courses[$index % count($courses)],
                        'enrolled_on' => $enrolledOn,
                    ]);
                }

                $pdo->commit();
                $inserted = true;
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $e;
            }
        }
    }
}

include __DIR__ . '/partials/header.php';
?>
<section class="error-card">
    <h2>Seed test students</h2>
    <?php if ($inserted) : ?>
        <p>50 fake student records were added. You can now test search and pagination.</p>
        <a href="index.php" class="btn btn-primary">View student records</a>
    <?php elseif (!empty($error)) : ?>
        <p><?php echo e($error); ?></p>
        <a href="seed.php?confirm=yes" class="btn btn-secondary">Try again</a>
    <?php elseif (!$confirmed) : ?>
        <p>This utility adds 50 fake Nigerian student records. To review the explicit confirmation form, continue below.</p>
        <a href="seed.php?confirm=yes" class="btn btn-primary">Continue</a>
        <a href="index.php" class="btn btn-secondary">Cancel</a>
    <?php else : ?>
        <p>Confirm to insert 50 fake Nigerian student records for testing. Existing records will not be changed.</p>
        <form method="post" action="seed.php?confirm=yes" class="form-actions">
            <?php echo csrfField(); ?>
            <button type="submit" class="btn btn-primary">Insert 50 students</button>
            <a href="index.php" class="btn btn-secondary">Cancel</a>
        </form>
    <?php endif; ?>
</section>
<?php include __DIR__ . '/partials/footer.php'; ?>

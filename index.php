<?php

declare(strict_types=1);

session_start();

require __DIR__ . '/config/config.php';
require __DIR__ . '/src/Database.php';
require __DIR__ . '/src/helpers.php';

$title = 'Student Records Manager';
$courses = [
    'Web Development',
    'Software Engineering',
    'Data Analysis',
    'UI/UX Design',
];

try {
    $pdo = db();
} catch (RuntimeException $e) {
    include __DIR__ . '/partials/header.php';
    ?>
    <section class="error-card">
        <h2>Database unavailable</h2>
        <p>
            We could not connect to MySQL. Please start the MySQL server in XAMPP and refresh this page.
        </p>
        <a href="index.php" class="btn btn-primary">Try again</a>
    </section>
    <?php
    include __DIR__ . '/partials/footer.php';
    exit;
}

$search = trim((string) ($_GET['q'] ?? ''));
$course = (string) ($_GET['course'] ?? '');
if (!in_array($course, $courses, true)) {
    $course = '';
}

$requestedPage = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT);
$currentPage = $requestedPage !== false && $requestedPage !== null && $requestedPage > 0
    ? $requestedPage
    : 1;
$perPage = 10;

$conditions = [];
$parameters = [];
if ($search !== '') {
    $conditions[] = '(first_name LIKE :first_name_search OR last_name LIKE :last_name_search OR email LIKE :email_search)';
    $searchPattern = '%' . $search . '%';
    $parameters['first_name_search'] = $searchPattern;
    $parameters['last_name_search'] = $searchPattern;
    $parameters['email_search'] = $searchPattern;
}
if ($course !== '') {
    $conditions[] = 'course = :course';
    $parameters['course'] = $course;
}
$whereSql = $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '';

$countStmt = $pdo->prepare('SELECT COUNT(*) FROM students' . $whereSql);
$countStmt->execute($parameters);
$totalStudents = (int) $countStmt->fetchColumn();
$totalPages = max(1, (int) ceil($totalStudents / $perPage));
$currentPage = min($currentPage, $totalPages);
$offset = ($currentPage - 1) * $perPage;

$studentsStmt = $pdo->prepare(
    'SELECT id, first_name, last_name, email, phone, course, enrolled_on
     FROM students' . $whereSql . '
     ORDER BY enrolled_on DESC, last_name ASC, first_name ASC
     LIMIT :limit OFFSET :offset'
);
foreach ($parameters as $name => $value) {
    $studentsStmt->bindValue(':' . $name, $value, PDO::PARAM_STR);
}
$studentsStmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$studentsStmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$studentsStmt->execute();
$students = $studentsStmt->fetchAll();

$firstStudent = $totalStudents === 0 ? 0 : $offset + 1;
$lastStudent = min($offset + $perPage, $totalStudents);
$paginationQuery = ['q' => $search, 'course' => $course];
$pageUrl = static function (int $page) use ($paginationQuery): string {
    return 'index.php?' . http_build_query($paginationQuery + ['page' => $page]);
};

include __DIR__ . '/partials/header.php';

$flash = getFlash();
if ($flash) {
    echo '<div class="flash ' . e($flash['type']) . '">' . e($flash['msg']) . '</div>';
}
?>

<section class="card">
    <div class="header-row">
        <h2>Student records</h2>
        <a href="create.php" class="btn btn-primary">Add student</a>
    </div>

    <form method="get" action="index.php" class="filter-form">
        <div class="field">
            <label for="q">Search students</label>
            <input id="q" name="q" type="search" value="<?php echo e($search); ?>" placeholder="Name or email">
        </div>
        <div class="field">
            <label for="course">Course</label>
            <select id="course" name="course">
                <option value="">All courses</option>
                <?php foreach ($courses as $courseOption) : ?>
                    <option value="<?php echo e($courseOption); ?>" <?php echo $course === $courseOption ? 'selected' : ''; ?>>
                        <?php echo e($courseOption); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="filter-actions">
            <button type="submit" class="btn btn-primary">Search</button>
            <a href="index.php" class="btn btn-secondary">Clear</a>
        </div>
    </form>

    <p class="result-count">
        <?php if ($totalStudents > 0) : ?>
            Showing <?php echo $firstStudent; ?>&ndash;<?php echo $lastStudent; ?> of <?php echo $totalStudents; ?> students
        <?php else : ?>
            Showing 0 students
        <?php endif; ?>
    </p>

    <?php if (empty($students)) : ?>
        <div class="empty-state">No student records match your search.</div>
    <?php else : ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Course</th>
                        <th>Enrolled</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($students as $student) : ?>
                        <?php $studentId = (int) $student['id']; ?>
                        <tr>
                            <td class="student-name"><?php echo e($student['first_name'] . ' ' . $student['last_name']); ?></td>
                            <td><?php echo e($student['email']); ?></td>
                            <td><?php echo e($student['course']); ?></td>
                            <td><?php echo e(date('d M Y', strtotime((string) $student['enrolled_on']))); ?></td>
                            <td>
                                <div class="action-group">
                                    <a href="show.php?id=<?php echo $studentId; ?>" class="link-action">View</a>
                                    <a href="edit.php?id=<?php echo $studentId; ?>" class="link-action">Edit</a>
                                    <form method="post" action="delete.php" style="display:inline;">
                                        <?php echo csrfField(); ?>
                                        <input type="hidden" name="id" value="<?php echo $studentId; ?>">
                                        <button type="submit" class="btn btn-danger" onclick="return confirm(<?php echo e(json_encode('Delete ' . $student['first_name'] . ' ' . $student['last_name'] . '?', JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP)); ?>);">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>

    <?php if ($totalPages > 1) : ?>
        <nav class="pagination" aria-label="Student record pages">
            <?php if ($currentPage > 1) : ?>
                <a class="page-link" href="<?php echo e($pageUrl($currentPage - 1)); ?>">Previous</a>
            <?php else : ?>
                <span class="page-link disabled" aria-disabled="true">Previous</span>
            <?php endif; ?>

            <?php for ($page = 1; $page <= $totalPages; $page++) : ?>
                <?php if ($page === $currentPage) : ?>
                    <span class="page-link current" aria-current="page"><?php echo $page; ?></span>
                <?php else : ?>
                    <a class="page-link" href="<?php echo e($pageUrl($page)); ?>"><?php echo $page; ?></a>
                <?php endif; ?>
            <?php endfor; ?>

            <?php if ($currentPage < $totalPages) : ?>
                <a class="page-link" href="<?php echo e($pageUrl($currentPage + 1)); ?>">Next</a>
            <?php else : ?>
                <span class="page-link disabled" aria-disabled="true">Next</span>
            <?php endif; ?>
        </nav>
    <?php endif; ?>
</section>

<?php include __DIR__ . '/partials/footer.php'; ?>

<?php

declare(strict_types=1);

$student = $student ?? [
    'id' => '',
    'first_name' => '',
    'last_name' => '',
    'email' => '',
    'phone' => '',
    'course' => '',
    'enrolled_on' => '',
];

$errors = $errors ?? [];
$isEdit = ($action ?? 'create') === 'edit';
$formAction = $isEdit ? 'edit.php?id=' . (int) ($student['id'] ?? 0) : 'create.php';
$courseOptions = [
    'Web Development',
    'Software Engineering',
    'Data Analysis',
    'UI/UX Design',
];
?>
<div class="card">
    <div class="header-row">
        <h2><?php echo $isEdit ? 'Edit student' : 'Add student'; ?></h2>
        <a href="index.php" class="btn btn-secondary">Back to list</a>
    </div>

    <form method="post" action="<?php echo e($formAction); ?>">
        <?php echo csrfField(); ?>

        <?php if ($isEdit && !empty($student['id'])) : ?>
            <input type="hidden" name="id" value="<?php echo e((string) $student['id']); ?>">
        <?php endif; ?>

        <div class="form-grid">
            <div class="field">
                <label for="first_name">First name</label>
                <input
                    id="first_name"
                    name="first_name"
                    type="text"
                    value="<?php echo e($student['first_name'] ?? ''); ?>"
                    class="<?php echo !empty($errors['first_name']) ? 'is-invalid' : ''; ?>"
                    required
                >
                <?php if (!empty($errors['first_name'])) : ?>
                    <div class="error-message"><?php echo e($errors['first_name']); ?></div>
                <?php endif; ?>
            </div>

            <div class="field">
                <label for="last_name">Last name</label>
                <input
                    id="last_name"
                    name="last_name"
                    type="text"
                    value="<?php echo e($student['last_name'] ?? ''); ?>"
                    class="<?php echo !empty($errors['last_name']) ? 'is-invalid' : ''; ?>"
                    required
                >
                <?php if (!empty($errors['last_name'])) : ?>
                    <div class="error-message"><?php echo e($errors['last_name']); ?></div>
                <?php endif; ?>
            </div>

            <div class="field">
                <label for="email">Email</label>
                <input
                    id="email"
                    name="email"
                    type="email"
                    value="<?php echo e($student['email'] ?? ''); ?>"
                    class="<?php echo !empty($errors['email']) ? 'is-invalid' : ''; ?>"
                    required
                >
                <?php if (!empty($errors['email'])) : ?>
                    <div class="error-message"><?php echo e($errors['email']); ?></div>
                <?php endif; ?>
            </div>

            <div class="field">
                <label for="phone">Phone</label>
                <input
                    id="phone"
                    name="phone"
                    type="tel"
                    value="<?php echo e($student['phone'] ?? ''); ?>"
                    class="<?php echo !empty($errors['phone']) ? 'is-invalid' : ''; ?>"
                >
                <?php if (!empty($errors['phone'])) : ?>
                    <div class="error-message"><?php echo e($errors['phone']); ?></div>
                <?php endif; ?>
            </div>

            <div class="field">
                <label for="course">Course</label>
                <select
                    id="course"
                    name="course"
                    class="<?php echo !empty($errors['course']) ? 'is-invalid' : ''; ?>"
                    required
                >
                    <option value="">Select course</option>
                    <?php foreach ($courseOptions as $courseOption) : ?>
                        <option value="<?php echo e($courseOption); ?>" <?php echo ($student['course'] ?? '') === $courseOption ? 'selected' : ''; ?>>
                            <?php echo e($courseOption); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (!empty($errors['course'])) : ?>
                    <div class="error-message"><?php echo e($errors['course']); ?></div>
                <?php endif; ?>
            </div>

            <div class="field">
                <label for="enrolled_on">Enrolled on</label>
                <input
                    id="enrolled_on"
                    name="enrolled_on"
                    type="date"
                    value="<?php echo e($student['enrolled_on'] ?? ''); ?>"
                    class="<?php echo !empty($errors['enrolled_on']) ? 'is-invalid' : ''; ?>"
                    required
                >
                <?php if (!empty($errors['enrolled_on'])) : ?>
                    <div class="error-message"><?php echo e($errors['enrolled_on']); ?></div>
                <?php endif; ?>
            </div>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary"><?php echo $isEdit ? 'Update student' : 'Save student'; ?></button>
            <a href="index.php" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>

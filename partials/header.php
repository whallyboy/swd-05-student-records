<?php

declare(strict_types=1);

if (!isset($title)) {
    $title = 'Student Records Manager';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo e($title); ?></title>
    <link rel="stylesheet" href="assets/app.css">
</head>
<body>
    <div class="page-shell">
        <header class="topbar">
            <div class="topbar-inner">
                <div class="brand">
                    <h1>Student Records Manager</h1>
                    <span class="badge">Admin</span>
                </div>
            </div>
        </header>

        <main class="container">

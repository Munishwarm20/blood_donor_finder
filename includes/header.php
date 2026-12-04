<?php
require_once __DIR__ . '/functions.php';
$pageTitle = $pageTitle ?? 'Online Blood Donor Finder';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Connect with willing blood donors in your community.">
    <title><?= e($pageTitle) ?> | LifeDrop</title>
    <link rel="preconnect" href="https://cdnjs.cloudflare.com">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="<?= e(app_url('css/style.css')) ?>">
    <link rel="stylesheet" href="<?= e(app_url('css/dashboard.css')) ?>">
    <link rel="stylesheet" href="<?= e(app_url('css/responsive.css')) ?>">
</head>
<body>
<?php require __DIR__ . '/navbar.php'; ?>
<main class="page-main">
<?php $notice = get_flash(); if ($notice): ?>
    <div class="container"><div class="alert alert-<?= e($notice['type']) ?>" role="status"><?= e($notice['message']) ?></div></div>
<?php endif; ?>

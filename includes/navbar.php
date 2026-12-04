<?php
$isAdminArea = strpos($_SERVER['SCRIPT_NAME'] ?? '', '/admin/') !== false;
$home = $isAdminArea ? '../index.php' : 'index.php';
$search = $isAdminArea ? '../search.php' : 'search.php';
$register = $isAdminArea ? '../register.php' : 'register.php';
$login = $isAdminArea ? '../login.php' : 'login.php';
$dashboard = $isAdminArea ? '../donor_dashboard.php' : 'donor_dashboard.php';
?>
<header class="site-header">
    <div class="container nav-wrap">
        <a class="brand" href="<?= e($home) ?>"><span class="brand-mark"><i class="fa-solid fa-droplet"></i></span><span>Life<span class="brand-accent">Drop</span></span></a>
        <button class="nav-toggle" type="button" aria-label="Toggle navigation" aria-expanded="false"><i class="fa-solid fa-bars"></i></button>
        <nav class="main-nav" aria-label="Main navigation">
            <a href="<?= e($home) ?>">Home</a>
            <a href="<?= e($search) ?>">Find donors</a>
            <?php if (!$isAdminArea && donor_logged_in()): ?>
                <a href="<?= e($dashboard) ?>">My dashboard</a>
                <form class="nav-logout" method="post" action="<?= e(app_url('logout.php')) ?>"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><button class="logout-link" type="submit">Log out</button></form>
            <?php elseif (!$isAdminArea): ?>
                <a href="<?= e($login) ?>">Donor login</a>
                <a class="button button-small" href="<?= e($register) ?>">Become a donor</a>
            <?php else: ?>
                <a href="<?= e(app_url('admin/dashboard.php')) ?>">Admin panel</a>
                <a href="<?= e(app_url('admin/requests.php')) ?>">Requests</a>
                <a href="<?= e(app_url('admin/documents.php?type=patient')) ?>">Documents</a>
                <a href="<?= e(app_url('admin/medical.php')) ?>">Medical review</a>
                <form class="nav-logout" method="post" action="<?= e(app_url('admin/logout.php')) ?>"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><button class="logout-link" type="submit">Log out</button></form>
            <?php endif; ?>
        </nav>
    </div>
</header>

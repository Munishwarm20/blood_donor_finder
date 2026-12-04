<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();

$stats = [
    'donors' => (int) db()->query('SELECT COUNT(*) FROM donors')->fetchColumn(),
    'requests' => (int) db()->query('SELECT COUNT(*) FROM blood_requests')->fetchColumn(),
    'units' => (int) db()->query('SELECT COALESCE(SUM(units_required), 0) FROM blood_requests')->fetchColumn(),
    'pending' => (int) db()->query("SELECT COUNT(*) FROM blood_requests WHERE status = 'pending'")->fetchColumn(),
    'verified_documents' => (int) db()->query("SELECT COUNT(*) FROM documents WHERE verification_status = 'verified'")->fetchColumn(),
    'unverified_documents' => (int) db()->query("SELECT COUNT(*) FROM documents WHERE verification_status IN ('pending', 'rejected')")->fetchColumn(),
    'completed' => (int) db()->query("SELECT COUNT(*) FROM blood_requests WHERE status = 'completed'")->fetchColumn(),
];
$pageTitle = 'Admin Dashboard';
require __DIR__ . '/../includes/header.php';
?>
<section class="page-banner"><div class="container"><span class="eyebrow eyebrow-light">LifeDrop administration</span><h1>Admin dashboard</h1><p>Review community requests, donors and privately stored supporting documents.</p></div></section>
<section class="section"><div class="container">
    <div class="stats-grid">
        <article class="stat-card"><span class="stat-icon"><i class="fa-solid fa-users"></i></span><span class="stat-label">Total donors</span><strong><?= $stats['donors'] ?></strong></article>
        <article class="stat-card"><span class="stat-icon"><i class="fa-solid fa-hand-holding-droplet"></i></span><span class="stat-label">Total requests</span><strong><?= $stats['requests'] ?></strong></article>
        <article class="stat-card"><span class="stat-icon"><i class="fa-solid fa-boxes-stacked"></i></span><span class="stat-label">Total units requested</span><strong><?= $stats['units'] ?></strong></article>
        <article class="stat-card"><span class="stat-icon"><i class="fa-regular fa-clock"></i></span><span class="stat-label">Pending requests</span><strong><?= $stats['pending'] ?></strong></article>
        <article class="stat-card"><span class="stat-icon"><i class="fa-solid fa-file-circle-check"></i></span><span class="stat-label">Verified documents</span><strong><?= $stats['verified_documents'] ?></strong></article>
        <article class="stat-card"><span class="stat-icon"><i class="fa-solid fa-file-circle-exclamation"></i></span><span class="stat-label">Unverified documents</span><strong><?= $stats['unverified_documents'] ?></strong></article>
        <article class="stat-card"><span class="stat-icon"><i class="fa-solid fa-circle-check"></i></span><span class="stat-label">Completed requests</span><strong><?= $stats['completed'] ?></strong></article>
    </div>
    <div class="admin-shortcuts">
        <a class="panel shortcut-card" href="requests.php"><i class="fa-solid fa-clipboard-list"></i><span><strong>Blood request management</strong><small>Filter requests, review emergency cases and update progress.</small></span><i class="fa-solid fa-arrow-right"></i></a>
        <a class="panel shortcut-card" href="donors.php"><i class="fa-solid fa-users"></i><span><strong>Manage donors</strong><small>Search profiles, update availability or remove records.</small></span><i class="fa-solid fa-arrow-right"></i></a>
        <a class="panel shortcut-card" href="documents.php?type=patient"><i class="fa-solid fa-file-medical"></i><span><strong>Patient document verification</strong><small>Review private hospital notes and supporting documents.</small></span><i class="fa-solid fa-arrow-right"></i></a>
        <a class="panel shortcut-card" href="documents.php?type=donor"><i class="fa-solid fa-file-shield"></i><span><strong>Donor document verification</strong><small>Review private medical clearance documents.</small></span><i class="fa-solid fa-arrow-right"></i></a>
        <a class="panel shortcut-card" href="medical.php"><i class="fa-solid fa-user-doctor"></i><span><strong>Donor medical information</strong><small>Review consented information and deletion requests.</small></span><i class="fa-solid fa-arrow-right"></i></a>
    </div>
</div></section>
<?php require __DIR__ . '/../includes/footer.php'; ?>

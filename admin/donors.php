<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();
$query = trim((string) ($_GET['q'] ?? ''));
$sql = 'SELECT id, full_name, age, gender, blood_group, city, phone, email, is_available, created_at FROM donors';
$params = [];
if ($query !== '') {
    $sql .= ' WHERE full_name LIKE ? OR city LIKE ? OR blood_group LIKE ? OR email LIKE ? OR phone LIKE ?';
    $searchTerm = '%' . $query . '%';
    $params = [$searchTerm, $searchTerm, $searchTerm, $searchTerm, $searchTerm];
}
$sql .= ' ORDER BY created_at DESC LIMIT 300';
$stmt = db()->prepare($sql);
$stmt->execute($params);
$donors = $stmt->fetchAll();
$pageTitle = 'Manage Donors';
require __DIR__ . '/../includes/header.php';
?>
<section class="page-banner"><div class="container"><span class="eyebrow eyebrow-light">Administrator tools</span><h1>Registered donors</h1><p>Donor contact details are restricted to administrators and approved contact requests.</p></div></section>
<section class="section"><div class="container"><form class="search-panel admin-search" method="get"><label>Search donors<input type="search" name="q" value="<?= e($query) ?>" placeholder="Name, city, group, email or phone"></label><button class="button" type="submit"><i class="fa-solid fa-magnifying-glass"></i> Search</button></form><div class="panel content-panel"><div class="panel-heading"><h2><?= count($donors) ?> donor<?= count($donors) === 1 ? '' : 's' ?></h2><a class="text-link" href="manage_donors.php">Manage availability</a></div>
<?php if (!$donors): ?><p class="muted">No donors matched your search.</p><?php else: ?><div class="table-wrap"><table><thead><tr><th>Donor</th><th>Group</th><th>City</th><th>Contact (admin)</th><th>Availability</th><th>Action</th></tr></thead><tbody><?php foreach ($donors as $donor): ?><tr><td><?= e($donor['full_name']) ?><br><small><?= (int) $donor['age'] ?> · <?= e($donor['gender']) ?></small></td><td><span class="blood-badge blood-badge-small"><?= e($donor['blood_group']) ?></span></td><td><?= e($donor['city']) ?></td><td><?= e($donor['phone']) ?><br><a href="mailto:<?= e($donor['email']) ?>"><?= e($donor['email']) ?></a></td><td><span class="availability <?= $donor['is_available'] ? 'is-available' : 'not-available' ?>"><?= $donor['is_available'] ? 'Available' : 'Unavailable' ?></span></td><td><form method="post" action="manage_donors.php" data-confirm="Delete this donor profile? Related requests and contact records will also be removed."><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="donor_id" value="<?= (int) $donor['id'] ?>"><button class="button button-small button-danger" type="submit">Delete</button></form></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></div></div></section>
<?php require __DIR__ . '/../includes/footer.php'; ?>

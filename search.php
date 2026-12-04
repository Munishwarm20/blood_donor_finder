<?php
require_once __DIR__ . '/includes/functions.php';
$group = trim((string) ($_GET['blood_group'] ?? ''));
$city = trim((string) ($_GET['city'] ?? ''));
$availability = (string) ($_GET['availability'] ?? 'available');
$searchError = '';
if ($group !== '' && !valid_blood_group($group)) $group = '';
if (!in_array($availability, ['available', 'all'], true)) $availability = 'available';
$city = trim($city);
if (strlen($city) > 100) $searchError = 'City search must be 100 characters or fewer.';
$sql = 'SELECT id, full_name, blood_group, city, is_available FROM donors WHERE 1=1';
$params = [];
if ($group !== '') { $sql .= ' AND blood_group = ?'; $params[] = $group; }
if ($city !== '' && $searchError === '') { $sql .= ' AND city LIKE ?'; $params[] = '%' . $city . '%'; }
if ($availability === 'available') $sql .= ' AND is_available = 1';
$sql .= ' ORDER BY is_available DESC, city, full_name LIMIT 100';
$donors = [];
if ($searchError === '') {
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $donors = $stmt->fetchAll();
}
$pageTitle = 'Find Blood Donors';
require __DIR__ . '/includes/header.php';
?>
<section class="page-banner"><div class="container"><span class="eyebrow eyebrow-light">Community donor directory</span><h1>Find blood donors</h1><p>Search by blood group and city. Donor contact details are shared only with their consent.</p></div></section>
<section class="section"><div class="container"><form class="search-panel" method="get" data-validate data-search-form><label>Blood group<select name="blood_group"><option value="">All blood groups</option><?php foreach (['A+', 'A-', 'B+', 'B-', 'O+', 'O-', 'AB+', 'AB-'] as $blood): ?><option value="<?= e($blood) ?>" <?= $group === $blood ? 'selected' : '' ?>><?= e($blood) ?></option><?php endforeach; ?></select></label><label>City<input type="search" name="city" value="<?= e($city) ?>" maxlength="100" placeholder="Enter a city"></label><label>Show<select name="availability"><option value="available" <?= $availability === 'available' ? 'selected' : '' ?>>Available donors</option><option value="all" <?= $availability === 'all' ? 'selected' : '' ?>>All donors</option></select></label><button class="button" type="submit"><i class="fa-solid fa-magnifying-glass"></i> Search</button></form>
<?php if ($searchError): ?><div class="alert alert-error" role="alert"><?= e($searchError) ?></div><?php endif; ?>
<div class="results-heading"><div><span class="eyebrow">Directory</span><h2><?= count($donors) ?> <?= count($donors) === 1 ? 'donor' : 'donors' ?> found</h2></div></div>
<?php if (!$donors): ?><div class="empty-state"><i class="fa-solid fa-magnifying-glass"></i><h3>No donors found</h3><p>Try changing the blood group or city filter.</p></div><?php else: ?><div class="card-grid three donor-cards">
<?php foreach ($donors as $donor): ?><article class="donor-card"><div class="donor-card-top"><div class="donor-avatar"><i class="fa-solid fa-user"></i></div><span class="blood-badge"><?= e($donor['blood_group']) ?></span></div><h3><?= e($donor['full_name']) ?></h3><p class="donor-city"><i class="fa-solid fa-location-dot"></i> <?= e($donor['city']) ?></p><span class="availability <?= $donor['is_available'] ? 'is-available' : 'not-available' ?>"><span class="status-dot"></span><?= $donor['is_available'] ? 'Available' : 'Not available' ?></span>
<?php if (donor_logged_in() && (int) $_SESSION['donor_id'] !== (int) $donor['id'] && (int) $donor['is_available'] === 1): ?><form class="contact-request-form" action="request.php" method="post"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="contact_request"><input type="hidden" name="donor_id" value="<?= (int) $donor['id'] ?>"><button class="button button-outline button-block" type="submit">Request contact</button></form><?php elseif (!donor_logged_in()): ?><a class="button button-outline button-block" href="login.php">Sign in to request contact</a><?php endif; ?>
</article><?php endforeach; ?></div><?php endif; ?>
<p class="medical-note"><i class="fa-solid fa-circle-info"></i> This directory does not verify blood compatibility or medical eligibility. Consult qualified healthcare professionals.</p></div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>

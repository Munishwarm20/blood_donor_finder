<?php
require_once __DIR__ . '/includes/functions.php';
$donor = require_donor();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $pageTitle = 'Donor Availability';
    require __DIR__ . '/includes/header.php';
    ?>
    <section class="section form-section"><div class="container narrow-container narrow-container-small"><div class="form-heading"><span class="eyebrow">Your donor profile</span><h1>Availability</h1><p>Choose whether your profile appears when people search available donors.</p></div><form class="panel form-stack" method="post"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><label class="availability-choice"><input type="checkbox" name="is_available" value="1" <?= $donor['is_available'] ? 'checked' : '' ?>><span><strong>Available to be contacted</strong><small>When enabled, your donor card is shown in available-donor searches. Contact details remain private until you approve a request.</small></span></label><button class="button" type="submit">Save availability</button></form></div></section>
    <?php
    require __DIR__ . '/includes/footer.php';
    exit;
}
verify_csrf();
$available = isset($_POST['is_available']) ? 1 : 0;
$stmt = db()->prepare('UPDATE donors SET is_available = ? WHERE id = ?');
$stmt->execute([$available, $donor['id']]);
flash('success', 'Your availability has been updated.');
redirect('donor_dashboard.php');

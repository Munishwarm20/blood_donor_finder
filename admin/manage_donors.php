<?php
require_once __DIR__ . '/../includes/documents.php';
require_admin();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $id = filter_var($_POST['donor_id'] ?? null, FILTER_VALIDATE_INT);
    $action = (string) ($_POST['action'] ?? '');
    if (!$id) {
        flash('error', 'Choose a valid donor record.');
        redirect('admin/donors.php');
    }
    if ($action === 'delete') {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $files = $pdo->prepare('SELECT stored_filename FROM documents WHERE donor_id = ? OR blood_request_id IN (SELECT id FROM blood_requests WHERE requester_id = ?)');
            $files->execute([$id, $id]);
            $storedFiles = array_column($files->fetchAll(), 'stored_filename');
            $audit = $pdo->prepare("INSERT INTO document_audit_log (document_id, admin_id, action, previous_status, new_status, notes) SELECT id, ?, 'deleted', verification_status, NULL, 'Removed with donor account' FROM documents WHERE donor_id = ? OR blood_request_id IN (SELECT id FROM blood_requests WHERE requester_id = ?)");
            $audit->execute([$_SESSION['admin_id'], $id, $id]);
            $stmt = $pdo->prepare('DELETE FROM donors WHERE id = ?');
            $stmt->execute([$id]);
            if ($stmt->rowCount() === 0) {
                $pdo->rollBack();
                flash('error', 'Donor record was not found.');
                redirect('admin/donors.php');
            }
            $pdo->commit();
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $exception;
        }
        if (!delete_private_document_files($storedFiles)) {
            flash('error', 'Donor and records were deleted, but a private document file could not be removed. Check the server error log.');
        } else {
            flash('success', 'Donor and related private records were deleted.');
        }
    } elseif ($action === 'availability') {
        $available = filter_var($_POST['is_available'] ?? null, FILTER_VALIDATE_INT);
        if (!in_array($available, [0, 1], true)) {
            flash('error', 'Choose a valid availability status.');
            redirect('admin/manage_donors.php');
        }
        $check = db()->prepare('SELECT id FROM donors WHERE id = ?');
        $check->execute([$id]);
        if (!$check->fetch()) {
            flash('error', 'Donor record was not found.');
            redirect('admin/donors.php');
        }
        $stmt = db()->prepare('UPDATE donors SET is_available = ? WHERE id = ?');
        $stmt->execute([$available, $id]);
        flash('success', 'Donor availability updated.');
    } else {
        flash('error', 'That donor action is not supported.');
    }
    redirect('admin/donors.php');
}
$stmt = db()->query('SELECT id, full_name, blood_group, city, is_available FROM donors ORDER BY full_name LIMIT 500');
$donors = $stmt->fetchAll();
$pageTitle = 'Manage Donor Availability';
require __DIR__ . '/../includes/header.php';
?>
<section class="page-banner"><div class="container"><span class="eyebrow eyebrow-light">Administrator tools</span><h1>Manage donor availability</h1><p>Update visibility for donor profiles. Donors can also manage their own availability.</p></div></section>
<section class="section"><div class="container"><div class="panel content-panel"><div class="panel-heading"><h2>Donor availability</h2><a class="text-link" href="donors.php">All donors</a></div><?php if (!$donors): ?><p class="muted">No donor profiles yet.</p><?php else: ?><div class="table-wrap"><table><thead><tr><th>Donor</th><th>Blood group</th><th>City</th><th>Availability</th><th>Update</th></tr></thead><tbody><?php foreach ($donors as $donor): ?><tr><td><?= e($donor['full_name']) ?></td><td><?= e($donor['blood_group']) ?></td><td><?= e($donor['city']) ?></td><td><?= $donor['is_available'] ? 'Available' : 'Unavailable' ?></td><td><form class="inline-actions" method="post"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="availability"><input type="hidden" name="donor_id" value="<?= (int) $donor['id'] ?>"><select name="is_available"><option value="1" <?= $donor['is_available'] ? 'selected' : '' ?>>Available</option><option value="0" <?= !$donor['is_available'] ? 'selected' : '' ?>>Unavailable</option></select><button class="button button-small" type="submit">Save</button></form></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></div></div></section>
<?php require __DIR__ . '/../includes/footer.php'; ?>

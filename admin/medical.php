<?php
require_once __DIR__ . '/../includes/documents.php';
$admin = require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    if (($_POST['action'] ?? '') !== 'delete_requested_medical') {
        flash('error', 'That medical information action is not supported.');
        redirect('admin/medical.php');
    }
    $donorId = filter_var($_POST['donor_id'] ?? null, FILTER_VALIDATE_INT);
    if (!$donorId) {
        flash('error', 'Choose a valid donor.');
        redirect('admin/medical.php');
    }
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare('SELECT id, deletion_requested_at FROM donor_medical_information WHERE donor_id = ? FOR UPDATE');
        $stmt->execute([$donorId]);
        $medical = $stmt->fetch();
        if (!$medical || !$medical['deletion_requested_at']) {
            $pdo->rollBack();
            flash('error', 'There is no pending deletion request for this donor.');
            redirect('admin/medical.php');
        }
        $filesQuery = $pdo->prepare("SELECT id, stored_filename, verification_status FROM documents WHERE owner_type = 'donor' AND donor_id = ? AND document_type = 'medical_clearance'");
        $filesQuery->execute([$donorId]);
        $documents = $filesQuery->fetchAll();
        $storedFiles = array_column($documents, 'stored_filename');
        $audit = $pdo->prepare("INSERT INTO document_audit_log (document_id, admin_id, action, previous_status, new_status, notes) VALUES (?, ?, 'deleted', ?, NULL, 'Removed after donor deletion request')");
        foreach ($documents as $document) {
            $audit->execute([$document['id'], $admin['id'], $document['verification_status']]);
        }
        $removeDocuments = $pdo->prepare("DELETE FROM documents WHERE owner_type = 'donor' AND donor_id = ? AND document_type = 'medical_clearance'");
        $removeDocuments->execute([$donorId]);
        $removeMedical = $pdo->prepare('DELETE FROM donor_medical_information WHERE donor_id = ?');
        $removeMedical->execute([$donorId]);
        $pdo->commit();
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $exception;
    }
    if (!delete_private_document_files($storedFiles)) {
        flash('error', 'Medical data was deleted, but a private document file could not be removed. Check the server error log.');
    } else {
        flash('success', 'Donor medical information and its private clearance document were securely deleted.');
    }
    redirect('admin/medical.php');
}

$stmt = db()->query(
    'SELECT mi.*, donor.full_name, donor.blood_group, donor.city, donor.email ' .
    'FROM donor_medical_information mi JOIN donors donor ON donor.id = mi.donor_id ' .
    'ORDER BY (mi.deletion_requested_at IS NOT NULL) DESC, mi.updated_at DESC LIMIT 300'
);
$medicalRows = $stmt->fetchAll();
$donorDocuments = [];
if ($medicalRows) {
    $donorIds = array_map(static function (array $row): int { return (int) $row['donor_id']; }, $medicalRows);
    $placeholders = implode(',', array_fill(0, count($donorIds), '?'));
    $stmt = db()->prepare("SELECT id, donor_id, original_filename, verification_status FROM documents WHERE owner_type = 'donor' AND document_type = 'medical_clearance' AND donor_id IN ($placeholders)");
    $stmt->execute($donorIds);
    foreach ($stmt->fetchAll() as $document) {
        $donorDocuments[(int) $document['donor_id']] = $document;
    }
}
$pageTitle = 'Donor Medical Information Review';
require __DIR__ . '/../includes/header.php';
?>
<section class="page-banner"><div class="container"><span class="eyebrow eyebrow-light">Restricted administrator access</span><h1>Donor medical information</h1><p>Review only information donors consented to share. Do not use this information to determine donor eligibility.</p></div></section>
<section class="section"><div class="container">
    <nav class="admin-page-links" aria-label="Admin management"><a href="requests.php">Requests</a><a href="documents.php?type=patient">Patient documents</a><a href="documents.php?type=donor">Donor documents</a><a href="medical.php" aria-current="page">Medical information</a></nav>
    <div class="alert alert-warning">Medical information is sensitive and self-reported. Final donor eligibility must be determined by qualified medical professionals.</div>
    <div class="panel content-panel"><div class="panel-heading"><h2><?= count($medicalRows) ?> consented record<?= count($medicalRows) === 1 ? '' : 's' ?></h2></div>
        <?php if (!$medicalRows): ?><p class="muted">No donors have provided optional medical information.</p><?php else: ?>
            <div class="table-wrap"><table><thead><tr><th>Donor</th><th>Medical information</th><th>Previous donation</th><th>Clearance document</th><th>Deletion request</th><th>Action</th></tr></thead><tbody>
            <?php foreach ($medicalRows as $row): ?>
                <tr>
                    <td><?= e($row['full_name']) ?><br><small><?= e($row['blood_group']) ?> · <?= e($row['city']) ?><br><?= e($row['email']) ?></small></td>
                    <td class="medical-review-content"><strong>Conditions:</strong> <?= e($row['medical_conditions'] ?: 'Not provided') ?><br><strong>Medication:</strong> <?= e($row['current_medication'] ?: 'Not provided') ?><br><strong>Declaration:</strong> <?= e($row['health_declaration'] ?: 'Not provided') ?><br><small>Consent recorded <?= e(date('M j, Y', strtotime($row['consent_at']))) ?></small></td>
                    <td><?= $row['previous_donation_date'] ? e(date('M j, Y', strtotime($row['previous_donation_date']))) : 'Not provided' ?></td>
                    <td><?php $document = $donorDocuments[(int) $row['donor_id']] ?? null; if ($document): ?><a href="../document.php?id=<?= (int) $document['id'] ?>"><?= e($document['original_filename']) ?></a><br><span class="status-pill status-<?= e($document['verification_status']) ?>"><?= e(ucfirst($document['verification_status'])) ?></span><?php else: ?><span class="muted">None</span><?php endif; ?></td>
                    <td><?php if ($row['deletion_requested_at']): ?><span class="deletion-request">Requested <?= e(date('M j, Y', strtotime($row['deletion_requested_at']))) ?></span><?php else: ?><span class="muted">No request</span><?php endif; ?></td>
                    <td><?php if ($row['deletion_requested_at']): ?><form method="post" data-confirm="Permanently delete this donor's medical information and clearance document?"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="delete_requested_medical"><input type="hidden" name="donor_id" value="<?= (int) $row['donor_id'] ?>"><button class="button button-small button-danger" type="submit">Delete requested data</button></form><?php else: ?><span class="muted">—</span><?php endif; ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody></table></div>
        <?php endif; ?>
    </div>
</div></section>
<?php require __DIR__ . '/../includes/footer.php'; ?>

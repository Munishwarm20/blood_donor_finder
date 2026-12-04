<?php
require_once __DIR__ . '/../includes/documents.php';
$admin = require_admin();
$type = (string) ($_POST['type'] ?? $_GET['type'] ?? 'patient');
if (!in_array($type, ['patient', 'donor'], true)) $type = 'patient';
$ownerType = $type === 'patient' ? 'blood_request' : 'donor';
$returnPath = 'admin/documents.php?type=' . $type;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $documentId = filter_var($_POST['document_id'] ?? null, FILTER_VALIDATE_INT);
    $action = (string) ($_POST['action'] ?? '');
    if (!$documentId) {
        flash('error', 'Choose a valid document.');
        redirect($returnPath);
    }

    $pdo = db();
    if ($action === 'verify') {
        $status = (string) ($_POST['verification_status'] ?? '');
        $note = trim((string) ($_POST['notes'] ?? ''));
        if (!in_array($status, ['pending', 'verified', 'rejected'], true) || strlen($note) > 500) {
            flash('error', 'Choose a valid verification status and keep notes under 500 characters.');
            redirect($returnPath);
        }
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('SELECT id, verification_status FROM documents WHERE id = ? AND owner_type = ? FOR UPDATE');
            $stmt->execute([$documentId, $ownerType]);
            $document = $stmt->fetch();
            if (!$document) {
                $pdo->rollBack();
                flash('error', 'Document was not found.');
                redirect($returnPath);
            }
            $stmt = $pdo->prepare('UPDATE documents SET verification_status = ?, verified_at = IF(? = \'verified\', CURRENT_TIMESTAMP, NULL), verified_by = IF(? = \'verified\', ?, NULL) WHERE id = ?');
            $stmt->execute([$status, $status, $status, $admin['id'], $documentId]);
            $audit = $pdo->prepare('INSERT INTO document_audit_log (document_id, admin_id, action, previous_status, new_status, notes) VALUES (?, ?, \'verification_changed\', ?, ?, ?)');
            $audit->execute([$documentId, $admin['id'], $document['verification_status'], $status, $note !== '' ? $note : null]);
            $pdo->commit();
            flash('success', 'Document status updated and recorded in the audit log.');
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $exception;
        }
    } elseif ($action === 'delete') {
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('SELECT id, stored_filename, verification_status FROM documents WHERE id = ? AND owner_type = ? FOR UPDATE');
            $stmt->execute([$documentId, $ownerType]);
            $document = $stmt->fetch();
            if (!$document) {
                $pdo->rollBack();
                flash('error', 'Document was not found.');
                redirect($returnPath);
            }
            $audit = $pdo->prepare('INSERT INTO document_audit_log (document_id, admin_id, action, previous_status, new_status, notes) VALUES (?, ?, \'deleted\', ?, NULL, \'Removed by administrator\')');
            $audit->execute([$documentId, $admin['id'], $document['verification_status']]);
            $stmt = $pdo->prepare('DELETE FROM documents WHERE id = ?');
            $stmt->execute([$documentId]);
            $pdo->commit();
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $exception;
        }
        if (!delete_private_document_files([$document['stored_filename']])) {
            flash('error', 'Document metadata was removed, but the private file could not be deleted. Check the server error log.');
        } else {
            flash('success', 'Document and private file were deleted securely.');
        }
    } else {
        flash('error', 'That document action is not supported.');
    }
    redirect($returnPath);
}

$statusFilter = (string) ($_GET['status'] ?? '');
if (!in_array($statusFilter, ['', 'pending', 'verified', 'rejected'], true)) $statusFilter = '';
$sql = 'SELECT doc.*, donor.full_name AS donor_name, req.patient_name, req.blood_group, req.city AS request_city FROM documents doc LEFT JOIN donors donor ON donor.id = doc.donor_id LEFT JOIN blood_requests req ON req.id = doc.blood_request_id WHERE doc.owner_type = ?';
$params = [$ownerType];
if ($statusFilter !== '') {
    $sql .= ' AND doc.verification_status = ?';
    $params[] = $statusFilter;
}
$sql .= ' ORDER BY CASE doc.verification_status WHEN \'pending\' THEN 0 WHEN \'rejected\' THEN 1 ELSE 2 END, doc.uploaded_at DESC LIMIT 300';
$stmt = db()->prepare($sql);
$stmt->execute($params);
$documents = $stmt->fetchAll();
$auditRows = [];
if ($documents) {
    $documentIds = array_map(static function (array $document): int { return (int) $document['id']; }, $documents);
    $placeholders = implode(',', array_fill(0, count($documentIds), '?'));
    $stmt = db()->prepare("SELECT log.document_id, log.action, log.previous_status, log.new_status, log.notes, log.created_at, admin.username FROM document_audit_log log LEFT JOIN admin ON admin.id = log.admin_id WHERE log.document_id IN ($placeholders) ORDER BY log.created_at DESC");
    $stmt->execute($documentIds);
    foreach ($stmt->fetchAll() as $audit) {
        $auditRows[(int) $audit['document_id']][] = $audit;
    }
}
$documentTypeLabels = [
    'medical_clearance' => 'Donor medical clearance',
    'hospital_requirement_note' => 'Hospital blood requirement note',
    'doctor_supporting_document' => 'Doctor supporting document',
];
$pageTitle = $type === 'patient' ? 'Patient Document Verification' : 'Donor Document Verification';
require __DIR__ . '/../includes/header.php';
?>
<section class="page-banner"><div class="container"><span class="eyebrow eyebrow-light">Restricted administrator access</span><h1><?= e($pageTitle) ?></h1><p>Documents are stored outside the public web directory and served only after authorization.</p></div></section>
<section class="section"><div class="container">
    <nav class="admin-page-links" aria-label="Admin management"><a href="requests.php">Requests</a><a href="documents.php?type=patient" <?= $type === 'patient' ? 'aria-current="page"' : '' ?>>Patient documents</a><a href="documents.php?type=donor" <?= $type === 'donor' ? 'aria-current="page"' : '' ?>>Donor documents</a><a href="medical.php">Medical information</a></nav>
    <form class="search-panel" method="get"><input type="hidden" name="type" value="<?= e($type) ?>"><label>Verification status<select name="status"><option value="">All statuses</option><?php foreach (['pending', 'verified', 'rejected'] as $status): ?><option value="<?= e($status) ?>" <?= $statusFilter === $status ? 'selected' : '' ?>><?= e(ucfirst($status)) ?></option><?php endforeach; ?></select></label><button class="button" type="submit">Filter documents</button></form>
    <div class="panel content-panel">
        <div class="panel-heading"><h2><?= count($documents) ?> document<?= count($documents) === 1 ? '' : 's' ?></h2></div>
        <?php if (!$documents): ?><p class="muted">No documents match this view.</p><?php else: ?>
            <div class="table-wrap"><table><thead><tr><th>File</th><th>Owner</th><th>Uploaded</th><th>Status</th><th>Verification</th></tr></thead><tbody>
            <?php foreach ($documents as $document): ?>
                <tr>
                    <td><a href="../document.php?id=<?= (int) $document['id'] ?>"><?= e($document['original_filename']) ?></a><br><small><?= e($documentTypeLabels[$document['document_type']] ?? 'Supporting document') ?> · <?= number_format((int) $document['file_size'] / 1048576, 2) ?> MB</small></td>
                    <td><?php if ($type === 'donor'): ?><?= e($document['donor_name'] ?? 'Donor record unavailable') ?><?php else: ?><?= e($document['patient_name'] ?? 'Request record unavailable') ?><br><small><?= e($document['blood_group'] ?? '') ?> · <?= e($document['request_city'] ?? '') ?></small><?php endif; ?></td>
                    <td><?= e(date('M j, Y H:i', strtotime($document['uploaded_at']))) ?></td>
                    <td><span class="status-pill status-<?= e($document['verification_status']) ?>"><?= e(ucfirst($document['verification_status'])) ?></span></td>
                    <td>
                        <form class="document-review-form" method="post"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="type" value="<?= e($type) ?>"><input type="hidden" name="document_id" value="<?= (int) $document['id'] ?>"><input type="hidden" name="action" value="verify">
                            <div class="inline-actions"><select name="verification_status"><?php foreach (['pending', 'verified', 'rejected'] as $status): ?><option value="<?= e($status) ?>" <?= $document['verification_status'] === $status ? 'selected' : '' ?>><?= e(ucfirst($status)) ?></option><?php endforeach; ?></select><input class="document-note" name="notes" maxlength="500" placeholder="Optional review note"><button class="button button-small" type="submit">Save</button></div>
                        </form>
                        <?php if (!empty($auditRows[(int) $document['id']])): ?><details class="audit-history"><summary>Verification audit</summary><div class="table-wrap"><table><thead><tr><th>When</th><th>Action</th><th>Status</th><th>Admin / note</th></tr></thead><tbody><?php foreach ($auditRows[(int) $document['id']] as $audit): ?><tr><td><?= e(date('M j, Y H:i', strtotime($audit['created_at']))) ?></td><td><?= e(ucwords(str_replace('_', ' ', $audit['action']))) ?></td><td><?= e($audit['previous_status'] ?? '—') ?> → <?= e($audit['new_status'] ?? '—') ?></td><td><?= e($audit['username'] ?? 'System') ?><?= $audit['notes'] ? ': ' . e($audit['notes']) : '' ?></td></tr><?php endforeach; ?></tbody></table></div></details><?php endif; ?>
                        <form method="post" data-confirm="Permanently delete this document and its private file?"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="type" value="<?= e($type) ?>"><input type="hidden" name="document_id" value="<?= (int) $document['id'] ?>"><input type="hidden" name="action" value="delete"><button class="button button-small button-danger" type="submit">Delete document</button></form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody></table></div>
        <?php endif; ?>
    </div>
</div></section>
<?php require __DIR__ . '/../includes/footer.php'; ?>

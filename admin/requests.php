<?php
require_once __DIR__ . '/../includes/documents.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $id = filter_var($_POST['request_id'] ?? null, FILTER_VALIDATE_INT);
    $action = (string) ($_POST['action'] ?? '');
    if (!$id) {
        flash('error', 'Choose a valid request.');
        redirect('admin/requests.php');
    }
    if ($action === 'status') {
        $status = (string) ($_POST['status'] ?? '');
        $allowedStatuses = ['pending', 'under_review', 'verified', 'donor_found', 'completed', 'rejected', 'in_progress', 'cancelled'];
        if (!in_array($status, $allowedStatuses, true)) {
            flash('error', 'Choose a valid request status.');
            redirect('admin/requests.php');
        }
        $check = db()->prepare('SELECT id FROM blood_requests WHERE id = ?');
        $check->execute([$id]);
        if (!$check->fetch()) {
            flash('error', 'Blood request was not found.');
            redirect('admin/requests.php');
        }
        $stmt = db()->prepare('UPDATE blood_requests SET status = ? WHERE id = ?');
        $stmt->execute([$status, $id]);
        flash('success', 'Request status updated.');
    } elseif ($action === 'delete') {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $files = $pdo->prepare("SELECT stored_filename FROM documents WHERE owner_type = 'blood_request' AND blood_request_id = ?");
            $files->execute([$id]);
            $storedFiles = array_column($files->fetchAll(), 'stored_filename');
            $audit = $pdo->prepare("INSERT INTO document_audit_log (document_id, admin_id, action, previous_status, new_status, notes) SELECT id, ?, 'deleted', verification_status, NULL, 'Removed with blood request' FROM documents WHERE owner_type = 'blood_request' AND blood_request_id = ?");
            $audit->execute([$_SESSION['admin_id'], $id]);
            $stmt = $pdo->prepare('DELETE FROM blood_requests WHERE id = ?');
            $stmt->execute([$id]);
            if ($stmt->rowCount() === 0) {
                $pdo->rollBack();
                flash('error', 'Blood request was not found.');
                redirect('admin/requests.php');
            }
            $pdo->commit();
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $exception;
        }
        if (!delete_private_document_files($storedFiles)) {
            flash('error', 'The request was deleted, but a private document file could not be removed. Check the server error log.');
        } else {
            flash('success', 'Blood request and its private documents were deleted.');
        }
    } else {
        flash('error', 'That request action is not supported.');
    }
    redirect('admin/requests.php');
}

$group = trim((string) ($_GET['blood_group'] ?? ''));
$purpose = trim((string) ($_GET['purpose'] ?? ''));
$city = trim((string) ($_GET['city'] ?? ''));
$priority = trim((string) ($_GET['priority'] ?? ''));
$statusFilter = trim((string) ($_GET['status'] ?? ''));
$purposes = ['surgery', 'accident', 'anaemia', 'cancer_treatment', 'pregnancy_related_care', 'other'];
$statuses = ['pending', 'under_review', 'verified', 'donor_found', 'completed', 'rejected', 'in_progress', 'cancelled'];
if ($group !== '' && !valid_blood_group($group)) $group = '';
if ($purpose !== '' && !in_array($purpose, $purposes, true)) $purpose = '';
if (!in_array($priority, ['', 'normal', 'emergency'], true)) $priority = '';
if ($statusFilter !== '' && !in_array($statusFilter, $statuses, true)) $statusFilter = '';
if (strlen($city) > 100) $city = substr($city, 0, 100);

$sql = 'SELECT br.*, d.full_name AS requester_name, d.email AS requester_email FROM blood_requests br JOIN donors d ON d.id = br.requester_id WHERE 1=1';
$params = [];
if ($group !== '') { $sql .= ' AND br.blood_group = ?'; $params[] = $group; }
if ($purpose !== '') { $sql .= ' AND br.purpose = ?'; $params[] = $purpose; }
if ($city !== '') { $sql .= ' AND br.city LIKE ?'; $params[] = '%' . $city . '%'; }
if ($priority !== '') { $sql .= ' AND br.priority = ?'; $params[] = $priority; }
if ($statusFilter !== '') { $sql .= ' AND br.status = ?'; $params[] = $statusFilter; }
$sql .= " ORDER BY (br.priority = 'emergency') DESC, br.required_date ASC, br.created_at DESC LIMIT 300";
$stmt = db()->prepare($sql);
$stmt->execute($params);
$requests = $stmt->fetchAll();
$requestDocuments = [];
if ($requests) {
    $requestIds = array_map(static function (array $request): int { return (int) $request['id']; }, $requests);
    $placeholders = implode(',', array_fill(0, count($requestIds), '?'));
    $stmt = db()->prepare("SELECT id, blood_request_id, document_type, original_filename, verification_status FROM documents WHERE owner_type = 'blood_request' AND blood_request_id IN ($placeholders) ORDER BY uploaded_at DESC");
    $stmt->execute($requestIds);
    foreach ($stmt->fetchAll() as $document) {
        $requestDocuments[(int) $document['blood_request_id']][] = $document;
    }
}
$pageTitle = 'Manage Blood Requests';
require __DIR__ . '/../includes/header.php';
?>
<section class="page-banner"><div class="container"><span class="eyebrow eyebrow-light">Administrator tools</span><h1>Blood requests</h1><p>Review request details and documents. This service does not verify medical compatibility or patient eligibility.</p></div></section>
<section class="section"><div class="container">
    <nav class="admin-page-links" aria-label="Admin management"><a href="requests.php" aria-current="page">Requests</a><a href="documents.php?type=patient">Patient documents</a><a href="documents.php?type=donor">Donor documents</a><a href="medical.php">Medical information</a></nav>
    <form class="search-panel filter-grid" method="get">
        <label>Blood group<select name="blood_group"><option value="">All groups</option><?php foreach (['A+', 'A-', 'B+', 'B-', 'O+', 'O-', 'AB+', 'AB-'] as $blood): ?><option value="<?= e($blood) ?>" <?= $group === $blood ? 'selected' : '' ?>><?= e($blood) ?></option><?php endforeach; ?></select></label>
        <label>Purpose<select name="purpose"><option value="">All purposes</option><?php foreach ($purposes as $option): ?><option value="<?= e($option) ?>" <?= $purpose === $option ? 'selected' : '' ?>><?= e(ucwords(str_replace('_', ' ', $option))) ?></option><?php endforeach; ?></select></label>
        <label>City<input type="search" name="city" maxlength="100" value="<?= e($city) ?>"></label>
        <label>Priority<select name="priority"><option value="">All priorities</option><option value="normal" <?= $priority === 'normal' ? 'selected' : '' ?>>Normal</option><option value="emergency" <?= $priority === 'emergency' ? 'selected' : '' ?>>Emergency</option></select></label>
        <label>Status<select name="status"><option value="">All statuses</option><?php foreach ($statuses as $option): ?><option value="<?= e($option) ?>" <?= $statusFilter === $option ? 'selected' : '' ?>><?= e(request_status_label($option)) ?></option><?php endforeach; ?></select></label>
        <button class="button" type="submit"><i class="fa-solid fa-filter"></i> Filter requests</button>
    </form>
    <div class="panel content-panel">
        <div class="panel-heading"><h2><?= count($requests) ?> request<?= count($requests) === 1 ? '' : 's' ?></h2></div>
        <?php if (!$requests): ?><p class="muted">No blood requests match these filters.</p><?php else: ?>
            <div class="table-wrap"><table><thead><tr><th>Need</th><th>Patient / purpose</th><th>Hospital / date</th><th>Requester</th><th>Documents</th><th>Status</th><th>Update</th></tr></thead><tbody>
            <?php foreach ($requests as $request): ?>
                <tr>
                    <td><span class="blood-badge blood-badge-small"><?= e($request['blood_group']) ?></span><br><strong><?= (int) $request['units_required'] ?> units</strong><br><?php if ($request['priority'] === 'emergency'): ?><span class="priority-badge priority-emergency">Emergency</span><?php else: ?><span class="priority-badge">Normal</span><?php endif; ?></td>
                    <td><?= e($request['patient_name']) ?><br><small>Age <?= $request['patient_age'] === null ? 'not provided' : (int) $request['patient_age'] ?></small><br><small><?= e(ucwords(str_replace('_', ' ', $request['purpose']))) ?><?= $request['other_purpose'] ? ': ' . e($request['other_purpose']) : '' ?></small><?php if ($request['additional_information']): ?><details><summary>Additional information</summary><?= nl2br(e($request['additional_information'])) ?></details><?php endif; ?></td>
                    <td><?= e($request['hospital_name']) ?><br><small><?= e($request['hospital_address']) ?>, <?= e($request['city']) ?></small><br><small>Required: <?= $request['required_date'] ? e(date('M j, Y', strtotime($request['required_date']))) : 'not recorded' ?></small></td>
                    <td><?= e($request['requester_name']) ?><br><a href="mailto:<?= e($request['requester_email']) ?>"><?= e($request['requester_email']) ?></a><br><small><?= e($request['contact_number']) ?></small></td>
                    <td><?php if (empty($requestDocuments[(int) $request['id']])): ?><span class="muted">None</span><?php else: foreach ($requestDocuments[(int) $request['id']] as $document): ?><div class="document-review-row"><a href="../document.php?id=<?= (int) $document['id'] ?>"><?= e($document['original_filename']) ?></a><span class="status-pill status-<?= e($document['verification_status']) ?>"><?= e(ucfirst($document['verification_status'])) ?></span></div><?php endforeach; endif; ?></td>
                    <td><span class="status-pill status-<?= e(normalized_request_status($request['status'])) ?>"><?= e(request_status_label($request['status'])) ?></span></td>
                    <td>
                        <form class="inline-actions" method="post"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="request_id" value="<?= (int) $request['id'] ?>"><input type="hidden" name="action" value="status"><select name="status"><?php foreach (['pending', 'under_review', 'verified', 'donor_found', 'completed', 'rejected'] as $option): ?><option value="<?= e($option) ?>" <?= normalized_request_status($request['status']) === $option && !in_array($request['status'], ['in_progress', 'cancelled'], true) ? 'selected' : '' ?>><?= e(request_status_label($option)) ?></option><?php endforeach; ?><?php if (in_array($request['status'], ['in_progress', 'cancelled'], true)): ?><option value="<?= e($request['status']) ?>" selected><?= e(request_status_label($request['status'])) ?> (legacy)</option><?php endif; ?></select><button class="button button-small" type="submit">Save</button></form>
                        <form method="post" data-confirm="Delete this request and its private supporting documents?"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="request_id" value="<?= (int) $request['id'] ?>"><input type="hidden" name="action" value="delete"><button class="button button-small button-danger" type="submit">Delete</button></form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody></table></div>
        <?php endif; ?>
    </div>
    <p class="medical-note"><i class="fa-solid fa-circle-info"></i> Donor and patient eligibility and compatibility must be assessed by qualified healthcare professionals.</p>
</div></section>
<?php require __DIR__ . '/../includes/footer.php'; ?>

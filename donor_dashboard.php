<?php
require_once __DIR__ . '/includes/functions.php';
$donor = require_donor();
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'contact_response') {
    verify_csrf();
    $contactId = filter_var($_POST['contact_id'] ?? null, FILTER_VALIDATE_INT);
    $decision = (string) ($_POST['decision'] ?? '');
    if (!$contactId || !in_array($decision, ['approved', 'declined'], true)) {
        flash('error', 'That contact response is not valid.');
        redirect('donor_dashboard.php');
    }
    $stmt = db()->prepare("UPDATE contact_requests SET status = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ? AND donor_id = ? AND status = 'pending'");
    $stmt->execute([$decision, $contactId, $donor['id']]);
    flash($stmt->rowCount() ? 'success' : 'error', $stmt->rowCount() ? 'Your contact decision has been saved.' : 'That request is no longer pending.');
    redirect('donor_dashboard.php');
}

$stmt = db()->prepare('SELECT * FROM donor_medical_information WHERE donor_id = ? LIMIT 1');
$stmt->execute([$donor['id']]);
$medical = $stmt->fetch() ?: null;
$stmt = db()->prepare("SELECT id, original_filename, verification_status FROM documents WHERE owner_type = 'donor' AND owner_id = ? AND document_type = 'medical_clearance' LIMIT 1");
$stmt->execute([$donor['id']]);
$medicalDocument = $stmt->fetch() ?: null;

$stmt = db()->prepare('SELECT id, patient_name, patient_age, blood_group, units_required, purpose, other_purpose, city, hospital_name, hospital_address, required_date, priority, status, created_at FROM blood_requests WHERE requester_id = ? ORDER BY created_at DESC');
$stmt->execute([$donor['id']]);
$myRequests = $stmt->fetchAll();
$requestDocuments = [];
if ($myRequests) {
    $requestIds = array_map(static function (array $request): int { return (int) $request['id']; }, $myRequests);
    $placeholders = implode(',', array_fill(0, count($requestIds), '?'));
    $stmt = db()->prepare("SELECT id, blood_request_id, document_type, original_filename, verification_status FROM documents WHERE owner_type = 'blood_request' AND blood_request_id IN ($placeholders) ORDER BY uploaded_at DESC");
    $stmt->execute($requestIds);
    foreach ($stmt->fetchAll() as $document) {
        $requestDocuments[(int) $document['blood_request_id']][] = $document;
    }
}

$stmt = db()->prepare("SELECT cr.id, cr.status, cr.created_at, d.full_name, d.blood_group, d.city FROM contact_requests cr JOIN donors d ON d.id = cr.requester_id WHERE cr.donor_id = ? ORDER BY cr.created_at DESC");
$stmt->execute([$donor['id']]);
$incomingContacts = $stmt->fetchAll();
$stmt = db()->prepare("SELECT cr.id, cr.status, cr.created_at, d.full_name, d.blood_group, d.city, d.phone, d.email FROM contact_requests cr JOIN donors d ON d.id = cr.donor_id WHERE cr.requester_id = ? ORDER BY cr.created_at DESC");
$stmt->execute([$donor['id']]);
$outgoingContacts = $stmt->fetchAll();
$pageTitle = 'My Dashboard';
require __DIR__ . '/includes/header.php';
?>
<section class="page-banner"><div class="container"><span class="eyebrow eyebrow-light">Your LifeDrop account</span><h1>Welcome, <?= e($donor['full_name']) ?></h1><p>Thank you for being part of a community that cares.</p></div></section>
<section class="section"><div class="container">
    <div class="dashboard-grid">
        <aside class="panel profile-summary">
            <div class="profile-avatar"><i class="fa-solid fa-user"></i></div>
            <h2><?= e($donor['full_name']) ?></h2>
            <span class="blood-badge"><?= e($donor['blood_group']) ?></span>
            <p><i class="fa-solid fa-location-dot"></i> <?= e($donor['city']) ?></p>
            <span class="availability <?= $donor['is_available'] ? 'is-available' : 'not-available' ?>"><span class="status-dot"></span><?= $donor['is_available'] ? 'Available to donate' : 'Not available' ?></span>
            <div class="profile-actions">
                <a class="button button-outline button-block" href="profile.php"><i class="fa-regular fa-pen-to-square"></i> Edit profile &amp; medical info</a>
                <a class="button button-outline button-block" href="availability.php"><i class="fa-solid fa-toggle-on"></i> Update availability</a>
                <a class="button button-block" href="request.php"><i class="fa-solid fa-plus"></i> Request blood</a>
            </div>
        </aside>
        <div class="dashboard-main">
            <div class="dashboard-title"><div><span class="eyebrow">Account overview</span><h2>Your activity</h2></div><a class="text-link" href="search.php">Find donors <i class="fa-solid fa-arrow-right"></i></a></div>

            <section class="panel content-panel medical-summary-panel">
                <div class="panel-heading"><div><h3>Private medical information</h3><p>Visible only to you and authorized administrators. Eligibility is determined by medical professionals.</p></div><a class="text-link" href="profile.php">Manage</a></div>
                <?php if (!$medical): ?><p class="muted">No optional medical information is saved.</p><?php else: ?>
                    <div class="medical-summary">
                        <p><strong>Previous donation:</strong> <?= $medical['previous_donation_date'] ? e(date('M j, Y', strtotime($medical['previous_donation_date']))) : 'Not provided' ?></p>
                        <p><strong>Medical clearance:</strong>
                            <?php if ($medicalDocument): ?><a href="document.php?id=<?= (int) $medicalDocument['id'] ?>"><?= e($medicalDocument['original_filename']) ?></a> <span class="status-pill status-<?= e($medicalDocument['verification_status']) ?>"><?= e(ucfirst($medicalDocument['verification_status'])) ?></span>
                            <?php else: ?>Not uploaded<?php endif; ?>
                        </p>
                        <?php if ($medical['deletion_requested_at']): ?><p class="alert alert-warning">Medical information deletion request is pending administrator review.</p><?php endif; ?>
                    </div>
                <?php endif; ?>
            </section>

            <section class="panel content-panel">
                <div class="panel-heading"><div><h3>Contact requests for you</h3><p>Approve a request to share your contact details with the requester.</p></div></div>
                <?php if (!$incomingContacts): ?><p class="muted">No incoming contact requests yet.</p><?php else: ?>
                    <div class="table-wrap"><table><thead><tr><th>Requester</th><th>Blood group</th><th>City</th><th>Received</th><th>Decision</th></tr></thead><tbody>
                    <?php foreach ($incomingContacts as $contact): ?><tr><td><?= e($contact['full_name']) ?></td><td><span class="blood-badge blood-badge-small"><?= e($contact['blood_group']) ?></span></td><td><?= e($contact['city']) ?></td><td><?= e(date('M j, Y', strtotime($contact['created_at']))) ?></td><td>
                        <?php if ($contact['status'] === 'pending'): ?><form class="inline-actions" method="post"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="contact_response"><input type="hidden" name="contact_id" value="<?= (int) $contact['id'] ?>"><button class="button button-small" name="decision" value="approved">Approve</button><button class="button button-small button-muted" name="decision" value="declined">Decline</button></form>
                        <?php else: ?><span class="status-pill status-<?= e($contact['status']) ?>"><?= e(ucfirst($contact['status'])) ?></span><?php endif; ?>
                    </td></tr><?php endforeach; ?>
                    </tbody></table></div>
                <?php endif; ?>
            </section>

            <section class="panel content-panel">
                <div class="panel-heading"><div><h3>Contact requests you sent</h3><p>Donor details appear here only after they approve.</p></div></div>
                <?php if (!$outgoingContacts): ?><p class="muted">You have not requested donor contact yet.</p><?php else: ?>
                    <div class="table-wrap"><table><thead><tr><th>Donor</th><th>Blood group</th><th>Status / contact</th></tr></thead><tbody>
                    <?php foreach ($outgoingContacts as $contact): ?><tr><td><?= e($contact['full_name']) ?><br><small><?= e($contact['city']) ?></small></td><td><?= e($contact['blood_group']) ?></td><td>
                        <?php if ($contact['status'] === 'approved'): ?><a href="tel:<?= e($contact['phone']) ?>"><?= e($contact['phone']) ?></a><br><a href="mailto:<?= e($contact['email']) ?>"><?= e($contact['email']) ?></a>
                        <?php else: ?><span class="status-pill status-<?= e($contact['status']) ?>"><?= e(ucfirst($contact['status'])) ?></span><?php endif; ?>
                    </td></tr><?php endforeach; ?>
                    </tbody></table></div>
                <?php endif; ?>
            </section>

            <section class="panel content-panel">
                <div class="panel-heading"><div><h3>My blood requests</h3><p>Track request progress and supporting document verification.</p></div><a class="button button-small" href="request.php">New request</a></div>
                <?php if (!$myRequests): ?><p class="muted">You have not submitted any blood requests.</p><?php else: ?>
                    <div class="request-track-list">
                        <?php foreach ($myRequests as $request): ?>
                            <?php
                            $normalizedStatus = normalized_request_status($request['status']);
                            $timeline = ['pending' => 'Pending', 'under_review' => 'Under Review', 'verified' => 'Verified', 'donor_found' => 'Donor Found', 'completed' => 'Completed'];
                            $currentStep = array_search($normalizedStatus, array_keys($timeline), true);
                            ?>
                            <article class="request-track-card">
                                <div class="request-track-heading">
                                    <div><span class="blood-badge blood-badge-small"><?= e($request['blood_group']) ?></span> <strong><?= e($request['patient_name']) ?></strong></div>
                                    <?php if ($request['priority'] === 'emergency'): ?><span class="priority-badge priority-emergency"><i class="fa-solid fa-triangle-exclamation"></i> Emergency</span><?php else: ?><span class="priority-badge">Normal priority</span><?php endif; ?>
                                </div>
                                <p><?= (int) $request['units_required'] ?> unit(s) · <?= e(ucwords(str_replace('_', ' ', $request['purpose']))) ?> · <?= e($request['city']) ?> · <?= $request['required_date'] ? e(date('M j, Y', strtotime($request['required_date']))) : 'Date not recorded' ?></p>
                                <div class="request-timeline" aria-label="Request status: <?= e(request_status_label($request['status'])) ?>">
                                    <?php foreach ($timeline as $key => $label): ?>
                                        <?php $step = array_search($key, array_keys($timeline), true); $stepClass = $normalizedStatus === 'rejected' ? ($step === 0 ? 'timeline-complete' : '') : ($step < $currentStep ? 'timeline-complete' : ($step === $currentStep ? 'timeline-active' : '')); ?>
                                        <div class="timeline-step <?= e($stepClass) ?>"><span class="timeline-dot"></span><span><?= e($label) ?></span></div>
                                    <?php endforeach; ?>
                                </div>
                                <?php if ($normalizedStatus === 'rejected'): ?><p class="request-rejected"><i class="fa-solid fa-circle-xmark"></i> This request was rejected. Contact the administrator for more information.</p><?php endif; ?>
                                <?php if (!empty($requestDocuments[(int) $request['id']])): ?>
                                    <div class="request-documents"><strong>Supporting documents</strong>
                                        <?php foreach ($requestDocuments[(int) $request['id']] as $document): ?><div><a href="document.php?id=<?= (int) $document['id'] ?>"><?= e($document['original_filename']) ?></a> <span class="status-pill status-<?= e($document['verification_status']) ?>"><?= e(ucfirst($document['verification_status'])) ?></span></div><?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                                <details class="request-details"><summary>Request details</summary><p><strong>Hospital:</strong> <?= e($request['hospital_name']) ?>, <?= e($request['hospital_address']) ?></p><p><strong>Patient age:</strong> <?= $request['patient_age'] === null ? 'Not recorded' : (int) $request['patient_age'] ?></p></details>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>
        </div>
    </div>
</div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>

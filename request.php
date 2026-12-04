<?php
require_once __DIR__ . '/includes/documents.php';
$donor = require_donor();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'contact_request') {
    verify_csrf();
    $targetId = filter_var($_POST['donor_id'] ?? null, FILTER_VALIDATE_INT);
    if (!$targetId || $targetId === (int) $donor['id']) {
        flash('error', 'That donor cannot receive this contact request.');
        redirect('search.php');
    }
    $stmt = db()->prepare('SELECT id FROM donors WHERE id = ? AND is_available = 1');
    $stmt->execute([$targetId]);
    if (!$stmt->fetch()) {
        flash('error', 'This donor is no longer available.');
        redirect('search.php');
    }
    $stmt = db()->prepare("INSERT INTO contact_requests (requester_id, donor_id, status) VALUES (?, ?, 'pending') ON DUPLICATE KEY UPDATE status = IF(status = 'declined', 'pending', status), updated_at = CURRENT_TIMESTAMP");
    $stmt->execute([$donor['id'], $targetId]);
    flash('success', 'Contact request sent. The donor will decide whether to share their details.');
    redirect('donor_dashboard.php');
}

$errors = [];
$values = [
    'patient_name' => '',
    'patient_age' => '',
    'blood_group' => '',
    'units_required' => '1',
    'purpose' => '',
    'other_purpose' => '',
    'hospital_name' => '',
    'hospital_address' => '',
    'city' => '',
    'required_date' => date('Y-m-d'),
    'priority' => 'normal',
    'contact_number' => '',
    'additional_information' => '',
];
$stagedUploads = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    foreach ($values as $key => $_) {
        $values[$key] = trim((string) ($_POST[$key] ?? ''));
    }

    $age = filter_var($values['patient_age'], FILTER_VALIDATE_INT);
    $units = filter_var($values['units_required'], FILTER_VALIDATE_INT);
    $purposes = ['surgery', 'accident', 'anaemia', 'cancer_treatment', 'pregnancy_related_care', 'other'];
    if ($values['patient_name'] === '' || strlen($values['patient_name']) > 120) $errors[] = 'Enter the patient name (up to 120 characters).';
    if ($age === false || $age < 0 || $age > 120) $errors[] = 'Enter a patient age between 0 and 120.';
    if (!valid_blood_group($values['blood_group'])) $errors[] = 'Choose a valid required blood group.';
    if ($units === false || $units < 1 || $units > 99) $errors[] = 'Enter between 1 and 99 blood units.';
    if (!in_array($values['purpose'], $purposes, true)) $errors[] = 'Choose a valid purpose for the request.';
    if ($values['purpose'] === 'other' && ($values['other_purpose'] === '' || strlen($values['other_purpose']) > 500)) $errors[] = 'Describe the other purpose (up to 500 characters).';
    if ($values['purpose'] !== 'other') $values['other_purpose'] = '';
    if ($values['hospital_name'] === '' || strlen($values['hospital_name']) > 160) $errors[] = 'Enter the hospital name (up to 160 characters).';
    if ($values['hospital_address'] === '' || strlen($values['hospital_address']) > 255) $errors[] = 'Enter the hospital address (up to 255 characters).';
    if ($values['city'] === '' || strlen($values['city']) > 100) $errors[] = 'Enter a city (up to 100 characters).';
    $requiredDate = DateTimeImmutable::createFromFormat('!Y-m-d', $values['required_date']);
    if (!$requiredDate || $requiredDate->format('Y-m-d') !== $values['required_date'] || $requiredDate < new DateTimeImmutable('today')) $errors[] = 'Choose a valid required date that is today or later.';
    if (!in_array($values['priority'], ['normal', 'emergency'], true)) $errors[] = 'Choose a valid request priority.';
    if (!valid_phone($values['contact_number']) || strlen($values['contact_number']) > 25) $errors[] = 'Enter a valid contact number.';
    if (strlen($values['additional_information']) > 2000) $errors[] = 'Additional information must be 2000 characters or fewer.';

    if (!$errors) {
        try {
            $hospitalUpload = stage_document_upload($_FILES['hospital_note'] ?? null);
            if ($hospitalUpload) $stagedUploads['hospital_requirement_note'] = $hospitalUpload;
            $doctorUpload = stage_document_upload($_FILES['doctor_document'] ?? null);
            if ($doctorUpload) $stagedUploads['doctor_supporting_document'] = $doctorUpload;
        } catch (InvalidArgumentException $exception) {
            $errors[] = $exception->getMessage();
            $stagedNames = array_column($stagedUploads, 'stored_filename');
            if (!delete_private_document_files($stagedNames)) {
                throw new RuntimeException('An invalid upload could not be removed from private storage.', 0, $exception);
            }
            $stagedUploads = [];
        } catch (Throwable $exception) {
            $stagedNames = array_column($stagedUploads, 'stored_filename');
            if (!delete_private_document_files($stagedNames)) {
                error_log('LifeDrop could not clean up a staged request attachment after a storage failure.');
            }
            throw $exception;
        }
    }

    if (!$errors) {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare(
                "INSERT INTO blood_requests (requester_id, patient_name, patient_age, blood_group, units_required, purpose, other_purpose, hospital_name, hospital_address, city, required_date, priority, contact_number, additional_information, units, contact_info, additional_info, status) " .
                "VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')"
            );
            $stmt->execute([
                $donor['id'], $values['patient_name'], $age, $values['blood_group'], $units, $values['purpose'],
                $values['other_purpose'] !== '' ? $values['other_purpose'] : null, $values['hospital_name'],
                $values['hospital_address'], $values['city'], $values['required_date'], $values['priority'],
                $values['contact_number'], $values['additional_information'] !== '' ? $values['additional_information'] : null,
                $units, $values['contact_number'], $values['additional_information'] !== '' ? $values['additional_information'] : null,
            ]);
            $requestId = (int) $pdo->lastInsertId();
            foreach ($stagedUploads as $documentType => $upload) {
                save_document_record($pdo, 'blood_request', $requestId, null, $requestId, $documentType, $upload);
            }
            $pdo->commit();
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $stagedNames = array_column($stagedUploads, 'stored_filename');
            if (!delete_private_document_files($stagedNames)) {
                error_log('LifeDrop could not clean up a staged request attachment after a database failure.');
            }
            throw $exception;
        }

        flash('success', 'Your blood request has been submitted. You can follow its review progress from your dashboard.');
        redirect('donor_dashboard.php');
    }
}

$pageTitle = 'Request Blood';
require __DIR__ . '/includes/header.php';
?>
<section class="section form-section">
    <div class="container narrow-container">
        <div class="form-heading">
            <span class="eyebrow">Community request</span>
            <h1>Request blood</h1>
            <p>Share the details needed for your community to respond.</p>
        </div>
        <div class="alert alert-warning"><strong>Medical notice:</strong> This platform does not verify blood compatibility or medical eligibility. Confirm all treatment and transfusion decisions with qualified healthcare professionals.</div>
        <?php if ($errors): ?><div class="alert alert-error" role="alert"><ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
        <form class="panel form-grid" method="post" enctype="multipart/form-data" data-validate>
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <label>Patient name<input name="patient_name" maxlength="120" value="<?= e($values['patient_name']) ?>" required></label>
            <label>Patient age<input type="number" name="patient_age" min="0" max="120" value="<?= e($values['patient_age']) ?>" required></label>
            <label>Blood group required<select name="blood_group" required><option value="">Select blood group</option><?php foreach (['A+', 'A-', 'B+', 'B-', 'O+', 'O-', 'AB+', 'AB-'] as $group): ?><option value="<?= e($group) ?>" <?= $values['blood_group'] === $group ? 'selected' : '' ?>><?= e($group) ?></option><?php endforeach; ?></select></label>
            <label>Blood units required<input type="number" name="units_required" min="1" max="99" value="<?= e($values['units_required']) ?>" required></label>
            <label>Purpose of blood requirement<select name="purpose" data-purpose-select required><option value="">Select purpose</option><option value="surgery" <?= $values['purpose'] === 'surgery' ? 'selected' : '' ?>>Surgery</option><option value="accident" <?= $values['purpose'] === 'accident' ? 'selected' : '' ?>>Accident</option><option value="anaemia" <?= $values['purpose'] === 'anaemia' ? 'selected' : '' ?>>Anaemia</option><option value="cancer_treatment" <?= $values['purpose'] === 'cancer_treatment' ? 'selected' : '' ?>>Cancer treatment</option><option value="pregnancy_related_care" <?= $values['purpose'] === 'pregnancy_related_care' ? 'selected' : '' ?>>Pregnancy-related care</option><option value="other" <?= $values['purpose'] === 'other' ? 'selected' : '' ?>>Other</option></select></label>
            <label class="<?= $values['purpose'] === 'other' ? '' : 'is-hidden' ?>" data-other-purpose>Other purpose description<input name="other_purpose" maxlength="500" value="<?= e($values['other_purpose']) ?>" <?= $values['purpose'] === 'other' ? 'required' : 'disabled' ?>></label>
            <label>Hospital name<input name="hospital_name" maxlength="160" value="<?= e($values['hospital_name']) ?>" required></label>
            <label>Hospital address<input name="hospital_address" maxlength="255" value="<?= e($values['hospital_address']) ?>" required></label>
            <label>City<input name="city" maxlength="100" value="<?= e($values['city']) ?>" required></label>
            <label>Required date<input type="date" name="required_date" min="<?= e(date('Y-m-d')) ?>" value="<?= e($values['required_date']) ?>" required></label>
            <label>Request priority<select name="priority" required><option value="normal" <?= $values['priority'] === 'normal' ? 'selected' : '' ?>>Normal</option><option value="emergency" <?= $values['priority'] === 'emergency' ? 'selected' : '' ?>>Emergency</option></select></label>
            <label>Contact number<input type="tel" name="contact_number" maxlength="25" value="<?= e($values['contact_number']) ?>" autocomplete="tel" required></label>
            <label class="full-span">Hospital-issued blood requirement note <span class="optional-label">Optional · PDF, JPG or PNG · max 5 MB</span><input type="file" name="hospital_note" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png" data-max-file-size="5242880"></label>
            <label class="full-span">Doctor-issued supporting document <span class="optional-label">Optional · PDF, JPG or PNG · max 5 MB</span><input type="file" name="doctor_document" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png" data-max-file-size="5242880"></label>
            <label class="full-span">Additional information<textarea name="additional_information" rows="4" maxlength="2000"><?= e($values['additional_information']) ?></textarea></label>
            <button class="button full-span" type="submit">Submit blood request <i class="fa-solid fa-arrow-right"></i></button>
        </form>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>

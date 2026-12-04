<?php
require_once __DIR__ . '/includes/documents.php';
require_once __DIR__ . '/includes/medical.php';
$donor = require_donor();
$errors = [];
$medicalErrors = [];
$values = ['full_name' => $donor['full_name'], 'age' => (string) $donor['age'], 'gender' => $donor['gender'], 'blood_group' => $donor['blood_group'], 'city' => $donor['city'], 'phone' => $donor['phone'], 'email' => $donor['email']];
$stmt = db()->prepare('SELECT * FROM donor_medical_information WHERE donor_id = ? LIMIT 1');
$stmt->execute([$donor['id']]);
$medical = $stmt->fetch() ?: null;
$medicalValues = medical_form_values([], $medical ?: []);
$medicalConsent = $medical !== null;
$newMedicalUpload = null;
$existingClearance = null;
$stmt = db()->prepare("SELECT id, original_filename, verification_status, uploaded_at FROM documents WHERE owner_type = 'donor' AND owner_id = ? AND document_type = 'medical_clearance' LIMIT 1");
$stmt->execute([$donor['id']]);
$existingClearance = $stmt->fetch() ?: null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string) ($_POST['action'] ?? 'profile');
    if ($action === 'request_medical_deletion') {
        $stmt = db()->prepare('UPDATE donor_medical_information SET deletion_requested_at = CURRENT_TIMESTAMP WHERE donor_id = ?');
        $stmt->execute([$donor['id']]);
        if ($stmt->rowCount() > 0) {
            flash('success', 'Your medical information deletion request has been sent to an administrator.');
        } else {
            $check = db()->prepare('SELECT id, deletion_requested_at FROM donor_medical_information WHERE donor_id = ?');
            $check->execute([$donor['id']]);
            $record = $check->fetch();
            flash($record ? 'success' : 'error', $record ? 'Your deletion request is already in the administrator queue.' : 'There is no saved medical information to delete.');
        }
        redirect('profile.php');
    }

    if ($action === 'medical') {
        $medicalValues = medical_form_values($_POST);
        $medicalConsent = ($_POST['medical_consent'] ?? '') === '1';
        $medicalErrors = validate_medical_values($medicalValues);
        if (!$medicalConsent && medical_values_have_data($medicalValues)) $medicalErrors[] = 'Consent is required before saving optional medical information.';
        $hasUpload = isset($_FILES['medical_clearance']) && (int) ($_FILES['medical_clearance']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
        if ($hasUpload && !$medicalConsent) $medicalErrors[] = 'Give consent before uploading a medical clearance document.';

        if (!$medicalErrors && $hasUpload) {
            try {
                $newMedicalUpload = stage_document_upload($_FILES['medical_clearance']);
            } catch (InvalidArgumentException $exception) {
                $medicalErrors[] = $exception->getMessage();
            }
        }

        if (!$medicalErrors) {
            $pdo = db();
            $oldFilename = null;
            $stagedFilename = $newMedicalUpload['stored_filename'] ?? null;
            $pdo->beginTransaction();
            try {
                save_donor_medical_information($pdo, (int) $donor['id'], $medicalValues, $medicalConsent, $newMedicalUpload !== null);
                if ($newMedicalUpload !== null) {
                    $oldFilename = save_document_record($pdo, 'donor', (int) $donor['id'], (int) $donor['id'], null, 'medical_clearance', $newMedicalUpload);
                }
                $pdo->commit();
            } catch (Throwable $exception) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                if ($stagedFilename !== null && !delete_private_document_files([$stagedFilename])) {
                    error_log('LifeDrop could not remove a staged donor medical document after a database failure.');
                }
                throw $exception;
            }
            if ($oldFilename !== null && !delete_private_document_files([$oldFilename])) {
                flash('error', 'Your update was saved, but the replaced private file could not be removed. Please contact an administrator.');
            } else {
                flash('success', 'Your optional medical information and document status are up to date.');
            }
            redirect('profile.php');
        }
    } elseif ($action === 'profile') {
        foreach ($values as $key => $_) $values[$key] = trim((string) ($_POST[$key] ?? ''));
        if ($values['full_name'] === '' || strlen($values['full_name']) > 120) $errors[] = 'Enter your name (up to 120 characters).';
        if (filter_var($values['age'], FILTER_VALIDATE_INT) === false || (int) $values['age'] < 18 || (int) $values['age'] > 120) $errors[] = 'Age must be between 18 and 120.';
        if (!in_array($values['gender'], ['Female', 'Male', 'Non-binary', 'Prefer not to say'], true)) $errors[] = 'Choose a valid gender option.';
        if (!valid_blood_group($values['blood_group'])) $errors[] = 'Choose a valid blood group.';
        if ($values['city'] === '' || strlen($values['city']) > 100) $errors[] = 'Enter a city (up to 100 characters).';
        if (!valid_phone($values['phone'])) $errors[] = 'Enter a valid phone number.';
        if (!filter_var($values['email'], FILTER_VALIDATE_EMAIL) || strlen($values['email']) > 190) $errors[] = 'Enter a valid email address.';
        if (!$errors) {
            $stmt = db()->prepare('SELECT id FROM donors WHERE (email = ? OR phone = ?) AND id <> ? LIMIT 1');
            $stmt->execute([$values['email'], $values['phone'], $donor['id']]);
            if ($stmt->fetch()) $errors[] = 'That email address or phone number belongs to another account.';
            else {
                try {
                    $stmt = db()->prepare('UPDATE donors SET full_name = ?, age = ?, gender = ?, blood_group = ?, city = ?, phone = ?, email = ? WHERE id = ?');
                    $stmt->execute([$values['full_name'], (int) $values['age'], $values['gender'], $values['blood_group'], $values['city'], $values['phone'], strtolower($values['email']), $donor['id']]);
                    flash('success', 'Your profile has been updated.');
                    redirect('profile.php');
                } catch (PDOException $exception) {
                    if ($exception->getCode() === '23000') $errors[] = 'That email address or phone number belongs to another account.';
                    else throw $exception;
                }
            }
        }
    } else {
        flash('error', 'That profile action is not supported.');
        redirect('profile.php');
    }
}

$pageTitle = 'Edit Profile';
require __DIR__ . '/includes/header.php';
?>
<section class="section form-section">
    <div class="container narrow-container">
        <div class="form-heading"><span class="eyebrow">Your account</span><h1>Edit donor profile</h1><p>Keep your donor information accurate and up to date.</p></div>
        <?php if ($errors): ?><div class="alert alert-error" role="alert"><ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
        <form class="panel form-grid" method="post" data-validate>
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="profile">
            <label>Full name<input name="full_name" maxlength="120" value="<?= e($values['full_name']) ?>" required></label>
            <label>Age<input type="number" name="age" min="18" max="120" value="<?= e($values['age']) ?>" required></label>
            <label>Gender<select name="gender" required><?php foreach (['Female', 'Male', 'Non-binary', 'Prefer not to say'] as $gender): ?><option value="<?= e($gender) ?>" <?= $values['gender'] === $gender ? 'selected' : '' ?>><?= e($gender) ?></option><?php endforeach; ?></select></label>
            <label>Blood group<select name="blood_group" required><?php foreach (['A+', 'A-', 'B+', 'B-', 'O+', 'O-', 'AB+', 'AB-'] as $group): ?><option value="<?= e($group) ?>" <?= $values['blood_group'] === $group ? 'selected' : '' ?>><?= e($group) ?></option><?php endforeach; ?></select></label>
            <label>City<input name="city" maxlength="100" value="<?= e($values['city']) ?>" required></label>
            <label>Phone<input type="tel" name="phone" maxlength="20" value="<?= e($values['phone']) ?>" required></label>
            <label class="full-span">Email<input type="email" name="email" maxlength="190" value="<?= e($values['email']) ?>" required></label>
            <button class="button full-span" type="submit">Save profile</button>
        </form>

        <section class="panel medical-panel">
            <div class="section-heading left-heading"><span class="eyebrow">Private donor information</span><h2>Optional medical information</h2><p>Only you and authorized administrators can access these details.</p></div>
            <?php if ($medicalErrors): ?><div class="alert alert-error" role="alert"><ul><?php foreach ($medicalErrors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
            <?php if ($existingClearance): ?><div class="document-summary"><strong>Medical clearance document</strong><a href="document.php?id=<?= (int) $existingClearance['id'] ?>"><?= e($existingClearance['original_filename']) ?></a><span class="status-pill status-<?= e($existingClearance['verification_status']) ?>"><?= e(ucfirst($existingClearance['verification_status'])) ?></span></div><?php endif; ?>
            <form class="form-stack" method="post" enctype="multipart/form-data" data-validate>
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="medical">
                <label class="consent-choice"><input type="checkbox" name="medical_consent" value="1" data-medical-consent <?= $medicalConsent ? 'checked' : '' ?>><span><strong>I consent to store these optional details</strong><small>Authorized administrators may review them. Final donor eligibility must be determined by qualified medical professionals. You can request deletion below.</small></span></label>
                <fieldset class="medical-fields" data-medical-fields <?= $medicalConsent ? '' : 'disabled' ?>>
                    <legend>Optional details</legend>
                    <label>Relevant medical conditions<textarea name="medical_conditions" rows="3" maxlength="3000"><?= e($medicalValues['medical_conditions']) ?></textarea></label>
                    <label>Current medication<textarea name="current_medication" rows="3" maxlength="2000"><?= e($medicalValues['current_medication']) ?></textarea></label>
                    <label>Previous blood donation date<input type="date" name="previous_donation_date" max="<?= e(date('Y-m-d')) ?>" value="<?= e($medicalValues['previous_donation_date']) ?>"></label>
                    <label>General health declaration<textarea name="health_declaration" rows="3" maxlength="1000"><?= e($medicalValues['health_declaration']) ?></textarea></label>
                    <label>Medical clearance document <span class="optional-label">Optional · PDF, JPG or PNG · max 5 MB</span><input type="file" name="medical_clearance" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png" data-max-file-size="5242880"></label>
                </fieldset>
                <p class="medical-note"><i class="fa-solid fa-user-doctor"></i> This information is not used to automatically determine donor eligibility.</p>
                <button class="button" type="submit">Save medical information</button>
            </form>
            <?php if ($medical): ?>
                <?php if ($medical['deletion_requested_at']): ?><p class="alert alert-warning">Deletion requested <?= e(date('M j, Y', strtotime($medical['deletion_requested_at']))) ?>. An administrator will securely remove this information and its medical clearance document.</p><?php endif; ?>
                <form class="delete-medical-form" method="post" data-confirm="Send an administrator request to permanently delete your saved medical information and clearance document?">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="request_medical_deletion">
                    <button class="button button-danger" type="submit">Request medical data deletion</button>
                </form>
            <?php endif; ?>
        </section>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>

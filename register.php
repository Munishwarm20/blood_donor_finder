<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/medical.php';
if (donor_logged_in()) {
    redirect('donor_dashboard.php');
}
$errors = [];
$values = ['full_name' => '', 'age' => '', 'gender' => '', 'blood_group' => '', 'city' => '', 'phone' => '', 'email' => ''];
$medicalValues = medical_form_values([]);
$medicalConsent = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    foreach ($values as $key => $_) {
        $values[$key] = trim((string) ($_POST[$key] ?? ''));
    }
    $medicalValues = medical_form_values($_POST);
    $medicalConsent = ($_POST['medical_consent'] ?? '') === '1';
    $password = (string) ($_POST['password'] ?? '');
    $confirmPassword = (string) ($_POST['confirm_password'] ?? '');
    if ($values['full_name'] === '' || strlen($values['full_name']) > 120) $errors[] = 'Enter your name (up to 120 characters).';
    if (filter_var($values['age'], FILTER_VALIDATE_INT) === false || (int) $values['age'] < 18 || (int) $values['age'] > 120) $errors[] = 'You must be at least 18 years old.';
    if (!in_array($values['gender'], ['Female', 'Male', 'Non-binary', 'Prefer not to say'], true)) $errors[] = 'Choose a valid gender option.';
    if (!valid_blood_group($values['blood_group'])) $errors[] = 'Choose a valid blood group.';
    if ($values['city'] === '' || strlen($values['city']) > 100) $errors[] = 'Enter your city (up to 100 characters).';
    if (!valid_phone($values['phone'])) $errors[] = 'Enter a valid phone number.';
    if (!filter_var($values['email'], FILTER_VALIDATE_EMAIL) || strlen($values['email']) > 190) $errors[] = 'Enter a valid email address.';
    if (strlen($password) < 10 || strlen($password) > 200) $errors[] = 'Use a password between 10 and 200 characters.';
    if ($password !== $confirmPassword) $errors[] = 'The passwords do not match.';
    $errors = array_merge($errors, validate_medical_values($medicalValues));
    if (!$medicalConsent && medical_values_have_data($medicalValues)) $errors[] = 'Consent is required before submitting optional medical information.';
    if (!$errors) {
        $stmt = db()->prepare('SELECT id FROM donors WHERE email = ? OR phone = ? LIMIT 1');
        $stmt->execute([$values['email'], $values['phone']]);
        if ($stmt->fetch()) {
            $errors[] = 'That email address or phone number is already registered.';
        } else {
            $pdo = db();
            try {
                $pdo->beginTransaction();
                $stmt = $pdo->prepare('INSERT INTO donors (full_name, age, gender, blood_group, city, phone, email, password_hash) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
                $stmt->execute([$values['full_name'], (int) $values['age'], $values['gender'], $values['blood_group'], $values['city'], $values['phone'], strtolower($values['email']), password_hash($password, PASSWORD_DEFAULT)]);
                $newDonorId = (int) $pdo->lastInsertId();
                save_donor_medical_information($pdo, $newDonorId, $medicalValues, $medicalConsent);
                $pdo->commit();
                session_regenerate_id(true);
                $_SESSION['donor_id'] = $newDonorId;
                flash('success', 'Welcome to LifeDrop. Your donor profile is ready.');
                redirect('donor_dashboard.php');
            } catch (PDOException $exception) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                if ($exception->getCode() === '23000') $errors[] = 'That email address or phone number is already registered.';
                else throw $exception;
            } catch (Throwable $exception) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                throw $exception;
            }
        }
    }
}
$pageTitle = 'Become a Donor';
require __DIR__ . '/includes/header.php';
?>
<section class="section form-section"><div class="container narrow-container"><div class="form-heading"><span class="eyebrow">Join LifeDrop</span><h1>Become a donor</h1><p>Create your donor profile to help people in your community find you.</p></div>
<?php if ($errors): ?><div class="alert alert-error" role="alert"><ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<form class="panel form-grid" method="post" data-validate>
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <label>Full name<input type="text" name="full_name" value="<?= e($values['full_name']) ?>" maxlength="120" autocomplete="name" required></label>
    <label>Age<input type="number" name="age" value="<?= e($values['age']) ?>" min="18" max="120" required></label>
    <label>Gender<select name="gender" required><option value="">Select gender</option><?php foreach (['Female', 'Male', 'Non-binary', 'Prefer not to say'] as $gender): ?><option value="<?= e($gender) ?>" <?= $values['gender'] === $gender ? 'selected' : '' ?>><?= e($gender) ?></option><?php endforeach; ?></select></label>
    <label>Blood group<select name="blood_group" required><option value="">Select blood group</option><?php foreach (['A+', 'A-', 'B+', 'B-', 'O+', 'O-', 'AB+', 'AB-'] as $group): ?><option value="<?= e($group) ?>" <?= $values['blood_group'] === $group ? 'selected' : '' ?>><?= e($group) ?></option><?php endforeach; ?></select></label>
    <label>City<input type="text" name="city" value="<?= e($values['city']) ?>" maxlength="100" autocomplete="address-level2" required></label>
    <label>Phone number<input type="tel" name="phone" value="<?= e($values['phone']) ?>" maxlength="20" autocomplete="tel" required></label>
    <label class="full-span">Email address<input type="email" name="email" value="<?= e($values['email']) ?>" maxlength="190" autocomplete="email" required></label>
    <label>Password<div class="password-field"><input type="password" name="password" minlength="10" maxlength="200" autocomplete="new-password" required><button type="button" class="password-toggle" aria-label="Show password"><i class="fa-regular fa-eye"></i></button></div><small>At least 10 characters.</small></label>
    <label>Confirm password<div class="password-field"><input type="password" name="confirm_password" minlength="10" maxlength="200" autocomplete="new-password" required><button type="button" class="password-toggle" aria-label="Show password"><i class="fa-regular fa-eye"></i></button></div></label>
    <p class="full-span form-note"><i class="fa-solid fa-lock"></i> Your contact details are private and are shared only if you approve a contact request.</p>
    <section class="full-span medical-consent-section">
        <label class="consent-choice"><input type="checkbox" name="medical_consent" value="1" data-medical-consent <?= $medicalConsent ? 'checked' : '' ?>><span><strong>Optional medical information consent</strong><small>I agree to store the optional information below for review by authorized administrators. I understand this does not determine my donor eligibility and I can request its deletion.</small></span></label>
        <fieldset class="medical-fields" data-medical-fields <?= $medicalConsent ? '' : 'disabled' ?>>
            <legend>Optional donor medical information</legend>
            <label>Relevant medical conditions<textarea name="medical_conditions" rows="3" maxlength="3000"><?= e($medicalValues['medical_conditions']) ?></textarea></label>
            <label>Current medication<textarea name="current_medication" rows="3" maxlength="2000"><?= e($medicalValues['current_medication']) ?></textarea></label>
            <label>Previous blood donation date<input type="date" name="previous_donation_date" max="<?= e(date('Y-m-d')) ?>" value="<?= e($medicalValues['previous_donation_date']) ?>"></label>
            <label>General health declaration<textarea name="health_declaration" rows="3" maxlength="1000"><?= e($medicalValues['health_declaration']) ?></textarea></label>
        </fieldset>
        <p class="medical-note"><i class="fa-solid fa-user-doctor"></i> Medical information is optional and private. Final donor eligibility must be determined by qualified medical professionals.</p>
    </section>
    <button class="button full-span" type="submit">Create donor account <i class="fa-solid fa-arrow-right"></i></button>
</form><p class="form-bottom">Already registered? <a href="login.php">Sign in</a></p></div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>

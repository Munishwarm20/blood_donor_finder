<?php
require_once __DIR__ . '/includes/functions.php';
if (donor_logged_in()) redirect('donor_dashboard.php');
$error = '';
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $password = (string) ($_POST['password'] ?? '');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
        $error = 'Enter a valid email address and password.';
    } else {
        $stmt = db()->prepare('SELECT id, password_hash FROM donors WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $donor = $stmt->fetch();
        if ($donor && password_verify($password, $donor['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['donor_id'] = (int) $donor['id'];
            redirect('donor_dashboard.php');
        }
        $error = 'The email or password was not recognized.';
    }
}
$pageTitle = 'Donor Login';
require __DIR__ . '/includes/header.php';
?>
<section class="section form-section"><div class="container narrow-container narrow-container-small"><div class="form-heading"><span class="eyebrow">Welcome back</span><h1>Donor login</h1><p>Sign in to manage your donor profile and requests.</p></div>
<?php if ($error): ?><div class="alert alert-error" role="alert"><?= e($error) ?></div><?php endif; ?>
<form class="panel form-stack" method="post" data-validate><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><label>Email address<input type="email" name="email" value="<?= e($email) ?>" autocomplete="email" required></label><label>Password<div class="password-field"><input type="password" name="password" autocomplete="current-password" required><button type="button" class="password-toggle" aria-label="Show password"><i class="fa-regular fa-eye"></i></button></div></label><button class="button" type="submit">Sign in <i class="fa-solid fa-arrow-right"></i></button></form>
<p class="form-bottom">New to LifeDrop? <a href="register.php">Create a donor account</a></p></div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>

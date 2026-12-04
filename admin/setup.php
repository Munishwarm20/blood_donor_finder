<?php
require_once __DIR__ . '/../includes/functions.php';
$count = (int) db()->query('SELECT COUNT(*) FROM admin')->fetchColumn();
$errors = [];
$username = '';
if ($count > 0) {
    flash('error', 'An administrator account already exists. Sign in instead.');
    redirect('admin/login.php');
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $confirm = (string) ($_POST['confirm_password'] ?? '');
    if (!preg_match('/^[A-Za-z0-9_.-]{4,60}$/', $username)) $errors[] = 'Username must be 4–60 letters, numbers, dots, underscores or hyphens.';
    if (strlen($password) < 12 || strlen($password) > 200) $errors[] = 'Use a password between 12 and 200 characters.';
    if ($password !== $confirm) $errors[] = 'The passwords do not match.';
    if (!$errors) {
        $pdo = db();
        $lock = (int) $pdo->query("SELECT GET_LOCK('lifedrop_admin_setup', 10)")->fetchColumn();
        if ($lock !== 1) {
            $errors[] = 'Could not safely begin administrator setup. Please try again.';
        } else {
            try {
                $pdo->beginTransaction();
                if ((int) $pdo->query('SELECT COUNT(*) FROM admin')->fetchColumn() > 0) {
                    $pdo->rollBack();
                    $pdo->query("SELECT RELEASE_LOCK('lifedrop_admin_setup')");
                    flash('error', 'An administrator account was just created. Sign in instead.');
                    redirect('admin/login.php');
                }
                $stmt = $pdo->prepare('INSERT INTO admin (username, password_hash) VALUES (?, ?)');
                $stmt->execute([$username, password_hash($password, PASSWORD_DEFAULT)]);
                $pdo->commit();
                $pdo->query("SELECT RELEASE_LOCK('lifedrop_admin_setup')");
                flash('success', 'Administrator account created. Sign in with your new credentials.');
                redirect('admin/login.php');
            } catch (PDOException $exception) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                $pdo->query("SELECT RELEASE_LOCK('lifedrop_admin_setup')");
                if ($exception->getCode() === '23000') $errors[] = 'That username is already in use.';
                else throw $exception;
            }
        }
    }
}
$pageTitle = 'Set Up Administrator';
require __DIR__ . '/../includes/header.php';
?>
<section class="section form-section"><div class="container narrow-container narrow-container-small"><div class="form-heading"><span class="eyebrow">Initial setup</span><h1>Create administrator</h1><p>This one-time setup is available only while no administrator account exists. Run it on a trusted local machine.</p></div>
<?php if ($errors): ?><div class="alert alert-error"><ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<form class="panel form-stack" method="post" data-validate><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><label>Administrator username<input name="username" value="<?= e($username) ?>" minlength="4" maxlength="60" autocomplete="username" required></label><label>Password<div class="password-field"><input type="password" name="password" minlength="12" maxlength="200" autocomplete="new-password" required><button type="button" class="password-toggle" aria-label="Show password"><i class="fa-regular fa-eye"></i></button></div><small>Use a unique password with at least 12 characters.</small></label><label>Confirm password<div class="password-field"><input type="password" name="confirm_password" minlength="12" maxlength="200" autocomplete="new-password" required><button type="button" class="password-toggle" aria-label="Show password"><i class="fa-regular fa-eye"></i></button></div></label><button class="button" type="submit">Create secure admin account</button></form><p class="form-bottom"><a href="login.php">Return to administrator login</a></p></div></section>
<?php require __DIR__ . '/../includes/footer.php'; ?>

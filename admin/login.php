<?php
require_once __DIR__ . '/../includes/functions.php';
if (!empty($_SESSION['admin_id'])) redirect('admin/dashboard.php');
$error = '';
$username = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $stmt = db()->prepare('SELECT id, password_hash FROM admin WHERE username = ? LIMIT 1');
    $stmt->execute([$username]);
    $admin = $stmt->fetch();
    if ($admin && password_verify($password, $admin['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['admin_id'] = (int) $admin['id'];
        redirect('admin/dashboard.php');
    }
    $error = 'The username or password was not recognized.';
}
$pageTitle = 'Administrator Login';
require __DIR__ . '/../includes/header.php';
?>
<section class="section form-section"><div class="container narrow-container narrow-container-small"><div class="form-heading"><span class="eyebrow">Restricted access</span><h1>Administrator login</h1><p>Sign in to manage donors and blood requests.</p></div>
<?php if ($error): ?><div class="alert alert-error" role="alert"><?= e($error) ?></div><?php endif; ?>
<form class="panel form-stack" method="post"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><label>Username<input name="username" value="<?= e($username) ?>" autocomplete="username" required></label><label>Password<div class="password-field"><input type="password" name="password" autocomplete="current-password" required><button type="button" class="password-toggle" aria-label="Show password"><i class="fa-regular fa-eye"></i></button></div></label><button class="button" type="submit">Sign in as administrator</button></form>
<?php $adminCount = (int) db()->query('SELECT COUNT(*) FROM admin')->fetchColumn(); if ($adminCount === 0): ?><p class="form-bottom">First setup? <a href="setup.php">Create the initial admin account</a></p><?php endif; ?></div></section>
<?php require __DIR__ . '/../includes/footer.php'; ?>

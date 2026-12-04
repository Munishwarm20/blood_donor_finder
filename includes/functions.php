<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf(): void
{
    $submitted = $_POST['csrf_token'] ?? '';
    if (!is_string($submitted) || !hash_equals(csrf_token(), $submitted)) {
        http_response_code(400);
        exit('The form expired or could not be verified. Please go back and try again.');
    }
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function get_flash(): ?array
{
    $message = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $message;
}

function redirect(string $path): void
{
    header('Location: ' . app_url($path));
    exit;
}

function donor_logged_in(): bool
{
    return isset($_SESSION['donor_id']);
}

function current_donor(): ?array
{
    if (!donor_logged_in()) {
        return null;
    }
    $stmt = db()->prepare('SELECT id, full_name, age, gender, blood_group, city, phone, email, is_available, created_at FROM donors WHERE id = ?');
    $stmt->execute([$_SESSION['donor_id']]);
    $donor = $stmt->fetch();
    if (!$donor) {
        unset($_SESSION['donor_id']);
        return null;
    }
    return $donor;
}

function require_donor(): array
{
    $donor = current_donor();
    if (!$donor) {
        flash('error', 'Please sign in to continue.');
        redirect('login.php');
    }
    return $donor;
}

function require_admin(): array
{
    if (empty($_SESSION['admin_id'])) {
        flash('error', 'Administrator sign-in is required.');
        redirect('admin/login.php');
    }
    $stmt = db()->prepare('SELECT id, username FROM admin WHERE id = ?');
    $stmt->execute([$_SESSION['admin_id']]);
    $admin = $stmt->fetch();
    if (!$admin) {
        unset($_SESSION['admin_id']);
        flash('error', 'Your administrator session is no longer valid.');
        redirect('admin/login.php');
    }
    return $admin;
}

function valid_blood_group(string $bloodGroup): bool
{
    return in_array($bloodGroup, ['A+', 'A-', 'B+', 'B-', 'O+', 'O-', 'AB+', 'AB-'], true);
}

function valid_phone(string $phone): bool
{
    return (bool) preg_match('/^[0-9+().\-\s]{7,20}$/', $phone);
}

function normalized_request_status(string $status): string
{
    if ($status === 'in_progress') return 'under_review';
    if ($status === 'cancelled') return 'rejected';
    return $status;
}

function request_status_label(string $status): string
{
    $labels = [
        'pending' => 'Pending',
        'under_review' => 'Under Review',
        'verified' => 'Verified',
        'donor_found' => 'Donor Found',
        'completed' => 'Completed',
        'rejected' => 'Rejected',
    ];
    $normalized = normalized_request_status($status);
    return $labels[$normalized] ?? 'Pending';
}

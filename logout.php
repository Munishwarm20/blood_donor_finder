<?php
require_once __DIR__ . '/includes/functions.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Use the sign-out form to log out.');
}
verify_csrf();
unset($_SESSION['donor_id']);
session_regenerate_id(true);
flash('success', 'You have been signed out.');
redirect('index.php');

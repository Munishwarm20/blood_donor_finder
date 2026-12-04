<?php
require_once __DIR__ . '/includes/documents.php';

$documentId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
if (!$documentId) {
    http_response_code(404);
    exit('Document not found.');
}

$admin = null;
$donor = null;
if (!empty($_SESSION['admin_id'])) {
    $admin = require_admin();
} else {
    $donor = require_donor();
}

$stmt = db()->prepare(
    'SELECT d.*, br.requester_id FROM documents d ' .
    'LEFT JOIN blood_requests br ON br.id = d.blood_request_id WHERE d.id = ? LIMIT 1'
);
$stmt->execute([$documentId]);
$document = $stmt->fetch();
if (!$document) {
    http_response_code(404);
    exit('Document not found.');
}

$ownerRecordMatches = ($document['owner_type'] === 'donor'
        && (int) $document['owner_id'] === (int) $document['donor_id']
        && $document['blood_request_id'] === null)
    || ($document['owner_type'] === 'blood_request'
        && (int) $document['owner_id'] === (int) $document['blood_request_id']
        && $document['donor_id'] === null);
if (!$ownerRecordMatches) {
    http_response_code(404);
    exit('Document not found.');
}

if ($admin === null) {
    $authorized = ($document['owner_type'] === 'donor' && (int) $document['owner_id'] === (int) $donor['id'])
        || ($document['owner_type'] === 'blood_request' && (int) $document['requester_id'] === (int) $donor['id']);
    if (!$authorized) {
        http_response_code(404);
        exit('Document not found.');
    }
}

$path = private_document_path($document['stored_filename']);
if (!is_file($path) || !class_exists('finfo')) {
    http_response_code(404);
    exit('Document not found.');
}
$detector = new finfo(FILEINFO_MIME_TYPE);
$actualMime = $detector->file($path);
if ($actualMime !== $document['mime_type'] || !in_array($actualMime, ['application/pdf', 'image/jpeg', 'image/png'], true)) {
    http_response_code(404);
    exit('Document not found.');
}

$fallbackName = 'lifedrop-document.' . pathinfo($document['stored_filename'], PATHINFO_EXTENSION);
$downloadName = str_replace(["\r", "\n", '"'], '', $document['original_filename']);
header('Content-Type: ' . $actualMime);
header('Content-Length: ' . (string) filesize($path));
header('Content-Disposition: attachment; filename="' . $fallbackName . '"; filename*=UTF-8\'\'' . rawurlencode($downloadName));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store, max-age=0');
header("Content-Security-Policy: default-src 'none'; sandbox");
readfile($path);

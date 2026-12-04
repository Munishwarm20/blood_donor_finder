<?php
declare(strict_types=1);

require_once __DIR__ . '/functions.php';

const PRIVATE_DOCUMENT_MAX_SIZE = 5242880;

function private_document_directory(): string
{
    $configured = getenv('BDF_PRIVATE_STORAGE');
    $directory = $configured !== false && $configured !== ''
        ? $configured
        : dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'blood_donor_private_storage';

    if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) {
        throw new RuntimeException('The private document directory could not be created.');
    }

    $realDirectory = realpath($directory);
    if ($realDirectory === false) {
        throw new RuntimeException('The private document directory could not be resolved.');
    }

    $documentRoot = realpath($_SERVER['DOCUMENT_ROOT'] ?? '');
    if ($documentRoot !== false) {
        $privatePath = strtolower(str_replace('\\', '/', rtrim($realDirectory, '\\/')));
        $publicPath = strtolower(str_replace('\\', '/', rtrim($documentRoot, '\\/')));
        if ($privatePath === $publicPath || strpos($privatePath, $publicPath . '/') === 0) {
            throw new RuntimeException('Private documents must be stored outside the web document root.');
        }
    }

    return $realDirectory;
}

function private_document_path(string $storedFilename): string
{
    if (!preg_match('/^[a-f0-9]{64}\.(pdf|jpg|png)$/', $storedFilename)) {
        throw new InvalidArgumentException('Invalid private document identifier.');
    }
    return private_document_directory() . DIRECTORY_SEPARATOR . $storedFilename;
}

function stage_document_upload(?array $upload): ?array
{
    if ($upload === null || !isset($upload['error'])) {
        return null;
    }

    $error = (int) $upload['error'];
    if ($error === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($error !== UPLOAD_ERR_OK) {
        $messages = [
            UPLOAD_ERR_INI_SIZE => 'The uploaded file exceeds the server upload limit.',
            UPLOAD_ERR_FORM_SIZE => 'The uploaded file exceeds the allowed size.',
            UPLOAD_ERR_PARTIAL => 'The file upload was incomplete. Please try again.',
            UPLOAD_ERR_NO_TMP_DIR => 'The server upload temporary directory is unavailable.',
            UPLOAD_ERR_CANT_WRITE => 'The server could not save the uploaded file.',
            UPLOAD_ERR_EXTENSION => 'A server extension prevented this upload.',
        ];
        throw new InvalidArgumentException($messages[$error] ?? 'The file could not be uploaded.');
    }

    $temporaryPath = $upload['tmp_name'] ?? '';
    if (!is_string($temporaryPath) || !is_uploaded_file($temporaryPath)) {
        throw new InvalidArgumentException('The uploaded file could not be verified.');
    }

    $actualSize = filesize($temporaryPath);
    if ($actualSize === false || $actualSize < 1 || $actualSize > PRIVATE_DOCUMENT_MAX_SIZE) {
        throw new InvalidArgumentException('Each document must be smaller than 5 MB.');
    }

    if (!class_exists('finfo')) {
        throw new RuntimeException('The PHP Fileinfo extension is required to validate uploaded documents.');
    }
    $detector = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $detector->file($temporaryPath);
    $extensions = [
        'application/pdf' => 'pdf',
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
    ];
    if (!is_string($mimeType) || !isset($extensions[$mimeType])) {
        throw new InvalidArgumentException('Only genuine PDF, JPG, JPEG and PNG documents are accepted.');
    }

    if ($mimeType === 'image/jpeg' || $mimeType === 'image/png') {
        $image = @getimagesize($temporaryPath);
        $expectedType = $mimeType === 'image/jpeg' ? IMAGETYPE_JPEG : IMAGETYPE_PNG;
        if ($image === false || $image[2] !== $expectedType) {
            throw new InvalidArgumentException('The uploaded image is invalid.');
        }
    } elseif (file_get_contents($temporaryPath, false, null, 0, 5) !== '%PDF-') {
        throw new InvalidArgumentException('The uploaded PDF file is invalid.');
    }

    $originalName = (string) ($upload['name'] ?? 'document');
    $originalName = basename(str_replace('\\', '/', $originalName));
    $originalName = preg_replace('/[\x00-\x1F\x7F]/', '', $originalName) ?? '';
    if (function_exists('mb_substr')) {
        $originalName = mb_substr($originalName, 0, 255, 'UTF-8');
    } else {
        $originalName = substr($originalName, 0, 255);
    }
    if ($originalName === '') {
        $originalName = 'document.' . $extensions[$mimeType];
    }

    $directory = private_document_directory();
    do {
        $storedFilename = bin2hex(random_bytes(32)) . '.' . $extensions[$mimeType];
        $destination = $directory . DIRECTORY_SEPARATOR . $storedFilename;
    } while (file_exists($destination));

    if (!move_uploaded_file($temporaryPath, $destination)) {
        throw new RuntimeException('The uploaded document could not be stored securely.');
    }
    @chmod($destination, 0600);

    return [
        'original_filename' => $originalName,
        'stored_filename' => $storedFilename,
        'mime_type' => $mimeType,
        'file_size' => (int) $actualSize,
    ];
}

function save_document_record(
    PDO $pdo,
    string $ownerType,
    int $ownerId,
    ?int $donorId,
    ?int $bloodRequestId,
    string $documentType,
    array $upload,
    ?int $adminId = null
): ?string {
    $validOwner = ($ownerType === 'donor' && $donorId === $ownerId && $bloodRequestId === null && $documentType === 'medical_clearance')
        || ($ownerType === 'blood_request' && $bloodRequestId === $ownerId && $donorId === null && in_array($documentType, ['hospital_requirement_note', 'doctor_supporting_document'], true));
    if (!$validOwner) {
        throw new InvalidArgumentException('The document owner or type is not valid.');
    }

    $stmt = $pdo->prepare('SELECT id, stored_filename, verification_status FROM documents WHERE owner_type = ? AND owner_id = ? AND document_type = ? LIMIT 1 FOR UPDATE');
    $stmt->execute([$ownerType, $ownerId, $documentType]);
    $existing = $stmt->fetch();
    $oldFilename = null;

    if ($existing) {
        $oldFilename = $existing['stored_filename'];
        $stmt = $pdo->prepare("UPDATE documents SET donor_id = ?, blood_request_id = ?, original_filename = ?, stored_filename = ?, mime_type = ?, file_size = ?, verification_status = 'pending', verified_by = NULL, uploaded_at = CURRENT_TIMESTAMP, verified_at = NULL WHERE id = ?");
        $stmt->execute([$donorId, $bloodRequestId, $upload['original_filename'], $upload['stored_filename'], $upload['mime_type'], $upload['file_size'], $existing['id']]);
        $documentId = (int) $existing['id'];
        $action = 'uploaded';
        $previousStatus = $existing['verification_status'];
    } else {
        $stmt = $pdo->prepare("INSERT INTO documents (owner_type, owner_id, donor_id, blood_request_id, document_type, original_filename, stored_filename, mime_type, file_size, verification_status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')");
        $stmt->execute([$ownerType, $ownerId, $donorId, $bloodRequestId, $documentType, $upload['original_filename'], $upload['stored_filename'], $upload['mime_type'], $upload['file_size']]);
        $documentId = (int) $pdo->lastInsertId();
        $action = 'uploaded';
        $previousStatus = null;
    }

    $audit = $pdo->prepare('INSERT INTO document_audit_log (document_id, admin_id, action, previous_status, new_status, notes) VALUES (?, ?, ?, ?, ?, ?)');
    $audit->execute([$documentId, $adminId, $action, $previousStatus, 'pending', null]);
    return $oldFilename;
}

function delete_private_document_files(array $storedFilenames): bool
{
    $success = true;
    foreach (array_unique($storedFilenames) as $filename) {
        $path = private_document_path((string) $filename);
        if (is_file($path) && !@unlink($path)) {
            error_log('LifeDrop could not delete private document file: ' . $filename);
            $success = false;
        }
    }
    return $success;
}

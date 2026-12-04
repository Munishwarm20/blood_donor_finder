<?php
declare(strict_types=1);

require_once __DIR__ . '/functions.php';

function medical_form_values(array $source, array $fallback = []): array
{
    $keys = ['medical_conditions', 'current_medication', 'previous_donation_date', 'health_declaration'];
    $values = [];
    foreach ($keys as $key) {
        $values[$key] = trim((string) ($source[$key] ?? $fallback[$key] ?? ''));
    }
    return $values;
}

function medical_values_have_data(array $values): bool
{
    foreach ($values as $value) {
        if ($value !== '') {
            return true;
        }
    }
    return false;
}

function validate_medical_values(array $values): array
{
    $errors = [];
    if (strlen($values['medical_conditions']) > 3000) $errors[] = 'Medical conditions must be 3000 characters or fewer.';
    if (strlen($values['current_medication']) > 2000) $errors[] = 'Current medication must be 2000 characters or fewer.';
    if (strlen($values['health_declaration']) > 1000) $errors[] = 'The health declaration must be 1000 characters or fewer.';
    if ($values['previous_donation_date'] !== '') {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $values['previous_donation_date']);
        if (!$date || $date->format('Y-m-d') !== $values['previous_donation_date'] || $date > new DateTimeImmutable('today')) {
            $errors[] = 'Enter a valid previous donation date that is not in the future.';
        }
    }
    return $errors;
}

function save_donor_medical_information(PDO $pdo, int $donorId, array $values, bool $consented, bool $recordConsent = false): void
{
    if (!$consented) {
        if (medical_values_have_data($values)) {
            throw new InvalidArgumentException('Consent is required before saving optional medical information.');
        }
        return;
    }

    $existing = $pdo->prepare('SELECT id FROM donor_medical_information WHERE donor_id = ? LIMIT 1');
    $existing->execute([$donorId]);
    if (!$existing->fetch() && !medical_values_have_data($values) && !$recordConsent) {
        return;
    }

    $stmt = $pdo->prepare(
        'INSERT INTO donor_medical_information (donor_id, medical_conditions, current_medication, previous_donation_date, health_declaration, consent_at) ' .
        'VALUES (?, ?, ?, ?, ?, CURRENT_TIMESTAMP) ON DUPLICATE KEY UPDATE medical_conditions = VALUES(medical_conditions), ' .
        'current_medication = VALUES(current_medication), previous_donation_date = VALUES(previous_donation_date), ' .
        'health_declaration = VALUES(health_declaration), consent_at = CURRENT_TIMESTAMP, deletion_requested_at = NULL, updated_at = CURRENT_TIMESTAMP'
    );
    $stmt->execute([
        $donorId,
        $values['medical_conditions'] !== '' ? $values['medical_conditions'] : null,
        $values['current_medication'] !== '' ? $values['current_medication'] : null,
        $values['previous_donation_date'] !== '' ? $values['previous_donation_date'] : null,
        $values['health_declaration'] !== '' ? $values['health_declaration'] : null,
    ]);
}

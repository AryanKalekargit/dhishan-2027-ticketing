<?php
namespace App\Core;

class Validator {
    public static function validateFullName(string $raw): array {
        $clean = preg_replace('/\s+/u', ' ', trim($raw));
        if ($clean === '' || mb_strlen($clean) < 2) {
            return ['valid' => false, 'error' => 'Full name is required (at least 2 characters).'];
        }
        if (mb_strlen($clean) > 120) {
            return ['valid' => false, 'error' => 'Full name must not exceed 120 characters.'];
        }
        if (!preg_match("/^[\\p{L}\\p{M} .'-]+$/u", $clean)) {
            return ['valid' => false, 'error' => 'Full name contains invalid characters.'];
        }
        return ['valid' => true, 'value' => $clean];
    }

    public static function normalizeRollNumber(string $raw): array {
        $trimmed = trim($raw);
        if ($trimmed === '') {
            return ['valid' => false, 'error' => 'College roll number is required.'];
        }
        // Reject arbitrary symbols/punctuation that aren't normal roll delimiters
        if (!preg_match('/^[A-Za-z0-9\s\-_\/.]+$/', $trimmed)) {
            return ['valid' => false, 'error' => 'Roll number may only contain letters, numbers, hyphens, or slashes.'];
        }
        $normalized = strtoupper(preg_replace('/[\s\-_\/.]+/', '', $trimmed));
        if (strlen($normalized) < 4 || strlen($normalized) > 24) {
            return ['valid' => false, 'error' => 'Roll number must be between 4 and 24 alphanumeric characters.'];
        }
        return [
            'valid' => true,
            'display' => strtoupper(preg_replace('/\s+/', '', $trimmed)),
            'normalized' => $normalized,
        ];
    }

    public static function validateEmail(string $raw): array {
        $clean = strtolower(trim($raw));
        if ($clean === '') {
            return ['valid' => false, 'error' => 'Email address is required.'];
        }
        if (strlen($clean) > 180 || !filter_var($clean, FILTER_VALIDATE_EMAIL)) {
            return ['valid' => false, 'error' => 'Please enter a valid email address.'];
        }
        return ['valid' => true, 'value' => $clean];
    }

    public static function validateDepartment(string $raw): array {
        $clean = trim($raw);
        if ($clean === '') {
            return ['valid' => false, 'error' => 'Department is required.'];
        }
        $allowed = app_config('departments', []);
        if (!in_array($clean, $allowed, true)) {
            return ['valid' => false, 'error' => 'Please select a valid department.'];
        }
        return ['valid' => true, 'value' => $clean];
    }

    public static function validateAcademicYear(string $raw): array {
        $clean = trim($raw);
        if ($clean === '') {
            return ['valid' => false, 'error' => 'Academic year is required.'];
        }
        $allowed = app_config('academic_years', []);
        if (!in_array($clean, $allowed, true)) {
            return ['valid' => false, 'error' => 'Please select a valid academic year.'];
        }
        return ['valid' => true, 'value' => $clean];
    }

    /**
     * Strict international & India (+91) phone validation & E.164 normalization.
     * Never accepts arbitrary text and never silently truncates invalid numbers.
     */
    public static function normalizePhoneNumber(string $countryCodeRaw, string $phoneRaw): array {
        $cc = trim($countryCodeRaw);
        if ($cc === '') {
            $cc = '+91';
        }
        if ($cc[0] !== '+') {
            $cc = '+' . $cc;
        }
        if (!preg_match('/^\+[1-9][0-9]{0,3}$/', $cc)) {
            return ['valid' => false, 'error' => 'Invalid country code format (e.g. +91).'];
        }

        $trimmedPhone = trim($phoneRaw);
        if ($trimmedPhone === '') {
            return ['valid' => false, 'error' => 'Mobile number is required.'];
        }
        // Reject letters or unexpected characters immediately (no silent stripping of text)
        if (!preg_match('/^[0-9\s\-().]+$/', $trimmedPhone)) {
            return ['valid' => false, 'error' => 'Mobile number must contain only digits (no letters or text).'];
        }

        $digits = preg_replace('/[^0-9]/', '', $trimmedPhone);

        // Do NOT silently truncate if user typed country code + number together or too many digits
        if ($cc === '+91') {
            if (strlen($digits) === 11 && $digits[0] === '0') {
                $digits = substr($digits, 1);
            }
            if (strlen($digits) !== 10) {
                return ['valid' => false, 'error' => 'Indian (+91) mobile number must be exactly 10 digits.'];
            }
            if (!preg_match('/^[6-9][0-9]{9}$/', $digits)) {
                return ['valid' => false, 'error' => 'Indian (+91) mobile number must start with 6, 7, 8, or 9.'];
            }
        } else {
            // Check known country constraints or general E.164 (7 to 15 total digits including country code)
            $known = app_config('country_codes', []);
            $matchedRule = null;
            foreach ($known as $row) {
                if ($row['code'] === $cc) {
                    $matchedRule = $row;
                    break;
                }
            }
            if ($matchedRule !== null) {
                $len = strlen($digits);
                if ($len < $matchedRule['min'] || $len > $matchedRule['max']) {
                    return ['valid' => false, 'error' => "Mobile number for {$cc} must be {$matchedRule['min']}" . ($matchedRule['min'] === $matchedRule['max'] ? '' : "–{$matchedRule['max']}") . ' digits.'];
                }
            } else {
                $ccDigits = substr($cc, 1);
                $totalLen = strlen($ccDigits) + strlen($digits);
                if (strlen($digits) < 6 || $totalLen > 15) {
                    return ['valid' => false, 'error' => 'International mobile number length is invalid (E.164 allows up to 15 digits total).'];
                }
            }
        }

        return [
            'valid' => true,
            'country_code' => $cc,
            'mobile_number' => $digits,
            'normalized_mobile_number' => $cc . $digits,
        ];
    }

    public static function validateRegistrationInput(array $input): array {
        $errors = [];

        $name = self::validateFullName((string)($input['full_name'] ?? ''));
        if (!$name['valid']) {
            $errors['full_name'] = $name['error'];
        }

        $roll = self::normalizeRollNumber((string)($input['roll_number'] ?? ''));
        if (!$roll['valid']) {
            $errors['roll_number'] = $roll['error'];
        }

        $dept = self::validateDepartment((string)($input['department'] ?? ''));
        if (!$dept['valid']) {
            $errors['department'] = $dept['error'];
        }

        $year = self::validateAcademicYear((string)($input['academic_year'] ?? ''));
        if (!$year['valid']) {
            $errors['academic_year'] = $year['error'];
        }

        $email = self::validateEmail((string)($input['email'] ?? ''));
        if (!$email['valid']) {
            $errors['email'] = $email['error'];
        }

        $phone = self::normalizePhoneNumber(
            (string)($input['country_code'] ?? '+91'),
            (string)($input['mobile_number'] ?? '')
        );
        if (!$phone['valid']) {
            $errors['mobile_number'] = $phone['error'];
        }

        if (!empty($errors)) {
            return ['valid' => false, 'errors' => $errors];
        }

        return [
            'valid' => true,
            'data' => [
                'full_name' => $name['value'],
                'roll_number' => $roll['display'],
                'normalized_roll_number' => $roll['normalized'],
                'department' => $dept['value'],
                'academic_year' => $year['value'],
                'email' => $email['value'],
                'country_code' => $phone['country_code'],
                'mobile_number' => $phone['mobile_number'],
                'normalized_mobile_number' => $phone['normalized_mobile_number'],
            ],
        ];
    }
}

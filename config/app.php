<?php
// Load .env if present (never overrides already-set server env vars)
$envFile = __DIR__ . '/../.env';
if (is_file($envFile) && is_readable($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines !== false) {
        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || strpos($trimmed, '#') === 0 || strpos($trimmed, '=') === false) {
                continue;
            }
            [$k, $v] = explode('=', $trimmed, 2);
            $k = trim($k);
            $v = trim($v);
            if (strlen($v) >= 2 && (($v[0] === '"' && substr($v, -1) === '"') || ($v[0] === "'" && substr($v, -1) === "'"))) {
                $v = substr($v, 1, -1);
            }
            if ($k !== '' && getenv($k) === false && !isset($_ENV[$k])) {
                putenv("{$k}={$v}");
                $_ENV[$k] = $v;
                $_SERVER[$k] = $v;
            }
        }
    }
}

if (!function_exists('env_val')) {
    function env_val(string $key, string $default = ''): string {
        $val = getenv($key);
        if ($val !== false && $val !== '') {
            return $val;
        }
        if (isset($_ENV[$key]) && $_ENV[$key] !== '') {
            return (string)$_ENV[$key];
        }
        if (isset($_SERVER[$key]) && $_SERVER[$key] !== '') {
            return (string)$_SERVER[$key];
        }
        return $default;
    }
}

return [
    'app_env' => env_val('APP_ENV', 'development'),
    'app_url' => rtrim(env_val('APP_URL', ''), '/'),
    'supabase_url' => rtrim(env_val('SUPABASE_URL', ''), '/'),
    'supabase_anon_key' => env_val('SUPABASE_ANON_KEY', ''),
    'supabase_service_role_key' => env_val('SUPABASE_SERVICE_ROLE_KEY', ''),
    'qr_signing_secret' => env_val('QR_SIGNING_SECRET', ''),
    'admin_seed_emails' => (function () {
        $defaults = ['patilnik9187@gmail.com', 'aryankalekar9217@gmail.com'];
        $raw = env_val('ADMIN_SEED_EMAILS', '');
        if ($raw === '') {
            return $defaults;
        }
        return array_values(array_unique(array_merge(
            $defaults,
            array_filter(array_map('strtolower', array_map('trim', explode(',', $raw))))
        )));
    })(),
    'default_event_id' => 'd2700000-0000-4000-8000-000000002027',
    'college_name' => 'Government College Of Engineering, Karad',
    'college_subtitle' => '(An Autonomous Institute of Govt. of Maharashtra)',
    'departments' => [
        'Civil Engineering',
        'Mechanical Engineering',
        'Electrical Engineering',
        'Electronics & Telecommunication Engineering',
        'Information Technology',
        'Computer Science & Engineering',
        'MCA',
        'MTech.',
    ],
    'department_short_map' => [
        'civil engineering' => 'Civil',
        'civil' => 'Civil',
        'mechanical engineering' => 'Mechanical',
        'mechanical' => 'Mechanical',
        'electrical engineering' => 'Electrical',
        'electrical' => 'Electrical',
        'electronics & telecommunication engineering' => 'ENTC',
        'electronics and telecommunication engineering' => 'ENTC',
        'electronics and telecommunications' => 'ENTC',
        'e&tc' => 'ENTC',
        'entc' => 'ENTC',
        'information technology' => 'IT',
        'it' => 'IT',
        'computer science & engineering' => 'CSE',
        'computer science and engineering' => 'CSE',
        'cse' => 'CSE',
        'mca' => 'MCA',
        'mtech.' => 'MTech.',
        'mtech' => 'MTech.',
        'm.tech' => 'MTech.',
        'm.tech / postgraduate' => 'MTech.',
    ],
    'academic_years' => [
        'First Year',
        'Second Year',
        'Third Year',
        'Final Year',
    ],
    'country_codes' => [
        ['code' => '+91', 'label' => 'India (+91)', 'min' => 10, 'max' => 10],
        ['code' => '+1', 'label' => 'USA / Canada (+1)', 'min' => 10, 'max' => 10],
        ['code' => '+44', 'label' => 'United Kingdom (+44)', 'min' => 10, 'max' => 10],
        ['code' => '+971', 'label' => 'UAE (+971)', 'min' => 9, 'max' => 9],
        ['code' => '+65', 'label' => 'Singapore (+65)', 'min' => 8, 'max' => 8],
        ['code' => '+61', 'label' => 'Australia (+61)', 'min' => 9, 'max' => 9],
        ['code' => '+49', 'label' => 'Germany (+49)', 'min' => 10, 'max' => 11],
        ['code' => '+81', 'label' => 'Japan (+81)', 'min' => 10, 'max' => 10],
        ['code' => '+33', 'label' => 'France (+33)', 'min' => 9, 'max' => 9],
        ['code' => '+977', 'label' => 'Nepal (+977)', 'min' => 10, 'max' => 10],
        ['code' => '+975', 'label' => 'Bhutan (+975)', 'min' => 8, 'max' => 8],
        ['code' => '+94', 'label' => 'Sri Lanka (+94)', 'min' => 9, 'max' => 9],
    ],
];

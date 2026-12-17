<?php
/**
 * DHISHAN Comprehensive Functional, Security & Integration Test Suite
 */
putenv('APP_ENV=testing');
putenv('DB_DRIVER=sqlite');
$testDbPath = __DIR__ . '/tmp_functional_test.sqlite';
@unlink($testDbPath);
@unlink($testDbPath . '-wal');
@unlink($testDbPath . '-shm');
putenv('SQLITE_PATH=' . $testDbPath);
putenv('QR_SIGNING_SECRET=test-qr-signing-secret-for-dhishan-2027');
putenv('ADMIN_SEED_EMAILS=superadmin@gcekarad.ac.in,patilnik9187@gmail.com,aryankalekar9217@gmail.com');

require_once __DIR__ . '/../app/helpers.php';
spl_autoload_register(function ($class) {
    $prefix = 'App\\';
    $baseDir = __DIR__ . '/../app/';
    if (strncmp($prefix, $class, strlen($prefix)) !== 0) return;
    $file = $baseDir . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    if (is_file($file)) require $file;
});

use App\Core\Auth;
use App\Core\Validator;
use App\Models\Database;
use App\Services\BookingService;
use App\Services\ScannerService;
use App\Services\AdminService;
use App\Services\ExportService;

$passed = 0;
$failed = 0;

function assert_true(bool $cond, string $label): void {
    global $passed, $failed;
    if ($cond) {
        $passed++;
        echo "[PASS] {$label}\n";
    } else {
        $failed++;
        echo "[FAIL] {$label}\n";
    }
}

$eventId = app_config('default_event_id');
$db = Database::getConnection();

// 1. Auth & Admin Seed Tests
$admin = Auth::upsertAndLoginUser(['id' => uuid_v4(), 'email' => 'superadmin@gcekarad.ac.in', 'full_name' => 'Super Admin']);
assert_true($admin['role'] === 'super_admin', 'Seeded admin email gets super_admin role');

$userA = Auth::upsertAndLoginUser(['id' => uuid_v4(), 'email' => 'studenta@gmail.com', 'full_name' => 'Student A']);
$userB = Auth::upsertAndLoginUser(['id' => uuid_v4(), 'email' => 'studentb@gmail.com', 'full_name' => 'Student B']);
$coord = Auth::upsertAndLoginUser(['id' => uuid_v4(), 'email' => 'gate@gcekarad.ac.in', 'full_name' => 'Gate Coordinator']);
AdminService::updateUserRole($coord['id'], 'entry_coordinator', $admin['id']);
assert_true($userA['role'] === 'student', 'Standard Google user gets student role');

// 2. Validator Tests (All 6 fields, phone normalization, international codes)
$badMissing = Validator::validateRegistrationInput([]);
assert_true(!$badMissing['valid'] && count($badMissing['errors']) === 6, 'All 6 fields mandatory');

$badPhoneText = Validator::normalizePhoneNumber('+91', '9860abc123');
assert_true(!$badPhoneText['valid'], 'Arbitrary text in phone number rejected');

$badPhoneTrunc = Validator::normalizePhoneNumber('+91', '9860171767999');
assert_true(!$badPhoneTrunc['valid'], 'Overlength Indian phone rejected without silent truncation');

$goodPhoneIn = Validator::normalizePhoneNumber('+91', '98601 71767');
assert_true($goodPhoneIn['valid'] && $goodPhoneIn['normalized_mobile_number'] === '+919860171767', 'Indian +91 mobile normalized to E.164');

$goodPhoneIntl = Validator::normalizePhoneNumber('+44', '7911123456');
assert_true($goodPhoneIntl['valid'] && $goodPhoneIntl['normalized_mobile_number'] === '+447911123456', 'International +44 mobile accepted and normalized');

// 3. Individual Registration & Multi-Registration by Same Google Account (No 3-ticket cap)
$createdTickets = [];
$names = ['Aarav Deshmukh', 'Sneha Kulkarni', 'Rohan Joshi', 'Priya Patil'];
for ($i = 1; $i <= 4; $i++) {
    $res = BookingService::createIndividualBooking($userA['id'], $eventId, [
        'full_name' => $names[$i - 1],
        'roll_number' => "2520100{$i}",
        'department' => 'MCA',
        'academic_year' => 'Second Year',
        'email' => "attendee{$i}@gcek.edu",
        'country_code' => '+91',
        'mobile_number' => '9860171767', // Intentionally shared mobile across different students!
    ], "idem-multi-{$i}");
    assert_true($res['ok'] === true, "Same Google account registration #{$i} (shared mobile allowed) succeeds");
    $createdTickets[] = $res;
}

// 4. Idempotency Replay Test
$replay = BookingService::createIndividualBooking($userA['id'], $eventId, [
    'full_name' => 'Aarav Deshmukh',
    'roll_number' => '25201001',
    'department' => 'MCA',
    'academic_year' => 'Second Year',
    'email' => 'attendee1@gcek.edu',
    'country_code' => '+91',
    'mobile_number' => '9860171767',
], 'idem-multi-1');
assert_true($replay['ok'] && $replay['idempotent_replay'] === true && $replay['ticket_id'] === $createdTickets[0]['ticket_id'], 'Idempotency key prevents duplicate booking');

// 5. Duplicate Roll Number Across Different Google Accounts + Format Variants
$dupSame = BookingService::createIndividualBooking($userA['id'], $eventId, [
    'full_name' => 'Fake Dup',
    'roll_number' => '2520-1001',
    'department' => 'MCA',
    'academic_year' => 'Second Year',
    'email' => 'dup@gcek.edu',
    'country_code' => '+91',
    'mobile_number' => '9123456789',
]);
assert_true(!$dupSame['ok'] && $dupSame['code'] === 'DUPLICATE_ROLL_NUMBER', 'Duplicate roll number rejected for same account');

$dupOtherAccount = BookingService::createIndividualBooking($userB['id'], $eventId, [
    'full_name' => 'Another Account Dup',
    'roll_number' => '2520 1001',
    'department' => 'MCA',
    'academic_year' => 'Second Year',
    'email' => 'other@gcek.edu',
    'country_code' => '+91',
    'mobile_number' => '9123456780',
]);
assert_true(!$dupOtherAccount['ok'] && $dupOtherAccount['code'] === 'DUPLICATE_ROLL_NUMBER', 'Duplicate roll number rejected across different Google accounts');

$rollCheck = BookingService::checkRollAvailability($eventId, '2520-1001');
assert_true($rollCheck['available'] === false && !isset($rollCheck['full_name']) && !isset($rollCheck['email']), 'Roll check detects duplicate without leaking student PII');

// 6. Ticket Ownership & QR Security Tests
$t1Id = $createdTickets[0]['ticket_id'];
$ownerPayload = BookingService::getAuthorizedTicketPayload($t1Id, $userA['id'], false);
$strangerPayload = BookingService::getAuthorizedTicketPayload($t1Id, $userB['id'], false);
assert_true($ownerPayload['ok'] === true && strpos($ownerPayload['ticket']['qr_token'], 'Aarav') === false, 'Owner receives QR token containing zero PII');
assert_true((bool)preg_match('/^DH27-\d{6}$/', $ownerPayload['ticket']['ticket_reference']), 'Ticket reference uses numeric 6-digit format (DH27-123456)');
assert_true(
    department_short_label('Civil Engineering') === 'Civil'
    && department_short_label('Mechanical Engineering') === 'Mechanical'
    && department_short_label('Electrical Engineering') === 'Electrical'
    && department_short_label('Information Technology') === 'IT'
    && department_short_label('Electronics & Telecommunication Engineering') === 'ENTC'
    && department_short_label('MCA') === 'MCA'
    && department_short_label('MTech.') === 'MTech.',
    'Short branch names resolve accurately for passes'
);
assert_true($strangerPayload['ok'] === false && $strangerPayload['status'] === 403, 'Other Google account blocked from downloading ticket');

// 7. QR Entry Scanner Tests (Valid, Duplicate, Invalid, Revoked)
$qrToken = $ownerPayload['ticket']['qr_token'];
$scan1 = ScannerService::verifyAndCheckin($eventId, $qrToken, null, $coord['id']);
assert_true($scan1['result_code'] === 'VALID', 'Valid QR ticket checks in successfully');

$scan2 = ScannerService::verifyAndCheckin($eventId, $qrToken, null, $coord['id']);
assert_true($scan2['result_code'] === 'ALREADY_SCANNED', 'Duplicate QR scan blocked as ALREADY_SCANNED');

$cancelCheckedIn = BookingService::cancelBooking($createdTickets[0]['booking_id'], $userA['id'], false);
assert_true(!$cancelCheckedIn['ok'] && $cancelCheckedIn['status'] === 409, 'Student cannot self-cancel a pass already checked in at gate');

$scanInvalid = ScannerService::verifyAndCheckin($eventId, 'DH27.FAKE.TOKEN', null, $coord['id']);
assert_true($scanInvalid['result_code'] === 'INVALID', 'Forged QR token rejected as INVALID');

$t2Id = $createdTickets[1]['ticket_id'];
$t2Payload = BookingService::getAuthorizedTicketPayload($t2Id, $userA['id'], false);
AdminService::revokeTicket($t2Id, $admin['id'], 'Test revocation');
$scanRevoked = ScannerService::verifyAndCheckin($eventId, $t2Payload['ticket']['qr_token'], null, $coord['id']);
assert_true($scanRevoked['result_code'] === 'REVOKED', 'Revoked ticket rejected by QR scanner');
$revokedDownload = BookingService::getAuthorizedTicketPayload($t2Id, $userA['id'], false);
assert_true(!$revokedDownload['ok'], 'Revoked ticket blocked from download');

// 8. Cancellation & Capacity Restoration + Re-registration
$beforeCancel = BookingService::getEventSummary($eventId)['confirmed_attendees'];
$cancelRes = BookingService::cancelBooking($createdTickets[2]['booking_id'], $userA['id'], false);
$afterCancel = BookingService::getEventSummary($eventId)['confirmed_attendees'];
assert_true($cancelRes['ok'] && $afterCancel === $beforeCancel - 1, 'Cancellation restores exactly 1 capacity unit');

$reReg = BookingService::createIndividualBooking($userB['id'], $eventId, [
    'full_name' => 'Re-registered Student',
    'roll_number' => '25201003',
    'department' => 'Information Technology',
    'academic_year' => 'Third Year',
    'email' => 'rereg@gcek.edu',
    'country_code' => '+1',
    'mobile_number' => '4155551234',
]);
assert_true($reReg['ok'] === true, 'Cancelled roll number can re-register while preserving cancelled booking history');

// 9. Roster Import & Verification Tests
$csv = "roll_number,full_name,department,academic_year\n"
     . "25201004,Priya Patil,MCA,Second Year\n"
     . "25201003,Different Name,Information Technology,Third Year\n";
$rosterRes = AdminService::importRosterCsv($csv, $admin['id']);
assert_true($rosterRes['ok'] && $rosterRes['imported'] === 2, 'Official roster CSV imported');
$verifyMatch = AdminService::searchRegistrations($eventId, ['q' => '25201004'], 1, 10);
$verifyMismatch = AdminService::searchRegistrations($eventId, ['q' => '25201003'], 1, 10);
assert_true($verifyMatch['rows'][0]['verification_status'] === 'verified', 'Matching roster entry auto-verified');
assert_true($verifyMismatch['rows'][0]['verification_status'] === 'mismatch', 'Mismatched roster entry flagged for admin review');

// 10. Admin Mobile Search, XLSX Export & Closed/Full Event Tests
$mobSearch = AdminService::searchRegistrations($eventId, ['q' => '+14155551234'], 1, 10);
assert_true($mobSearch['total'] === 1, 'Admin search by normalized mobile number succeeds');

$xlsxBytes = ExportService::buildXlsxBinary($mobSearch['rows']);
assert_true(substr($xlsxBytes, 0, 2) === 'PK' && strlen($xlsxBytes) > 500, 'Excel (.xlsx) OOXML archive generated cleanly');

AdminService::updateEventSettings($eventId, ['total_capacity' => BookingService::getEventSummary($eventId)['confirmed_attendees'], 'registration_status' => 'open'], $admin['id']);
$fullRes = BookingService::createIndividualBooking($userB['id'], $eventId, [
    'full_name' => 'Overflow Student',
    'roll_number' => '25209001',
    'department' => 'MCA',
    'academic_year' => 'First Year',
    'email' => 'full@gcek.edu',
    'country_code' => '+91',
    'mobile_number' => '9876543210',
]);
assert_true(!$fullRes['ok'] && $fullRes['code'] === 'CAPACITY_FULL', 'Registration rejected when capacity is full');

AdminService::updateEventSettings($eventId, ['total_capacity' => 500, 'registration_status' => 'closed'], $admin['id']);
$closedRes = BookingService::createIndividualBooking($userB['id'], $eventId, [
    'full_name' => 'Closed Student',
    'roll_number' => '25209002',
    'department' => 'MCA',
    'academic_year' => 'First Year',
    'email' => 'closed@gcek.edu',
    'country_code' => '+91',
    'mobile_number' => '9876543210',
]);
assert_true(!$closedRes['ok'] && $closedRes['code'] === 'REGISTRATION_CLOSED', 'Registration rejected when registration is closed');

$logs = AdminService::getAuditLogs(20);
assert_true(count($logs) >= 4, 'Admin audit logs recorded');

// 11. Direct Email + Password Account Registration & Login Tests
$pwReg = Auth::registerWithEmailPassword('Ketan Patil', 'ketan.student@gcek.edu', 'Passw0rd123!');
assert_true($pwReg['ok'] === true && $pwReg['user']['role'] === 'student', 'Email + password account creation succeeds as student');

$pwDup = Auth::registerWithEmailPassword('Ketan Dup', 'ketan.student@gcek.edu', 'Passw0rd123!');
assert_true(!$pwDup['ok'] && $pwDup['status'] === 409, 'Duplicate email account creation rejected');

$pwBadLogin = Auth::loginWithEmailPassword('ketan.student@gcek.edu', 'WrongPass999');
assert_true(!$pwBadLogin['ok'] && $pwBadLogin['status'] === 401, 'Wrong password rejected');

$pwGoodLogin = Auth::loginWithEmailPassword('ketan.student@gcek.edu', 'Passw0rd123!');
assert_true($pwGoodLogin['ok'] === true && $pwGoodLogin['user']['email'] === 'ketan.student@gcek.edu', 'Valid email + password login succeeds');

$admPublicSignup = Auth::registerWithEmailPassword('Nikhil Patil', 'patilnik9187@gmail.com', 'AdminPass123!');
assert_true(!$admPublicSignup['ok'] && $admPublicSignup['status'] === 403, 'Reserved admin email cannot sign up on public student page');

// Provision admin password via DB (like provision_admin.php) and test dedicated admin login
$db->prepare("INSERT INTO profiles (id, full_name, email, password_hash, role) VALUES (?, ?, ?, ?, 'super_admin')")
    ->execute([uuid_v4(), 'Nikhil Patil', 'patilnik9187@gmail.com', password_hash('AdminPass123!', PASSWORD_DEFAULT)]);

$nonAdminLogin = Auth::loginAdminWithEmailPassword('ketan.student@gcek.edu', 'Passw0rd123!');
assert_true(!$nonAdminLogin['ok'] && $nonAdminLogin['status'] === 403, 'Non-admin email blocked from dedicated admin login');

$admWrongPw = Auth::loginAdminWithEmailPassword('patilnik9187@gmail.com', 'WrongPass123');
assert_true(!$admWrongPw['ok'] && $admWrongPw['status'] === 401, 'Admin login rejected when password is wrong');

$admRightPw = Auth::loginAdminWithEmailPassword('patilnik9187@gmail.com', 'AdminPass123!');
assert_true($admRightPw['ok'] === true && $admRightPw['user']['role'] === 'super_admin', 'Authorized admin email + right password succeeds on admin login');

// 12. Super Admin Delete Record & Seat Capacity Increase + Volunteer Restriction Tests
AdminService::updateEventSettings($eventId, ['total_capacity' => 500, 'registration_status' => 'open'], $admin['id']);
$mistakeReg = BookingService::createIndividualBooking($userB['id'], $eventId, [
    'full_name' => 'Mistake Student',
    'roll_number' => '25207777',
    'department' => 'MCA',
    'academic_year' => 'First Year',
    'email' => 'mistake@gcek.edu',
    'country_code' => '+91',
    'mobile_number' => '9876543210',
]);
assert_true($mistakeReg['ok'] === true, 'Initial booking for mistaken student created');
$capBeforeDel = BookingService::getEventSummary($eventId)['confirmed_attendees'];
$delRes = AdminService::deleteBookingRecord($mistakeReg['booking_id'], $admin['id'], 'Typo in details');
$capAfterDel = BookingService::getEventSummary($eventId)['confirmed_attendees'];
assert_true($delRes['ok'] === true && $capAfterDel === $capBeforeDel - 1, 'Super Admin delete removes record and restores 1 seat');

$reRegisterAfterDel = BookingService::createIndividualBooking($userB['id'], $eventId, [
    'full_name' => 'Corrected Student',
    'roll_number' => '25207777',
    'department' => 'MCA',
    'academic_year' => 'Second Year',
    'email' => 'corrected@gcek.edu',
    'country_code' => '+91',
    'mobile_number' => '9876543210',
]);
assert_true($reRegisterAfterDel['ok'] === true, 'Student can register fresh with same roll number after Super Admin deletes mistaken record');

$incBefore = BookingService::getEventSummary($eventId)['total_capacity'];
$incRes = AdminService::updateEventSettings($eventId, ['increment_by' => 50], $admin['id']);
$incAfter = BookingService::getEventSummary($eventId)['total_capacity'];
assert_true($incRes['ok'] === true && $incAfter === $incBefore + 50, 'Super Admin seat increment (+50) updates total capacity');

$_SESSION['user'] = $coord;
assert_true(Auth::isScannerStaff() === true && Auth::isAdminManager() === false && Auth::isSuperAdmin() === false, 'Volunteer (entry_coordinator) is limited to scanner only and blocked from admin/super_admin actions');
$_SESSION['user'] = $admin;

// Cleanup
Database::resetConnection();
$db = null;
gc_collect_cycles();
@unlink($testDbPath);
@unlink($testDbPath . '-wal');
@unlink($testDbPath . '-shm');

echo "\nSUMMARY: {$passed} passed, {$failed} failed.\n";
exit($failed > 0 ? 1 : 0);

<?php require __DIR__ . '/../layouts/header.php';
$exportQs = http_build_query(array_filter($filters));
$exportSuffix = $exportQs !== '' ? '?' . $exportQs : '';
?>

<main class="flex-1 px-4 sm:px-6 pt-24 pb-24 bg-surface-dark-base">
  <div class="max-w-7xl mx-auto space-y-6">

    <!-- Admin Header & Subnav -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 p-5 bg-surface-dark-alt border border-border-dark rounded">
      <div>
        <span class="text-xs font-bold text-accent-gold uppercase tracking-wider"><?= e(strtoupper(str_replace('_', ' ', $user['role']))) ?> PORTAL</span>
        <h1 class="font-headline font-bold text-2xl text-text-on-dark-heading mt-0.5">DHISHAN '27 Admin Console</h1>
        <p class="text-xs text-text-muted mt-1">Manage individual registrations, capacity, student verification, and exports.</p>
      </div>
      <div class="flex flex-wrap gap-2 text-xs font-headline">
        <a href="<?= e(url_for('/admin')) ?>" class="px-3.5 py-2 rounded bg-accent-gold text-surface-dark-base font-bold">Registrations</a>
        <a href="<?= e(url_for('/admin/roster')) ?>" class="px-3.5 py-2 rounded bg-surface-dark-base border border-border-dark text-text-on-dark-heading hover:border-accent-gold">Roster Verification</a>
        <a href="<?= e(url_for('/admin/audit')) ?>" class="px-3.5 py-2 rounded bg-surface-dark-base border border-border-dark text-text-on-dark-heading hover:border-accent-gold">Audit &amp; Roles</a>
        <a href="<?= e(url_for('/scanner')) ?>" class="px-3.5 py-2 rounded bg-surface-dark-base border border-accent-gold/50 text-accent-gold hover:bg-surface-card">QR Scanner</a>
      </div>
    </div>

    <!-- Metrics Grid -->
    <section class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-7 gap-3">
      <div class="p-3.5 bg-surface-dark-alt border border-border-dark rounded">
        <span class="text-[10px] text-text-muted uppercase block">Total Capacity</span>
        <strong class="font-headline font-bold text-xl text-text-on-dark-heading" data-cap="total"><?= (int)($metrics['total_capacity'] ?? 0) ?></strong>
      </div>
      <div class="p-3.5 bg-surface-dark-alt border border-border-dark rounded">
        <span class="text-[10px] text-text-muted uppercase block">Confirmed</span>
        <strong class="font-headline font-bold text-xl text-accent-gold" data-cap="confirmed"><?= (int)($metrics['confirmed_attendees'] ?? 0) ?></strong>
      </div>
      <div class="p-3.5 bg-surface-dark-alt border border-border-dark rounded">
        <span class="text-[10px] text-text-muted uppercase block">Available</span>
        <strong class="font-headline font-bold text-xl text-emerald-400" data-cap="remaining"><?= (int)($metrics['available_capacity'] ?? 0) ?></strong>
      </div>
      <div class="p-3.5 bg-surface-dark-alt border border-border-dark rounded">
        <span class="text-[10px] text-text-muted uppercase block">Total Records</span>
        <strong class="font-headline font-bold text-xl text-text-on-dark-heading"><?= (int)($metrics['total_registrations'] ?? 0) ?></strong>
      </div>
      <div class="p-3.5 bg-surface-dark-alt border border-border-dark rounded">
        <span class="text-[10px] text-text-muted uppercase block">Cancelled</span>
        <strong class="font-headline font-bold text-xl text-red-400"><?= (int)($metrics['cancelled_registrations'] ?? 0) ?></strong>
      </div>
      <div class="p-3.5 bg-surface-dark-alt border border-border-dark rounded">
        <span class="text-[10px] text-text-muted uppercase block">Checked In</span>
        <strong class="font-headline font-bold text-xl text-accent-silver"><?= (int)($metrics['checked_in_attendees'] ?? 0) ?></strong>
      </div>
      <div class="p-3.5 bg-surface-dark-alt border border-border-dark rounded">
        <span class="text-[10px] text-text-muted uppercase block">Pending Verify</span>
        <strong class="font-headline font-bold text-xl text-amber-300"><?= (int)(($metrics['pending_verification'] ?? 0) + ($metrics['mismatch_verification'] ?? 0)) ?></strong>
      </div>
    </section>

    <!-- Event Controls (Super Admin Only) -->
    <?php if (\App\Core\Auth::isSuperAdmin()): ?>
    <section class="p-5 bg-surface-dark-alt border border-accent-gold/40 rounded space-y-4">
      <div class="flex flex-wrap items-center justify-between gap-2">
        <div>
          <h2 class="font-headline font-bold text-sm uppercase tracking-wider text-accent-gold">Event Seat Capacity &amp; Policy Controls (Super Admin)</h2>
          <p class="text-[11px] text-text-muted mt-0.5">Increase seat capacity or toggle registration status — updates live across all connected students.</p>
        </div>
        <div class="flex flex-wrap gap-1.5">
          <button type="button" onclick="quickIncreaseSeats(10)" class="px-2.5 py-1.5 bg-surface-dark-base border border-accent-gold/40 hover:border-accent-gold text-accent-gold text-[11px] font-headline font-bold rounded">+10 Seats</button>
          <button type="button" onclick="quickIncreaseSeats(25)" class="px-2.5 py-1.5 bg-surface-dark-base border border-accent-gold/40 hover:border-accent-gold text-accent-gold text-[11px] font-headline font-bold rounded">+25 Seats</button>
          <button type="button" onclick="quickIncreaseSeats(50)" class="px-2.5 py-1.5 bg-surface-dark-base border border-accent-gold/40 hover:border-accent-gold text-accent-gold text-[11px] font-headline font-bold rounded">+50 Seats</button>
          <button type="button" onclick="quickIncreaseSeats(100)" class="px-2.5 py-1.5 bg-surface-dark-base border border-accent-gold/40 hover:border-accent-gold text-accent-gold text-[11px] font-headline font-bold rounded">+100 Seats</button>
        </div>
      </div>
      <form id="event-settings-form" class="grid grid-cols-1 sm:grid-cols-4 gap-3 items-end">
        <div>
          <label class="block text-[11px] text-text-muted mb-1">Total Capacity</label>
          <input type="number" id="ev-cap" min="<?= (int)$event['confirmed_attendees'] ?>" value="<?= (int)$event['total_capacity'] ?>" class="w-full px-3 py-2 bg-surface-dark-base border border-border-dark rounded text-sm text-text-on-dark-heading min-h-[42px]">
        </div>
        <div>
          <label class="block text-[11px] text-text-muted mb-1">Registration Status</label>
          <select id="ev-status" class="w-full px-3 py-2 bg-surface-dark-base border border-border-dark rounded text-sm text-text-on-dark-heading min-h-[42px]">
            <option value="open" <?= $event['registration_status'] === 'open' ? 'selected' : '' ?>>Open</option>
            <option value="paused" <?= $event['registration_status'] === 'paused' ? 'selected' : '' ?>>Paused</option>
            <option value="closed" <?= $event['registration_status'] === 'closed' ? 'selected' : '' ?>>Closed</option>
          </select>
        </div>
        <div class="flex items-center gap-2 min-h-[42px]">
          <input type="checkbox" id="ev-unique-mobile" <?= $event['enforce_unique_mobile'] ? 'checked' : '' ?> class="rounded bg-surface-dark-base border-border-dark text-accent-gold">
          <label for="ev-unique-mobile" class="text-xs text-text-on-dark-body">Enforce Unique Mobile Policy</label>
        </div>
        <button type="submit" class="px-4 py-2.5 bg-accent-gold text-surface-dark-base font-headline font-bold text-xs uppercase rounded hover:brightness-110 min-h-[42px]">Save Event Settings</button>
      </form>
      <p id="ev-save-msg" class="text-xs hidden"></p>
    </section>
    <?php endif; ?>

    <!-- Search, Filters & Exports -->
    <section class="p-5 bg-surface-dark-alt border border-border-dark rounded space-y-4">
      <div class="flex flex-wrap items-center justify-between gap-3">
        <h2 class="font-headline font-bold text-base text-text-on-dark-heading">Registrations Directory (<?= (int)$listing['total'] ?>)</h2>
        <div class="flex flex-wrap gap-2">
          <a href="<?= e(url_for('/admin/export/csv' . $exportSuffix)) ?>" class="px-3.5 py-2 bg-surface-card border border-border-dark hover:border-accent-gold text-xs font-headline font-semibold text-text-on-dark-heading rounded flex items-center gap-1.5">
            <span class="material-symbols-outlined text-[16px] text-accent-gold">download</span>
            <span>Export CSV</span>
          </a>
          <a href="<?= e(url_for('/admin/export/excel' . $exportSuffix)) ?>" class="px-3.5 py-2 bg-surface-card border border-accent-gold/50 hover:border-accent-gold text-xs font-headline font-semibold text-accent-gold rounded flex items-center gap-1.5">
            <span class="material-symbols-outlined text-[16px]">table_view</span>
            <span>Export Excel (.xlsx)</span>
          </a>
        </div>
      </div>

      <form method="GET" action="<?= e(url_for('/admin')) ?>" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-2.5">
        <input type="text" name="q" value="<?= e($filters['q']) ?>" placeholder="Name, Roll, Email, Mobile, Ref..." class="lg:col-span-2 px-3 py-2 bg-surface-dark-base border border-border-dark rounded text-xs text-text-on-dark-heading min-h-[40px]">
        <select name="department" class="px-3 py-2 bg-surface-dark-base border border-border-dark rounded text-xs text-text-on-dark-heading min-h-[40px]">
          <option value="">All Departments</option>
          <?php foreach ($departments as $d): ?>
            <option value="<?= e($d) ?>" <?= $filters['department'] === $d ? 'selected' : '' ?>><?= e($d) ?></option>
          <?php endforeach; ?>
        </select>
        <select name="academic_year" class="px-3 py-2 bg-surface-dark-base border border-border-dark rounded text-xs text-text-on-dark-heading min-h-[40px]">
          <option value="">All Years</option>
          <?php foreach ($academicYears as $y): ?>
            <option value="<?= e($y) ?>" <?= $filters['academic_year'] === $y ? 'selected' : '' ?>><?= e($y) ?></option>
          <?php endforeach; ?>
        </select>
        <select name="status" class="px-3 py-2 bg-surface-dark-base border border-border-dark rounded text-xs text-text-on-dark-heading min-h-[40px]">
          <option value="">All Statuses</option>
          <option value="confirmed" <?= $filters['status'] === 'confirmed' ? 'selected' : '' ?>>Confirmed</option>
          <option value="cancelled" <?= $filters['status'] === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
          <option value="revoked" <?= $filters['status'] === 'revoked' ? 'selected' : '' ?>>Revoked</option>
          <option value="checked_in" <?= $filters['status'] === 'checked_in' ? 'selected' : '' ?>>Checked In</option>
        </select>
        <div class="flex gap-2">
          <button type="submit" class="flex-1 px-4 py-2 bg-accent-gold text-surface-dark-base font-headline font-bold text-xs uppercase rounded min-h-[40px]">Filter</button>
          <a href="<?= e(url_for('/admin')) ?>" class="px-3 py-2 bg-surface-dark-base border border-border-dark text-text-muted rounded text-xs flex items-center">Reset</a>
        </div>
      </form>

      <div class="overflow-x-auto">
        <table class="w-full text-left text-xs border-collapse">
          <thead>
            <tr class="border-b border-border-dark text-[10px] uppercase text-text-muted">
              <th class="py-2.5 pr-3">Refs</th>
              <th class="py-2.5 pr-3">Attendee &amp; Roll</th>
              <th class="py-2.5 pr-3">Dept / Year</th>
              <th class="py-2.5 pr-3">Contact (Email &amp; Mobile)</th>
              <th class="py-2.5 pr-3">Status</th>
              <th class="py-2.5">Actions</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-border-dark/60">
            <?php if (empty($listing['rows'])): ?>
              <tr><td colspan="6" class="py-6 text-center text-text-muted">No matching registrations found.</td></tr>
            <?php else: ?>
              <?php foreach ($listing['rows'] as $row): ?>
                <tr class="hover:bg-surface-dark-base/40">
                  <td class="py-3 pr-3 font-mono whitespace-nowrap">
                    <span class="text-accent-gold font-bold block"><?= e($row['ticket_reference']) ?></span>
                    <span class="text-[10px] text-text-muted"><?= e($row['booking_reference']) ?></span>
                  </td>
                  <td class="py-3 pr-3">
                    <strong class="text-text-on-dark-heading block"><?= e($row['full_name']) ?></strong>
                    <span class="font-mono text-[11px] text-accent-silver"><?= e($row['roll_number']) ?></span>
                    <span class="block text-[10px] text-text-muted">Acct: <?= e($row['submitter_google_email']) ?></span>
                  </td>
                  <td class="py-3 pr-3">
                    <span class="block text-text-on-dark-body"><?= e($row['department']) ?></span>
                    <span class="text-[11px] text-text-muted"><?= e($row['academic_year']) ?></span>
                  </td>
                  <td class="py-3 pr-3">
                    <span class="block text-text-on-dark-body break-all"><?= e($row['email']) ?></span>
                    <span class="font-mono text-[11px] text-accent-gold"><?= e($row['normalized_mobile_number']) ?></span>
                  </td>
                  <td class="py-3 pr-3 space-y-1">
                    <span class="inline-block px-2 py-0.5 rounded text-[10px] font-bold uppercase <?= $row['booking_status'] === 'confirmed' ? ($row['ticket_status'] === 'revoked' ? 'bg-red-500/15 text-red-300' : 'bg-emerald-500/15 text-emerald-300') : 'bg-red-500/15 text-red-300' ?>">
                      <?= e($row['ticket_status'] === 'revoked' ? 'REVOKED' : strtoupper($row['booking_status'])) ?>
                    </span>
                    <span class="block text-[10px] text-text-muted">Verify: <?= e(strtoupper($row['verification_status'])) ?></span>
                    <?php if (!empty($row['checked_in_at'])): ?>
                      <span class="block text-[10px] text-emerald-400">✓ Checked in</span>
                    <?php endif; ?>
                  </td>
                  <td class="py-3">
                    <div class="flex flex-wrap gap-1.5">
                      <a href="<?= e(url_for('/ticket/' . $row['ticket_id'])) ?>" class="px-2 py-1 bg-surface-card border border-border-dark rounded text-[11px] text-accent-gold hover:border-accent-gold">Pass</a>
                      <button type="button" onclick='openEditModal(<?= json_encode($row) ?>)' class="px-2 py-1 bg-surface-card border border-border-dark rounded text-[11px] text-text-on-dark-heading hover:border-accent-gold">Edit</button>
                      <?php if ($row['booking_status'] === 'confirmed' && $row['ticket_status'] === 'active'): ?>
                        <button type="button" onclick="revokeTicketAdmin('<?= e($row['ticket_id']) ?>')" class="px-2 py-1 bg-surface-dark-base border border-amber-500/40 rounded text-[11px] text-amber-300">Revoke</button>
                        <button type="button" onclick="cancelBookingAdmin('<?= e($row['booking_id']) ?>')" class="px-2 py-1 bg-surface-dark-base border border-red-500/40 rounded text-[11px] text-red-300">Cancel</button>
                      <?php endif; ?>
                      <?php if (\App\Core\Auth::isSuperAdmin()): ?>
                        <button type="button" onclick="deleteBookingSuperAdmin('<?= e($row['booking_id']) ?>', '<?= e($row['roll_number']) ?>')" class="px-2 py-1 bg-red-600/20 border border-red-500/60 hover:bg-red-600/35 rounded text-[11px] text-red-200 font-semibold">Delete</button>
                      <?php endif; ?>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>

      <!-- Pagination -->
      <?php if ($listing['total_pages'] > 1): ?>
      <div class="flex items-center justify-between pt-3 border-t border-border-dark text-xs">
        <span class="text-text-muted">Page <?= (int)$listing['page'] ?> of <?= (int)$listing['total_pages'] ?></span>
        <div class="flex gap-2">
          <?php if ($listing['page'] > 1): ?>
            <a href="<?= e(url_for('/admin?' . http_build_query(array_merge($filters, ['page' => $listing['page'] - 1])))) ?>" class="px-3 py-1.5 bg-surface-card border border-border-dark rounded">Previous</a>
          <?php endif; ?>
          <?php if ($listing['page'] < $listing['total_pages']): ?>
            <a href="<?= e(url_for('/admin?' . http_build_query(array_merge($filters, ['page' => $listing['page'] + 1])))) ?>" class="px-3 py-1.5 bg-surface-card border border-border-dark rounded">Next</a>
          <?php endif; ?>
        </div>
      </div>
      <?php endif; ?>
    </section>

  </div>
</main>

<!-- Audited Attendee Correction Modal -->
<div id="edit-modal" class="fixed inset-0 z-50 hidden items-center justify-center p-4 bg-black/80 backdrop-blur-sm">
  <div class="bg-surface-dark-alt border border-border-dark rounded w-full max-w-lg p-6 space-y-4">
    <div class="flex items-center justify-between">
      <h3 class="font-headline font-bold text-lg text-text-on-dark-heading">Audited Attendee Correction</h3>
      <button type="button" onclick="closeEditModal()" class="text-text-muted hover:text-white"><span class="material-symbols-outlined">close</span></button>
    </div>
    <form id="edit-attendee-form" class="space-y-3 text-xs">
      <input type="hidden" id="ed-booking-id">
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
        <div><label class="block text-text-muted mb-1">Full Name</label><input type="text" id="ed-name" required class="w-full px-3 py-2 bg-surface-dark-base border border-border-dark rounded text-text-on-dark-heading"></div>
        <div><label class="block text-text-muted mb-1">Roll Number</label><input type="text" id="ed-roll" required class="w-full px-3 py-2 bg-surface-dark-base border border-border-dark rounded text-text-on-dark-heading font-mono uppercase"></div>
        <div>
          <label class="block text-text-muted mb-1">Department</label>
          <select id="ed-dept" class="w-full px-3 py-2 bg-surface-dark-base border border-border-dark rounded text-text-on-dark-heading">
            <?php foreach ($departments as $d): ?><option value="<?= e($d) ?>"><?= e($d) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div>
          <label class="block text-text-muted mb-1">Academic Year</label>
          <select id="ed-year" class="w-full px-3 py-2 bg-surface-dark-base border border-border-dark rounded text-text-on-dark-heading">
            <?php foreach ($academicYears as $y): ?><option value="<?= e($y) ?>"><?= e($y) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div><label class="block text-text-muted mb-1">Email</label><input type="email" id="ed-email" required class="w-full px-3 py-2 bg-surface-dark-base border border-border-dark rounded text-text-on-dark-heading"></div>
        <div class="flex gap-1.5">
          <div class="w-24"><label class="block text-text-muted mb-1">Code</label><input type="text" id="ed-cc" required class="w-full px-2 py-2 bg-surface-dark-base border border-border-dark rounded text-text-on-dark-heading font-mono"></div>
          <div class="flex-1"><label class="block text-text-muted mb-1">Mobile</label><input type="text" id="ed-mobile" required class="w-full px-3 py-2 bg-surface-dark-base border border-border-dark rounded text-text-on-dark-heading font-mono"></div>
        </div>
      </div>
      <div><label class="block text-text-muted mb-1">Audit Reason (Required)</label><input type="text" id="ed-reason" required placeholder="e.g. Corrected roll typo verified against ID card" class="w-full px-3 py-2 bg-surface-dark-base border border-border-dark rounded text-text-on-dark-heading"></div>
      <div id="ed-error" class="hidden text-red-400"></div>
      <button type="submit" class="w-full py-2.5 bg-accent-gold text-surface-dark-base font-headline font-bold uppercase rounded">Save &amp; Log Audit Entry</button>
    </form>
  </div>
</div>

<script>
var base = window.DHISHAN_CONFIG.basePath || '';

var evForm = document.getElementById('event-settings-form');
if (evForm) {
  evForm.addEventListener('submit', async function (e) {
    e.preventDefault();
    var msg = document.getElementById('ev-save-msg');
    var res = await fetch(base + '/api/admin/event', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': window.DHISHAN_CONFIG.csrfToken },
      body: JSON.stringify({
        event_id: window.DHISHAN_CONFIG.eventId,
        total_capacity: document.getElementById('ev-cap').value,
        registration_status: document.getElementById('ev-status').value,
        enforce_unique_mobile: document.getElementById('ev-unique-mobile').checked
      })
    });
    var json = await res.json();
    msg.textContent = json.message || 'Updated';
    msg.className = 'text-xs ' + (res.ok ? 'text-emerald-400' : 'text-red-400');
    msg.classList.remove('hidden');
    if (res.ok && json.event && window.applyDhishanCapacity) {
      window.applyDhishanCapacity(json.event);
      document.getElementById('ev-cap').value = json.event.total_capacity;
    }
  });
}

async function quickIncreaseSeats(delta) {
  var msg = document.getElementById('ev-save-msg');
  var res = await fetch(base + '/api/admin/event', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': window.DHISHAN_CONFIG.csrfToken },
    body: JSON.stringify({
      event_id: window.DHISHAN_CONFIG.eventId,
      increment_by: delta
    })
  });
  var json = await res.json();
  if (msg) {
    msg.textContent = json.message || 'Seats updated';
    msg.className = 'text-xs ' + (res.ok ? 'text-emerald-400' : 'text-red-400');
    msg.classList.remove('hidden');
  }
  if (res.ok && json.event) {
    document.getElementById('ev-cap').value = json.event.total_capacity;
    if (window.applyDhishanCapacity) window.applyDhishanCapacity(json.event);
  }
}

async function deleteBookingSuperAdmin(bookingId, rollNumber) {
  if (!confirm('PERMANENTLY DELETE registration for Roll No. ' + rollNumber + '?\n\nThis removes the mistaken pass, frees 1 seat immediately, and allows the student to register again for a new pass.')) return;
  var reason = prompt('Optional reason for deleting this record (logged in Audit Trail):', 'Mistaken entry deleted for re-registration');
  if (reason === null) return;
  var res = await fetch(base + '/api/admin/bookings/' + encodeURIComponent(bookingId) + '/delete', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': window.DHISHAN_CONFIG.csrfToken },
    body: JSON.stringify({ reason: reason })
  });
  var json = await res.json();
  if (!res.ok) return alert(json.message || 'Delete failed.');
  if (window.refreshDhishanCapacity) await window.refreshDhishanCapacity();
  window.location.reload();
}

async function revokeTicketAdmin(ticketId) {
  var reason = prompt('Enter reason for revoking this ticket:');
  if (!reason) return;
  var res = await fetch(base + '/api/admin/tickets/' + encodeURIComponent(ticketId) + '/revoke', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': window.DHISHAN_CONFIG.csrfToken },
    body: JSON.stringify({ reason: reason })
  });
  var json = await res.json();
  if (!res.ok) return alert(json.message || 'Failed');
  window.location.reload();
}

async function cancelBookingAdmin(bookingId) {
  if (!confirm('Cancel this booking and restore 1 seat capacity?')) return;
  var res = await fetch(base + '/api/admin/bookings/' + encodeURIComponent(bookingId) + '/cancel', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': window.DHISHAN_CONFIG.csrfToken },
    body: '{}'
  });
  var json = await res.json();
  if (!res.ok) return alert(json.message || 'Failed');
  window.location.reload();
}

function openEditModal(row) {
  document.getElementById('ed-booking-id').value = row.booking_id;
  document.getElementById('ed-name').value = row.full_name;
  document.getElementById('ed-roll').value = row.roll_number;
  document.getElementById('ed-dept').value = row.department;
  document.getElementById('ed-year').value = row.academic_year;
  document.getElementById('ed-email').value = row.email;
  document.getElementById('ed-cc').value = row.country_code;
  document.getElementById('ed-mobile').value = row.mobile_number;
  document.getElementById('ed-reason').value = '';
  document.getElementById('ed-error').classList.add('hidden');
  var m = document.getElementById('edit-modal');
  m.classList.remove('hidden');
  m.classList.add('flex');
}
function closeEditModal() {
  var m = document.getElementById('edit-modal');
  m.classList.add('hidden');
  m.classList.remove('flex');
}
document.getElementById('edit-attendee-form').addEventListener('submit', async function (e) {
  e.preventDefault();
  var id = document.getElementById('ed-booking-id').value;
  var errEl = document.getElementById('ed-error');
  var res = await fetch(base + '/api/admin/bookings/' + encodeURIComponent(id) + '/edit', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': window.DHISHAN_CONFIG.csrfToken },
    body: JSON.stringify({
      full_name: document.getElementById('ed-name').value,
      roll_number: document.getElementById('ed-roll').value,
      department: document.getElementById('ed-dept').value,
      academic_year: document.getElementById('ed-year').value,
      email: document.getElementById('ed-email').value,
      country_code: document.getElementById('ed-cc').value,
      mobile_number: document.getElementById('ed-mobile').value,
      reason: document.getElementById('ed-reason').value
    })
  });
  var json = await res.json();
  if (!res.ok || !json.ok) {
    errEl.textContent = json.message || 'Update failed.';
    errEl.classList.remove('hidden');
    return;
  }
  window.location.reload();
});
</script>

<?php require __DIR__ . '/../layouts/footer.php'; ?>

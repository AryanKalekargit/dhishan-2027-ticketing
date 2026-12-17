<?php require __DIR__ . '/../layouts/header.php';

$activeRegs = array_values(array_filter($registrations, fn($r) => $r['booking_status'] === 'confirmed'));
$cancelledRegs = array_values(array_filter($registrations, fn($r) => $r['booking_status'] === 'cancelled'));
?>

<main class="flex-1 px-4 sm:px-5 pt-24 pb-24 bg-surface-dark-base">
  <div class="max-w-6xl mx-auto space-y-6">

    <!-- Overview Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 p-5 sm:p-6 bg-surface-dark-alt border border-border-dark rounded">
      <div>
        <span class="text-xs font-bold text-accent-gold uppercase tracking-wider">Protected Student Dashboard</span>
        <h1 class="font-headline font-bold text-2xl text-text-on-dark-heading mt-0.5">Welcome, <?= e($user['full_name']) ?></h1>
        <p class="text-xs text-text-muted mt-1">Signed in as: <span class="text-text-on-dark-body"><?= e($user['email']) ?></span></p>
      </div>
      <a href="<?= e(url_for('/register')) ?>" class="px-5 py-3 bg-accent-gold text-surface-dark-base font-headline font-bold text-xs uppercase tracking-wider rounded hover:brightness-110 flex items-center justify-center gap-2 min-h-[44px]">
        <span class="material-symbols-outlined text-[18px]">person_add</span>
        <span>Register Individual Pass</span>
      </a>
    </div>

    <!-- Section Nav Tabs -->
    <div class="flex flex-wrap gap-2 text-xs font-headline">
      <a href="#overview" class="px-3.5 py-2 rounded bg-surface-dark-alt border border-border-dark text-accent-gold font-semibold">Overview</a>
      <a href="#registrations" class="px-3.5 py-2 rounded bg-surface-dark-alt border border-border-dark text-text-on-dark-heading hover:border-accent-gold">My Registrations &amp; Tickets (<?= count($activeRegs) ?>)</a>
      <a href="#history" class="px-3.5 py-2 rounded bg-surface-dark-alt border border-border-dark text-text-on-dark-heading hover:border-accent-gold">Booking History (<?= count($registrations) ?>)</a>
      <a href="#profile" class="px-3.5 py-2 rounded bg-surface-dark-alt border border-border-dark text-text-on-dark-heading hover:border-accent-gold">My Profile</a>
      <a href="#announcements" class="px-3.5 py-2 rounded bg-surface-dark-alt border border-border-dark text-text-on-dark-heading hover:border-accent-gold">Announcements</a>
    </div>

    <!-- Overview Metrics -->
    <section id="overview" class="grid grid-cols-2 md:grid-cols-4 gap-3">
      <div class="p-4 bg-surface-dark-alt border border-border-dark rounded">
        <span class="text-[10px] text-text-muted uppercase font-bold block">Active Passes Owned</span>
        <strong class="font-headline font-bold text-2xl text-accent-gold"><?= count($activeRegs) ?></strong>
      </div>
      <div class="p-4 bg-surface-dark-alt border border-border-dark rounded">
        <span class="text-[10px] text-text-muted uppercase font-bold block">Total Submissions</span>
        <strong class="font-headline font-bold text-2xl text-text-on-dark-heading"><?= count($registrations) ?></strong>
      </div>
      <div class="p-4 bg-surface-dark-alt border border-border-dark rounded">
        <span class="text-[10px] text-text-muted uppercase font-bold block">Event Seats Left</span>
        <strong class="font-headline font-bold text-2xl text-emerald-400" data-cap="remaining"><?= (int)($event['remaining_capacity'] ?? 0) ?></strong>
      </div>
      <div class="p-4 bg-surface-dark-alt border border-border-dark rounded">
        <span class="text-[10px] text-text-muted uppercase font-bold block">Registration Status</span>
        <strong id="cap-status" class="font-headline font-bold text-sm uppercase text-accent-gold"><?= e(strtoupper($event['registration_status'] ?? 'OPEN')) ?></strong>
      </div>
      <span class="hidden" data-cap="total"><?= (int)($event['total_capacity'] ?? 0) ?></span>
      <span class="hidden" data-cap="confirmed"><?= (int)($event['confirmed_attendees'] ?? 0) ?></span>
      <span class="hidden" data-cap="occupancy"><?= e((string)($event['occupancy_percentage'] ?? 0)) ?>%</span>
    </section>

    <!-- My Registrations & My Tickets (Independent Cards) -->
    <section id="registrations" class="space-y-4">
      <div class="flex items-center justify-between">
        <h2 class="font-headline font-bold text-lg text-text-on-dark-heading">My Registrations &amp; Individual Tickets</h2>
        <span class="text-xs text-text-muted">Each registration issues 1 independent pass</span>
      </div>

      <?php if (empty($activeRegs)): ?>
        <div class="p-8 bg-surface-dark-alt border border-border-dark rounded text-center">
          <span class="material-symbols-outlined text-4xl text-accent-gold mb-2">confirmation_number</span>
          <p class="font-headline font-semibold text-base text-text-on-dark-heading">No Active Tickets Yet</p>
          <p class="text-xs text-text-muted mt-1">Register an individual pass to receive your official DHISHAN '27 QR ticket.</p>
          <a href="<?= e(url_for('/register')) ?>" class="inline-block mt-4 px-5 py-2.5 bg-accent-gold text-surface-dark-base font-headline font-bold text-xs uppercase rounded">Register Now</a>
        </div>
      <?php else: ?>
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
          <?php foreach ($activeRegs as $reg): ?>
            <?php
              $isRevoked = $reg['ticket_status'] === 'revoked';
              $isCheckedIn = !empty($reg['checked_in_at']);
            ?>
            <article class="p-5 bg-surface-dark-alt border <?= $isRevoked ? 'border-red-500/40' : 'border-accent-gold/40' ?> rounded flex flex-col justify-between gap-4">
              <div class="space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                  <span class="font-mono text-xs font-bold text-accent-gold"><?= e($reg['ticket_reference']) ?></span>
                  <div class="flex items-center gap-1.5">
                    <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase border <?= $isRevoked ? 'bg-red-500/10 text-red-300 border-red-500/30' : ($isCheckedIn ? 'bg-emerald-500/10 text-emerald-300 border-emerald-500/30' : 'bg-accent-gold/15 text-accent-gold border-accent-gold/30') ?>">
                      <?= $isRevoked ? 'REVOKED' : ($isCheckedIn ? 'CHECKED IN' : 'CONFIRMED') ?>
                    </span>
                    <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-surface-dark-base border border-border-dark text-text-muted">
                      Roster: <?= e(strtoupper($reg['verification_status'])) ?>
                    </span>
                  </div>
                </div>

                <div>
                  <h3 class="font-headline font-bold text-lg text-text-on-dark-heading"><?= e($reg['full_name']) ?></h3>
                  <p class="text-xs text-accent-gold font-mono mt-0.5">Roll No: <?= e($reg['roll_number']) ?></p>
                </div>

                <div class="grid grid-cols-2 gap-2.5 p-3 bg-surface-dark-base border border-border-dark rounded text-xs">
                  <div><span class="text-[10px] text-text-muted block">Department</span><span class="text-text-on-dark-heading"><?= e($reg['department']) ?></span></div>
                  <div><span class="text-[10px] text-text-muted block">Academic Year</span><span class="text-text-on-dark-heading"><?= e($reg['academic_year']) ?></span></div>
                  <div><span class="text-[10px] text-text-muted block">Email</span><span class="text-text-on-dark-body break-all"><?= e($reg['email']) ?></span></div>
                  <div><span class="text-[10px] text-text-muted block">Mobile Number</span><span class="text-text-on-dark-body font-mono"><?= e($reg['normalized_mobile_number']) ?></span></div>
                  <div><span class="text-[10px] text-text-muted block">Booking Ref</span><span class="font-mono text-text-on-dark-body"><?= e($reg['booking_reference']) ?></span></div>
                  <div><span class="text-[10px] text-text-muted block">Event</span><span class="text-text-on-dark-body">DHISHAN '27</span></div>
                </div>
              </div>

              <?php if (!$isRevoked): ?>
              <div class="flex flex-wrap gap-2 pt-2 border-t border-border-dark">
                <a href="<?= e(url_for('/ticket/' . $reg['ticket_id'])) ?>" class="flex-1 py-2.5 px-3 bg-accent-gold text-surface-dark-base font-headline font-bold text-xs uppercase rounded text-center hover:brightness-110 min-h-[44px] flex items-center justify-center gap-1">
                  <span class="material-symbols-outlined text-[16px]">visibility</span>
                  <span>View</span>
                </a>
                <button type="button" onclick="downloadTicket('<?= e($reg['ticket_id']) ?>', 'png')" class="flex-1 py-2.5 px-3 bg-surface-card border border-border-dark hover:border-accent-gold text-text-on-dark-heading font-headline font-semibold text-xs uppercase rounded min-h-[44px] flex items-center justify-center gap-1">
                  <span class="material-symbols-outlined text-[16px]">image</span>
                  <span>PNG</span>
                </button>
                <button type="button" onclick="downloadTicket('<?= e($reg['ticket_id']) ?>', 'pdf')" class="flex-1 py-2.5 px-3 bg-surface-card border border-border-dark hover:border-accent-gold text-accent-gold font-headline font-semibold text-xs uppercase rounded min-h-[44px] flex items-center justify-center gap-1">
                  <span class="material-symbols-outlined text-[16px]">picture_as_pdf</span>
                  <span>PDF</span>
                </button>
                <button type="button" onclick="shareWhatsAppTicket('<?= e($reg['ticket_id']) ?>')" class="flex-1 py-2.5 px-3 bg-emerald-600/20 border border-emerald-500/50 hover:bg-emerald-600/30 text-emerald-300 font-headline font-semibold text-xs uppercase rounded min-h-[44px] flex items-center justify-center gap-1.5">
                  <span class="material-symbols-outlined text-[16px]">chat</span>
                  <span>WhatsApp</span>
                </button>
                <?php if (!$isCheckedIn): ?>
                <button type="button" onclick="cancelMyBooking('<?= e($reg['booking_id']) ?>', '<?= e($reg['roll_number']) ?>')" class="py-2.5 px-3 bg-surface-dark-base border border-red-500/40 text-red-300 hover:bg-red-500/10 font-headline font-semibold text-xs uppercase rounded min-h-[44px]">
                  Cancel
                </button>
                <?php endif; ?>
              </div>
              <?php endif; ?>
            </article>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>

    <!-- Booking History -->
    <section id="history" class="bg-surface-dark-alt border border-border-dark rounded p-5">
      <h2 class="font-headline font-bold text-base text-text-on-dark-heading mb-3">Complete Booking History</h2>
      <?php if (empty($registrations)): ?>
        <p class="text-xs text-text-muted">No registration records found for this account.</p>
      <?php else: ?>
        <div class="overflow-x-auto">
          <table class="w-full text-left text-xs border-collapse">
            <thead>
              <tr class="border-b border-border-dark text-[10px] uppercase text-text-muted">
                <th class="py-2 pr-4">Booking Ref</th>
                <th class="py-2 pr-4">Ticket Ref</th>
                <th class="py-2 pr-4">Attendee</th>
                <th class="py-2 pr-4">Roll No.</th>
                <th class="py-2 pr-4">Status</th>
                <th class="py-2">Submitted</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-border-dark/60">
              <?php foreach ($registrations as $r): ?>
              <tr>
                <td class="py-2.5 pr-4 font-mono text-text-on-dark-heading"><?= e($r['booking_reference']) ?></td>
                <td class="py-2.5 pr-4 font-mono text-accent-gold"><?= e($r['ticket_reference']) ?></td>
                <td class="py-2.5 pr-4"><?= e($r['full_name']) ?></td>
                <td class="py-2.5 pr-4 font-mono"><?= e($r['roll_number']) ?></td>
                <td class="py-2.5 pr-4 uppercase font-bold <?= $r['booking_status'] === 'confirmed' ? 'text-emerald-400' : 'text-red-400' ?>"><?= e($r['booking_status']) ?></td>
                <td class="py-2.5 text-text-muted"><?= e($r['booked_at']) ?></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </section>

    <!-- My Profile & Event Announcements -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
      <section id="profile" class="bg-surface-dark-alt border border-border-dark rounded p-5">
        <h2 class="font-headline font-bold text-base text-text-on-dark-heading mb-3">My Account Profile</h2>
        <div class="space-y-2 text-xs">
          <div class="flex justify-between py-1.5 border-b border-border-dark/60"><span class="text-text-muted">Account Name</span><strong class="text-text-on-dark-heading"><?= e($user['full_name']) ?></strong></div>
          <div class="flex justify-between py-1.5 border-b border-border-dark/60"><span class="text-text-muted">Account Email</span><strong class="text-accent-gold"><?= e($user['email']) ?></strong></div>
          <div class="flex justify-between py-1.5"><span class="text-text-muted">Account Role</span><strong class="uppercase font-mono text-text-on-dark-body"><?= e($user['role']) ?></strong></div>
        </div>
      </section>

      <section id="announcements" class="bg-surface-dark-alt border border-border-dark rounded p-5">
        <h2 class="font-headline font-bold text-base text-text-on-dark-heading mb-3">Event Announcements</h2>
        <div class="space-y-2.5">
          <?php foreach ($announcements as $a): ?>
            <div class="p-3 bg-surface-dark-base border border-border-dark rounded text-xs">
              <strong class="text-accent-gold block"><?= e($a['title']) ?></strong>
              <p class="text-text-on-dark-body mt-1"><?= e($a['body']) ?></p>
            </div>
          <?php endforeach; ?>
        </div>
      </section>
    </div>

  </div>
</main>

<script src="<?= e(url_for('/assets/js/qrcode.min.js')) ?>"></script>
<script src="<?= e(url_for('/assets/js/ticket-pdf.js')) ?>"></script>
<script src="<?= e(url_for('/assets/js/ticket-renderer.js')) ?>"></script>
<script>
async function downloadTicket(ticketId, format) {
  try {
    if (format === 'png') await window.DhishanTicket.downloadPng(ticketId);
    else await window.DhishanTicket.downloadPdf(ticketId);
  } catch (e) {
    alert(e.message || 'Download failed.');
  }
}

async function shareWhatsAppTicket(ticketId) {
  try {
    var res = await window.DhishanTicket.shareViaWhatsApp(ticketId);
    if (res && res.mode === 'wa_link_with_download') {
      alert('Your Event Pass (' + res.filename + ') has been downloaded. Attach that downloaded pass image in the opened WhatsApp chat!');
    }
  } catch (e) {
    alert(e.message || 'WhatsApp share failed.');
  }
}

async function cancelMyBooking(bookingId, rollNumber) {
  if (!confirm('Cancel pass for roll number ' + rollNumber + '? This frees the seat and invalidates the QR code.')) return;
  try {
    var base = window.DHISHAN_CONFIG.basePath || '';
    var res = await fetch(base + '/api/bookings/' + encodeURIComponent(bookingId) + '/cancel', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-Token': window.DHISHAN_CONFIG.csrfToken
      },
      body: '{}'
    });
    var json = await res.json();
    if (!res.ok || !json.ok) throw new Error(json.message || 'Cancellation failed.');
    window.location.reload();
  } catch (e) {
    alert(e.message);
  }
}
</script>

<?php require __DIR__ . '/../layouts/footer.php'; ?>

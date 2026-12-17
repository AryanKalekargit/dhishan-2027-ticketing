<?php require __DIR__ . '/../layouts/header.php'; ?>

<main class="flex-1 px-4 sm:px-5 pt-24 pb-24 bg-surface-dark-base tech-grid-bg">
  <div class="max-w-4xl mx-auto">
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
      <div>
        <a href="<?= e(url_for('/dashboard')) ?>" class="text-xs text-accent-gold hover:underline">← Back to Student Dashboard</a>
        <h1 class="font-headline font-bold text-2xl text-text-on-dark-heading mt-1">Individual Event Pass — <?= e($ticket['ticket_reference']) ?></h1>
      </div>
      <div class="flex flex-wrap gap-2">
        <button type="button" id="tv-png" class="px-4 py-2.5 bg-accent-gold text-surface-dark-base font-headline font-bold text-xs uppercase rounded hover:brightness-110 flex items-center gap-1.5 min-h-[44px]">
          <span class="material-symbols-outlined text-[16px]">image</span>
          <span>Download PNG</span>
        </button>
        <button type="button" id="tv-pdf" class="px-4 py-2.5 bg-surface-dark-alt border border-accent-gold/50 text-accent-gold font-headline font-bold text-xs uppercase rounded hover:border-accent-gold flex items-center gap-1.5 min-h-[44px]">
          <span class="material-symbols-outlined text-[16px]">picture_as_pdf</span>
          <span>Download PDF</span>
        </button>
        <button type="button" id="tv-wa" class="px-4 py-2.5 bg-emerald-600/20 border border-emerald-500/50 text-emerald-300 font-headline font-bold text-xs uppercase rounded hover:bg-emerald-600/30 flex items-center gap-1.5 min-h-[44px]">
          <span class="material-symbols-outlined text-[16px]">chat</span>
          <span>Share via WhatsApp</span>
        </button>
        <button type="button" id="tv-share" class="hidden px-4 py-2.5 bg-surface-dark-alt border border-border-dark text-text-on-dark-heading font-headline font-semibold text-xs uppercase rounded flex items-center gap-1.5 min-h-[44px]">
          <span class="material-symbols-outlined text-[16px]">share</span>
          <span>Share</span>
        </button>
      </div>
    </div>

    <div class="flex flex-col md:flex-row gap-6 items-start">
      <div class="w-full max-w-[420px] mx-auto md:mx-0 rounded overflow-hidden border border-accent-gold/50 shadow-2xl bg-surface-dark-alt">
        <canvas id="ticket-view-canvas" class="w-full h-auto block"></canvas>
      </div>

      <div class="flex-1 w-full bg-surface-dark-alt border border-border-dark rounded p-5 space-y-4 text-xs">
        <h2 class="font-headline font-bold text-base text-text-on-dark-heading">Pass Details</h2>
        <div class="space-y-2">
          <div class="flex justify-between py-1.5 border-b border-border-dark/60"><span class="text-text-muted">Institution</span><strong class="text-text-on-dark-heading text-right"><?= e($ticket['college_name']) ?></strong></div>
          <div class="flex justify-between py-1.5 border-b border-border-dark/60"><span class="text-text-muted">Attendee Name</span><strong class="text-text-on-dark-heading"><?= e($ticket['attendee_name']) ?></strong></div>
          <div class="flex justify-between py-1.5 border-b border-border-dark/60"><span class="text-text-muted">College Roll No.</span><strong class="text-accent-gold font-mono"><?= e($ticket['roll_number']) ?></strong></div>
          <div class="flex justify-between py-1.5 border-b border-border-dark/60"><span class="text-text-muted">Branch</span><strong class="text-text-on-dark-heading"><?= e($ticket['branch_short'] ?? department_short_label((string)$ticket['department'])) ?></strong></div>
          <div class="flex justify-between py-1.5 border-b border-border-dark/60"><span class="text-text-muted">Academic Year</span><strong class="text-text-on-dark-heading"><?= e($ticket['academic_year']) ?></strong></div>
          <div class="flex justify-between py-1.5 border-b border-border-dark/60"><span class="text-text-muted">Booking Reference</span><strong class="font-mono text-text-on-dark-body"><?= e($ticket['booking_reference']) ?></strong></div>
          <div class="flex justify-between py-1.5 border-b border-border-dark/60"><span class="text-text-muted">Ticket Reference</span><strong class="font-mono text-accent-gold"><?= e($ticket['ticket_reference']) ?></strong></div>
          <div class="flex justify-between py-1.5"><span class="text-text-muted">Pass Status</span><strong class="text-emerald-400 font-bold"><?= e($ticket['status']) ?></strong></div>
        </div>
        <p class="text-[11px] text-text-muted leading-relaxed">
          Your QR code contains only a cryptographically signed pass token—never your personal contact details. Present this pass at Open Theatre, GCEK on 09th January 2027.
        </p>
      </div>
    </div>
  </div>
</main>

<script src="<?= e(url_for('/assets/js/qrcode.min.js')) ?>"></script>
<script src="<?= e(url_for('/assets/js/ticket-pdf.js')) ?>"></script>
<script src="<?= e(url_for('/assets/js/ticket-renderer.js')) ?>"></script>
<script>
window.addEventListener('DOMContentLoaded', async function () {
  var ticket = <?= json_encode($ticket) ?>;
  await window.DhishanTicket.renderToCanvas(ticket, document.getElementById('ticket-view-canvas'));

  document.getElementById('tv-png').addEventListener('click', function () { window.DhishanTicket.downloadPng(ticket); });
  document.getElementById('tv-pdf').addEventListener('click', function () { window.DhishanTicket.downloadPdf(ticket); });
  document.getElementById('tv-wa').addEventListener('click', async function () {
    var res = await window.DhishanTicket.shareViaWhatsApp(ticket);
    if (res && res.mode === 'wa_link_with_download') {
      alert('Your Event Pass (' + res.filename + ') has been downloaded. Attach it in the opened WhatsApp chat!');
    }
  });
  if (navigator.share) {
    var shareBtn = document.getElementById('tv-share');
    shareBtn.classList.remove('hidden');
    shareBtn.addEventListener('click', function () { window.DhishanTicket.shareTicket(ticket); });
  }
});
</script>

<?php require __DIR__ . '/../layouts/footer.php'; ?>

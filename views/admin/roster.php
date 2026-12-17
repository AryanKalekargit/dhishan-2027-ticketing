<?php require __DIR__ . '/../layouts/header.php'; ?>

<main class="flex-1 px-4 sm:px-6 pt-24 pb-24 bg-surface-dark-base">
  <div class="max-w-7xl mx-auto space-y-6">

    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 p-5 bg-surface-dark-alt border border-border-dark rounded">
      <div>
        <span class="text-xs font-bold text-accent-gold uppercase tracking-wider">Institutional Enrollment Verification</span>
        <h1 class="font-headline font-bold text-2xl text-text-on-dark-heading mt-0.5">Student Roster &amp; Mismatch Review</h1>
        <p class="text-xs text-text-muted mt-1">Roster records loaded: <strong class="text-accent-gold"><?= (int)$rosterSummary['total'] ?></strong></p>
      </div>
      <div class="flex flex-wrap gap-2 text-xs font-headline">
        <a href="<?= e(url_for('/admin')) ?>" class="px-3.5 py-2 rounded bg-surface-dark-base border border-border-dark text-text-on-dark-heading hover:border-accent-gold">Registrations</a>
        <a href="<?= e(url_for('/admin/roster')) ?>" class="px-3.5 py-2 rounded bg-accent-gold text-surface-dark-base font-bold">Roster Verification</a>
        <a href="<?= e(url_for('/admin/audit')) ?>" class="px-3.5 py-2 rounded bg-surface-dark-base border border-border-dark text-text-on-dark-heading hover:border-accent-gold">Audit &amp; Roles</a>
      </div>
    </div>

    <!-- Upload Official Roster CSV -->
    <section class="p-5 bg-surface-dark-alt border border-border-dark rounded space-y-4">
      <h2 class="font-headline font-bold text-base text-text-on-dark-heading">Upload Official Student Roster CSV</h2>
      <p class="text-xs text-text-muted">Required columns: <code>roll_number,full_name,department,academic_year</code>. Uploading automatically reconciles existing registrations as Verified or Mismatch.</p>
      <form id="roster-upload-form" class="space-y-3" enctype="multipart/form-data">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
          <div>
            <label class="block text-xs text-text-on-dark-body mb-1">CSV File</label>
            <input type="file" id="roster-file" name="roster_csv" accept=".csv,text/csv" class="w-full text-xs text-text-on-dark-body bg-surface-dark-base border border-border-dark rounded p-2">
          </div>
          <div>
            <label class="block text-xs text-text-on-dark-body mb-1">Or Paste CSV Rows</label>
            <textarea id="roster-paste" rows="3" placeholder="roll_number,full_name,department,academic_year&#10;24010001,Student Full Name,Computer Science &amp; Engineering,Second Year" class="w-full text-xs font-mono bg-surface-dark-base border border-border-dark rounded p-2 text-text-on-dark-heading"></textarea>
          </div>
        </div>
        <button type="submit" class="px-5 py-2.5 bg-accent-gold text-surface-dark-base font-headline font-bold text-xs uppercase rounded hover:brightness-110 min-h-[44px]">Import &amp; Reconcile Roster</button>
      </form>
      <p id="roster-msg" class="text-xs hidden"></p>
    </section>

    <!-- Mismatches Requiring Review -->
    <section class="p-5 bg-surface-dark-alt border border-amber-500/40 rounded space-y-3">
      <h2 class="font-headline font-bold text-base text-amber-300">Roster Mismatches Requiring Review (<?= (int)$mismatches['total'] ?>)</h2>
      <?php if (empty($mismatches['rows'])): ?>
        <p class="text-xs text-text-muted">No mismatched registrations pending review.</p>
      <?php else: ?>
        <div class="space-y-2.5">
          <?php foreach ($mismatches['rows'] as $m): ?>
            <div class="p-3.5 bg-surface-dark-base border border-border-dark rounded flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
              <div>
                <strong class="text-text-on-dark-heading"><?= e($m['full_name']) ?></strong>
                <span class="font-mono text-accent-gold ml-2"><?= e($m['roll_number']) ?></span>
                <span class="block text-text-muted mt-0.5"><?= e($m['department']) ?> • <?= e($m['academic_year']) ?> • <?= e($m['email']) ?></span>
              </div>
              <div class="flex gap-2">
                <button type="button" onclick="reviewVerification('<?= e($m['student_profile_id']) ?>', 'verified')" class="px-3 py-1.5 bg-emerald-500/15 border border-emerald-500/40 text-emerald-300 rounded font-semibold">Approve Verified</button>
                <button type="button" onclick="reviewVerification('<?= e($m['student_profile_id']) ?>', 'rejected')" class="px-3 py-1.5 bg-red-500/15 border border-red-500/40 text-red-300 rounded font-semibold">Reject</button>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>

    <!-- Pending Verifications -->
    <section class="p-5 bg-surface-dark-alt border border-border-dark rounded space-y-3">
      <h2 class="font-headline font-bold text-base text-text-on-dark-heading">Pending Student Verifications (<?= (int)$pending['total'] ?>)</h2>
      <?php if (empty($pending['rows'])): ?>
        <p class="text-xs text-text-muted">No pending verifications.</p>
      <?php else: ?>
        <div class="space-y-2.5">
          <?php foreach ($pending['rows'] as $p): ?>
            <div class="p-3.5 bg-surface-dark-base border border-border-dark rounded flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
              <div>
                <strong class="text-text-on-dark-heading"><?= e($p['full_name']) ?></strong>
                <span class="font-mono text-accent-gold ml-2"><?= e($p['roll_number']) ?></span>
                <span class="block text-text-muted mt-0.5"><?= e($p['department']) ?> • <?= e($p['academic_year']) ?></span>
              </div>
              <div class="flex gap-2">
                <button type="button" onclick="reviewVerification('<?= e($p['student_profile_id']) ?>', 'verified')" class="px-3 py-1.5 bg-emerald-500/15 border border-emerald-500/40 text-emerald-300 rounded font-semibold">Mark Verified</button>
                <button type="button" onclick="reviewVerification('<?= e($p['student_profile_id']) ?>', 'rejected')" class="px-3 py-1.5 bg-red-500/15 border border-red-500/40 text-red-300 rounded font-semibold">Reject</button>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>

  </div>
</main>

<script>
var base = window.DHISHAN_CONFIG.basePath || '';
document.getElementById('roster-upload-form').addEventListener('submit', async function (e) {
  e.preventDefault();
  var msg = document.getElementById('roster-msg');
  var fileInput = document.getElementById('roster-file');
  var pasteVal = document.getElementById('roster-paste').value.trim();

  var res;
  if (fileInput.files.length > 0) {
    var fd = new FormData();
    fd.append('roster_csv', fileInput.files[0]);
    res = await fetch(base + '/api/admin/roster/upload', {
      method: 'POST',
      headers: { 'X-CSRF-Token': window.DHISHAN_CONFIG.csrfToken },
      body: fd
    });
  } else {
    res = await fetch(base + '/api/admin/roster/upload', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': window.DHISHAN_CONFIG.csrfToken },
      body: JSON.stringify({ csv_content: pasteVal })
    });
  }
  var json = await res.json();
  msg.textContent = json.message || 'Done';
  msg.className = 'text-xs ' + (res.ok ? 'text-emerald-400' : 'text-red-400');
  msg.classList.remove('hidden');
  if (res.ok) setTimeout(function () { window.location.reload(); }, 900);
});

async function reviewVerification(studentProfileId, status) {
  var notes = prompt('Verification review note (optional):') || '';
  var res = await fetch(base + '/api/admin/students/' + encodeURIComponent(studentProfileId) + '/verify', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': window.DHISHAN_CONFIG.csrfToken },
    body: JSON.stringify({ verification_status: status, notes: notes })
  });
  if (res.ok) window.location.reload();
}
</script>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
